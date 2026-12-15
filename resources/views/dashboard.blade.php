@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-heading">
        <div>
            <p class="eyebrow">Dashboard {{ ucfirst(auth()->user()->role) }}</p>
            <h1>Halo, {{ auth()->user()->name }}</h1>
            <p class="muted">Selamat datang di RentalGo.</p>
        </div>
        <a class="button" href="{{ route('vehicles.index') }}">Lanjut ke katalog</a>
    </section>
@endsection
