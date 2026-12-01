
@extends('layout')

@section('title', 'Daftar Sungai')

@php
    $warnaPrioritas = [
        'Tinggi' => '#dc2626',
        'Sedang' => '#f59e0b',
        'Rendah' => '#16a34a',
        'Data tidak lengkap' => '#9ca3af'
    ];
@endphp

@section('content')

{{-- HEADER HALAMAN --}}
<div class="page-heading">

    <span class="eyebrow">INFORMASI SUNGAI</span>

    <h1>Daftar Sungai di Surabaya</h1>

    <p>
        Temukan daftar sungai di Surabaya beserta jumlah dokumentasi,
        informasi terbaru, dan tingkat perhatian berdasarkan data yang tersedia.
        Pilih salah satu sungai untuk melihat informasi lebih lengkap.
    </p>

</div>


{{-- DAFTAR SUNGAI --}}
<section class="panel">

    <div class="panel-head">

        <h2>Daftar Sungai</h2>

        <span class="pill">
            {{ $rivers->count() }} sungai
        </span>

    </div>


    @if($rivers->isEmpty())

        <div class="empty-state">
            Data sungai belum tersedia.
            Silakan kembali lagi setelah informasi sungai tersedia.
        </div>

    @else

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Urutan</th>
                        <th>Nama Sungai</th>
                        <th>Kecamatan</th>
                        <th>Jumlah Dokumentasi</th>
                        <th>Dokumentasi Terbaru</th>
                        <th>Tingkat Perhatian</th>
                    </tr>

                </thead>


                <tbody>

                    @foreach($rivers as $river)

                        <tr>

                            {{-- URUTAN --}}
                            <td>
                                {{ $river->rank ?? '–' }}
                            </td>


                            {{-- NAMA SUNGAI --}}
                            <td>
                                <a href="{{ route('detail', $river->id) }}">
                                    <b>{{ $river->river_name }}</b>
                                </a>
                            </td>


                            {{-- KECAMATAN --}}
                            <td>
                                {{ $river->district ?: 'Belum tersedia' }}
                            </td>


                            {{-- JUMLAH DOKUMENTASI --}}
                            <td>
                                {{ number_format($river->posts_count) }}
                            </td>


                            {{-- DOKUMENTASI TERBARU --}}
                            <td>
                                {{ $river->last_date
                                    ? \Carbon\Carbon::parse($river->last_date)->locale('id')->translatedFormat('d M Y')
                                    : 'Belum tersedia'
                                }}
                            </td>


                            {{-- TINGKAT PERHATIAN --}}
                            <td>

                                @php
                                    $teks = \App\Http\Controllers\SuraTrendController::labelPrioritas($river->priority_category);
                                @endphp

                                @if($teks)

                                    <span
                                        class="st-chip"
                                        style="background:{{ $warnaPrioritas[$river->priority_category] ?? '#6b7280' }}"
                                    >
                                        {{ $teks }}
                                    </span>

                                @else

                                    <span class="muted">
                                        Belum dinilai
                                    </span>

                                @endif

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>


        {{-- KETERANGAN --}}
        <div class="muted" style="margin-top:14px;">

            <strong>Informasi penting:</strong>

            Tingkat perhatian ditentukan berdasarkan hasil penilaian
            terhadap dokumentasi dan informasi yang tersedia.
            Sungai dengan jumlah dokumentasi yang belum mencukupi
            tidak dimasukkan dalam urutan penilaian.

            <br><br>

            Hasil penilaian ini digunakan sebagai gambaran awal
            untuk menentukan sungai yang perlu mendapat perhatian.
            Informasi tersebut bukan hasil pengukuran langsung
            terhadap kualitas air sungai.

        </div>

    @endif

</section>

@endsection
