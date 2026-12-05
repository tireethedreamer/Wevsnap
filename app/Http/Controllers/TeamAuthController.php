<?php

namespace App\Http\Controllers;

use App\Enums\StatusBooking;
use App\Http\Requests\LoginTeamRequest;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('tim.dashboard');
        }

        return view('tim.login', [
            'authContract' => $this->authContract(),
        ]);
    }

    public function store(LoginTeamRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $credentials['aktif'] = true;

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('tim.dashboard');
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $role = $user instanceof User ? $user->role : null;

        abort_unless(in_array($role, ['owner', 'admin', 'editor'], true), 403);

        $stats = [];

        if (in_array($role, ['owner', 'admin'], true)) {
            $pendingBookings = Booking::query()
                ->where('status_booking', StatusBooking::MenungguKonfirmasi->value)
                ->count();
            $stats = $role === 'admin'
                ? ['permintaan_baru' => $pendingBookings]
                : ['booking_baru' => $pendingBookings];
        }

        return view('tim.dashboard.'.$role, [
            'authContract' => $this->authContract(),
            'teamRoutes' => [
                'dashboard' => 'tim.dashboard',
                'inbox' => 'tim.bookings.index',
            ],
            'stats' => $stats,
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tim.login');
    }

    /**
     * @return array{login_route: string, success_route: string, logout_route: string}
     */
    private function authContract(): array
    {
        return [
            'login_route' => 'tim.login.store',
            'success_route' => 'tim.dashboard',
            'logout_route' => 'tim.logout',
        ];
    }
}
