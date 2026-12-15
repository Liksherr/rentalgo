@extends('layouts.app')

@section('title', 'Katalog kendaraan')

@section('content')
    <section class="hero">
        <div>
            <p class="eyebrow">Jelajahi dengan nyaman</p>
            <h1>Temukan kendaraan<br>untuk perjalanan Anda.</h1>
            <p class="muted">Pilih mobil atau motor, tentukan jadwal, dan pesan dengan mudah.</p>
        </div>
        <div class="hero-mark">RG</div>
    </section>

    <form class="filter-bar" method="GET" action="{{ route('vehicles.index') }}">
        <label class="sr-only" for="q">Cari kendaraan</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Cari merek, model, atau plat nomor">
        <select name="category" aria-label="Kategori kendaraan">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="button" type="submit">Cari kendaraan</button>
    </form>

    <div class="section-heading">
        <div>
            <p class="eyebrow">Katalog RentalGo</p>
            <h2>Kendaraan pilihan</h2>
        </div>
        <span class="muted">{{ $vehicles->total() }} unit</span>
    </div>

    <div class="vehicle-grid">
        @forelse ($vehicles as $vehicle)
            <article class="vehicle-card">
                <a class="vehicle-image" href="{{ route('vehicles.show', $vehicle) }}">
                    @if ($vehicle->photo_path)
                        <img src="{{ asset('storage/'.$vehicle->photo_path) }}" alt="{{ $vehicle->brand }} {{ $vehicle->model }}">
                    @else
                        <span>{{ $vehicle->category->name }}</span>
                    @endif
                </a>
                <div class="vehicle-details">
                    <div class="card-topline">
                        <span class="category-label">{{ $vehicle->category->name }}</span>
                        <span class="status status-{{ $vehicle->status }}">{{ ucfirst($vehicle->status) }}</span>
                    </div>
                    <h3><a href="{{ route('vehicles.show', $vehicle) }}">{{ $vehicle->brand }} {{ $vehicle->model }}</a></h3>
                    <p class="muted">{{ $vehicle->year ?? 'Tahun tidak dicantumkan' }} · {{ $vehicle->seats ?? '—' }} kursi</p>
                    <div class="card-bottom">
                        <strong>Rp{{ number_format((float) $vehicle->daily_rate, 0, ',', '.') }} <small>/ hari</small></strong>
                        <a class="text-link" href="{{ route('vehicles.show', $vehicle) }}">Lihat detail →</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="empty-state">Belum ada kendaraan yang cocok dengan pencarian Anda.</div>
        @endforelse
    </div>

    <div class="pagination">{{ $vehicles->links() }}</div>
@endsection
