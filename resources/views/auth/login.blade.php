@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="auth-wrap">
        <p class="eyebrow">Selamat datang kembali</p>
        <h1>Masuk ke RentalGo</h1>
        <form class="form-card" method="POST" action="{{ route('login') }}">
            @csrf
            <label>Email
                <input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </label>
            <label>Kata sandi
                <input name="password" type="password" autocomplete="current-password" required>
            </label>
            <label class="checkbox-label"><input name="remember" type="checkbox" value="1"> Ingat saya</label>
            <button class="button button-wide" type="submit">Masuk</button>
            <p class="muted">Belum punya akun? <a class="text-link" href="{{ route('register') }}">Daftar sekarang</a></p>
        </form>
    </div>
@endsection
