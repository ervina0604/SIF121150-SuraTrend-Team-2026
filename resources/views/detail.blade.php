
@extends('layout')

@section('title', 'Detail Sungai')

@section('content')

{{-- TOMBOL KEMBALI --}}
<a class="back-link" href="{{ route('map') }}">
    ← Kembali ke peta
</a>


{{-- HEADER DETAIL --}}
<div class="detail-heading">
    <span class="eyebrow">DETAIL LOKASI</span>

    <h1>{{ $location->river_name }}</h1>

    <p>
        {{ $location->district ?: 'Kecamatan belum tersedia' }},
        {{ $location->city ?: 'Kota belum tersedia' }}
    </p>
</div>


{{-- INFORMASI DAN ANALISIS --}}
<div class="detail-grid">

    {{-- FOTO DAN GALERI --}}
    <section class="panel detail-photo">

        <div class="detail-main-image">
            @if($location->main_image_path)
                <img
                    src="{{ asset('storage/' . $location->main_image_path) }}"
                    alt="Dokumentasi {{ $location->river_name }}"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >

                <div class="photo-placeholder" style="display:none;">
                    <span>Foto utama tidak tersedia</span>
                </div>
            @else
                <div class="photo-placeholder">
                    <span>Dokumentasi sungai belum tersedia</span>
                </div>
            @endif
        </div>


        {{-- GALERI FOTO --}}
        @if($gallery->isNotEmpty())
            <div class="gallery-strip">
                @foreach($gallery as $image)
                    <a
                        href="{{ asset('storage/' . $image->image_path) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="{{ $image->caption ?: 'Dokumentasi sungai' }}"
                    >
                        <img
                            src="{{ asset('storage/' . $image->image_path) }}"
                            alt="{{ $image->caption ?: 'Dokumentasi ' . $location->river_name }}"
                            loading="lazy"
                            onerror="this.style.display='none';"
                        >
                    </a>
                @endforeach
            </div>
        @else
            <p class="muted gallery-empty">
                Belum ada dokumentasi tambahan untuk lokasi ini.
            </p>
        @endif

    </section>


    {{-- INFORMASI UMUM DAN HASIL ANALISIS --}}
    <section class="panel">

        <div class="panel-head">
            <h2>Informasi Umum</h2>
        </div>

        <dl class="info-list">

            <dt>Nama sungai</dt>
            <dd>{{ $location->river_name }}</dd>

            <dt>Kecamatan</dt>
            <dd>{{ $location->district ?: 'Belum tersedia' }}</dd>

            <dt>Kota</dt>
            <dd>{{ $location->city ?: 'Belum tersedia' }}</dd>

            <dt>Koordinat</dt>
            <dd>
                @if($location->latitude !== null && $location->longitude !== null)
                    {{ $location->latitude }}, {{ $location->longitude }}
                @else
                    Belum tersedia
                @endif
            </dd>

            <dt>Sumber gambar utama</dt>
            <dd>
                {{ $location->main_image_path ?: 'Belum tersedia' }}
            </dd>

        </dl>


        {{-- HASIL ANALISIS --}}
        <div class="panel-head analysis-head">
            <h2>Hasil Analisis</h2>
        </div>

        @if($posts->isNotEmpty())

            @php
                $latestAnalysis = $posts->first();
            @endphp

            <div class="analysis-row">
                <span>Sentimen</span>
                <b>
                    {{ ucfirst($latestAnalysis->sentiment_label ?? 'Belum dianalisis') }}
                </b>
            </div>

            <div class="analysis-row">
                <span>Kesesuaian gambar-caption (CLIP)</span>
                <b>
                    {{ $latestAnalysis->relevance_score !== null
                        ? number_format((float) $latestAnalysis->relevance_score, 2)
                        : 'Belum dianalisis' }}
                </b>
            </div>

            <div class="analysis-row">
                <span>Prioritas (SAW)</span>
                <b>
                    {{ $latestAnalysis->priority_level ?? 'Belum dihitung' }}
                </b>
            </div>

        @else

            <p class="muted">
                Hasil analisis akan ditampilkan setelah data posting diproses.
            </p>

        @endif

    </section>

</div>


{{-- RIWAYAT INFORMASI --}}
<section class="panel history-panel">

    <div class="panel-head">
        <h2>Riwayat Informasi</h2>

        <span class="pill">
            {{ $posts->count() }} data
        </span>
    </div>


    <div class="table-wrap">

        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Sumber</th>
                    <th>Informasi</th>
                    <th>Sentimen</th>
                    <th>Prioritas</th>
                </tr>
            </thead>

            <tbody>

                @forelse($posts as $post)

                    <tr>

                        <td>
                            @if($post->upload_date)
                                {{ \Carbon\Carbon::parse($post->upload_date)->format('d M Y') }}
                            @else
                                -
                            @endif
                        </td>

                        <td>
                            {{ ucfirst($post->source_type ?? '-') }}
                        </td>

                        <td>
                            {{ \Illuminate\Support\Str::limit($post->caption ?? 'Tidak ada keterangan', 100) }}
                        </td>

                        <td>
                            {{ ucfirst($post->sentiment_label ?? 'Belum dianalisis') }}
                        </td>

                        <td>
                            <span class="tag tag-blue">
                                {{ $post->priority_level ?? 'Belum dihitung' }}
                            </span>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="muted">
                            Belum ada riwayat informasi untuk lokasi sungai ini.
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>

    </div>

</section>

@endsection