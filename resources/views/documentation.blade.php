
@extends('layout')

@section('title', 'Dokumentasi')

@section('content')

{{-- HEADER HALAMAN --}}
<div class="page-heading">
    <span class="eyebrow">GALERI VISUAL</span>
    <h1>Dokumentasi Kondisi Sungai</h1>
    <p>
        Kumpulan dokumentasi visual yang tersimpan dan dikaitkan
        dengan lokasi sungai di Surabaya.
    </p>
</div>


{{-- FILTER LOKASI --}}
<form
    class="filter-bar"
    action="{{ route('documentation') }}"
    method="GET"
>
    <select name="location_id" aria-label="Pilih lokasi sungai">
        <option value="">Semua lokasi</option>

        @foreach($locations as $location)
            <option
                value="{{ $location->id }}"
                @selected((string) request('location_id') === (string) $location->id)
            >
                {{ $location->river_name }}
            </option>
        @endforeach
    </select>

    <button type="submit">Cari</button>

    @if(request()->filled('location_id'))
        <a href="{{ route('documentation') }}" class="filter-reset">
            Reset
        </a>
    @endif
</form>


{{-- GALERI DOKUMENTASI --}}
<div class="gallery-grid">

    @forelse($gallery as $image)

        <article class="gallery-card">

            <div class="gallery-image">

                @php
                    $imageUrl = asset('storage/' . ltrim($image->image_path ?? '', '/'));
                @endphp

                <a
                    href="{{ $imageUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="gallery-image-link"
                    aria-label="Lihat gambar dokumentasi {{ $image->river_name }}"
                >
                    <img
                        src="{{ $imageUrl }}"
                        alt="{{ $image->caption ?: 'Dokumentasi ' . $image->river_name }}"
                        loading="lazy"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                    >

                    <div class="gallery-placeholder" style="display:none;">
                        <span>Gambar tidak tersedia</span>
                    </div>
                </a>

            </div>


            {{-- INFORMASI GAMBAR --}}
            <div class="gallery-copy">

                <b>{{ $image->river_name }}</b>

                <p>
                    {{ $image->caption ?: 'Dokumentasi kondisi sungai' }}
                </p>

                <small>
                    {{ $image->district ?: '-' }},
                    {{ $image->city ?: 'Surabaya' }}
                </small>

            </div>

        </article>

    @empty

        <div class="empty-state">
            @if(request()->filled('location_id'))
                Belum ada dokumentasi gambar untuk lokasi sungai yang dipilih.
            @else
                Belum ada dokumentasi gambar. Dokumentasi yang telah
                ditambahkan ke galeri lokasi sungai akan muncul di sini.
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
