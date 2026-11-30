<?php

namespace App\Http\Controllers;

use App\Models\PaketLayanan;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $pakets = PaketLayanan::aktif()->orderBy('id')->get();

        return view('pelanggan.beranda', compact('pakets'));
    }
}