@extends('layouts.tim')
@php($teamActive = 'bookings')
@section('title', 'Data Pelanggan — Wevsnap')
@section('content')
<section class="work-page"><h1>Data Pelanggan</h1><p class="team-dashboard-intro">Kontak pelanggan hanya tersedia untuk Owner dan Admin.</p>
    <section class="team-panel">@forelse ($clients as $client)<article class="work-entry"><h2>{{ $client->nama }}</h2><p>{{ $client->nomor_whatsapp }} · {{ $client->bookings_count }} booking</p><a class="team-secondary" href="{{ route('tim.clients.edit', $client) }}">Perbarui kontak</a></article>@empty<p class="team-empty">Belum ada pelanggan.</p>@endforelse</section>
    {{ $clients->links() }}
</section>
@endsection
