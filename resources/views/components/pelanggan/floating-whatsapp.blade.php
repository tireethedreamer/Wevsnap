@php($whatsappUrl = \App\Support\Whatsapp::adminUrl())
@if ($whatsappUrl)
    <a href="{{ $whatsappUrl }}" class="floating-whatsapp" aria-label="Chat Admin Wevsnap melalui WhatsApp (tab baru)" title="Chat Admin Wevsnap" target="_blank" rel="noopener noreferrer">
        <img src="{{ asset('images/wevsnap/whatsapp.svg') }}" width="28" height="28" alt=""><span class="floating-whatsapp-label">Chat Admin</span>
    </a>
@else
    <span class="floating-whatsapp floating-whatsapp-unavailable" aria-disabled="true" role="link" aria-label="WhatsApp Admin belum tersedia" title="Nomor WhatsApp Admin belum tersedia"><img src="{{ asset('images/wevsnap/whatsapp.svg') }}" width="28" height="28" alt=""></span>
@endif
