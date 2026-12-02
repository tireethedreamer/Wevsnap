<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeamLoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function create()
    {
        return response()->view('tim.login', ['authContract' => [
            'identifier' => 'email', 'login_route' => 'tim.login.store', 'success_route' => 'tim.dashboard',
        ]])->header('Cache-Control', 'no-store, private');
    }

    public function store(TeamLoginRequest $request)
    {
        $request->authenticate();

        return redirect()->route('tim.dashboard');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
