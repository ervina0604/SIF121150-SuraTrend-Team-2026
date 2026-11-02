
@extends('layout')

@section('title', 'Beranda')

@section('content')

{{-- HERO SECTION --}}
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">MONITORING INFORMASI SUNGAI</span>

        <h1>Informasi Kondisi Sungai<br>di Surabaya</h1>

        <p>
            Pantau kondisi sungai di Surabaya melalui data digital
            yang dikumpulkan dari berbagai sumber.
        </p>

        <form action="{{ route('map') }}" method="GET" class="hero-search">
            <input
                type="text"
                name="search"
                placeholder="Cari sungai, lokasi, atau kecamatan..."
                aria-label="Cari sungai atau lokasi"
            >
            <button type="submit">
                Cari Sungai <span>→</span>
            </button>
        </form>
    </div>

    <div
        class="hero-photo"
        role="img"
        aria-label="Pemandangan sungai Surabaya"
    ></div>
</section>


{{-- STATISTIK --}}
<section class="stats">

    <article class="stat-card">
        <div class="stat-icon blue">
            <i data-lucide="map-pin"></i>
        </div>

        <div>
            <span>Total Lokasi Sungai</span>
            <strong>{{ number_format($metrics['locations']) }}</strong>
            <small>lokasi terdata</small>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon green">
            <i data-lucide="database"></i>
        </div>

        <div>
            <span>Total Data Tersedia</span>
            <strong>{{ number_format($metrics['posts']) }}</strong>
            <small>data informasi</small>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon orange">
            <i data-lucide="map-pinned"></i>
        </div>

        <div>
            <span>Lokasi Prioritas</span>
            <strong>{{ number_format($metrics['priority']) }}</strong>
            <small>perlu perhatian</small>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon purple">
            <i data-lucide="calendar-days"></i>
        </div>

        <div>
            <span>Data Terbaru</span>
            <strong>{{ number_format($metrics['recent']) }}</strong>
            <small>dalam 7 hari terakhir</small>
        </div>
    </article>

</section>


{{-- PETA, GRAFIK, DAN INFORMASI --}}
<section class="home-grid">

    {{-- PETA PERSEBARAN --}}
    <article class="panel map-panel">

        <div class="panel-head">
            <h2>Peta Persebaran Kondisi Sungai</h2>
            <a href="{{ route('map') }}">Lihat peta lengkap →</a>
        </div>

        <div id="home-map" class="map-small"></div>

        <div class="legend">
            <span><i class="dot green-dot"></i> Baik</span>
            <span><i class="dot yellow-dot"></i> Sedang</span>
            <span><i class="dot orange-dot"></i> Kurang</span>
            <span><i class="dot red-dot"></i> Buruk</span>
        </div>

    </article>


    {{-- GRAFIK --}}
    <article class="panel chart-panel">

        <div class="panel-head">
            <h2>Grafik Perkembangan Data</h2>
            <span class="pill">6 bulan terakhir</span>
        </div>

        <canvas id="home-chart" height="210"></canvas>

    </article>


    {{-- DAFTAR LOKASI SUNGAI --}}
    <article class="panel">

        <div class="panel-head">
            <h2>Lokasi Sungai</h2>
            <a href="{{ route('map') }}">Lihat semua →</a>
        </div>

        @forelse($locations as $location)

            <a
                class="priority-row"
                href="{{ route('detail', $location->id) }}"
            >
                <span class="rank">{{ $loop->iteration }}</span>

                <span class="row-main">
                    <b>{{ $location->river_name }}</b>
                    <small>
                        {{ $location->district }}, {{ $location->city }}
                    </small>
                </span>

                <span class="tag tag-blue">
                    {{ number_format($location->posts_count) }} data
                </span>
            </a>

        @empty

            <div class="empty-state">
                Belum ada lokasi sungai. Tambahkan data lokasi
                untuk mulai menampilkan informasi.
            </div>

        @endforelse

    </article>


    {{-- INFORMASI TERBARU --}}
    <article class="panel">

        <div class="panel-head">
            <h2>Informasi Terbaru</h2>
            <a href="{{ route('documentation') }}">Lihat semua →</a>
        </div>

        @forelse($latest as $post)

            <div class="news-row">

                <div class="news-thumb">
                    ≈
                </div>

                <div class="row-main">
                    <b>{{ $post->river_name ?? 'Lokasi sungai' }}</b>

                    <small>
                        {{ $post->district ?? 'Surabaya' }}
                        ·
                        {{ \Carbon\Carbon::parse($post->upload_date)->format('d M Y') }}
                    </small>

                    <small>
                        {{ \Illuminate\Support\Str::limit($post->caption, 72) }}
                    </small>
                </div>

                <span class="tag {{ ($post->priority_level ?? '') === 'Prioritas Tinggi' ? 'tag-red' : 'tag-green' }}">
                    {{ $post->priority_level ?? 'Belum dinilai' }}
                </span>

            </div>

        @empty

            <div class="empty-state">
                Belum ada posting yang tersedia.
            </div>

        @endforelse

    </article>

</section>

@endsection


{{-- JAVASCRIPT --}}
@push('scripts')

@php
    $riverPoints = $locations->map(function ($location) {
        return [
            'id' => $location->id,
            'name' => $location->river_name,
            'lat' => (float) $location->latitude,
            'lng' => (float) $location->longitude,
        ];
    })->values();
@endphp

<script>
document.addEventListener('DOMContentLoaded', function () {

    // DATA LOKASI SUNGAI
    const riverPoints = {{ Illuminate\Support\Js::from($riverPoints) }};

    // PETA BERANDA
    const mapElement = document.getElementById('home-map');

    if (mapElement && typeof L !== 'undefined') {

        const homeMap = L.map('home-map').setView(
            [-7.2575, 112.7521],
            11
        );

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(homeMap);

        riverPoints.forEach(function (point) {

            if (
                point.lat !== 0 &&
                point.lng !== 0 &&
                Number.isFinite(point.lat) &&
                Number.isFinite(point.lng)
            ) {

                const marker = L.marker([
                    point.lat,
                    point.lng
                ]).addTo(homeMap);

                const popupContent = document.createElement('div');

                const riverName = document.createElement('strong');
                riverName.textContent = point.name;

                const detailLink = document.createElement('a');
                detailLink.textContent = 'Lihat detail sungai';
                detailLink.href = @json(route('detail', ['id' => '__ID__']))
                    .replace('__ID__', encodeURIComponent(point.id));

                popupContent.appendChild(riverName);
                popupContent.appendChild(document.createElement('br'));
                popupContent.appendChild(detailLink);

                marker.bindPopup(popupContent);
            }

        });

        setTimeout(function () {
            homeMap.invalidateSize();
        }, 200);

    }


    // GRAFIK PERKEMBANGAN DATA
    const chartElement = document.getElementById('home-chart');

    if (chartElement && typeof Chart !== 'undefined') {

        const months = {{ Illuminate\Support\Js::from($chart->pluck('month')->values()) }};
        const totals = {{ Illuminate\Support\Js::from($chart->pluck('total')->values()) }};

        new Chart(chartElement, {
            type: 'bar',

            data: {
                labels: months,

                datasets: [{
                    label: 'Jumlah data',
                    data: totals,
                    backgroundColor: '#1689c7',
                    borderRadius: 5,
                    maxBarThickness: 45
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            color: '#edf1f6'
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

    }

});
</script>

@endpush
