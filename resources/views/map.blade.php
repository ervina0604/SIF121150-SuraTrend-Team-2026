
@extends('layout')

@section('title', 'Peta Sungai')

@section('content')

{{-- HEADER HALAMAN --}}
<div class="page-heading">
    <span class="eyebrow">JELAJAHI LOKASI</span>
    <h1>Peta Kondisi Sungai</h1>
    <p>
        Jelajahi persebaran lokasi sungai di Surabaya dan buka
        detail informasi yang tersedia pada setiap lokasi.
    </p>
</div>

{{-- FILTER PENCARIAN --}}
<form
    class="filter-bar"
    method="GET"
    action="{{ route('map') }}"
    role="search"
>
    <input
        type="search"
        name="search"
        value="{{ request('search') }}"
        placeholder="Cari sungai atau lokasi..."
        aria-label="Cari sungai atau lokasi"
    >

    <select name="district" aria-label="Pilih kecamatan">
        <option value="">Semua kecamatan</option>

        @foreach($districts as $district)
            <option
                value="{{ $district }}"
                @selected((string) request('district') === (string) $district)
            >
                {{ $district }}
            </option>
        @endforeach
    </select>

    <button type="submit">Filter</button>

    @if(request()->filled('search') || request()->filled('district'))
        <a href="{{ route('map') }}" class="filter-reset">
            Reset
        </a>
    @endif
</form>

{{-- PETA DAN DAFTAR LOKASI --}}
<div class="map-layout">

    {{-- PETA LEAFLET --}}
    <section class="map-container" aria-label="Peta persebaran sungai">
        <div id="full-map" class="map-large"></div>
    </section>

    {{-- DAFTAR LOKASI SUNGAI --}}
    <aside class="location-list">

        <h2>
            Lokasi Sungai
            <span class="count">{{ $locations->count() }}</span>
        </h2>

        @forelse($locations as $location)

            <a
                class="location-card"
                href="{{ route('detail', $location->id) }}"
            >
                <span class="mini-pin" aria-hidden="true">⌖</span>

                <div class="row-main">
                    <b>{{ $location->river_name }}</b>

                    <small>
                        {{ $location->district ?: 'Kecamatan belum tersedia' }},
                        {{ $location->city ?: 'Kota belum tersedia' }}
                    </small>

                    <small>
                        @if(is_numeric($location->latitude) && is_numeric($location->longitude))
                            {{ $location->latitude }},
                            {{ $location->longitude }}
                        @else
                            Koordinat belum tersedia
                        @endif
                    </small>

                    @if(!empty($location->priority_level))
                        <small>
                            Prioritas: {{ $location->priority_level }}
                        </small>
                    @endif
                </div>

                <span class="arrow" aria-hidden="true">›</span>
            </a>

        @empty

            <div class="empty-state">
                Tidak ada lokasi sungai yang ditemukan.
                Coba ubah kata kunci pencarian atau filter kecamatan.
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
            'id' => $location->id,
            'name' => $location->river_name,
            'district' => $location->district,
            'city' => $location->city,
            'lat' => is_numeric($location->latitude)
                ? (float) $location->latitude
                : null,
            'lng' => is_numeric($location->longitude)
                ? (float) $location->longitude
                : null,
        ];
    })->values();
@endphp

<script>
document.addEventListener('DOMContentLoaded', function () {

    const mapElement = document.getElementById('full-map');

    // Pastikan elemen peta dan Leaflet tersedia
    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    // Hindari inisialisasi peta berulang
    if (mapElement._leaflet_id) {
        return;
    }

    // DATA LOKASI SUNGAI DARI DATABASE
    const points = {{ Illuminate\Support\Js::from($mapPoints) }};

    // POSISI AWAL PETA SURABAYA
    const defaultCenter = [-7.2575, 112.7521];

    // INISIALISASI PETA
    const map = L.map(mapElement, {
        zoomControl: true,
        scrollWheelZoom: true
    }).setView(defaultCenter, 11);

    // OPENSTREETMAP TILE LAYER
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    // MENAMPUNG KOORDINAT YANG VALID
    const validPoints = [];

    // MENAMPILKAN MARKER SETIAP LOKASI
    points.forEach(function (point) {

        const latitude = Number(point.lat);
        const longitude = Number(point.lng);

        // VALIDASI KOORDINAT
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

        // MEMBUAT MARKER
        const marker = L.marker([
            latitude,
            longitude
        ]).addTo(map);

        // MEMBUAT POPUP DENGAN DOM AGAR TEKS AMAN
        const popup = document.createElement('div');

        const riverName = document.createElement('strong');
        riverName.textContent = point.name || 'Lokasi sungai';

        const district = document.createElement('div');
        district.textContent =
            point.district || 'Kecamatan belum tersedia';

        const city = document.createElement('div');
        city.textContent =
            point.city || 'Kota belum tersedia';

        const detailLink = document.createElement('a');

        detailLink.textContent = 'Lihat detail sungai';
        detailLink.href = @json(route('detail', ['id' => '__ID__']))
            .replace('__ID__', encodeURIComponent(point.id));

        detailLink.style.display = 'inline-block';
        detailLink.style.marginTop = '8px';

        popup.appendChild(riverName);
        popup.appendChild(district);
        popup.appendChild(city);
        popup.appendChild(detailLink);

        marker.bindPopup(popup);

    });

    // MENYESUAIKAN ZOOM BERDASARKAN MARKER
    if (validPoints.length > 0) {

        const bounds = L.latLngBounds(validPoints);

        map.fitBounds(bounds, {
            padding: [30, 30],
            maxZoom: 13
        });

    }

    // MEMPERBAIKI UKURAN PETA SETELAH HALAMAN DIMUAT
    requestAnimationFrame(function () {
        map.invalidateSize();
    });

    // MEMPERBAIKI UKURAN PETA SAAT WINDOW BERUBAH
    window.addEventListener('resize', function () {
        map.invalidateSize();
    });

});
</script>

@endpush
