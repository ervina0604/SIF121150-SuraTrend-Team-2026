<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'SuraTrend') — Informasi Kondisi Sungai Surabaya</title>

    <!-- GOOGLE FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS UTAMA -->
    @vite(['resources/css/suratrend.css', 'resources/js/app.js'])

    <!-- LEAFLET CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <!-- CSS TAMBAHAN SETIAP HALAMAN -->
    @stack('styles')
</head>

<body>

    <!-- NAVBAR -->
    <header class="topbar">

        <a class="brand" href="{{ route('home') }}">
            <i data-lucide="waves"></i>
            <span>SuraTrend</span>
        </a>

        <nav>
            <a href="{{ route('home') }}"
               class="{{ request()->routeIs('home') ? 'active' : '' }}">
                Beranda
            </a>

            <a href="{{ route('map') }}"
               class="{{ request()->routeIs('map', 'detail') ? 'active' : '' }}">
                Peta Sungai
            </a>

            <a href="{{ route('trends') }}"
               class="{{ request()->routeIs('trends') ? 'active' : '' }}">
                Perkembangan
            </a>

            <a href="{{ route('documentation') }}"
               class="{{ request()->routeIs('documentation') ? 'active' : '' }}">
                Dokumentasi
            </a>
        </nav>

        <!-- SEARCH -->
        <form class="nav-search" action="{{ route('map') }}" method="GET">

            <input
                type="text"
                name="search"
                placeholder="Cari sungai, lokasi, atau kecamatan..."
                value="{{ request('search') }}"
                aria-label="Cari sungai atau lokasi"
            >

            <button type="submit" aria-label="Cari">
                <i data-lucide="search"></i>
            </button>

        </form>

    </header>

    <!-- MAIN CONTENT -->
    <main>
        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div>
            <b>
                <i data-lucide="waves"></i>
                SuraTrend
            </b>

            <span>
                Informasi kondisi sungai Surabaya berbasis data digital.
            </span>
        </div>
    </footer>

    <!-- JAVASCRIPT LIBRARIES -->

    <!-- LEAFLET -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- CHART.JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- LUCIDE -->
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

    <!-- JAVASCRIPT SETIAP HALAMAN -->
    @stack('scripts')

    <!-- RENDER ICONS -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>

</body>
</html>
