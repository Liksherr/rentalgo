@extends('layouts.app')

@section('title', $vehicle->brand.' '.$vehicle->model)

@section('content')
    <div class="breadcrumb"><a href="{{ route('vehicles.index') }}">Kendaraan</a> / {{ $vehicle->brand }} {{ $vehicle->model }}</div>
    <section class="detail-grid">
        <div class="detail-photo">
            @if ($vehicle->photo_path)
                <img src="{{ asset('storage/'.$vehicle->photo_path) }}" alt="{{ $vehicle->brand }} {{ $vehicle->model }}">
            @else
                <span>{{ $vehicle->category->name }}</span>
            @endif
        </div>
        <div class="detail-panel">
            <span class="category-label">{{ $vehicle->category->name }}</span>
            <h1>{{ $vehicle->brand }} {{ $vehicle->model }}</h1>
            <p class="muted">{{ $vehicle->year }} · {{ $vehicle->seats ?? '—' }} kursi · {{ $vehicle->plate_number }}</p>
            <p>{{ $vehicle->description ?: 'Kendaraan terawat untuk menemani perjalanan Anda.' }}</p>
            <div class="price-large">Rp{{ number_format((float) $vehicle->daily_rate, 0, ',', '.') }} <small>/ hari</small></div>
            <p><span class="status status-{{ $vehicle->status }}">{{ ucfirst($vehicle->status) }}</span></p>
            @auth
                @if (auth()->user()->hasRole('customer'))
                    <a class="button" href="{{ route('rentals.create', ['vehicle_id' => $vehicle->id]) }}">Ajukan rental</a>
                @endif
            @else
                <a class="button" href="{{ route('login') }}">Masuk untuk menyewa</a>
            @endauth
            @if (auth()->user()?->hasRole('admin'))
                <a class="button button-secondary" href="{{ route('vehicles.edit', $vehicle) }}">Edit kendaraan</a>
                <form class="inline-form" method="POST" action="{{ route('vehicles.destroy', $vehicle) }}" onsubmit="return confirm('Hapus kendaraan ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="button button-danger" type="submit">Hapus</button>
                </form>
            @endif
            @if (auth()->user()?->hasRole('admin', 'staff'))
                <form class="payment-form" method="POST" action="{{ route('vehicles.status', $vehicle) }}">
                    @csrf
                    @method('PATCH')
                    <label>Status operasional
                        <select name="status">
                            @foreach (['available' => 'Tersedia', 'maintenance' => 'Perawatan'] as $value => $label)
                                <option value="{{ $value }}" @selected($vehicle->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="button button-secondary" type="submit">Perbarui status unit</button>
                </form>
            @endif
        </div>
    </section>
@endsection
