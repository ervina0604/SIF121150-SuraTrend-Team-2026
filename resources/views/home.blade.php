
@extends('layout')

@section('title', 'Beranda')

@section('content')

@php

    // Nama kategori isi dokumentasi dengan bahasa sehari-hari
    $namaNada = [
        'negative' => [
            'judul' => 'Berisi Keluhan',
            'warna' => '#dc2626',
            'arti' => 'Berisi keluhan atau kekhawatiran, misalnya tentang sampah, bau, atau pencemaran.'
        ],
        'neutral' => [
            'judul' => 'Berisi Informasi',
            'warna' => '#f59e0b',
            'arti' => 'Berisi informasi atau kegiatan seputar sungai tanpa keluhan maupun kabar baik yang jelas.'
        ],
        'positive' => [
            'judul' => 'Berisi Kabar Baik',
            'warna' => '#16a34a',
            'arti' => 'Berisi kabar baik, misalnya kegiatan menjaga kebersihan atau kepedulian terhadap sungai.'
        ],
    ];

    $warnaPrioritas = [
        'Tinggi' => '#dc2626',
        'Sedang' => '#f59e0b',
        'Rendah' => '#16a34a',
        'Data tidak lengkap' => '#9ca3af'
    ];

    $tahunTerbanyak = $chart->sortByDesc('total')->first();

@endphp


{{-- HERO SECTION --}}
<section class="hero">

    <div class="hero-copy">

        <span class="eyebrow">INFORMASI SUNGAI SURABAYA</span>

        <h1>Informasi dan Dokumentasi Sungai<br>di Surabaya</h1>

        <p>
            Temukan informasi mengenai sungai di Surabaya melalui
            dokumentasi, berita, dan informasi yang tersedia.
        </p>

        <form action="{{ route('map') }}" method="GET" class="hero-search">

            <input
                type="text"
                name="search"
                placeholder="Cari nama sungai atau kecamatan..."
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


{{-- CATATAN UNTUK PENGUNJUNG --}}
<div style="margin:16px 0;padding:12px 16px;border-radius:12px;background:#eff6ff;color:#1e3a5f;font-size:.9rem;line-height:1.5;">

    <strong>Informasi penting:</strong>

    Informasi pada SuraTrend berasal dari dokumentasi publik,
    seperti unggahan media sosial dan berita.
    Data ini digunakan untuk memberikan gambaran mengenai
    informasi dan permasalahan sungai yang ditemukan.

</div>


{{-- STATISTIK UTAMA --}}
<section class="stats">

    <article class="stat-card">

        <div class="stat-icon blue">
            <i data-lucide="map-pin"></i>
        </div>

        <div>
            <span>Total Lokasi Sungai</span>
            <strong>{{ number_format($metrics['locations']) }}</strong>
            <small>lokasi sungai terdata</small>
        </div>

    </article>


    <article class="stat-card">

        <div class="stat-icon green">
            <i data-lucide="database"></i>
        </div>

        <div>
            <span>Dokumentasi Sungai</span>
            <strong>{{ number_format($metrics['posts']) }}</strong>
            <small>unggahan dan berita terkait sungai</small>
        </div>

    </article>


    <article class="stat-card">

        <div class="stat-icon orange">
            <i data-lucide="map-pinned"></i>
        </div>

        <div>
            <span>Sungai Perlu Perhatian</span>
            <strong>{{ number_format($metrics['priority']) }}</strong>
            <small>
                dari {{ number_format($metrics['ranked']) }}
                sungai dengan data yang mencukupi
            </small>
        </div>

    </article>


    <article class="stat-card">

        <div class="stat-icon purple">
            <i data-lucide="calendar-days"></i>
        </div>

        <div>
            <span>Dokumentasi Terbaru</span>

            <strong style="font-size:1.35rem;">
                {{ $metrics['latest_date'] ? $metrics['latest_date']->translatedFormat('d M Y') : '-' }}
            </strong>

            <small>tanggal dokumentasi terakhir</small>
        </div>

    </article>

</section>


{{-- KATEGORI ISI DOKUMENTASI --}}
<section class="panel" style="margin:20px 0;">

    <div class="panel-head">

        <h2>Apa yang Disampaikan tentang Sungai?</h2>

        <span class="pill">
            {{ number_format($nadaTotal) }} dokumentasi terkait sungai
        </span>

    </div>

    <p style="margin:0 0 14px;color:#475569;font-size:.92rem;line-height:1.5;">

        Keterangan dalam dokumentasi dikelompokkan menjadi tiga kategori:
        berisi keluhan, informasi, atau kabar baik.
        Pengelompokan ini membantu melihat hal-hal yang disampaikan
        masyarakat mengenai sungai, bukan menunjukkan kondisi air secara langsung.

    </p>


    @if($nadaTotal > 0)

        <div style="display:flex;height:22px;border-radius:999px;overflow:hidden;background:#e5e7eb;">

            @foreach($namaNada as $kode => $n)

                @if(($nada[$kode] ?? 0) > 0)

                    <div
                        title="{{ $n['judul'] }}: {{ $nada[$kode] }}"
                        style="width:{{ $nada[$kode] / $nadaTotal * 100 }}%;background:{{ $n['warna'] }};">
                    </div>

                @endif

            @endforeach

        </div>


        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-top:16px;">

            @foreach($namaNada as $kode => $n)

                @php
                    $persen = round(($nada[$kode] ?? 0) / $nadaTotal * 100);
                @endphp

                <div>

                    <div style="display:flex;align-items:baseline;gap:8px;">

                        <i
                            style="width:12px;height:12px;border-radius:50%;background:{{ $n['warna'] }};display:inline-block;">
                        </i>

                        <strong style="font-size:1.6rem;">
                            {{ $persen }}%
                        </strong>

                        <span>{{ $n['judul'] }}</span>

                    </div>

                    <small style="display:block;color:#64748b;margin:2px 0 8px;">

                        {{ number_format($nada[$kode] ?? 0) }} dokumentasi.
                        {{ $n['arti'] }}

                    </small>

                </div>

            @endforeach

        </div>

    @else

        <div class="empty-state">
            Informasi pengelompokan dokumentasi belum tersedia.
        </div>

    @endif

</section>


{{-- PETA, GRAFIK, DAN INFORMASI --}}
<section class="home-grid">


    {{-- PETA PERSEBARAN SUNGAI --}}
    <article class="panel map-panel">

        <div class="panel-head">

            <h2>Peta Lokasi dan Prioritas Sungai</h2>

            <a href="{{ route('map') }}">
                Lihat peta lengkap →
            </a>

        </div>

        <div id="home-map" class="map-small"></div>


        <div class="legend">

            <span>
                <i class="dot red-dot"></i>
                Perlu perhatian tinggi
            </span>

            <span>
                <i class="dot orange-dot"></i>
                Perlu perhatian sedang
            </span>

            <span>
                <i class="dot green-dot"></i>
                Perlu perhatian rendah
            </span>

            <span>
                <i class="dot" style="background:#9ca3af;"></i>
                Data belum cukup
            </span>

        </div>


        <small style="display:block;margin-top:8px;color:#64748b;">

            Urutan prioritas disusun berdasarkan faktor penilaian
            dan dokumentasi yang tersedia. Hasil ini bukan pengukuran
            langsung kualitas air sungai.

        </small>

    </article>


    {{-- GRAFIK PERKEMBANGAN DOKUMENTASI --}}
    <article class="panel chart-panel">

        <div class="panel-head">

            <h2>Jumlah Dokumentasi per Tahun</h2>

            <span class="pill">Dokumentasi terkait sungai</span>

        </div>

        <canvas id="home-chart" height="210"></canvas>


        @if($tahunTerbanyak)

            <small style="display:block;margin-top:8px;color:#64748b;">

                Dokumentasi paling banyak tercatat pada tahun
                {{ $tahunTerbanyak->year }}
                ({{ number_format($tahunTerbanyak->total) }} dokumentasi).

            </small>

        @endif

    </article>


    {{-- SUNGAI BERDASARKAN PRIORITAS --}}
    <article class="panel">

        <div class="panel-head">

            <h2>Daftar Sungai Berdasarkan Prioritas</h2>

            <a href="{{ route('map') }}">
                Lihat semua →
            </a>

        </div>


        @forelse($topPriority as $row)

            <a
                class="priority-row"
                href="{{ route('detail', $row->river_id) }}">

                <span class="rank">
                    {{ $row->rank }}
                </span>


                <span class="row-main">

                    <b>{{ $row->river_name }}</b>

                    <small>

                        {{ number_format($row->document_count) }} dokumentasi

                        @if($row->negative_share !== null)

                            · {{ round($row->negative_share * 100) }}% berisi keluhan

                        @endif

                    </small>

                </span>


                <span class="tag {{ $row->priority_category === 'Tinggi' ? 'tag-red' : ($row->priority_category === 'Sedang' ? 'tag-blue' : 'tag-green') }}">

                    {{ \App\Http\Controllers\SuraTrendController::labelPrioritas($row->priority_category) }}

                </span>

            </a>

        @empty

            <div class="empty-state">
                Informasi urutan prioritas sungai belum tersedia.
            </div>

        @endforelse


        <small style="display:block;margin-top:10px;color:#64748b;">

            Sungai dengan jumlah dokumentasi yang belum mencukupi
            tidak dimasukkan ke dalam urutan prioritas.

        </small>

    </article>


    {{-- DAFTAR LOKASI SUNGAI --}}
    <article class="panel">

        <div class="panel-head">

            <h2>Lokasi Sungai</h2>

            <a href="{{ route('map') }}">
                Lihat semua →
            </a>

        </div>


        @forelse($locations as $location)

            <a
                class="priority-row"
                href="{{ route('detail', $location->id) }}">

                <span class="rank">
                    {{ $loop->iteration }}
                </span>


                <span class="row-main">

                    <b>{{ $location->river_name }}</b>

                    <small>
                        {{ $location->district ?: 'Surabaya' }},
                        {{ $location->city }}
                    </small>

                </span>


                <span class="tag tag-blue">

                    {{ number_format($location->posts_count) }} dokumentasi

                </span>

            </a>

        @empty

            <div class="empty-state">

                Belum ada lokasi sungai.
                Informasi lokasi akan ditampilkan apabila data telah tersedia.

            </div>

        @endforelse

    </article>


    {{-- INFORMASI TERBARU --}}
    <article class="panel">

        <div class="panel-head">

            <h2>Informasi Terbaru</h2>

            <a href="{{ route('documentation') }}">
                Lihat semua →
            </a>

        </div>


        @forelse($latest as $post)

            <div class="news-row">


                <div class="news-thumb">

                    @if($post->image_path)

                        <img
                            src="{{ asset($post->image_path) }}"
                            alt="Dokumentasi {{ $post->river_name }}"
                            loading="lazy"
                            style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">

                    @else

                        ≈

                    @endif

                </div>


                <div class="row-main">

                    <b>
                        {{ $post->river_name ?? 'Lokasi sungai' }}
                    </b>


                    <small>

                        {{ $post->district ?: 'Surabaya' }}

                        ·

                        {{ $post->upload_date
                            ? \Carbon\Carbon::parse($post->upload_date)->translatedFormat('d M Y')
                            : '-' }}

                    </small>


                    <small>
                        {{ \Illuminate\Support\Str::limit($post->caption, 72) }}
                    </small>


                    @if($post->sentiment_label && isset($namaNada[$post->sentiment_label]))

                        <small style="margin-top:5px;">

                            Isi dokumentasi:

                            <strong style="color:{{ $namaNada[$post->sentiment_label]['warna'] }};">

                                {{ $namaNada[$post->sentiment_label]['judul'] }}

                            </strong>

                        </small>

                    @endif

                </div>


                @php
                    $labelPrioritas = \App\Http\Controllers\SuraTrendController::labelPrioritas($post->priority_category);
                @endphp


                <span class="tag {{ $post->priority_category === 'Tinggi' ? 'tag-red' : ($post->priority_category === 'Sedang' ? 'tag-blue' : 'tag-green') }}">

                    {{ $labelPrioritas ?? 'Belum dinilai' }}

                </span>


            </div>

        @empty

            <div class="empty-state">
                Belum ada informasi terbaru yang tersedia.
            </div>

        @endforelse

    </article>


</section>

@endsection



{{-- JAVASCRIPT --}}
@push('scripts')

@php

    $riverPoints = $mapPoints->map(function ($p) {

        return [
            'id'   => $p->id,
            'name' => $p->river_name,
            'lat'  => (float) $p->latitude,
            'lng'  => (float) $p->longitude,
            'cat'  => $p->priority_category,
            'text' => \App\Http\Controllers\SuraTrendController::labelPrioritas($p->priority_category) ?? 'Belum dinilai',
        ];

    })->values();

@endphp


<script>

document.addEventListener('DOMContentLoaded', function () {


    // DATA LOKASI SUNGAI
    const riverPoints = {{ Illuminate\Support\Js::from($riverPoints) }};

    const warnaPrioritas = {{ Illuminate\Support\Js::from($warnaPrioritas) }};



    // PETA BERANDA
    const mapElement = document.getElementById('home-map');


    if (mapElement && typeof L !== 'undefined') {

        const homeMap = L.map('home-map').setView([-7.2575, 112.7521], 11);


        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {

            attribution: '&copy; OpenStreetMap contributors'

        }).addTo(homeMap);


        const bounds = [];


        riverPoints.forEach(function (point) {


            if (

                point.lat !== 0 &&
                point.lng !== 0 &&
                Number.isFinite(point.lat) &&
                Number.isFinite(point.lng)

            ) {


                const warna = warnaPrioritas[point.cat] || '#6b7280';


                const marker = L.circleMarker([point.lat, point.lng], {

                    radius: 9,
                    color: '#ffffff',
                    weight: 2,
                    fillColor: warna,
                    fillOpacity: 0.95

                }).addTo(homeMap);


                bounds.push([point.lat, point.lng]);


                const popupContent = document.createElement('div');


                const riverName = document.createElement('strong');

                riverName.textContent = point.name;


                const status = document.createElement('div');

                status.textContent = point.text;


                const detailLink = document.createElement('a');

                detailLink.textContent = 'Lihat detail sungai';

                detailLink.href = @json(route('detail', ['id' => '__ID__']))
                    .replace('__ID__', encodeURIComponent(point.id));


                popupContent.appendChild(riverName);

                popupContent.appendChild(status);

                popupContent.appendChild(detailLink);


                marker.bindPopup(popupContent);

            }

        });


        if (bounds.length > 1) {

            homeMap.fitBounds(bounds, {
                padding: [30, 30],
                maxZoom: 13
            });

        }


        setTimeout(function () {

            homeMap.invalidateSize();

        }, 200);

    }



    // GRAFIK JUMLAH DOKUMENTASI PER TAHUN
    const chartElement = document.getElementById('home-chart');


    if (chartElement && typeof Chart !== 'undefined') {


        const years = {{ Illuminate\Support\Js::from($chart->pluck('year')->values()) }};

        const totals = {{ Illuminate\Support\Js::from($chart->pluck('total')->values()) }};


        new Chart(chartElement, {

            type: 'bar',

            data: {

                labels: years,

                datasets: [{

                    label: 'Jumlah dokumentasi',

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

                        title: {
                            display: true,
                            text: 'Jumlah dokumentasi'
                        },

                        grid: {
                            color: '#edf1f6'
                        }

                    },


                    x: {

                        title: {
                            display: true,
                            text: 'Tahun'
                        },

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
