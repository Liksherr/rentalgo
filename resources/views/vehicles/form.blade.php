@extends('layouts.app')

@section('title', $vehicle->exists ? 'Edit kendaraan' : 'Tambah kendaraan')

@section('content')
    <div class="form-wrap">
        <a class="text-link" href="{{ route('vehicles.index') }}">← Kembali ke katalog</a>
        <h1>{{ $vehicle->exists ? 'Edit kendaraan' : 'Tambah kendaraan' }}</h1>
        <form class="form-card" method="POST" enctype="multipart/form-data" action="{{ $vehicle->exists ? route('vehicles.update', $vehicle) : route('vehicles.store') }}">
            @csrf
            @if ($vehicle->exists)
                @method('PUT')
            @endif
            <div class="form-grid">
                <label>Kategori
                    <select name="vehicle_category_id" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('vehicle_category_id', $vehicle->vehicle_category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Nomor plat
                    <input name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" required maxlength="20">
                </label>
                <label>Merek
                    <input name="brand" value="{{ old('brand', $vehicle->brand) }}" required>
                </label>
                <label>Model
                    <input name="model" value="{{ old('model', $vehicle->model) }}" required>
                </label>
                <label>Tahun
                    <input name="year" type="number" value="{{ old('year', $vehicle->year) }}" min="1950" max="{{ now()->year + 1 }}">
                </label>
                <label>Kapasitas kursi
                    <input name="seats" type="number" value="{{ old('seats', $vehicle->seats) }}" min="1">
                </label>
                <label>Tarif harian (Rp)
                    <input name="daily_rate" type="number" value="{{ old('daily_rate', $vehicle->daily_rate) }}" min="0" step="1000" required>
                </label>
                <label>Status
                    <select name="status" required>
                        @foreach (['available' => 'Tersedia', 'reserved' => 'Dipesan', 'rented' => 'Disewa', 'maintenance' => 'Perawatan'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $vehicle->status ?: 'available') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="vehicle-photo-field">
                <label for="vehicle-photo">Foto kendaraan (opsional, maksimal 5 MB)</label>
                <input id="vehicle-photo" name="photo" type="file" accept="image/*" data-vehicle-photo-input>
                <p class="muted">Pilih foto mobil atau motor. Pratinjau akan muncul sebelum disimpan.</p>
                <div class="vehicle-photo-preview">
                    @if ($vehicle->photo_path)
                        <img src="{{ asset('storage/'.$vehicle->photo_path) }}" alt="Foto {{ $vehicle->brand }} {{ $vehicle->model }}" data-vehicle-photo-preview>
                    @else
                        <img src="" alt="Pratinjau foto kendaraan" data-vehicle-photo-preview hidden>
                        <span class="muted" data-vehicle-photo-placeholder>Belum ada foto dipilih.</span>
                    @endif
                </div>
            </div>
            <label>Deskripsi
                <textarea name="description" rows="4">{{ old('description', $vehicle->description) }}</textarea>
            </label>
            <button class="button" type="submit">{{ $vehicle->exists ? 'Simpan perubahan' : 'Tambah kendaraan' }}</button>
        </form>
    </div>
@endsection
