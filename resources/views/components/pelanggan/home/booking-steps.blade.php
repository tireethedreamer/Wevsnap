@php
    $steps = [
        ['title' => 'Pilih Paket', 'description' => 'Lihat rincian layanan'],
        ['title' => 'Isi Formulir', 'description' => 'Kirim data acara'],
        ['title' => 'Konfirmasi', 'description' => 'Admin cek tanggal'],
        ['title' => 'Pembayaran DP', 'description' => 'Amankan jadwal'],
        ['title' => 'Hari H', 'description' => 'Tim dokumentasi'],
    ];
@endphp
<section class="home-booking" aria-labelledby="judul-cara-booking" aria-describedby="catatan-cara-booking">
    <h2 id="judul-cara-booking" class="booking-heading">Cara Booking</h2>
    <p class="booking-intro">Dari pilih paket sampai hari acara.</p>
    <ol class="booking-steps">
        @foreach ($steps as $step)
            <li class="booking-step">
                <span class="booking-step-number" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                <div class="booking-step-copy">
                    <h3 class="booking-step-title">{{ $step['title'] }}</h3>
                    <p class="booking-step-description">{{ $step['description'] }}</p>
                </div>
            </li>
        @endforeach
    </ol>
    <p id="catatan-cara-booking" class="booking-note">Pengajuan booking menunggu konfirmasi Admin. Pembayaran DP dikonfirmasi secara manual bersama Admin.</p>
</section>
