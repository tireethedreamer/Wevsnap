<?php

namespace App\Http\Controllers;

use App\Enums\StatusBooking;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamBookingController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureCanManageBookings($request);

        $bookings = Booking::query()
            ->with(['klien', 'paket'])
            ->where('status_booking', StatusBooking::MenungguKonfirmasi->value)
            ->orderBy('tanggal_pengajuan')
            ->orderBy('id')
            ->get()
            ->map(fn (Booking $booking): array => $this->bookingViewData($booking));

        return view('tim.bookings.index', $this->layoutData() + [
            'bookings' => $bookings,
        ]);
    }

    public function show(Request $request, int $booking): View
    {
        $this->ensureCanManageBookings($request);

        $booking = Booking::query()
            ->with(['klien', 'paket'])
            ->findOrFail($booking);

        return view('tim.bookings.show', $this->layoutData() + [
            'booking' => $this->bookingViewData($booking),
        ]);
    }

    private function ensureCanManageBookings(Request $request): void
    {
        $role = $request->user()?->getAttribute('role');

        abort_unless(in_array($role, ['owner', 'admin'], true), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingViewData(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'nama_pelanggan' => $booking->klien?->nama,
            'nomor_whatsapp' => $booking->klien?->nomor_whatsapp,
            'jenis_acara' => $booking->jenis_acara,
            'tanggal_pengajuan' => $booking->tanggal_pengajuan
                ?->timezone(config('app.timezone'))
                ->format('d/m/Y H:i'),
            'tanggal_diminta' => $booking->tanggal_diminta?->format('d/m/Y'),
            'paket' => $booking->paket?->nama_paket,
            'lokasi' => $booking->lokasi,
            'catatan' => $booking->catatan,
            'status_booking' => $booking->status_booking->value,
            'bentrok' => null,
            'detail_params' => ['booking' => $booking->id],
        ];
    }

    /**
     * @return array{
     *     authContract: array{logout_route: string},
     *     teamRoutes: array{dashboard: string, inbox: string},
     *     operationRoutes: array<string, string>
     * }
     */
    private function layoutData(): array
    {
        return [
            'authContract' => ['logout_route' => 'tim.logout'],
            'teamRoutes' => [
                'dashboard' => 'tim.dashboard',
                'inbox' => 'tim.bookings.index',
            ],
            'operationRoutes' => [
                'booking-show' => 'tim.bookings.show',
            ],
        ];
    }
}
