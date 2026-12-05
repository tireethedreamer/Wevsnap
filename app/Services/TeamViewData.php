<?php

namespace App\Services;

use App\Enums\StatusBooking;
use App\Models\Booking;
use App\Models\Jadwal;
use App\Models\Penugasan;
use App\Models\Proyek;
use App\Models\User;

class TeamViewData
{
    public function common(): array
    {
        return [
            'dashboardPeran' => auth()->user()?->role,
            'authContract' => ['logout_route' => 'tim.logout'],
            'teamRoutes' => [
                'dashboard' => 'tim.dashboard', 'inbox' => 'tim.bookings.index', 'bookings' => 'tim.bookings.all',
                'calendar' => 'tim.calendar', 'coordination' => 'tim.calendar', 'monitoring' => 'tim.projects.index',
                'assignments' => 'tim.projects.index', 'crew' => 'tim.crew.index', 'tasks' => 'tim.tasks.index',
                'brief' => 'tim.tasks.index', 'checklist' => 'tim.tasks.index', 'editing' => 'tim.tasks.index',
                'upload' => 'tim.tasks.index', 'reminder' => 'tim.tasks.index', 'archive' => 'tim.archive',
                'report' => 'tim.reports', 'booking-create' => 'tim.bookings.create',
            ],
            'operationRoutes' => ['booking-show' => 'tim.bookings.show', 'project-show' => 'tim.projects.show'],
            'workRoutes' => [
                'member-show' => 'tim.crew.show', 'task-show' => 'tim.tasks.show',
                'task-progress' => 'tim.tasks.progress', 'task-results' => 'tim.tasks.results',
            ],
        ];
    }

    public function booking(Booking $booking): array
    {
        $booking->loadMissing(['klien', 'paket', 'jadwal', 'proyek']);
        $date = $booking->tanggal_alternatif ?? $booking->tanggal_diminta;

        return [
            'id' => $booking->id, 'nama_pelanggan' => $booking->klien->nama,
            'nomor_whatsapp' => $booking->klien->nomor_whatsapp, 'jenis_acara' => $booking->jenis_acara,
            'tanggal_pengajuan' => $booking->tanggal_pengajuan->format('Y-m-d H:i'),
            'tanggal_diminta' => $booking->tanggal_diminta->toDateString(), 'tanggal_alternatif' => $booking->tanggal_alternatif?->toDateString(),
            'tanggal_tinjauan' => $date->toDateString(), 'paket' => $booking->paket->nama_paket,
            'tanggal_final' => $booking->jadwal?->tanggal_final->toDateString(),
            'waktu_mulai' => $booking->jadwal?->waktu_mulai,
            'waktu_selesai' => $booking->jadwal?->waktu_selesai,
            'status_booking' => $booking->status_booking->value, 'lokasi' => $booking->lokasi, 'catatan' => $booking->catatan,
            'kode_booking' => $booking->status_booking === StatusBooking::Disetujui ? $booking->kode_booking : null,
            'alasan_penolakan' => $booking->alasan_penolakan,
            'bentrok' => Jadwal::whereDate('tanggal_final', $date)->where('booking_id', '!=', $booking->id)->exists(),
            'detail_params' => ['booking' => $booking->id], 'proyek_id' => $booking->proyek?->id,
        ];
    }

    public function task(Penugasan $task): array
    {
        $task->loadMissing(['proyek.booking.jadwal', 'pengguna']);

        return array_merge($task->only(['id', 'pengguna_id', 'nama_tugas', 'deskripsi', 'status_pekerjaan', 'persentase_progres']), [
            'nama_proyek' => $task->proyek->nama_proyek, 'brief' => $task->proyek->brief,
            'tahap_publik' => $task->tahap_publik?->value,
            'tahap_label' => $task->tahap_publik?->label(),
            'deadline' => $task->deadline->format('Y-m-d H:i'), 'penanggung_jawab' => $task->pengguna->name,
            'lokasi' => $task->proyek->booking->lokasi, 'detail_params' => ['task' => $task->id],
        ]);
    }

    public function project(Proyek $project): array
    {
        $project->loadMissing(['booking.paket', 'booking.klien', 'booking.jadwal', 'penugasan.pengguna']);
        $tasks = $project->penugasan;

        return array_merge($project->only(['id', 'nama_proyek', 'brief', 'keluaran_video', 'catatan', 'status_proyek']), [
            'paket' => $project->booking->paket->nama_paket, 'jenis_acara' => $project->booking->jenis_acara,
            'lokasi' => $project->booking->lokasi, 'tanggal_acara' => $project->booking->jadwal?->tanggal_final->toDateString(),
            'kru' => $tasks->pluck('pengguna.name')->unique()->implode(', ') ?: null,
            'deadline' => $tasks->max('deadline')?->format('Y-m-d H:i'),
            'persentase_progres' => $tasks->isEmpty() ? null : (int) floor($tasks->avg('persentase_progres')),
            'ringkasan' => $project->booking->paket->nama_paket,
            'detail_params' => ['project' => $project->id],
        ]);
    }

    public function member(User $member): array
    {
        return array_merge($member->only(['id', 'name', 'email', 'role', 'aktif']), [
            'detail_params' => ['member' => $member->id],
            'proyek_ringkas' => $member->penugasan()->where('status_pekerjaan', '!=', 'selesai')->count().' tugas aktif',
        ]);
    }

    public function history($entries): array
    {
        return $entries->map(fn ($entry) => [
            'catatan' => $entry->catatan, 'waktu_pembaruan' => $entry->waktu_pembaruan->format('Y-m-d H:i'),
            'status_baru' => $entry->status_baru, 'editor' => $entry->penugasan->pengguna->name,
        ])->all();
    }
}
