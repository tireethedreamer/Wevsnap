<?php

return [
    // Nomor WA mitra. Isi di .env setelah disetujui mitra, jangan hardcode di view.
    'whatsapp' => env('WEVSNAP_WHATSAPP', ''),

    'kode_booking_panjang' => 8,

    // Batas percobaan cek progres per menit (dipakai di batch 2)
    'cek_progres_max_percobaan' => 5,
];