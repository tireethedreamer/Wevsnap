<?php

namespace App\Http\Controllers\Team;

use App\Enums\StatusBooking;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\TeamOperationRequest;
use App\Models\Booking;
use App\Models\PaketLayanan;
use App\Services\BookingService;
use App\Services\TeamOperations;
use App\Services\TeamViewData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request, TeamViewData $presenter)
    {
        $query = Booking::with(['klien', 'paket', 'jadwal', 'proyek'])->oldest('tanggal_pengajuan');
        if ($request->routeIs('tim.bookings.index')) {
            $query->where('status_booking', 'menunggu_konfirmasi');
        }

        return view('tim.bookings.index', ['bookings' => $query->get()->map(fn ($b) => $presenter->booking($b))->all()]);
    }

    public function create()
    {
        return view('tim.bookings.create', ['pakets' => PaketLayanan::aktif()->get()]);
    }

    public function store(StoreBookingRequest $request, BookingService $service)
    {
        $booking = $service->ajukan($request->validated());

        return redirect()->route('tim.bookings.show', $booking)->with('status', 'Pengajuan disimpan. Booking tetap menunggu konfirmasi.');
    }

    public function show(Booking $booking, TeamViewData $presenter)
    {
        return view('tim.bookings.show', [
            'booking' => $presenter->booking($booking),
            'decisionContract' => ['accept_route' => 'tim.bookings.accept', 'reject_route' => 'tim.bookings.reject', 'parameters' => ['booking' => $booking->id]],
        ]);
    }

    public function accept(TeamOperationRequest $request, Booking $booking, TeamOperations $service)
    {
        $booking = $service->decide($booking, $request->validated(), true);

        return response()->view('tim.receipt', ['bookingId' => $booking->id, 'status' => $booking->status_booking->value, 'kodeBooking' => $booking->kode_booking]);
    }

    public function reject(TeamOperationRequest $request, Booking $booking, TeamOperations $service)
    {
        $booking = $service->decide($booking, $request->validated(), false);

        return response()->view('tim.receipt', ['bookingId' => $booking->id, 'status' => $booking->status_booking->value]);
    }

    public function alternative(TeamOperationRequest $request, Booking $booking)
    {
        DB::transaction(function () use ($request, $booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($booking->status_booking === StatusBooking::MenungguKonfirmasi, 409);
            $booking->update($request->validated());
        });

        return back()->with('status', 'Tanggal alternatif dicatat. Hubungi pelanggan manual melalui WhatsApp; booking belum disetujui.');
    }
}
