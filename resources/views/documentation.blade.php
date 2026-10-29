@extends('suratrend.layout')
@section('title', 'Dokumentasi')
@section('content')
<div class="page-heading"><span class="eyebrow">GALERI VISUAL</span><h1>Dokumentasi Kondisi Sungai</h1><p>Kumpulan gambar yang tersimpan dan dikaitkan dengan lokasi sungai.</p></div>
<form class="filter-bar" action="{{ route('documentation') }}" method="GET">
    <select name="location_id"><option value="">Semua lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected((string)request('location_id')===(string)$location->id)>{{ $location->river_name }}</option>@endforeach</select>
    <button type="submit">Cari</button>
</form>
<div class="gallery-grid">
@forelse($gallery as $image)
    <article class="gallery-card">
        <a href="{{ route('map') }}"><img src="{{ asset('storage/'.$image->image_path) }}" alt="{{ $image->caption }}" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"><div class="gallery-placeholder">≈</div></a>
        <div class="gallery-copy"><b>{{ $image->river_name }}</b><p>{{ $image->caption ?: 'Dokumentasi kondisi sungai' }}</p><small>{{ $image->district }}, {{ $image->city }}</small></div>
    </article>
@empty
    <div class="empty-state">Belum ada dokumentasi gambar. Setelah gambar ditambahkan ke galeri lokasi, gambar akan muncul di sini.</div>
@endforelse
</div>
<div class="pagination-wrap">{{ $gallery->links() }}</div>
@endsection
