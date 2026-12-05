<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeamOperationRequest;
use App\Models\User;
use App\Services\TeamViewData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CrewController extends Controller
{
    public function index(TeamViewData $presenter)
    {
        return view('tim.crew.index', ['members' => User::orderBy('name')->get()->map(fn ($u) => $presenter->member($u))->all()]);
    }

    public function create()
    {
        return view('tim.crew.create');
    }

    public function store(TeamOperationRequest $request)
    {
        $member = User::create($request->validated());

        return redirect()->route('tim.crew.show', $member)->with('status', 'Akun internal dibuat. Sampaikan kredensial melalui saluran pribadi.');
    }

    public function show(User $member, TeamViewData $presenter)
    {
        return view('tim.crew.show', [
            'member' => $presenter->member($member),
            'penugasanAnggota' => $member->penugasan->map(fn ($t) => $presenter->task($t))->all(),
            'memberContract' => ['route' => 'tim.crew.update', 'parameters' => ['member' => $member->id], 'name_field' => 'name'],
            'canManageMember' => auth()->user()->role === 'owner' || $member->role === 'editor',
        ]);
    }

    public function update(TeamOperationRequest $request, User $member)
    {
        $member = DB::transaction(function () use ($request, $member) {
            // Lock all account rows in stable order to serialize role/active changes.
            $users = User::orderBy('id')->lockForUpdate()->get();
            $actor = $users->firstWhere('id', $request->user()->id);
            $target = $users->firstWhere('id', $member->id);
            abort_unless($actor?->isManager() && $target, 403);
            abort_unless($actor->role === 'owner' || $target->role === 'editor', 403);
            $data = $request->validated();
            if ($actor->id === $target->id && (! $request->boolean('aktif') || $data['role'] !== $target->role)) {
                throw ValidationException::withMessages(['role' => 'Perubahan peran atau penonaktifan akun sendiri tidak diizinkan.']);
            }
            if ($target->role === 'owner' && $target->aktif && ($data['role'] !== 'owner' || ! $request->boolean('aktif')) && $users->where('role', 'owner')->where('aktif', true)->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Minimal satu Owner aktif harus dipertahankan.']);
            }
            $target->update($data);

            return $target;
        }, 3);

        return response()->view('tim.receipt', ['targetId' => $member->id, 'kind' => 'crew', 'name' => $member->name, 'role' => $member->role, 'active' => $member->aktif ? '1' : '0']);
    }
}
