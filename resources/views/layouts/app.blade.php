<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RentalGo') · RentalGo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="site-header">
        <nav class="container nav">
            <a class="brand" href="{{ route('vehicles.index') }}">Rental<span>Go</span></a>
            <div class="nav-links">
                <a href="{{ route('vehicles.index') }}">Kendaraan</a>
                @auth
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <a href="{{ route('rentals.index') }}">Rental</a>
                    @if (auth()->user()->hasRole('admin'))
                        <a href="{{ route('vehicles.create') }}">Tambah kendaraan</a>
                        <a href="{{ route('categories.index') }}">Kategori</a>
                    @endif
                    <span class="role-pill">{{ ucfirst(auth()->user()->role) }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="link-button" type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                    <a class="button button-small" href="{{ route('register') }}">Daftar</a>
                @endauth
            </div>
        </nav>
    </header>
    <main class="container main">
        @include('partials.alerts')
        @yield('content')
    </main>
    <footer class="footer">
        <div class="container">RentalGo · Rental kendaraan yang mudah dan aman.</div>
    </footer>
</body>
</html>
