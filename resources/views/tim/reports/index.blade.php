@extends('layouts.tim')
@php($teamActive = 'report')
@section('title', 'Laporan Operasional — Wevsnap')
@section('content')
<section class="work-page"><h1>Laporan Operasional</h1><p class="team-dashboard-intro">Ringkasan seluruh data booking dan proyek yang tersimpan.</p>
    <div class="work-two-columns">
        <section class="team-panel"><h2>Status Booking</h2>@foreach ((require resource_path('data/team-operations.php'))['booking_statuses'] as $key => $label)<p class="work-entry">{{ $label }}: <strong>{{ $bookingCounts[$key] ?? 0 }}</strong></p>@endforeach</section>
        <section class="team-panel"><h2>Status Proyek</h2>@foreach ((require resource_path('data/team-operations.php'))['project_statuses'] as $key => $label)<p class="work-entry">{{ $label }}: <strong>{{ $projectCounts[$key] ?? 0 }}</strong></p>@endforeach</section>
    </div>
    <p class="ops-muted">Pembayaran dikelola manual. Belum ada data pemasukan terverifikasi.</p>
</section>
@endsection
