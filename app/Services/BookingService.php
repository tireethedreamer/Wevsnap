<?php

namespace App\Services;

use App\Enums\StatusBooking;
use App\Models\Booking;
use App\Models\Klien;
use App\Models\PaketLayanan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(private KodeBookingGenerator $generator) {}

    /**
     * Simpan klien + booking dalam satu transaksi. Status awal SELALU
     * menunggu_konfirmasi; tidak ada persetujuan otomatis.
     *
     * @param  array<string, mixed>  $data  hasil StoreBookingRequest::validated()
     */
    public function ajukan(array $data): Booking
    {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return DB::transaction(fn () => $this->simpan($data));
            } catch (UniqueConstraintViolationException $e) {
                // Tabrakan kode booking yang sangat langka: coba kode baru.
                if ($percobaan >= 3) {
                    throw $e;
                }
            }
        }
    }

    private function simpan(array $data): Booking
    {
        // Cek ulang di server: paket harus masih aktif.
        $paket = PaketLayanan::aktif()->findOrFail($data['paket_layanan_id']);

        // USULAN: klien dipakai ulang bila nama + nomor WA sama.
        $klien = Klien::firstOrCreate([
            'nomor_whatsapp' => $data['nomor_whatsapp'],
            'nama' => $data['nama'],
        ]);

        return Booking::create([
            'kode_booking' => $this->generator->buat(),
            'klien_id' => $klien->id,
            'paket_layanan_id' => $paket->id,
            'tanggal_pengajuan' => now(),
            'jenis_acara' => $data['jenis_acara'],
            'tanggal_diminta' => $data['tanggal_diminta'],
            'lokasi' => $data['lokasi'],
            'catatan' => $data['catatan'] ?? null,
            'status_booking' => StatusBooking::MenungguKonfirmasi,
        ]);
    }
}
