<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeamOperationRequest;
use App\Models\ChecklistPekerjaan;
use App\Models\Penugasan;
use App\Models\Proyek;
use App\Services\TeamOperations;
use App\Services\TeamViewData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    private function authorized(Penugasan $task): void
    {
        abort_unless($task->pengguna_id === auth()->id(), 404);
    }

    public function index(Request $request, TeamViewData $presenter)
    {
        return view('tim.tasks.index', ['tugas' => Penugasan::where('pengguna_id', $request->user()->id)->orderBy('deadline')->get()->map(fn ($t) => $presenter->task($t))->all()]);
    }

    public function show(Request $request, Penugasan $task, TeamViewData $presenter)
    {
        $this->authorized($task);
        $kind = match ($request->route()->getName()) {
            'tim.tasks.progress' => 'progress', 'tim.tasks.results' => 'results', default => 'show',
        };

        return view('tim.tasks.'.$kind, [
            'task' => $presenter->task($task), 'checklist' => $task->checklist->toArray(),
            'riwayatProgres' => $presenter->history($task->progres()->with('penugasan.pengguna')->latest('waktu_pembaruan')->get()),
            'hasilPekerjaan' => $task->hasil()->latest('waktu_pencatatan')->get()->map(fn ($h) => $h->toArray() + ['waktu_pencatatan' => $h->waktu_pencatatan->format('Y-m-d H:i')])->all(),
            'progressContract' => ['route' => 'tim.tasks.update', 'parameters' => ['task' => $task->id], 'percentage_field' => 'persentase_progres'],
            'handoffContract' => ['route' => 'tim.results.store', 'parameters' => ['task' => $task->id]],
        ]);
    }

    public function update(TeamOperationRequest $request, Penugasan $task, TeamOperations $service)
    {
        $this->authorized($task);
        $task = $service->progress($task, $request->validated());

        return response()->view('tim.receipt', ['targetId' => $task->id, 'kind' => 'progress', 'status' => $task->status_pekerjaan, 'percentage' => $task->persentase_progres]);
    }

    public function checklist(TeamOperationRequest $request, Penugasan $task, ChecklistPekerjaan $checklist)
    {
        $this->authorized($task);
        abort_unless($checklist->penugasan_id === $task->id, 404);
        DB::transaction(function () use ($task, $request, $checklist) {
            $project = Proyek::whereKey($task->proyek_id)->lockForUpdate()->firstOrFail();
            $task = Penugasan::whereKey($task->id)->lockForUpdate()->firstOrFail();
            abort_unless($task->pengguna_id === auth()->id(), 404);
            abort_if($project->status_proyek === 'selesai' || $task->status_pekerjaan === 'selesai', 409, 'Pekerjaan sudah selesai.');
            $checklist->update(['selesai' => $request->boolean('selesai')]);
        });

        return back()->with('status', 'Checklist diperbarui.');
    }

    public function result(TeamOperationRequest $request, Penugasan $task)
    {
        $this->authorized($task);
        DB::transaction(function () use ($request, $task) {
            $task = Penugasan::whereKey($task->id)->lockForUpdate()->firstOrFail();
            abort_unless($task->pengguna_id === auth()->id(), 404);
            $task->hasil()->firstOrCreate(['tautan_hasil' => $request->validated('tautan_hasil')], [
                'status_pengiriman' => 'siap_dikirim', 'waktu_pencatatan' => now(),
            ]);
        });

        return response()->view('tim.receipt', ['targetId' => $task->id, 'kind' => 'handoff', 'link' => $request->validated('tautan_hasil')]);
    }
}
