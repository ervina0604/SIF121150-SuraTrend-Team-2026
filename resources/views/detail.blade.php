
@extends('layout')

@section('title', 'Detail Informasi Sungai')

@php
    $warnaNada = [
        'negative' => '#dc2626',
        'neutral' => '#f59e0b',
        'positive' => '#16a34a'
    ];

    $labelNada = [
        'negative' => 'Berisi Keluhan',
        'neutral' => 'Berisi Informasi',
        'positive' => 'Berisi Kabar Baik'
    ];

    $warnaClip = [
        'Sesuai' => '#16a34a',
        'Kurang sesuai' => '#f59e0b',
        'Tidak sesuai' => '#dc2626'
    ];

    $labelClip = [
        'Sesuai' => 'Foto sesuai dengan keterangan',
        'Kurang sesuai' => 'Foto kurang sesuai dengan keterangan',
        'Tidak sesuai' => 'Foto tidak sesuai dengan keterangan'
    ];

    $warnaPrioritas = [
        'Tinggi' => '#dc2626',
        'Sedang' => '#f59e0b',
        'Rendah' => '#16a34a',
        'Data tidak lengkap' => '#9ca3af'
    ];

    $urlGambar = fn ($path) => asset(ltrim((string) $path, '/'));

    $totalNada = array_sum($nada);
    $totalClip = $clipDist->sum();

    $fotoUtama = $location->main_image_path ?: optional($gallery->first())->path;
@endphp

@push('styles')
<style>
    .st-analysis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 14px;
        margin: 20px 0;
    }

    .st-bar {
        display: flex;
        height: 16px;
        border-radius: 999px;
        overflow: hidden;
        background: #e5e7eb;
        margin: 8px 0 10px;
    }

    .st-row {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        font-size: .9rem;
        padding: 5px 0;
    }

    .st-doc-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 14px;
    }

    .st-doc img {
        width: 100%;
        height: 150px;
        object-fit: cover;
        border-radius: 10px;
        background: #f1f5f9;
        display: block;
    }

    .st-doc .meta {
        font-size: .8rem;
        color: #64748b;
        margin: 6px 0 2px;
    }

    .st-doc p {
        font-size: .88rem;
        margin: 2px 0;
    }

    .st-crit {
        width: 100%;
        border-collapse: collapse;
        font-size: .85rem;
        margin-top: 8px;
    }

    .st-crit th,
    .st-crit td {
        padding: 7px 5px;
        border-bottom: 1px solid #f1f5f9;
        text-align: left;
    }

    .st-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }

    .st-explanation {
        background: #f8fafc;
        border-left: 3px solid #0f766e;
        padding: 10px 12px;
        border-radius: 6px;
        color: #475569;
        font-size: .86rem;
        line-height: 1.6;
        margin-top: 12px;
    }
</style>
@endpush

@section('content')

{{-- TOMBOL KEMBALI --}}
<a class="back-link" href="{{ route('map') }}">← Kembali ke peta sungai</a>

{{-- HEADER DETAIL --}}
<div class="detail-heading">
    <span class="eyebrow">INFORMASI LOKASI SUNGAI</span>

    <h1>{{ $location->river_name }}</h1>

    <p>
        {{ $location->district ?: 'Kecamatan belum tersedia' }},
        {{ $location->city ?: 'Kota belum tersedia' }}
    </p>
</div>

{{-- FOTO DAN INFORMASI UMUM (UC-03) --}}
<div class="detail-grid">

    <section class="panel detail-photo">

        <div class="detail-main-image">
            @if($fotoUtama)
                <a href="{{ $urlGambar($fotoUtama) }}"
                   data-lightbox
                   data-caption="Dokumentasi {{ $location->river_name }}">

                    <img
                        src="{{ $urlGambar($fotoUtama) }}"
                        alt="Dokumentasi {{ $location->river_name }}">
                </a>
            @else
                <div class="photo-placeholder">
                    <span>Foto dokumentasi sungai belum tersedia</span>
                </div>
            @endif
        </div>

        @if($gallery->count() > 1)
            <div class="gallery-strip">
                @foreach($gallery->take(8) as $item)
                    <a
                        href="{{ $urlGambar($item->path) }}"
                        data-lightbox
                        data-caption="{{ \Illuminate\Support\Str::limit($item->caption, 160) }}"
                        title="{{ \Illuminate\Support\Str::limit($item->caption, 80) }}">

                        <img
                            src="{{ $urlGambar($item->path) }}"
                            alt="Dokumentasi {{ $location->river_name }}"
                            loading="lazy">
                    </a>
                @endforeach
            </div>
        @endif

    </section>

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

            <dt>Koordinat lokasi</dt>
            <dd>
                @if(is_numeric($location->latitude) && is_numeric($location->longitude) && !((float) $location->latitude === 0.0 && (float) $location->longitude === 0.0))
                    {{ $location->latitude }}, {{ $location->longitude }}
                @else
                    Belum tersedia
                @endif
            </dd>

            <dt>Jumlah dokumentasi</dt>
            <dd>{{ number_format($totalDok) }}</dd>

            <dt>Dokumentasi terbaru</dt>
            <dd>
                @php
                    $terbaru = $posts->first(fn ($p) => $p->upload_date);
                @endphp

                {{ $terbaru
                    ? \Carbon\Carbon::parse($terbaru->upload_date)->locale('id')->translatedFormat('d F Y')
                    : 'Belum tersedia' }}
            </dd>

        </dl>

        @if($isu->isNotEmpty())
            <div class="st-chips">
                @foreach($isu as $nama => $jml)
                    <span class="st-chip" style="background:#475569">
                        {{ $nama }} ({{ $jml }})
                    </span>
                @endforeach
            </div>

            <small class="st-muted">
                Kategori permasalahan dikenali berdasarkan kata kunci
                dalam keterangan dokumentasi.
            </small>
        @endif

    </section>

</div>

{{-- HASIL INFORMASI DAN ANALISIS --}}
<div class="st-analysis">

    {{-- UC-10: ISI DOKUMENTASI --}}
    <section class="panel">

        <div class="panel-head">
            <h2>Apa yang Disampaikan tentang Sungai?</h2>
        </div>

        <p class="st-note">
            Bagian ini menunjukkan kecenderungan isi keterangan
            dokumentasi, apakah berisi keluhan, informasi, atau kabar baik.
        </p>

        @if($totalNada > 0)

            <div class="st-bar">
                @foreach(\App\Http\Controllers\SuraTrendController::NADA as $kode => $judul)
                    @if(($nada[$kode] ?? 0) > 0)
                        <div
                            title="{{ $labelNada[$kode] ?? $judul }}: {{ $nada[$kode] }}"
                            style="width:{{ $nada[$kode] / $totalNada * 100 }}%;background:{{ $warnaNada[$kode] }}">
                        </div>
                    @endif
                @endforeach
            </div>

            @foreach(\App\Http\Controllers\SuraTrendController::NADA as $kode => $judul)
                <div class="st-row">
                    <span>
                        <i class="dot" style="background:{{ $warnaNada[$kode] }}"></i>
                        {{ $labelNada[$kode] ?? $judul }}
                    </span>

                    <b>
                        {{ round(($nada[$kode] ?? 0) / $totalNada * 100) }}%
                        ({{ number_format($nada[$kode] ?? 0) }})
                    </b>
                </div>
            @endforeach

            <div class="st-explanation">
                Hasil ini menggambarkan isi pembicaraan dalam dokumentasi,
                bukan hasil pemeriksaan langsung terhadap kondisi air sungai.
            </div>

        @else
            <p class="muted">
                Informasi pengelompokan dokumentasi belum tersedia untuk sungai ini.
            </p>
        @endif

    </section>

    {{-- UC-11: KESESUAIAN FOTO DAN KETERANGAN --}}
    <section class="panel">

        <div class="panel-head">
            <h2>Kesesuaian Foto dan Keterangan</h2>
        </div>

        <p class="st-note">
            Bagian ini menunjukkan perkiraan kesesuaian antara foto
            dokumentasi dengan keterangan yang menyertainya.
        </p>

        @if($totalClip > 0)

            <div class="st-bar">
                @foreach($warnaClip as $kat => $w)
                    @if(($clipDist[$kat] ?? 0) > 0)
                        <div
                            title="{{ $labelClip[$kat] ?? $kat }}: {{ $clipDist[$kat] }}"
                            style="width:{{ $clipDist[$kat] / $totalClip * 100 }}%;background:{{ $w }}">
                        </div>
                    @endif
                @endforeach
            </div>

            @foreach($warnaClip as $kat => $w)
                <div class="st-row">
                    <span>
                        <i class="dot" style="background:{{ $w }}"></i>
                        {{ $labelClip[$kat] ?? $kat }}
                    </span>

                    <b>
                        {{ number_format($clipDist[$kat] ?? 0) }} foto
                    </b>
                </div>
            @endforeach

            <div class="st-explanation">
                Hasil ini merupakan perkiraan otomatis mengenai kecocokan
                foto dan keterangannya, bukan penilaian mutlak.
            </div>

        @else
            <p class="muted">
                Informasi kesesuaian foto dan keterangan belum tersedia untuk sungai ini.
            </p>
        @endif

    </section>

    {{-- UC-12: URUTAN PRIORITAS --}}
    <section class="panel">

        <div class="panel-head">
            <h2>Tingkat Prioritas Perhatian</h2>
        </div>

        <p class="st-note">
            Bagian ini menunjukkan posisi sungai berdasarkan hasil
            penilaian dari faktor-faktor yang digunakan dalam sistem.
        </p>

        @if($saw && $saw->priority_category !== 'Data tidak lengkap' && $saw->rank !== null)

            <div style="margin:4px 0 8px">
                <span
                    class="st-chip"
                    style="background:{{ $warnaPrioritas[$saw->priority_category] ?? '#6b7280' }};font-size:.9rem;padding:4px 14px">

                    {{ \App\Http\Controllers\SuraTrendController::labelPrioritas($saw->priority_category) }}
                </span>
            </div>

            <div class="st-row">
                <span>Urutan prioritas</span>
                <b>{{ $saw->rank }}</b>
            </div>

            <div class="st-row">
                <span>Nilai penilaian</span>
                <b>
                    {{ number_format((float) $saw->preference_value, 4, ',', '.') }}
                </b>
            </div>

            @if($sawDetail->isNotEmpty())

                <table class="st-crit">
                    <thead>
                        <tr>
                            <th>Faktor Penilaian</th>
                            <th>Bobot</th>
                            <th>Nilai</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($sawDetail as $k)
                            <tr>
                                <td>{{ $k->criteria_name }}</td>

                                <td>
                                    {{ number_format((float) $k->weight, 2, ',', '.') }}
                                </td>

                                <td>
                                    {{ $k->normalized_value !== null
                                        ? number_format((float) $k->normalized_value, 2, ',', '.')
                                        : '–' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            @endif

            <div class="st-explanation">
                Urutan ini disusun berdasarkan faktor penilaian dan
                dokumentasi yang tersedia. Hasilnya bukan pengukuran
                langsung terhadap tingkat pencemaran atau kualitas air sungai.
            </div>

        @elseif($saw)

            <p class="muted">
                Data belum mencukupi untuk menentukan urutan prioritas
                sungai ini ({{ number_format($saw->document_count) }} dokumentasi).
            </p>

        @else

            <p class="muted">
                Informasi tingkat prioritas belum tersedia untuk sungai ini.
            </p>

        @endif

    </section>

</div>

{{-- DOKUMENTASI VISUAL (UC-09) --}}
<section class="panel">

    <div class="panel-head">
        <h2>Foto dan Dokumentasi Sungai</h2>
        <span class="pill">{{ $gallery->count() }} foto</span>
    </div>

    <p class="st-note">
        Berikut kumpulan foto dokumentasi yang tersedia untuk sungai ini.
        Pilih foto untuk melihat tampilannya dalam ukuran lebih besar.
    </p>

    @if($gallery->isNotEmpty())

        <div class="st-doc-grid">

            @foreach($gallery as $item)

                <article class="st-doc">

                    <a
                        href="{{ $urlGambar($item->path) }}"
                        data-lightbox
                        data-caption="{{ \Illuminate\Support\Str::limit($item->caption, 200) }}">

                        <img
                            src="{{ $urlGambar($item->path) }}"
                            alt="Dokumentasi {{ $location->river_name }}"
                            loading="lazy">
                    </a>

                    <div class="meta">
                        {{ $item->date
                            ? \Carbon\Carbon::parse($item->date)->locale('id')->translatedFormat('d M Y')
                            : 'Tanggal belum tersedia' }}

                        · {{ $item->source ?: 'Sumber belum tersedia' }}
                    </div>

                    <p>
                        {{ \Illuminate\Support\Str::limit($item->caption, 100) }}
                    </p>

                </article>

            @endforeach

        </div>

    @else

        <p class="muted">
            Foto dokumentasi belum tersedia untuk sungai ini.
        </p>

    @endif

</section>

{{-- RIWAYAT INFORMASI --}}
<section class="panel history-panel" style="margin-top:20px">

    <div class="panel-head">
        <h2>Riwayat Informasi Sungai</h2>

        <span class="pill">
            {{ $posts->count() }} dari {{ number_format($totalDok) }} dokumentasi
        </span>
    </div>

    <p class="st-note">
        Riwayat ini menampilkan informasi yang pernah dikumpulkan,
        termasuk tanggal, sumber, keterangan, dan hasil pengelompokan
        dokumentasi apabila tersedia.
    </p>

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Sumber Informasi</th>
                    <th>Keterangan</th>
                    <th>Isi Dokumentasi</th>
                    <th>Kesesuaian Foto</th>
                </tr>
            </thead>

            <tbody>

                @forelse($posts as $post)

                    <tr>

                        <td>
                            {{ $post->upload_date
                                ? \Carbon\Carbon::parse($post->upload_date)->locale('id')->translatedFormat('d M Y')
                                : '-' }}
                        </td>

                        <td>
                            {{ $post->author_or_source_name ?: ucfirst($post->source_type ?? '-') }}

                            @if($post->source_url)
                                <a
                                    href="{{ $post->source_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer">
                                    ↗
                                </a>
                            @endif
                        </td>

                        <td>
                            {{ \Illuminate\Support\Str::limit($post->caption ?? 'Tidak ada keterangan', 100) }}
                        </td>

                        <td>
                            @if($post->sentiment_label && isset(\App\Http\Controllers\SuraTrendController::NADA[$post->sentiment_label]))

                                <span
                                    class="st-chip"
                                    style="background:{{ $warnaNada[$post->sentiment_label] }}">

                                    {{ $labelNada[$post->sentiment_label] ?? \App\Http\Controllers\SuraTrendController::NADA[$post->sentiment_label] }}
                                </span>

                            @else

                                <span class="muted">Belum tersedia</span>

                            @endif
                        </td>

                        <td>
                            @if($post->clip_label)

                                <span
                                    class="st-chip"
                                    style="background:{{ $warnaClip[$post->clip_label] ?? '#6b7280' }}">

                                    {{ $labelClip[$post->clip_label] ?? $post->clip_label }}
                                </span>

                            @else

                                <span class="muted">
                                    {{ $images->has($post->id) ? 'Belum tersedia' : 'Tidak memiliki foto' }}
                                </span>

                            @endif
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
