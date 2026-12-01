
@extends('layout')

@section('title', 'Analisis Informasi Sungai')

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

    $totalNada = array_sum($nada);
    $totalClip = $clipDist->sum();
    $totalIsu = $isu->max();
@endphp

@push('styles')
<style>
    .st-bar {
        display: flex;
        height: 18px;
        border-radius: 999px;
        overflow: hidden;
        background: #e5e7eb;
        margin: 10px 0;
    }

    .st-row {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        font-size: .92rem;
        padding: 5px 0;
    }

    .st-grid2 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .st-note {
        color: #475569;
        font-size: .9rem;
        line-height: 1.6;
        margin: 0 0 10px;
    }

    .st-explanation {
        background: #f8fafc;
        border-left: 3px solid #0f766e;
        padding: 10px 12px;
        border-radius: 6px;
        color: #475569;
        font-size: .88rem;
        line-height: 1.6;
        margin-top: 12px;
    }

    .st-muted {
        color: #64748b;
        font-size: .85rem;
        line-height: 1.6;
    }
</style>
@endpush

@section('content')

<div class="page-heading">
    <span class="eyebrow">INFORMASI SUNGAI</span>
    <h1>Analisis dan Kondisi Informasi Sungai</h1>
    <p>
        Halaman ini menyajikan ringkasan isi dokumentasi sungai,
        kesesuaian foto dengan keterangannya, permasalahan yang ditemukan,
        serta sungai yang perlu mendapat perhatian.
    </p>
</div>

@if($notice)
    <div class="st-notice" role="alert">{{ $notice }}</div>
@endif

<div class="st-grid2">

    {{-- UC-10: KATEGORI ISI CAPTION --}}
    <section class="panel">
        <div class="panel-head">
            <h2>Apa yang Disampaikan tentang Sungai?</h2>
        </div>

        <p class="st-note">
            Isi keterangan pada setiap dokumentasi dikelompokkan menjadi
            keluhan, informasi, atau kabar baik. Hasil ini membantu
            mengetahui hal-hal yang dibicarakan masyarakat tentang sungai.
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
                Pengelompokan ini menggambarkan isi pembicaraan dalam
                dokumentasi, bukan hasil pemeriksaan kondisi air sungai.
            </div>

        @else
            <p class="muted">Informasi pengelompokan dokumentasi belum tersedia.</p>
        @endif
    </section>

    {{-- UC-11: KESESUAIAN FOTO DAN KETERANGAN --}}
    <section class="panel">
        <div class="panel-head">
            <h2>Apakah Foto Sesuai dengan Keterangannya?</h2>
        </div>

        <p class="st-note">
            Foto dibandingkan dengan keterangan yang menyertainya untuk
            memperkirakan apakah keduanya saling sesuai. Penilaian ini
            hanya tersedia untuk dokumentasi yang memiliki foto.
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
                        {{ round(($clipDist[$kat] ?? 0) / $totalClip * 100) }}%
                        ({{ number_format($clipDist[$kat] ?? 0) }})
                    </b>
                </div>
            @endforeach

            <div class="st-explanation">
                Hasil ini merupakan perkiraan otomatis mengenai kesesuaian
                foto dan keterangan, sehingga bukan penilaian mutlak.
            </div>

        @else
            <p class="muted">Informasi kesesuaian foto dan keterangan belum tersedia.</p>
        @endif
    </section>

</div>

{{-- KATEGORI PERMASALAHAN --}}
<section class="panel" style="margin-bottom:20px">

    <div class="panel-head">
        <h2>Permasalahan yang Sering Ditemukan</h2>
    </div>

    <p class="st-note">
        Bagian ini menunjukkan jenis permasalahan yang ditemukan
        berdasarkan kata kunci dalam keterangan dokumentasi.
        Satu dokumentasi dapat masuk ke lebih dari satu kategori.
    </p>

    @forelse($isu as $kat => $jml)

        <div class="st-row">
            <span>{{ $kat }}</span>
            <b>{{ number_format($jml) }} dokumentasi</b>
        </div>

        <div style="height:8px;border-radius:999px;background:#e5e7eb;overflow:hidden">
            <div
                style="height:100%;width:{{ $totalIsu ? $jml / $totalIsu * 100 : 0 }}%;background:#0f766e">
            </div>
        </div>

    @empty
        <p class="muted">Informasi permasalahan belum tersedia.</p>
    @endforelse

    <div class="st-explanation">
        Kategori permasalahan diperoleh dari informasi dokumentasi yang tersedia.
        Jumlah dokumentasi tidak selalu menunjukkan tingkat keparahan
        permasalahan di lapangan.
    </div>

</section>

{{-- UC-12: URUTAN PRIORITAS SUNGAI --}}
<section class="panel">

    <div class="panel-head">
        <h2>Sungai yang Perlu Mendapat Perhatian</h2>
    </div>

    <p class="st-note">
        Daftar berikut menunjukkan urutan sungai berdasarkan penilaian
        dari beberapa faktor yang tersedia dalam dokumentasi, yaitu:

        @forelse($definisi as $k)
            {{ $k->criteria_name }}
            (bobot {{ number_format((float) $k->weight, 2, ',', '.') }}){{ $loop->last ? '.' : ',' }}
        @empty
            faktor penilaian belum tersedia.
        @endforelse

        Semakin tinggi nilai penilaian, semakin tinggi urutan prioritasnya.
        Bobot penilaian merupakan ketentuan yang digunakan dalam sistem.
    </p>

    <form class="filter-bar st-filters" method="GET" action="{{ route('analysis') }}">

        <select name="period" aria-label="Pilih periode">
            @foreach($periods as $p)
                <option value="{{ $p }}" @selected((string) $period === (string) $p)>
                    {{ $p === 'Semua' ? 'Semua periode' : 'Tahun ' . $p }}
                </option>
            @endforeach
        </select>

        <button type="submit">Tampilkan</button>

    </form>

    @if($sawRows->isEmpty())

        <div class="empty-state">
            Informasi urutan prioritas sungai belum tersedia untuk periode ini.
        </div>

    @else

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Urutan</th>
                        <th>Nama Sungai</th>
                        <th>Nilai Penilaian</th>
                        <th>Tingkat Prioritas</th>
                        <th>Jumlah Dokumentasi</th>

                        @foreach($definisi as $k)
                            <th>{{ $k->criteria_name }}</th>
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @foreach($sawRows as $row)

                        @php
                            $nilaiKriteria = ($kriteriaPerSungai[$row->river_id] ?? collect())
                                ->keyBy('criteria_code');
                        @endphp

                        <tr>
                            <td>{{ $row->rank ?? '–' }}</td>

                            <td>
                                <a href="{{ route('detail', $row->river_id) }}">
                                    <b>{{ $row->river_name }}</b>
                                </a>
                            </td>

                            <td>
                                {{ $row->preference_value !== null
                                    ? number_format((float) $row->preference_value, 4, ',', '.')
                                    : '–' }}
                            </td>

                            <td>
                                <span
                                    class="st-chip"
                                    style="background:{{ $warnaPrioritas[$row->priority_category] ?? '#6b7280' }}">
                                    {{ \App\Http\Controllers\SuraTrendController::labelPrioritas($row->priority_category) ?? $row->priority_category }}
                                </span>
                            </td>

                            <td>{{ number_format($row->document_count) }}</td>

                            @foreach($definisi as $k)
                                <td>
                                    @if(isset($nilaiKriteria[$k->criteria_code]) && $nilaiKriteria[$k->criteria_code]->normalized_value !== null)
                                        {{ number_format((float) $nilaiKriteria[$k->criteria_code]->normalized_value, 2, ',', '.') }}
                                    @else
                                        –
                                    @endif
                                </td>
                            @endforeach

                        </tr>

                    @endforeach
                </tbody>
            </table>
        </div>

        <small class="st-muted" style="display:block;margin-top:10px;">
            Nilai pada setiap faktor telah disesuaikan ke skala 0 sampai 1
            agar dapat dibandingkan. Sungai dengan jumlah dokumentasi
            yang belum mencukupi tidak dimasukkan ke dalam pemeringkatan.
            Hasil ini merupakan urutan prioritas berdasarkan data dokumentasi,
            bukan pengukuran langsung kualitas air sungai.
        </small>

    @endif

</section>

@endsection
