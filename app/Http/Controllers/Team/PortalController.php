<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Jadwal;
use App\Models\Penugasan;
use App\Models\Proyek;
use App\Services\TeamViewData;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function dashboard(Request $request, TeamViewData $presenter)
    {
        $role = $request->user()->role;
        $tasks = $role === 'editor' ? Penugasan::where('pengguna_id', $request->user()->id)->with(['proyek.booking.jadwal', 'pengguna'])->orderBy('deadline')->get() : collect();
        $projects = $role === 'editor' ? Proyek::whereHas('penugasan', fn ($q) => $q->where('pengguna_id', $request->user()->id))->get() : Proyek::latest()->get();
        $stats = $role === 'editor' ? [
            'tugas_aktif' => $tasks->where('status_pekerjaan', '!=', 'selesai')->count(),
            'perlu_upload' => $tasks->filter(fn ($task) => ! $task->hasil()->exists())->count(),
        ] : [
            'proyek_aktif' => Proyek::where('status_proyek', '!=', 'selesai')->count(),
            'booking_baru' => Booking::where('status_booking', 'menunggu_konfirmasi')->count(),
            'perlu_keputusan' => Booking::where('status_booking', 'menunggu_konfirmasi')->count(),
            'proyek_selesai' => Proyek::where('status_proyek', 'selesai')->count(),
            'permintaan_baru' => Booking::where('status_booking', 'menunggu_konfirmasi')->count(),
            'booking_aktif' => Booking::where('status_booking', 'disetujui')->count(),
        ];
        // Editor aggregates are computed only from their own assignments.
        $projectData = $role === 'editor' ? $tasks->map(fn ($task) => $presenter->task($task) + ['status_proyek' => $task->proyek->status_proyek])->all() : $projects->map(fn ($p) => $presenter->project($p))->all();
        $focus = $role === 'editor' ? $tasks->where('status_pekerjaan', '!=', 'selesai')->take(5)->map(fn ($task) => ['judul' => $task->nama_tugas, 'keterangan' => $task->proyek->nama_proyek, 'tanggal' => $task->deadline->format('Y-m-d H:i')])->all() : Booking::where('status_booking', 'menunggu_konfirmasi')->with('klien')->oldest('tanggal_pengajuan')->limit(5)->get()->map(fn ($b) => ['judul' => $b->klien->nama, 'keterangan' => 'Menunggu keputusan booking', 'tanggal' => $b->tanggal_diminta->toDateString()])->all();

        return view('tim.dashboard.'.$role, [
            'stats' => $stats, 'proyek' => $projectData, 'tugas' => $tasks->map(fn ($t) => $presenter->task($t))->all(),
            'fokus' => $focus, 'jadwal' => $role === 'editor' ? [] : $this->events(),
        ]);
    }

    public function calendar()
    {
        return view('tim.calendar.index', ['jadwal' => $this->events()]);
    }

    private function events(): array
    {
        return Jadwal::with('booking.proyek')->orderBy('tanggal_final')->get()->map(fn ($j) => [
            'tanggal_final' => $j->tanggal_final->toDateString(),
            'judul' => $j->booking->proyek?->nama_proyek ?? $j->booking->jenis_acara,
            'status_proyek' => $j->booking->proyek?->status_proyek,
            'tahap' => $j->booking->proyek?->status_proyek,
            'bentrok' => false, 'keterangan' => $j->waktu_mulai.'–'.$j->waktu_selesai.' · '.$j->lokasi,
            'riwayat' => [],
        ])->all();
    }

    public function report()
    {
        return view('tim.reports.index', [
            'bookingCounts' => Booking::selectRaw('status_booking, COUNT(*) AS total')->groupBy('status_booking')->pluck('total', 'status_booking'),
            'projectCounts' => Proyek::selectRaw('status_proyek, COUNT(*) AS total')->groupBy('status_proyek')->pluck('total', 'status_proyek'),
        ]);
    }
}
