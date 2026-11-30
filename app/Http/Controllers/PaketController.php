<?php

namespace App\Http\Controllers;

use App\Models\PaketLayanan;
use Illuminate\View\View;

class PaketController extends Controller
{
    public function index(): View
    {
        $pakets = PaketLayanan::aktif()->orderBy('id')->get();

        return view('pelanggan.paket.index', compact('pakets'));
    }

    public function show(PaketLayanan $paket): View
    {
        abort_unless($paket->aktif, 404);

        return view('pelanggan.paket.show', compact('paket'));
    }
}