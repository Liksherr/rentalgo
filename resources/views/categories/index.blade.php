@extends('layouts.app')

@section('title', 'Kategori kendaraan')

@section('content')
    <div class="section-heading"><div><p class="eyebrow">Master data</p><h1>Kategori kendaraan</h1></div></div>
    <form class="form-card category-create" method="POST" action="{{ route('categories.store') }}">
        @csrf
        <h2>Tambah kategori</h2>
        <label>Nama kategori<input name="name" maxlength="100" required></label>
        <label>Deskripsi<textarea name="description" rows="2"></textarea></label>
        <button class="button" type="submit">Tambah kategori</button>
    </form>
    <div class="category-list">
        @foreach ($categories as $category)
            <form class="form-card category-row" method="POST" action="{{ route('categories.update', $category) }}">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <label>Nama<input name="name" value="{{ $category->name }}" required></label>
                    <label>Deskripsi<input name="description" value="{{ $category->description }}"></label>
                </div>
                <div class="card-bottom"><span class="muted">{{ $category->vehicles_count }} kendaraan</span><div class="button-row">
                    <button class="button button-secondary" type="submit">Simpan</button>
                    @if ($category->vehicles_count === 0)
                        <button class="button button-danger" type="submit" form="delete-category-{{ $category->id }}">Hapus</button>
                    @endif
                </div></div>
            </form>
            @if ($category->vehicles_count === 0)
                <form id="delete-category-{{ $category->id }}" method="POST" action="{{ route('categories.destroy', $category) }}" hidden>
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        @endforeach
    </div>
@endsection
