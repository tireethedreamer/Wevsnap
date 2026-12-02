<?php

namespace App\Services;

use App\Models\Booking;

class KodeBookingGenerator
{
    // Tanpa 0, O, 1, I, L agar tidak tertukar saat dibaca/diketik.
    private const ALFABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const PREFIX = 'WVS';

    public function buat(): string
    {
        do {
            $kode = $this->acak();
        } while (Booking::where('kode_booking', $kode)->exists());

        return $kode;
    }

    /**
     * Ubah input pelanggan (huruf kecil, spasi, tanpa strip, tanpa prefix) menjadi
     * format baku, atau null jika bentuknya mustahil. Dipakai cek progres (Batch 3).
     */
    public function normalisasi(string $input): ?string
    {
        $panjang = $this->panjang();
        $bersih = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $input));

        if (strlen($bersih) === $panjang + strlen(self::PREFIX) && str_starts_with($bersih, self::PREFIX)) {
            $bersih = substr($bersih, strlen(self::PREFIX));
        }

        if (strlen($bersih) !== $panjang || strspn($bersih, self::ALFABET) !== $panjang) {
            return null;
        }

        return $this->format($bersih);
    }

    private function acak(): string
    {
        $maks = strlen(self::ALFABET) - 1;
        $karakter = '';

        for ($i = 0; $i < $this->panjang(); $i++) {
            $karakter .= self::ALFABET[random_int(0, $maks)];
        }

        return $this->format($karakter);
    }

    private function format(string $karakter): string
    {
        return self::PREFIX.'-'.implode('-', str_split($karakter, 4));
    }

    private function panjang(): int
    {
        return (int) config('wevsnap.kode_booking_panjang', 8);
    }
}
