@extends('layouts.pelanggan')

@section('title', 'Beranda — Wevsnap')

@section('content')
    <div class="home-sections">
        <x-pelanggan.home.hero />
        <x-pelanggan.home.booking-steps />
        <x-pelanggan.home.gallery />
        <x-pelanggan.home.packages :pakets="$pakets" />
        <x-pelanggan.home.booking-cta />
        <x-pelanggan.home.testimonials />
    </div>
@endsection
