<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SuraTrend') — Informasi Kondisi Sungai Surabaya</title>
    <link rel="stylesheet" href="{{ asset('css/suratrend.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('home') }}"><span class="brand-icon">≈</span> SuraTrend</a>
    <nav>
        <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
        <a class="{{ request()->routeIs('map') ? 'active' : '' }}" href="{{ route('map') }}">Peta Sungai</a>
        <a class="{{ request()->routeIs('trends') ? 'active' : '' }}" href="{{ route('trends') }}">Perkembangan</a>
        <a class="{{ request()->routeIs('documentation') ? 'active' : '' }}" href="{{ route('documentation') }}">Dokumentasi</a>
    </nav>
    <form class="nav-search" action="{{ route('map') }}" method="GET">
        <input name="search" placeholder="Cari sungai, lokasi, atau kecamatan..." value="{{ request('search') }}">
        <button aria-label="Cari">⌕</button>
    </form>
</header>
<main>@yield('content')</main>
<footer class="footer"><div><b>≈ SuraTrend</b><span>Informasi kondisi sungai Surabaya berbasis data digital.</span></div><small>Informasi berdasarkan sumber digital yang tersedia. Bukan pengukuran kualitas air secara langsung.</small></footer>
@stack('scripts')
</body>
</html>
