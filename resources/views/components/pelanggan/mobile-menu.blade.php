<dialog id="menu-pelanggan" x-ref="menu" class="customer-menu" aria-labelledby="judul-menu-pelanggan"
        x-on:click.self="closeMenu()" x-on:cancel.prevent="closeMenu()" x-on:keydown.escape.stop.prevent="closeMenu()" x-on:close="menuClosed()">
    <div class="menu-panel">
        <div class="menu-heading">
            <div>
                <p class="text-[23px] leading-[33px] font-bold">WEVSNAP</p>
                <h2 id="judul-menu-pelanggan" class="mt-[10px] text-[10px] leading-[19px] font-bold text-mobile-muted">MENU PELANGGAN</h2>
            </div>
            <button type="button" autofocus class="menu-close" x-on:click="closeMenu()" aria-label="Tutup menu pelanggan"><span aria-hidden="true">×</span></button>
        </div>
        <x-pelanggan.navigation variant="mobile" />
        <a href="https://www.instagram.com/wevsnap/" target="_blank" rel="noopener noreferrer" class="menu-external">
            <span>Instagram<span class="sr-only"> (tab baru)</span></span><span aria-hidden="true">›</span>
        </a>
        {{-- Nomor pada desain belum menjadi persetujuan penerbitan tautan WhatsApp. --}}
        <span aria-disabled="true" class="menu-external opacity-60">WhatsApp <span class="sr-only">belum tersedia</span><span aria-hidden="true">›</span></span>
        <p class="mt-auto pt-12 text-[10px] leading-6 text-mobile-muted">WEVSNAP · CONTENT CREATOR</p>
    </div>
</dialog>
