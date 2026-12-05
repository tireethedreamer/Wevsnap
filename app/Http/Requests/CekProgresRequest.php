<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CekProgresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_booking' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_booking.required' => 'Kode booking wajib diisi.',
            'kode_booking.string' => 'Kode booking tidak valid.',
            'kode_booking.max' => 'Kode booking tidak valid.',
        ];
    }
}
