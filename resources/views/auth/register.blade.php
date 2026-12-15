@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
    <div class="auth-wrap">
        <p class="eyebrow">Mulai perjalanan Anda</p>
        <h1>Buat akun RentalGo</h1>
        <form class="form-card" method="POST" action="{{ route('register') }}">
            @csrf
            <label>Nama lengkap
                <input name="name" value="{{ old('name') }}" autocomplete="name" required>
            </label>
            <label>Email
                <input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            </label>
            <label>Kata sandi
                <input name="password" type="password" autocomplete="new-password" required>
            </label>
            <label>Konfirmasi kata sandi
                <input name="password_confirmation" type="password" autocomplete="new-password" required>
            </label>
            <button class="button button-wide" type="submit">Daftar sebagai pelanggan</button>
            <p class="muted">Sudah terdaftar? <a class="text-link" href="{{ route('login') }}">Masuk</a></p>
        </form>
    </div>
@endsection
