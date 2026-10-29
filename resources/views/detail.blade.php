@extends('suratrend.layout')
@section('title', 'Detail Sungai')
@section('content')
<a class="back-link" href="{{ route('map') }}">← Kembali ke peta</a>
<div class="detail-heading"><span class="eyebrow">DETAIL LOKASI</span><h1>{{ $location->river_name }}</h1><p>{{ $location->district }}, {{ $location->city }}</p></div>
<div class="detail-grid">
    <section class="panel detail-photo">
        @if($location->main_image_path)
            <img src="{{ asset('storage/'.$location->main_image_path) }}" alt="Foto {{ $location->river_name }}">
        @else
            <div class="photo-placeholder">≈<span>Dokumentasi sungai</span></div>
        @endif
        <div class="gallery-strip">@foreach($gallery as $image)<img src="{{ asset('storage/'.$image->image_path) }}" alt="{{ $image->caption }}">@endforeach</div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Informasi Umum</h2></div>
        <dl class="info-list"><dt>Nama sungai</dt><dd>{{ $location->river_name }}</dd><dt>Kecamatan</dt><dd>{{ $location->district }}</dd><dt>Kota</dt><dd>{{ $location->city }}</dd><dt>Koordinat</dt><dd>{{ $location->latitude }}, {{ $location->longitude }}</dd><dt>Sumber gambar utama</dt><dd>{{ $location->main_image_path ?: 'Belum tersedia' }}</dd></dl>
        <div class="panel-head analysis-head"><h2>Hasil Analisis</h2></div>
        @forelse($posts as $post)
            <div class="analysis-row"><span>Sentimen</span><b>{{ ucfirst($post->sentiment_label ?? 'Belum dianalisis') }}</b></div>
            <div class="analysis-row"><span>Kesesuaian gambar-caption (CLIP)</span><b>{{ $post->relevance_score ?? 'Belum dianalisis' }}</b></div>
            <div class="analysis-row"><span>Prioritas (SAW)</span><b>{{ $post->priority_level ?? 'Belum dihitung' }}</b></div>
            @break
        @empty
            <p class="muted">Hasil analisis akan tampil setelah data posting diproses.</p>
        @endforelse
    </section>
</div>
<section class="panel history-panel"><div class="panel-head"><h2>Riwayat Informasi</h2><span class="pill">{{ $posts->count() }} data</span></div>
    <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Sumber</th><th>Informasi</th><th>Sentimen</th><th>Prioritas</th></tr></thead><tbody>
    @forelse($posts as $post)<tr><td>{{ \Carbon\Carbon::parse($post->upload_date)->format('d M Y') }}</td><td>{{ ucfirst($post->source_type) }}</td><td>{{ \Illuminate\Support\Str::limit($post->caption, 100) }}</td><td>{{ ucfirst($post->sentiment_label ?? 'Belum dianalisis') }}</td><td><span class="tag tag-blue">{{ $post->priority_level ?? 'Belum dihitung' }}</span></td></tr>@empty<tr><td colspan="5" class="muted">Belum ada riwayat informasi.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
