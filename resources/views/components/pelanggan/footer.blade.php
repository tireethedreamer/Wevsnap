<footer class="customer-footer">
    <div class="footer-grid">
        <div>
            <img class="footer-logo" src="{{ asset('images/wevsnap/logo-footer.svg') }}" width="100" height="76.6355" alt="Wevsnap">
            <p class="footer-wordmark">WEVSNAP</p>
            <p class="footer-tagline">Wedding &amp; All Content Creator</p>
            <p class="footer-description">Dokumentasi momen berarti.</p>
            <p class="footer-estd">ESTD CONTENT CREATOR 2025</p>
        </div>
        <section aria-labelledby="footer-layanan">
            <h2 id="footer-layanan" class="footer-heading">LAYANAN KAMI</h2>
            <ul class="footer-services">
                <li>Real-Time Instagram Story</li>
                <li>Video Recap Acara</li>
                <li>Konten Reels &amp; TikTok</li>
                <li>Editing &amp; Pengiriman Digital</li>
            </ul>
        </section>
        <section class="footer-navigation" aria-labelledby="footer-navigasi">
            <h2 id="footer-navigasi" class="footer-heading">NAVIGASI</h2>
            <x-pelanggan.navigation variant="footer" />
            <a href="https://www.instagram.com/wevsnap/" target="_blank" rel="noopener noreferrer" class="footer-social">Instagram &nbsp;@wevsnap &nbsp;↗<span class="sr-only"> (tab baru)</span></a>
            <span class="footer-team" aria-disabled="true">Portal Tim &nbsp;↗<span class="sr-only"> belum tersedia</span></span>
        </section>
        <section aria-labelledby="footer-kontak">
            <h2 id="footer-kontak" class="footer-heading">KONTAK</h2>
            <p class="footer-contact">0859 2831 3026</p>
            <address class="footer-address">
                <p>Jl. Nagrog, Desa Dawagung</p>
                <p>Kabupaten Tasikmalaya, Jawa Barat</p>
            </address>
        </section>
    </div>
    <div class="footer-bottom">
        <p class="footer-copyright">© {{ date('Y') }} Wevsnap</p>
        <p class="footer-desktop-signoff">WEVSNAP &nbsp;•&nbsp; Dokumentasi momen berarti</p>
        <span class="footer-desktop-team" aria-disabled="true">Portal Tim &nbsp;→<span class="sr-only"> belum tersedia</span></span>
    </div>
</footer>
