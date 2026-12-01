@php
    // All copy below is illustrative Figma content, never verified customer reviews.
    $examples = [
        ['Dinda · Wedding', 'Hasil videonya bikin senyum-senyum sendiri tiap nonton lagi. Makasih Wevsnap! 🤍'],
        ['Nadia · Engagement', 'Adminnya komunikatif dari awal. Pas acara juga seru dan nggak bikin canggung 💕'],
        ['Salsa · Birthday', 'Suka banget sama warna videonya, clean dan hangat. Semua momen kecilnya dapet ❤️'],
        ['Rani · Wedding', 'Timnya datang tepat waktu dan gercep banget. Hasil recap-nya manis sekali 🤍'],
        ['Fira · Prewedding', 'Aku suka cara timnya nangkep momen candid. Nggak kaku sama sekali 🫶'],
        ['Tiara · Engagement', 'Brief yang aku mau dipahami, hasilnya juga sesuai vibes acara. Love it! 💗'],
        ['Nisa · Prewedding', 'Komunikasi lancar, pas lihat hasilnya langsung pengen upload semuanya 🤍✨'],
        ['Zahra · Graduation', 'Video singkatnya ternyata bikin terharu. Terima kasih sudah abadikan harinya ❤️'],
        ['Maya · Event', 'Fast response dan enak diajak diskusi. File-nya juga rapi pas dikirim 🤍'],
        ['Aurel · Wedding', 'Seneng banget, momen keluarga kecil yang kemarin jadi kenangan cantik. Thank you! 💕'],
    ];
@endphp
<section class="home-testimonials" aria-labelledby="judul-testimoni">
    <p class="testimonials-eyebrow">CLIENT STORIES</p>
    <h2 id="judul-testimoni" class="testimonials-heading">What Our Client Says</h2>
    <p id="petunjuk-testimoni" class="home-section-intro">Ulasan ilustratif · bukan ulasan asli klien. Geser untuk melihat lainnya →<span class="sr-only"> Gunakan tombol panah saat area testimoni mendapat fokus.</span></p>
    <x-pelanggan.horizontal-scroll id="testimoni-ilustratif" labelledby="judul-testimoni" describedby="petunjuk-testimoni" class="testimonials-scroll">
        @foreach ($examples as [$name, $quote])
            <li class="testimonial-card">
                <figure>
                    <span class="testimonial-quote-mark" aria-hidden="true">“</span>
                    <p class="testimonial-label">Ilustrasi · bukan ulasan asli</p>
                    <blockquote>{{ $quote }}</blockquote>
                    <figcaption>{{ $name }} <span class="sr-only">(nama ilustratif)</span></figcaption>
                </figure>
            </li>
        @endforeach
    </x-pelanggan.horizontal-scroll>
</section>
