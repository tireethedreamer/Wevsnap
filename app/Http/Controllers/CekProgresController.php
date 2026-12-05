<?php

namespace App\Http\Controllers;

use App\Http\Requests\CekProgresRequest;
use App\Services\CekProgresService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CekProgresController extends Controller
{
    public function form(): View
    {
        return view('pelanggan.cek-progres.form');
    }

    public function cek(CekProgresRequest $request, CekProgresService $service): Response
    {
        $result = $service->cari($request->validated('kode_booking'));
        $data = ['pencarianDilakukan' => true];

        if ($result !== null) {
            $data += [
                'booking' => $result['booking'],
                'tahapan' => $result['tahapan'],
            ];
        }

        return response()
            ->view('pelanggan.cek-progres.form', $data, $result === null ? 404 : 200)
            ->header('Cache-Control', 'no-store, private');
    }
}
