<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PortofolioController extends Controller
{
    public function index(): View
    {
        return view('pelanggan.portofolio');
    }
}