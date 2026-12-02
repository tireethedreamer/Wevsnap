<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Klien;

class ClientController extends Controller
{
    public function index()
    {
        return view('tim.clients.index', ['clients' => Klien::withCount('bookings')->orderBy('nama')->paginate(20)]);
    }

    public function edit(Klien $client)
    {
        return view('tim.clients.edit', compact('client'));
    }

    public function update(UpdateClientRequest $request, Klien $client)
    {
        $client->update($request->validated());

        return redirect()->route('tim.clients.index')->with('status', 'Data pelanggan diperbarui.');
    }
}
