@extends('layouts.app')

@section('title', 'Kelola rental')

@section('content')
    <div class="form-wrap">
        <a class="text-link" href="{{ route('rentals.show', $rental) }}">← Kembali ke detail</a>
        <h1>Kelola {{ $rental->booking_code }}</h1>
        <form class="form-card" method="POST" action="{{ route('rentals.update', $rental) }}">
            @csrf
            @method('PUT')
            <p>{{ $rental->user->name }} · {{ $rental->vehicle->brand }} {{ $rental->vehicle->model }}</p>
            <label>Status rental
                <select name="status">
                    @foreach ($rental->status === 'pending' ? ['confirmed', 'cancelled'] : ['ongoing', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected($rental->status === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">Perbarui status</button>
        </form>
    </div>
@endsection
