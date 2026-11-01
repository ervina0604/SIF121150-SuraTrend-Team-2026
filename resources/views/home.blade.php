@extends('layout')
@section('title', 'Beranda')
@section('content')
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">MONITORING INFORMASI SUNGAI</span>
        <h1>Informasi Kondisi Sungai<br>di Surabaya</h1>
        <p>Pantau kondisi sungai di Surabaya melalui data digital yang dikumpulkan dari berbagai sumber.</p>
        <form action="{{ route('map') }}" method="GET" class="hero-search">
            <input name="search" placeholder="Cari sungai, lokasi, atau kecamatan...">
            <button>Cari Sungai <span>→</span></button>
        </form>
    </div>
    <div class="hero-photo" role="img" aria-label="Pemandangan sungai Surabaya"></div>
</section>
<section class="stats">
    <article class="stat-card">
        <div class="stat-icon blue">
            <i data-lucide="map-pin"></i>
        </div>
        <div>
            <span>Total Lokasi Sungai</span>
            <strong>{{ number_format($metrics['locations']) }}</strong>
            <small>lokasi terpantau</small>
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
</section></section>
<section class="home-grid">
    <article class="panel map-panel">
        <div class="panel-head"><h2>Peta Persebaran Kondisi Sungai</h2><a href="{{ route('map') }}">Lihat peta lengkap →</a></div>
        <div id="home-map" class="map-small"></div>
        <div class="legend"><span><i class="dot green-dot"></i> Baik</span><span><i class="dot yellow-dot"></i> Sedang</span><span><i class="dot orange-dot"></i> Kurang</span><span><i class="dot red-dot"></i> Buruk</span></div>
    </article>
    <article class="panel chart-panel">
        <div class="panel-head"><h2>Grafik Perkembangan Data</h2><span class="pill">6 bulan terakhir</span></div>
        <canvas id="home-chart" height="210"></canvas>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Lokasi Sungai</h2><a href="{{ route('map') }}">Lihat semua →</a></div>
        @forelse($locations as $location)
            <a class="priority-row" href="{{ route('detail', $location->id) }}">
                <span class="rank">{{ $loop->iteration }}</span>
                <span class="row-main"><b>{{ $location->river_name }}</b><small>{{ $location->district }}, {{ $location->city }}</small></span>
                <span class="tag tag-blue">{{ $location->posts_count }} data</span>
            </a>
        @empty
            <div class="empty-state">Belum ada lokasi sungai. Tambahkan data lokasi untuk mulai menampilkan informasi.</div>
        @endforelse
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Informasi Terbaru</h2><a href="{{ route('documentation') }}">Lihat semua →</a></div>
        @forelse($latest as $post)
            <div class="news-row">
                <div class="news-thumb">≈</div>
                <div class="row-main"><b>{{ $post->river_name ?? 'Lokasi sungai' }}</b><small>{{ $post->district ?? 'Surabaya' }} · {{ \Carbon\Carbon::parse($post->upload_date)->format('d M Y') }}</small><small>{{ \Illuminate\Support\Str::limit($post->caption, 72) }}</small></div>
                <span class="tag {{ ($post->priority_level ?? '') === 'Prioritas Tinggi' ? 'tag-red' : 'tag-green' }}">{{ $post->priority_level ?? 'Belum dinilai' }}</span>
            </div>
        @empty
            <div class="empty-state">Belum ada posting yang tersedia.</div>
        @endforelse
    </article>
</section>
@endsection
@push('scripts')
<script>
@php
    $riverPoints = $locations->map(function ($l) {
        return [
            'id' => $l->id,
            'name' => $l->river_name,
            'lat' => (float) $l->latitude,
            'lng' => (float) $l->longitude,
        ];
    })->values();
@endphp
const riverPoints = {{ Illuminate\Support\Js::from($riverPoints) }};
const homeMap = L.map('home-map').setView([-7.2575, 112.7521], 11);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(homeMap);
riverPoints.forEach(p => { if (p.lat && p.lng) L.marker([p.lat,p.lng]).addTo(homeMap).bindPopup(`<a href="/sungai/${p.id}">${p.name}</a>`); });
const months = @json($chart->pluck('month')->values());
const totals = @json($chart->pluck('total')->values());
new Chart(document.getElementById('home-chart'), {type:'bar',data:{labels:months,datasets:[{label:'Jumlah data',data:totals,backgroundColor:'#1689c7',borderRadius:5}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,grid:{color:'#edf1f6'}},x:{grid:{display:false}}}}});
</script>
@endpush
