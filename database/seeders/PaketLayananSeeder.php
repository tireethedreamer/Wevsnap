<?php

namespace Database\Seeders;

use App\Models\PaketLayanan;
use Illuminate\Database\Seeder;

class PaketLayananSeeder extends Seeder
{
    public function run(): void
    {
        // DATA DEMO (nonproduksi): harga/durasi/isi paket BELUM dari mitra.
        foreach (['Emerald Moment', 'Sapphire Moment', 'Diamond Moment'] as $nama) {
            PaketLayanan::updateOrCreate(
                ['nama_paket' => $nama],
                [
                    'deskripsi' => '[DEMO] Isi paket belum dikonfirmasi mitra.',
                    'harga' => 0,
                    'durasi_jam' => 0,
                    'aktif' => true,
                ]
            );
        }
    }
}