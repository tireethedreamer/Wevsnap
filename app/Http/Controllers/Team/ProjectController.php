<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeamOperationRequest;
use App\Models\Booking;
use App\Models\HasilPekerjaan;
use App\Models\ProgresPekerjaan;
use App\Models\Proyek;
use App\Models\User;
use App\Services\TeamOperations;
use App\Services\TeamViewData;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request, TeamViewData $presenter)
    {
        $query = Proyek::query();
        if ($request->routeIs('tim.archive')) {
            $query->where('status_proyek', 'selesai');
        }

        return view('tim.projects.index', ['proyek' => $query->latest()->get()->map(fn ($p) => $presenter->project($p))->all()]);
    }

    public function create(Request $request)
    {
        return view('tim.projects.form', [
            'record' => null, 'selectedBooking' => $request->integer('booking'),
            'bookings' => Booking::where('status_booking', 'disetujui')->whereHas('jadwal')->doesntHave('proyek')->with('klien')->get(),
        ]);
    }

    public function store(TeamOperationRequest $request, TeamOperations $service)
    {
        $project = $service->saveProject(null, $request->validated());

        return redirect()->route('tim.projects.show', $project)->with('status', 'Proyek dibuat.');
    }

    public function edit(Proyek $project)
    {
        return view('tim.projects.form', ['record' => $project, 'bookings' => collect()]);
    }

    public function update(TeamOperationRequest $request, Proyek $project, TeamOperations $service)
    {
        $service->saveProject($project, $request->validated());

        return redirect()->route('tim.projects.show', $project)->with('status', 'Proyek diperbarui.');
    }

    public function show(Proyek $project, TeamViewData $presenter)
    {
        $project->load(['penugasan.pengguna', 'penugasan.hasil']);
        $history = ProgresPekerjaan::whereHas('penugasan', fn ($q) => $q->where('proyek_id', $project->id))->with('penugasan.pengguna')->latest('waktu_pembaruan')->get();

        return view('tim.projects.show', [
            'project' => $presenter->project($project), 'projectModel' => $project,
            'riwayatProgres' => $presenter->history($history),
            'assignments' => $project->penugasan, 'editors' => User::where('aktif', true)->where('role', 'editor')->get(),
            'hasilPekerjaan' => $project->penugasan->flatMap->hasil,
        ]);
    }

    public function assign(TeamOperationRequest $request, Proyek $project, TeamOperations $service)
    {
        $service->assign($project, $request->validated());

        return back()->with('status', 'Penugasan dan checklist disimpan.');
    }

    public function deliver(TeamOperationRequest $request, HasilPekerjaan $result)
    {
        $result->update(['status_pengiriman' => 'terkirim']);

        return back()->with('status', 'Pengiriman hasil dicatat. Komunikasi kepada pelanggan tetap manual.');
    }
}
