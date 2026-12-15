@extends('layouts.app')

@section('title', 'Rental saya')

@section('content')
    <div class="section-heading">
        <div><p class="eyebrow">Transaksi</p><h1>Daftar rental</h1></div>
        @if (auth()->user()->hasRole('customer'))
            <a class="button" href="{{ route('vehicles.index') }}">Buat rental</a>
        @endif
    </div>
    <form class="filter-bar filter-compact" method="GET">
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach (['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="button button-secondary" type="submit">Filter</button>
    </form>
    @include('rentals.table', ['rentals' => $rentals])
    <div class="pagination">{{ $rentals->links() }}</div>
@endsection
