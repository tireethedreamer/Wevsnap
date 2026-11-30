@extends('layouts.pelanggan')

@section('title', 'Beranda — Wevsnap')

@section('content')
    <div class="home-sections">
        <x-pelanggan.home.hero />
        <x-pelanggan.home.booking-steps />
    </div>
@endsection
