
@extends('layout')

@section('title', 'Dokumentasi')

{{-- CSS KHUSUS HALAMAN DOKUMENTASI --}}
@push('styles')
<style>
    /* Memperkecil ikon Previous dan Next pada pagination */
    .pagination-wrap svg {
        width: 18px !important;
        height: 18px !important;
        max-width: 18px !important;
        max-height: 18px !important;
        flex-shrink: 0;
    }

    /* Menjaga posisi ikon di dalam tombol pagination */
    .pagination-wrap a,
    .pagination-wrap button {
        align-items: center;
        justify-content: center;
    }
</style>
@endpush

@php
    $warnaNada = [
        'negative' => '#dc2626',
        'neutral' => '#f59e0b',
        'positive' => '#16a34a'
    ];

    $warnaClip = [
        'Sesuai' => '#16a34a',
        'Kurang sesuai' => '#f59e0b',
        'Tidak sesuai' => '#dc2626'
    ];

    $urlGambar = fn ($path) => asset(ltrim((string) $path, '/'));

    $aktif = request()->filled('location_id') || request()->filled('year');
@endphp

@section('content')

{{-- HEADER HALAMAN --}}
<div class="page-heading">
    <span class="eyebrow">GALERI VISUAL</span>

    <h1>Dokumentasi Kondisi Sungai</h1>

    <p>
        Kumpulan dokumentasi visual yang dikaitkan dengan lokasi sungai di Surabaya,
        lengkap dengan caption, tanggal, dan sumber informasi.
    </p>
</div>


{{-- FILTER DOKUMENTASI --}}
<form class="filter-bar st-filters"
      action="{{ route('documentation') }}"
      method="GET">

    <select name="location_id" aria-label="Pilih sungai">
        <option value="">Semua sungai</option>

        @foreach($locations as $location)
            <option value="{{ $location->id }}"
                @selected((string) request('location_id') === (string) $location->id)>
                {{ $location->river_name }}
            </option>
        @endforeach
    </select>

    <select name="year" aria-label="Pilih tahun">
        <option value="">Semua tahun</option>

        @foreach($years as $y)
            <option value="{{ $y }}"
                @selected((string) request('year') === (string) $y)>
                {{ $y }}
            </option>
        @endforeach
    </select>

    <button type="submit">Terapkan</button>

    @if($aktif)
        <a href="{{ route('documentation') }}" class="filter-reset">
            Reset
        </a>
    @endif
</form>


{{-- NOTIFIKASI --}}
@if($notice)
    <div class="st-notice" role="alert">
        {{ $notice }}
    </div>
@endif


{{-- GALERI DOKUMENTASI (UC-09) --}}
<div class="gallery-grid">

    @forelse($gallery as $item)

        <article class="gallery-card">

            {{-- GAMBAR DOKUMENTASI --}}
            <div class="gallery-image">
                <a
                    href="{{ $urlGambar($item->local_image_path) }}"
                    data-lightbox
                    data-caption="{{ \Illuminate\Support\Str::limit($item->caption, 200) }}"
                    class="gallery-image-link"
                    aria-label="Perbesar gambar dokumentasi {{ $item->river_name }}"
                >
                    <img
                        src="{{ $urlGambar($item->local_image_path) }}"
                        alt="Dokumentasi {{ $item->river_name ?: 'sungai' }}"
                        loading="lazy"
                    >
                </a>
            </div>


            {{-- INFORMASI DOKUMENTASI --}}
            <div class="gallery-copy">

                <b>
                    {{ $item->river_name ?: 'Sungai belum teridentifikasi' }}
                </b>

                <p>
                    {{ \Illuminate\Support\Str::limit(
                        $item->caption ?: 'Dokumentasi kondisi sungai',
                        140
                    ) }}
                </p>

                {{-- TANGGAL DAN SUMBER --}}
                <small>
                    {{ $item->upload_date
                        ? \Carbon\Carbon::parse($item->upload_date)
                            ->locale('id')
                            ->translatedFormat('d M Y')
                        : 'Tanggal belum tersedia'
                    }}

                    · {{ $item->author_or_source_name ?: 'Sumber belum tersedia' }}

                    @if($item->source_url)
                        <a
                            href="{{ $item->source_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            sumber ↗
                        </a>
                    @endif
                </small>


                {{-- HASIL ANALISIS SENTIMEN DAN CLIP --}}
                <small style="display:block;margin-top:6px;">

                    @if(
                        $item->sentiment_label &&
                        isset(\App\Http\Controllers\SuraTrendController::NADA[$item->sentiment_label])
                    )
                        <span
                            class="st-chip"
                            style="background:{{ $warnaNada[$item->sentiment_label] }}"
                        >
                            {{ \App\Http\Controllers\SuraTrendController::NADA[$item->sentiment_label] }}
                        </span>
                    @endif

                    @if($item->clip_label)
                        <span
                            class="st-chip"
                            style="background:{{ $warnaClip[$item->clip_label] ?? '#6b7280' }}"
                        >
                            Gambar {{ strtolower($item->clip_label) }}
                        </span>
                    @endif

                </small>


                {{-- LINK DETAIL SUNGAI --}}
                @if($item->river_id)
                    <small style="display:block;margin-top:6px;">
                        <a href="{{ route('detail', $item->river_id) }}">
                            Lihat detail sungai →
                        </a>
                    </small>
                @endif

            </div>

        </article>

    @empty

        {{-- KONDISI GALERI KOSONG --}}
        <div class="empty-state">

            @if($aktif)
                Dokumentasi visual belum tersedia untuk sungai atau tahun yang dipilih.
            @else
                Dokumentasi visual belum tersedia.
            @endif

        </div>

    @endforelse

</div>


{{-- PAGINATION --}}
@if($gallery->hasPages())
    <div class="pagination-wrap">
        {{ $gallery->links() }}
    </div>
@endif

@endsection
