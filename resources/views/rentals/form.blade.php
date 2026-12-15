@extends('layouts.app')

@section('title', 'Ajukan rental')

@section('content')
    <div class="form-wrap">
        <a class="text-link" href="{{ route('vehicles.index') }}">← Kembali ke katalog</a>
        <p class="eyebrow">Permohonan penyewaan</p>
        <h1>Ajukan rental kendaraan</h1>
        <form class="form-card" method="POST" enctype="multipart/form-data" action="{{ route('rentals.store') }}">
            @csrf
            <label>Kendaraan
                <select name="vehicle_id" required>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected(old('vehicle_id', request('vehicle_id')) == $vehicle->id)>
                            {{ $vehicle->brand }} {{ $vehicle->model }} · {{ $vehicle->plate_number }} · Rp{{ number_format((float) $vehicle->daily_rate, 0, ',', '.') }}/hari
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="form-grid">
                <label>Tanggal mulai
                    <input name="starts_on" type="date" min="{{ now()->toDateString() }}" value="{{ old('starts_on') }}" required>
                </label>
                <label>Tanggal selesai
                    <input name="ends_on" type="date" min="{{ now()->toDateString() }}" value="{{ old('ends_on') }}" required>
                </label>
            </div>
            <label>Foto/scan KTP
                <input name="identity_document" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
            </label>
            <label>Foto/scan SIM
                <input name="license_document" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
            </label>
            <p class="muted">Dokumen disimpan privat dan hanya dapat diakses pemilik booking serta petugas berwenang.</p>
            <button class="button" type="submit">Kirim permohonan</button>
        </form>
    </div>
@endsection
