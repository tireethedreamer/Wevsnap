<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // form publik, pelanggan tanpa akun
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nomor_whatsapp' => $this->normalisasiWhatsapp($this->input('nomor_whatsapp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'nomor_whatsapp' => ['required', 'string', 'regex:/^628\d{8,11}$/'],
            'jenis_acara' => ['required', 'string', 'max:255'],
            'paket_layanan_id' => [
                'required',
                'integer',
                Rule::exists('paket_layanan', 'id')->where('aktif', true),
            ],
            'tanggal_diminta' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.now('Asia/Jakarta')->toDateString(),
            ],
            'lokasi' => ['required', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'nomor_whatsapp.regex' => 'Gunakan nomor WhatsApp Indonesia yang valid (08… atau +628…).',
            'paket_layanan_id.required' => 'Pilih salah satu paket yang tersedia.',
            'paket_layanan_id.integer' => 'Pilih salah satu paket yang tersedia.',
            'paket_layanan_id.exists' => 'Pilih salah satu paket yang tersedia.',
            'tanggal_diminta.date_format' => 'Pilih tanggal acara yang valid.',
            'tanggal_diminta.after_or_equal' => 'Tanggal acara tidak boleh sebelum hari ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'Nama lengkap',
            'nomor_whatsapp' => 'Nomor WhatsApp',
            'jenis_acara' => 'Jenis acara',
            'lokasi' => 'Lokasi acara',
            'tanggal_diminta' => 'Tanggal acara',
            'catatan' => 'Catatan',
        ];
    }

    private function normalisasiWhatsapp(mixed $nilai): mixed
    {
        if (! is_string($nilai)) {
            return $nilai;
        }

        $nilai = trim($nilai);

        // Karakter selain angka, spasi, kurung, strip, dan "+" awal: biarkan, biar gagal validasi.
        if (! preg_match('/^\+?[0-9 ()-]+$/', $nilai)) {
            return $nilai;
        }

        $digit = preg_replace('/\D/', '', $nilai);

        return str_starts_with($digit, '08') ? '62'.substr($digit, 1) : $digit;
    }
}
