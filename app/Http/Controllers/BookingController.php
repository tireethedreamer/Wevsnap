<?php

namespace App\Http\Controllers;

use App\Models\PaketLayanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(Request $request): View
    {
        $pakets = PaketLayanan::aktif()->orderBy('id')->get();
        $paketTerpilih = $pakets->firstWhere('id', $request->integer('paket'));

        return view('pelanggan.booking.create', compact('pakets', 'paketTerpilih'));
    }

    public function store(Request $request)
    {
        // TODO Batch 2: StoreBookingRequest + BookingService
        abort(501, 'Belum diimplementasikan.');
    }

    public function terkirim(): View|RedirectResponse
    {
        if (! session('kode_booking')) {
            return redirect()->route('booking.create');
        }

        return view('pelanggan.booking.terkirim');
    }
}