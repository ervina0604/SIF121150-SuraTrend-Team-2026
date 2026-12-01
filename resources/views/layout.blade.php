
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        @yield('title', 'SuraTrend') — Informasi Sungai Surabaya
    </title>


    <!-- GOOGLE FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


    <!-- CSS UTAMA -->
    @vite([
        'resources/css/suratrend.css',
        'resources/js/app.js'
    ])


    <!-- LEAFLET CSS -->
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >


    <!-- CSS KOMPONEN BERSAMA -->
    <style>

        /* TAMPILAN GAMBAR DIPERBESAR */
        .st-lightbox {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 12px;
            padding: 20px;
            background: rgba(15, 23, 42, .88);
        }

        .st-lightbox.open {
            display: flex;
        }

        .st-lightbox img {
            max-width: min(92vw, 1100px);
            max-height: 78vh;
            border-radius: 10px;
            background: #fff;
        }

        .st-lightbox .st-lb-cap {
            max-width: min(92vw, 900px);
            color: #e2e8f0;
            font-size: .9rem;
            text-align: center;
            line-height: 1.5;
        }

        .st-lightbox .st-lb-close {
            position: absolute;
            top: 14px;
            right: 18px;
            border: 0;
            border-radius: 999px;
            padding: 8px 16px;
            background: #fff;
            color: #0f172a;
            font-weight: 600;
            cursor: pointer;
        }

        .st-lightbox .st-lb-fail {
            color: #fecaca;
        }


        /* PENANDA GAMBAR GAGAL DIMUAT */
        .img-fail {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 120px;
            width: 100%;
            border-radius: 10px;
            background: #f1f5f9;
            color: #64748b;
            font-size: .85rem;
            text-align: center;
            padding: 8px;
        }


        /* FILTER */
        .st-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .st-filters select,
        .st-filters input {
            min-width: 0;
            max-width: 100%;
        }


        /* PESAN INFORMASI */
        .st-notice {
            margin: 12px 0;
            padding: 10px 14px;
            border-radius: 10px;
            background: #fff7ed;
            color: #9a3412;
            font-size: .9rem;
        }


        /* LABEL KATEGORI */
        .st-chip {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: .78rem;
            color: #fff;
            white-space: nowrap;
        }


        /* TEKS TAMBAHAN */
        .st-muted {
            color: #64748b;
            font-size: .85rem;
        }


        /* TAMPILAN HP */
        @media (max-width: 480px) {

            .topbar nav {
                flex-wrap: wrap;
                gap: 8px;
            }

        }

    </style>


    <!-- CSS TAMBAHAN SETIAP HALAMAN -->
    @stack('styles')

</head>


<body>


    <!-- NAVIGASI UTAMA -->
    <header class="topbar">


        <!-- LOGO -->
        <a class="brand" href="{{ route('home') }}">

            <i data-lucide="waves"></i>

            <span>SuraTrend</span>

        </a>


        <!-- MENU NAVIGASI -->
        <nav aria-label="Navigasi utama">


            <!-- BERANDA -->
            <a
                href="{{ route('home') }}"
                class="{{ request()->routeIs('home') ? 'active' : '' }}"
            >
                Beranda
            </a>


            <!-- PETA SUNGAI -->
            <a
                href="{{ route('map') }}"
                class="{{ request()->routeIs('map') ? 'active' : '' }}"
            >
                Peta Lokasi Sungai
            </a>


            <!-- DAFTAR SUNGAI -->
            <a
                href="{{ route('rivers') }}"
                class="{{ request()->routeIs('rivers', 'detail') ? 'active' : '' }}"
            >
                Daftar Sungai
            </a>


            <!-- PERKEMBANGAN INFORMASI -->
            <a
                href="{{ route('trends') }}"
                class="{{ request()->routeIs('trends') ? 'active' : '' }}"
            >
                Perkembangan Informasi
            </a>


            <!-- DOKUMENTASI -->
            <a
                href="{{ route('documentation') }}"
                class="{{ request()->routeIs('documentation') ? 'active' : '' }}"
            >
                Dokumentasi
            </a>


            <!-- ANALISIS INFORMASI -->
            <a
                href="{{ route('analysis') }}"
                class="{{ request()->routeIs('analysis') ? 'active' : '' }}"
            >
                Analisis Informasi
            </a>


        </nav>


        <!-- PENCARIAN -->
        <form
            class="nav-search"
            action="{{ route('map') }}"
            method="GET"
            role="search"
        >

            <input
                type="text"
                name="search"
                placeholder="Cari nama sungai atau kecamatan..."
                value="{{ request('search') }}"
                maxlength="100"
                aria-label="Cari nama sungai atau lokasi"
            >


            <button
                type="submit"
                aria-label="Cari sungai"
            >

                <i data-lucide="search"></i>

            </button>

        </form>


    </header>



    <!-- KONTEN UTAMA -->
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
                Informasi sungai di Surabaya berdasarkan dokumentasi publik.
            </span>

        </div>

    </footer>



    <!-- TAMPILAN GAMBAR DIPERBESAR -->
    <div
        class="st-lightbox"
        id="st-lightbox"
        role="dialog"
        aria-modal="true"
        aria-label="Tampilan gambar"
    >

        <button
            type="button"
            class="st-lb-close"
            id="st-lb-close"
            aria-label="Tutup gambar"
        >
            Tutup
        </button>


        <img
            id="st-lb-img"
            alt="Dokumentasi sungai yang diperbesar"
        >


        <div
            class="st-lb-cap"
            id="st-lb-cap"
        ></div>

    </div>



    <!-- JAVASCRIPT LIBRARIES -->


    <!-- LEAFLET -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>


    <!-- CHART.JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


    <!-- LUCIDE -->
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>



    <!-- JAVASCRIPT SETIAP HALAMAN -->
    @stack('scripts')



    <!-- ICON, GAMBAR, DAN PENANGANAN GAMBAR GAGAL DIMUAT -->
    <script>

        // Menampilkan pemberitahuan jika gambar gagal dimuat
        function stGambarGagal(el) {

            if (
                !el ||
                el.tagName !== 'IMG' ||
                el.dataset.failed ||
                el.closest('.leaflet-container') ||
                el.closest('.st-lightbox')
            ) {

                return;

            }


            el.dataset.failed = '1';


            const note = document.createElement('div');

            note.className = 'img-fail';

            note.textContent = 'Gambar tidak dapat dimuat';


            el.replaceWith(note);

        }


        // Memantau gambar yang gagal dimuat
        document.addEventListener(
            'error',
            function (e) {

                stGambarGagal(e.target);

            },
            true
        );


        window.addEventListener('load', function () {

            document.querySelectorAll('img').forEach(function (el) {

                if (
                    el.complete &&
                    el.naturalWidth === 0
                ) {

                    stGambarGagal(el);

                }

            });

        });



        document.addEventListener('DOMContentLoaded', function () {


            // Menampilkan ikon Lucide
            if (window.lucide) {

                window.lucide.createIcons();

            }


            // KOMPONEN PERBESAR GAMBAR
            const box = document.getElementById('st-lightbox');

            const img = document.getElementById('st-lb-img');

            const cap = document.getElementById('st-lb-cap');


            // Menutup tampilan gambar
            function tutup() {

                box.classList.remove('open');

                img.removeAttribute('src');

                img.style.display = '';

                cap.textContent = '';

            }


            // Membuka gambar ketika diklik
            document.addEventListener('click', function (e) {

                const link = e.target.closest('a[data-lightbox]');

                if (!link) {

                    return;

                }


                e.preventDefault();


                cap.textContent = link.dataset.caption || '';

                img.style.display = '';


                img.onerror = function () {

                    img.style.display = 'none';

                    cap.textContent = 'Gambar tidak dapat ditampilkan.';

                };


                img.src = link.getAttribute('href');

                box.classList.add('open');

            });



            // Tombol tutup
            document
                .getElementById('st-lb-close')
                .addEventListener('click', tutup);



            // Tutup jika area luar gambar diklik
            box.addEventListener('click', function (e) {

                if (e.target === box) {

                    tutup();

                }

            });



            // Tutup menggunakan tombol Escape
            document.addEventListener('keydown', function (e) {

                if (e.key === 'Escape') {

                    tutup();

                }

            });


        });

    </script>


</body>

</html>
