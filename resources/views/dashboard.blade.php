@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-heading">
        <div>
            <p class="eyebrow">Dashboard {{ ucfirst(auth()->user()->role) }}</p>
            <h1>Halo, {{ auth()->user()->name }}</h1>
            <p class="muted">Ringkasan aktivitas RentalGo Anda.</p>
        </div>
        @if (auth()->user()->hasRole('customer'))
            <a class="button" href="{{ route('vehicles.index') }}">Cari kendaraan</a>
        @endif
    </section>
    <div class="stats-grid">
        <div class="stat-card"><span>Total kendaraan</span><strong>{{ $vehicleCount }}</strong></div>
        <div class="stat-card"><span>Menunggu konfirmasi</span><strong>{{ $pendingRentals }}</strong></div>
        <div class="stat-card"><span>Rental aktif</span><strong>{{ $activeRentals }}</strong></div>
    </div>
    <div class="section-heading">
        <h2>Rental terbaru</h2>
        <a class="text-link" href="{{ route('rentals.index') }}">Lihat semua →</a>
    </div>
    @include('rentals.table', ['rentals' => $rentals])
@endsection
