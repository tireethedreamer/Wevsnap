<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\PaketLayanan;
use App\Services\BookingService;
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

    public function store(StoreBookingRequest $request, BookingService $bookingService): RedirectResponse
    {
        $booking = $bookingService->ajukan($request->validated());

        session()->put('kode_booking', $booking->kode_booking);

        return redirect()->route('booking.terkirim');
    }

    public function terkirim(Request $request): View|RedirectResponse
    {
        $kode = $request->session()->get('kode_booking');

        if (! $kode) {
            return redirect()->route('booking.create');
        }

        // fetch() pada form mengikuti redirect dan membuka halaman ini lebih dulu.
        // Untuk request AJAX, kode hanya "diintip" supaya navigasi sungguhan
        // sesudahnya masih bisa menampilkan kode. Pada request biasa, kode
        // ditampilkan sekali lalu dihapus dari session.
        if (! ($request->ajax() || $request->expectsJson())) {
            $request->session()->forget('kode_booking');
            $request->session()->now('kode_booking', $kode);
        }

        return view('pelanggan.booking.terkirim');
    }
}
