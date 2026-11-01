@extends('layout')
@section('title', 'Peta Sungai')
@section('content')
<div class="page-heading"><span class="eyebrow">JELAJAHI LOKASI</span><h1>Peta Kondisi Sungai</h1><p>Jelajahi lokasi sungai dan buka detail informasi yang tersedia.</p></div>
<form class="filter-bar" method="GET" action="{{ route('map') }}">
    <input name="search" value="{{ request('search') }}" placeholder="⌕ Cari sungai atau lokasi...">
    <select name="district"><option value="">Semua kecamatan</option>@foreach($districts as $district)<option value="{{ $district }}" @selected(request('district')===$district)>{{ $district }}</option>@endforeach</select>
    <button>Filter</button>
</form>
<div class="map-layout">
    <div id="full-map" class="map-large"></div>
    <aside class="location-list">
        <h2>Lokasi Sungai <span class="count">{{ $locations->count() }}</span></h2>
        @forelse($locations as $location)
            <a class="location-card" href="{{ route('detail', $location->id) }}">
                <span class="mini-pin">⌖</span><div class="row-main"><b>{{ $location->river_name }}</b><small>{{ $location->district }}, {{ $location->city }}</small><small>{{ $location->latitude }}, {{ $location->longitude }}</small></div><span class="arrow">›</span>
            </a>
        @empty
            <div class="empty-state">Lokasi belum tersedia.</div>
        @endforelse
    </aside>
</div>
@endsection
@push('scripts')
<script>
@php
    $mapPoints = $locations->map(function ($l) {
        return [
            'id' => $l->id,
            'name' => $l->river_name,
            'district' => $l->district,
            'lat' => (float) $l->latitude,
            'lng' => (float) $l->longitude,
        ];
    })->values();
@endphp

const points = {{ Illuminate\Support\Js::from($mapPoints) }};
const map = L.map('full-map').setView([-7.2575,112.7521], 11);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
points.forEach(p => { if (p.lat && p.lng) L.marker([p.lat,p.lng]).addTo(map).bindPopup(`<b>${p.name}</b><br>${p.district}<br><a href="/sungai/${p.id}">Lihat detail</a>`); });
if(points.length && points.some(p=>p.lat && p.lng)){ map.fitBounds(points.filter(p=>p.lat&&p.lng).map(p=>[p.lat,p.lng]),{padding:[30,30],maxZoom:13}); }
</script>
@endpush
