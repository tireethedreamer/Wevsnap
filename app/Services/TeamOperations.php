<?php

namespace App\Services;

use App\Enums\StatusBooking;
use App\Models\Booking;
use App\Models\Jadwal;
use App\Models\Penugasan;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamOperations
{
    public function __construct(private KodeBookingGenerator $generator) {}

    public function decide(Booking $booking, array $data, bool $accept): Booking
    {
        try {
            return DB::transaction(function () use ($booking, $data, $accept) {
                $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                abort_unless($booking->status_booking === StatusBooking::MenungguKonfirmasi, 409, 'Booking sudah diputuskan.');
                if ($accept) {
                    abort_if(Jadwal::whereDate('tanggal_final', $data['tanggal_final'])->exists(), 409, 'Tanggal sudah terisi. Tawarkan alternatif.');
                    $booking->jadwal()->create([
                        'tanggal_final' => $data['tanggal_final'], 'waktu_mulai' => $data['waktu_mulai'],
                        'waktu_selesai' => $data['waktu_selesai'], 'lokasi' => $booking->lokasi, 'status_jadwal' => 'terkonfirmasi',
                    ]);
                }
                $booking->update([
                    'status_booking' => $accept ? StatusBooking::Disetujui : StatusBooking::Ditolak,
                    'alasan_penolakan' => $accept ? null : $data['alasan_penolakan'],
                    'kode_booking' => $accept ? ($booking->kode_booking ?? $this->generator->buat()) : $booking->kode_booking,
                ]);

                return $booking;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            abort(409, 'Jadwal atau kode booking berubah. Muat ulang dan periksa kembali.');
        }
    }

    public function saveProject(?Proyek $project, array $data): Proyek
    {
        return DB::transaction(function () use ($project, $data) {
            $booking = Booking::whereKey($project?->booking_id ?? $data['booking_id'])->lockForUpdate()->firstOrFail();
            abort_unless($booking->status_booking === StatusBooking::Disetujui && $booking->jadwal()->exists(), 409, 'Proyek memerlukan booking yang telah difiksasi.');
            if ($project) {
                $project = Proyek::whereKey($project->id)->lockForUpdate()->firstOrFail();
            } else {
                abort_if($booking->proyek()->exists(), 409, 'Booking sudah memiliki proyek.');
            }
            if ($data['status_proyek'] === 'selesai' && (! $project || ! $project->penugasan()->exists() || $project->penugasan()->where('status_pekerjaan', '!=', 'selesai')->exists())) {
                throw ValidationException::withMessages(['status_proyek' => 'Seluruh penugasan harus selesai sebelum proyek diselesaikan.']);
            }
            unset($data['booking_id']);
            if ($project) {
                $project->update($data);

                return $project;
            }

            return $booking->proyek()->create($data);
        }, 3);
    }

    public function assign(Proyek $project, array $data): Penugasan
    {
        return DB::transaction(function () use ($project, $data) {
            $project = Proyek::whereKey($project->id)->lockForUpdate()->firstOrFail();
            abort_if($project->status_proyek === 'selesai', 409, 'Proyek sudah selesai.');
            $editor = User::whereKey($data['pengguna_id'])->lockForUpdate()->firstOrFail();
            abort_unless($editor->aktif && $editor->role === 'editor', 409, 'Editor tidak lagi aktif.');
            $lines = collect(preg_split('/\R/', $data['checklist'] ?? ''))->map(fn ($line) => trim($line))->filter()->values();
            if ($lines->count() > 30 || $lines->contains(fn ($line) => mb_strlen($line) > 255)) {
                throw ValidationException::withMessages(['checklist' => 'Maksimal 30 checklist, masing-masing 255 karakter.']);
            }
            unset($data['checklist']);
            $task = $project->penugasan()->create($data + ['status_pekerjaan' => 'belum_dikerjakan', 'persentase_progres' => 0]);
            foreach ($lines as $line) {
                $task->checklist()->create(['uraian' => $line]);
            }

            return $task;
        }, 3);
    }

    public function progress(Penugasan $task, array $data): Penugasan
    {
        return DB::transaction(function () use ($task, $data) {
            $project = Proyek::whereKey($task->proyek_id)->lockForUpdate()->firstOrFail();
            $task = Penugasan::whereKey($task->id)->lockForUpdate()->firstOrFail();
            abort_unless($task->pengguna_id === auth()->id(), 404);
            abort_if($project->status_proyek === 'selesai', 409, 'Proyek sudah selesai.');
            if ($data['status_pekerjaan'] === 'selesai' && $task->checklist()->where('selesai', false)->exists()) {
                throw ValidationException::withMessages(['status_pekerjaan' => 'Selesaikan checklist terlebih dahulu.']);
            }
            $task->update(collect($data)->only(['status_pekerjaan', 'persentase_progres'])->all());
            $task->progres()->create([
                'waktu_pembaruan' => now(), 'status_baru' => $task->status_pekerjaan,
                'persentase_progres' => $task->persentase_progres, 'catatan' => $data['catatan'] ?? null,
            ]);

            return $task;
        }, 3);
    }
}
