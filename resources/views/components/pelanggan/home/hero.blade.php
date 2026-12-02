<section class="home-hero" aria-labelledby="judul-beranda" aria-describedby="hero-placeholder">
    <div class="hero-content">
        <p class="hero-eyebrow"><span class="lg:hidden">WEDDING &amp; ALL CONTENT</span><span class="hidden lg:inline">WEVSNAP &nbsp;/&nbsp; WEDDING &amp; ALL CONTENT CREATOR</span></p>
        <h1 id="judul-beranda" class="hero-title">Setiap momen,<span class="lg:block"> layak dikenang.</span></h1>
        <p class="hero-services"><span>Wedding<span class="lg:hidden"> · </span><span class="hidden lg:inline"> &nbsp;•&nbsp; </span>Prewedding</span><span class="block lg:inline"><span class="hidden lg:inline"> &nbsp;•&nbsp; </span>Engagement<span class="lg:hidden"> · </span><span class="hidden lg:inline"> &nbsp;•&nbsp; </span>Event</span></p>
        <p class="hero-description">Visual yang bercerita, dibuat dengan sepenuh hati.</p>
        <div class="hero-actions">
            <a href="{{ route('paket.index') }}" class="hero-package-link"><span class="lg:hidden">Lihat Paket</span><span class="hidden lg:inline">Lihat Pilihan Paket</span><span aria-hidden="true">→</span></a>
            <a href="{{ route('portofolio.index') }}" class="hero-portfolio-link">Jelajahi hasil karya <span aria-hidden="true">↘</span></a>
        </div>
        <p id="hero-placeholder" class="hero-placeholder">Placeholder foto — aset resmi belum tersedia.</p>
    </div>
    <div class="hero-pattern" aria-hidden="true">
        <div class="hero-rosettes">
            @for ($motif = 0; $motif < 56; $motif++)
                <img src="{{ asset('images/wevsnap/hero-rosette.svg') }}" alt="">
            @endfor
        </div>
        <div class="hero-pattern-caption">
            <p class="text-[clamp(40px,4.65vw,67px)] leading-tight font-bold text-hero-wordmark">WEVSNAP</p>
            <p class="mt-3 text-[clamp(11px,1.12vw,16px)] leading-6 font-bold text-hero-pattern-caption">ESTD &nbsp;•&nbsp; CONTENT CREATOR &nbsp;•&nbsp; 2025</p>
        </div>
    </div>
</section>
