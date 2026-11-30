<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class CekProgresController extends Controller
{
    public function form(): View
    {
        return view('pelanggan.cek-progres.form');
    }

    public function cek(Request $request)
    {
        // TODO Batch 3: CekProgresRequest + CekProgresService + rate limit
        abort(501, 'Belum diimplementasikan.');
    }
}