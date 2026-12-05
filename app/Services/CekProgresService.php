<?php

namespace App\Services;

use App\Enums\StatusBooking;
use App\Enums\TahapProgresPublik;
use App\Models\Booking;
use App\Models\HasilPekerjaan;
use App\Models\Penugasan;
use Illuminate\Support\Collection;

class CekProgresService
{
    public function __construct(private KodeBookingGenerator $kodeBookingGenerator) {}

    /**
     * @return array{
     *     booking: Booking,
     *     tahapan: list<array{judul: string, status_pekerjaan: ?string, keterangan: ?string, tautan_hasil?: list<string>}>
     * }|null
     */
    public function cari(string $kodeBooking): ?array
    {
        $kodeNormal = $this->kodeBookingGenerator->normalisasi($kodeBooking);

        if ($kodeNormal === null) {
            return null;
        }

        $booking = Booking::query()
            ->select(['id', 'kode_booking', 'status_booking', 'tanggal_diminta', 'paket_layanan_id'])
            ->with([
                'paket:id,nama_paket',
                'proyek:id,booking_id,status_proyek',
                'proyek.penugasan:id,proyek_id,status_pekerjaan,persentase_progres,tahap_publik',
                'proyek.penugasan.hasil:id,penugasan_id,tautan_hasil,status_pengiriman',
            ])
            ->where('kode_booking', $kodeNormal)
            ->first();

        if ($booking === null) {
            return null;
        }

        return [
            'booking' => $booking,
            'tahapan' => $this->tahapanPublik($booking),
        ];
    }

    /**
     * @return list<array{judul: string, status_pekerjaan: ?string, keterangan: ?string, tautan_hasil?: list<string>}>
     */
    private function tahapanPublik(Booking $booking): array
    {
        $project = $booking->proyek;
        $tasks = $project?->penugasan ?? collect();
        $results = $tasks->flatMap(fn (Penugasan $task) => $task->hasil);
        $workStatus = $project === null
            ? null
            : $this->statusPengerjaan($project->status_proyek, $tasks);
        $stages = [[
            'judul' => 'Booking diterima',
            'status_pekerjaan' => $this->statusBooking($booking),
            'keterangan' => null,
        ]];

        foreach (TahapProgresPublik::cases() as $phase) {
            $phaseTasks = $tasks->filter(fn (Penugasan $task): bool => $task->tahap_publik === $phase);
            $phaseProgress = $phaseTasks->isEmpty()
                ? null
                : (int) floor($phaseTasks->avg('persentase_progres'));

            $stages[] = [
                'judul' => $phase->label(),
                'status_pekerjaan' => $this->statusTahap($phaseTasks),
                'keterangan' => $phaseProgress === null
                    ? 'Belum ada penugasan pada tahap ini.'
                    : "Progres tahap: {$phaseProgress}%.",
            ];
        }

        $unclassifiedTasks = $tasks->filter(fn (Penugasan $task): bool => $task->tahap_publik === null);

        if ($unclassifiedTasks->isNotEmpty()) {
            $unclassifiedProgress = (int) floor($unclassifiedTasks->avg('persentase_progres'));
            $stages[] = [
                'judul' => 'Pengerjaan proyek',
                'status_pekerjaan' => $this->statusTahap($unclassifiedTasks),
                'keterangan' => "Rata-rata progres tugas: {$unclassifiedProgress}%.",
            ];
        }

        $stages[] = [
            'judul' => 'Penyerahan hasil',
            'status_pekerjaan' => $this->statusPenyerahan($results, $workStatus),
            'keterangan' => null,
            'tautan_hasil' => $booking->status_booking === StatusBooking::Disetujui
                ? $this->tautanHasilTerkirim($results)
                : [],
        ];

        return $stages;
    }

    /**
     * @param  Collection<int, HasilPekerjaan>  $results
     * @return list<string>
     */
    private function tautanHasilTerkirim(Collection $results): array
    {
        $links = [];

        foreach ($results as $result) {
            $url = $result->tautan_hasil;
            $parts = is_string($url) ? parse_url($url) : false;

            if (
                $result->status_pengiriman === 'terkirim'
                && is_array($parts)
                && strtolower($parts['scheme'] ?? '') === 'https'
                && isset($parts['host'])
                && ! isset($parts['user'])
                && ! isset($parts['pass'])
                && preg_match('/[\x00-\x20\x7f]/', $url) !== 1
            ) {
                $links[] = $url;
            }
        }

        return $links;
    }

    private function statusBooking(Booking $booking): ?string
    {
        return match ($booking->status_booking) {
            StatusBooking::Disetujui => 'selesai',
            StatusBooking::MenungguKonfirmasi => 'dikerjakan',
            default => null,
        };
    }

    /**
     * @param  Collection<int, Penugasan>  $tasks
     */
    private function statusTahap(Collection $tasks): ?string
    {
        if ($tasks->isEmpty()) {
            return 'belum_dikerjakan';
        }

        $validStatuses = ['belum_dikerjakan', 'dikerjakan', 'selesai'];
        $statuses = $tasks->pluck('status_pekerjaan');

        if ($statuses->contains(fn (string $status): bool => ! in_array($status, $validStatuses, true))) {
            return null;
        }

        if ($statuses->every(fn (string $status): bool => $status === 'selesai')) {
            return 'selesai';
        }

        return $statuses->contains(fn (string $status): bool => $status !== 'belum_dikerjakan')
            ? 'dikerjakan'
            : 'belum_dikerjakan';
    }

    /**
     * @param  Collection<int, Penugasan>  $tasks
     */
    private function statusPengerjaan(string $statusProyek, Collection $tasks): ?string
    {
        $validStatuses = ['belum_dikerjakan', 'dikerjakan', 'selesai'];

        if ($tasks->isNotEmpty()) {
            $statuses = $tasks->pluck('status_pekerjaan');

            if ($statuses->contains(fn (string $status): bool => ! in_array($status, $validStatuses, true))) {
                return null;
            }

            if ($statuses->every(fn (string $status): bool => $status === 'selesai')) {
                return 'selesai';
            }

            return $statuses->contains(fn (string $status): bool => $status !== 'belum_dikerjakan')
                ? 'dikerjakan'
                : 'belum_dikerjakan';
        }

        return match ($statusProyek) {
            'belum_dimulai' => 'belum_dikerjakan',
            'berjalan' => 'dikerjakan',
            'selesai' => 'selesai',
            default => null,
        };
    }

    /**
     * @param  Collection<int, HasilPekerjaan>  $results
     */
    private function statusPenyerahan(Collection $results, ?string $workStatus): ?string
    {
        if ($results->isEmpty()) {
            return 'belum_dikerjakan';
        }

        if ($workStatus === null) {
            return null;
        }

        $statuses = $results->pluck('status_pengiriman');

        if ($statuses->contains(fn (string $status): bool => ! in_array($status, ['siap_dikirim', 'terkirim'], true))) {
            return null;
        }

        return $statuses->every(fn (string $status): bool => $status === 'terkirim') && $workStatus === 'selesai'
            ? 'selesai'
            : 'dikerjakan';
    }
}
