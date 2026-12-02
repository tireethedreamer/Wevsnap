<header class="customer-header" x-data="customerNavigation" x-on:resize.window="if (window.innerWidth >= 1024) closeMenu()">
    <div class="header-inner">
        <a href="{{ route('beranda') }}" class="wordmark" aria-label="Wevsnap — Beranda">
            <span class="wordmark-name">WEVSNAP</span>
            <span class="wordmark-caption">CONTENT CREATOR &nbsp;•&nbsp; ESTD 2025</span>
        </a>
        <div class="desktop-navigation">
            <x-pelanggan.navigation />
            <a href="{{ route('booking.create') }}" class="booking-button desktop-booking"
               @if (request()->routeIs('booking.*')) aria-current="page" @endif>Ajukan Booking</a>
        </div>
        <button type="button" class="menu-trigger" x-cloak x-ref="trigger"
                x-on:click="openMenu()" x-bind:aria-expanded="isOpen.toString()"
                aria-expanded="false" aria-controls="menu-pelanggan" aria-haspopup="dialog" aria-label="Buka menu pelanggan">
            <img src="{{ asset('images/wevsnap/menu.svg') }}" width="26" height="26" alt="">
        </button>
    </div>
    <x-pelanggan.mobile-menu />
    <noscript>
        <div class="px-5 pb-5 lg:hidden"><x-pelanggan.navigation variant="footer" /><a href="{{ route('booking.create') }}" class="booking-button mt-3">Ajukan Booking</a></div>
    </noscript>
</header>
