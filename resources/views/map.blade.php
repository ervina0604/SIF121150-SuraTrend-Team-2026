
@extends('layout')

@section('title', 'Peta Sungai')

@php
    $kategoriPrioritas = [
        'Tinggi'             => 'Perlu perhatian lebih',
        'Sedang'             => 'Perlu diperhatikan',
        'Rendah'             => 'Perhatian rendah',
        'Data tidak lengkap' => 'Data belum cukup',
    ];

    $warnaPrioritas = [
        'Tinggi' => '#dc2626',
        'Sedang' => '#f59e0b',
        'Rendah' => '#16a34a',
        'Data tidak lengkap' => '#9ca3af'
    ];
@endphp

@section('content')

{{-- HEADER HALAMAN --}}
<div class="page-heading">

    <span class="eyebrow">JELAJAHI SUNGAI</span>

    <h1>Peta Lokasi Sungai di Surabaya</h1>

    <p>
        Lihat persebaran lokasi sungai di Surabaya melalui peta.
        Pilih penanda lokasi untuk mengetahui nama sungai,
        jumlah dokumentasi, dan informasi yang tersedia.
    </p>

</div>


{{-- PENCARIAN DAN FILTER --}}
<form
    class="filter-bar st-filters"
    method="GET"
    action="{{ route('map') }}"
    role="search"
>

    <input
        type="search"
        name="search"
        value="{{ $filters['search'] }}"
        maxlength="100"
        placeholder="Cari nama sungai atau lokasi..."
        aria-label="Cari nama sungai atau lokasi"
    >


    <select name="district" aria-label="Pilih kecamatan">

        <option value="">Semua kecamatan</option>

        @foreach($districts as $d)

            <option
                value="{{ $d }}"
                @selected($filters['district'] === $d)
            >
                {{ $d }}
            </option>

        @endforeach

    </select>


    <select name="year" aria-label="Pilih tahun dokumentasi">

        <option value="">Semua tahun</option>

        @foreach($years as $y)

            <option
                value="{{ $y }}"
                @selected((string) $filters['year'] === (string) $y)
            >
                {{ $y }}
            </option>

        @endforeach

    </select>


    <select name="priority" aria-label="Pilih tingkat perhatian">

        <option value="">Semua tingkat perhatian</option>

        @foreach($kategoriPrioritas as $nilai => $teks)

            <option
                value="{{ $nilai }}"
                @selected($filters['priority'] === $nilai)
            >
                {{ $teks }}
            </option>

        @endforeach

    </select>


    <select name="issue" aria-label="Pilih jenis permasalahan">

        <option value="">Semua jenis permasalahan</option>

        @foreach($issues as $isu)

            <option
                value="{{ $isu }}"
                @selected($filters['issue'] === $isu)
            >
                {{ $isu }}
            </option>

        @endforeach

    </select>


    <button type="submit">
        Terapkan Filter
    </button>


    @if($aktif)

        <a href="{{ route('map') }}" class="filter-reset">
            Reset
        </a>

    @endif

</form>


{{-- PESAN INFORMASI --}}
@if($notice)

    <div class="st-notice" role="alert">
        {{ $notice }}
    </div>

@endif


{{-- PETA DAN DAFTAR LOKASI --}}
<div class="map-layout">


    {{-- PETA LEAFLET --}}
    <section
        class="map-container"
        aria-label="Peta lokasi sungai di Surabaya"
    >

        <div id="full-map" class="map-large"></div>


        {{-- KETERANGAN WARNA PENANDA --}}
        <div class="legend" style="margin-top:10px;">

            <span>
                <i class="dot red-dot"></i>
                Perlu perhatian lebih
            </span>

            <span>
                <i class="dot orange-dot"></i>
                Perlu diperhatikan
            </span>

            <span>
                <i class="dot green-dot"></i>
                Perhatian rendah
            </span>

            <span>
                <i class="dot" style="background:#9ca3af;"></i>
                Data belum cukup
            </span>

        </div>


        <small class="st-muted" style="display:block;margin-top:6px;">

            Warna penanda menunjukkan tingkat perhatian berdasarkan
            dokumentasi dan informasi publik yang tersedia.
            Hasil ini bukan pengukuran langsung terhadap kualitas air sungai.

        </small>


        <div id="map-message"></div>

    </section>


    {{-- DAFTAR LOKASI SUNGAI --}}
    <aside class="location-list">

        <h2>
            Daftar Lokasi Sungai

            <span class="count">
                {{ $locations->count() }}
            </span>
        </h2>


        @forelse($locations as $location)

            <a
                class="location-card"
                href="{{ route('detail', $location->id) }}"
            >

                <span class="mini-pin" aria-hidden="true">
                    ⌖
                </span>


                <div class="row-main">

                    <b>
                        {{ $location->river_name }}
                    </b>


                    <small>
                        {{ $location->district ?: 'Kecamatan belum tersedia' }},
                        {{ $location->city ?: 'Kota belum tersedia' }}
                    </small>


                    <small>

                        {{ number_format($location->posts_count) }}
                        dokumentasi

                        @if(
                            !is_numeric($location->latitude) ||
                            !is_numeric($location->longitude) ||
                            (
                                (float) $location->latitude === 0.0 &&
                                (float) $location->longitude === 0.0
                            )
                        )

                            · Koordinat belum tersedia

                        @endif

                    </small>


                    @php
                        $teksPrioritas =
                            \App\Http\Controllers\SuraTrendController::labelPrioritas(
                                $location->priority_category
                            );
                    @endphp


                    @if($teksPrioritas)

                        <small>

                            <span
                                class="st-chip"
                                style="background:{{ $warnaPrioritas[$location->priority_category] ?? '#6b7280' }}"
                            >
                                {{ $kategoriPrioritas[$location->priority_category] ?? $teksPrioritas }}
                            </span>

                        </small>

                    @endif

                </div>


                <span class="arrow" aria-hidden="true">
                    ›
                </span>

            </a>


        @empty

            <div class="empty-state">

                @if(
                    $filters['search'] !== '' &&
                    !$filters['district'] &&
                    !$filters['year'] &&
                    !$filters['priority'] &&
                    !$filters['issue']
                )

                    Sungai atau lokasi yang kamu cari tidak ditemukan.
                    Coba gunakan kata kunci lainnya.

                @elseif($aktif)

                    Belum ada lokasi sungai yang sesuai dengan
                    pilihan pencarian dan filter.
                    Silakan ubah atau reset filter.

                @else

                    Data lokasi sungai belum tersedia.

                @endif

            </div>

        @endforelse

    </aside>

</div>

@endsection


{{-- JAVASCRIPT PETA --}}
@push('scripts')

@php

    $mapPoints = $locations->map(function ($location) {

        return [

            'id'       => $location->id,

            'name'     => $location->river_name,

            'district' => $location->district,

            'city'     => $location->city,

            'cat'      => $location->priority_category,

            'priority' => \App\Http\Controllers\SuraTrendController::labelPrioritas(
                $location->priority_category
            ),

            'docs'     => (int) $location->posts_count,

            'lat'      => is_numeric($location->latitude)
                ? (float) $location->latitude
                : null,

            'lng'      => is_numeric($location->longitude)
                ? (float) $location->longitude
                : null,

        ];

    })->values();

@endphp


<script>
document.addEventListener('DOMContentLoaded', function () {

    const mapElement = document.getElementById('full-map');

    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    if (mapElement._leaflet_id) {
        return;
    }


    const points = {{ Illuminate\Support\Js::from($mapPoints) }};

    const warna = {{ Illuminate\Support\Js::from($warnaPrioritas) }};

    const labelPrioritas = {{ Illuminate\Support\Js::from($kategoriPrioritas) }};

    const detailUrl = @json(route('detail', ['id' => '__ID__']));


    // Titik tengah awal peta Surabaya
    const defaultCenter = [-7.2575, 112.7521];


    // Membuat peta
    const map = L.map(mapElement, {

        zoomControl: true,

        scrollWheelZoom: true

    }).setView(defaultCenter, 11);


    // Tampilan peta OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {

        attribution: '&copy; OpenStreetMap contributors',

        maxZoom: 19

    }).addTo(map);


    const validPoints = [];


    // Menampilkan penanda lokasi sungai
    points.forEach(function (point) {

        const latitude = Number(point.lat);

        const longitude = Number(point.lng);


        // Lewati koordinat yang tidak lengkap atau tidak valid
        if (

            point.lat === null ||

            point.lng === null ||

            !Number.isFinite(latitude) ||

            !Number.isFinite(longitude) ||

            latitude < -90 ||

            latitude > 90 ||

            longitude < -180 ||

            longitude > 180 ||

            (latitude === 0 && longitude === 0)

        ) {

            return;

        }


        validPoints.push([latitude, longitude]);


        const isi = warna[point.cat] || '#6b7280';


        // Membuat penanda lokasi
        const marker = L.circleMarker(
            [latitude, longitude],
            {

                radius: 10,

                color: '#ffffff',

                weight: 2,

                fillColor: isi,

                fillOpacity: 0.95

            }
        ).addTo(map);


        // Membuat informasi popup dengan DOM
        const popup = document.createElement('div');


        const riverName = document.createElement('strong');

        riverName.textContent = point.name || 'Lokasi sungai';


        const lokasi = document.createElement('div');

        lokasi.textContent =
            (point.district || 'Kecamatan belum tersedia') +
            ', ' +
            (point.city || 'Surabaya');


        const info = document.createElement('div');

        info.textContent =
            point.docs +
            ' dokumentasi · ' +
            (labelPrioritas[point.cat] || 'Belum dinilai');


        const detailLink = document.createElement('a');

        detailLink.textContent = 'Lihat informasi sungai';

        detailLink.href = detailUrl.replace(
            '__ID__',
            encodeURIComponent(point.id)
        );

        detailLink.style.display = 'inline-block';

        detailLink.style.marginTop = '8px';


        popup.appendChild(riverName);

        popup.appendChild(lokasi);

        popup.appendChild(info);

        popup.appendChild(detailLink);


        marker.bindPopup(popup);

    });


    // Menyesuaikan tampilan peta dengan lokasi yang ditemukan
    if (validPoints.length > 0) {

        map.fitBounds(
            L.latLngBounds(validPoints),
            {
                padding: [30, 30],
                maxZoom: 14
            }
        );

    } else {

        const msg = document.getElementById('map-message');

        if (msg) {

            msg.className = 'st-notice';

            msg.textContent = points.length > 0

                ? 'Lokasi sungai yang ditemukan belum memiliki koordinat, sehingga belum dapat ditampilkan pada peta.'

                : 'Belum ada lokasi sungai yang tersedia untuk ditampilkan pada peta.';

        }

    }


    // Menyesuaikan ukuran peta
    requestAnimationFrame(function () {

        map.invalidateSize();

    });


    window.addEventListener('resize', function () {

        map.invalidateSize();

    });

});
</script>

@endpush
