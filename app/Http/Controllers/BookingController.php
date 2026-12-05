<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\PaketLayanan;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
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

    public function store(StoreBookingRequest $request, BookingService $bookingService): JsonResponse|RedirectResponse
    {
        $bookingService->ajukan($request->validated());

        $request->session()->forget('kode_booking');
        if ($request->expectsJson()) {
            return response()->json(['pengajuan_tersimpan' => true], 201);
        }
        $request->session()->flash('booking_submitted', true);

        return redirect()->route('booking.terkirim');
    }

    public function terkirim(Request $request): View|RedirectResponse
    {
        if (! $request->session()->pull('booking_submitted')) {
            return redirect()->route('booking.create');
        }

        return view('pelanggan.booking.terkirim', ['pengajuanTerkirim' => true]);
    }
}
