
@extends('layout')

@section('title', 'Perkembangan Informasi Sungai')

@php
    $namaBulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];

    $aktif = $selected || $year;

    $periodeTeks = $year
        ? (($month ? $namaBulan[$month] . ' ' : '') . $year)
        : 'Semua periode';
@endphp

@section('content')

{{-- HEADER HALAMAN --}}
<div class="page-heading">

    <span class="eyebrow">PERKEMBANGAN INFORMASI</span>

    <h1>Perkembangan Informasi Sungai</h1>

    <p>
        Lihat perubahan jumlah dokumentasi sungai di Surabaya
        serta informasi yang disampaikan masyarakat dari waktu ke waktu.
    </p>

</div>


{{-- FILTER PERIODE DAN SUNGAI --}}
<form
    class="filter-bar st-filters"
    action="{{ route('trends') }}"
    method="GET"
    id="trend-form"
>

    <select name="location_id" aria-label="Pilih sungai">

        <option value="">Semua sungai</option>

        @foreach($locations as $location)

            <option
                value="{{ $location->id }}"
                @selected((string) $selected === (string) $location->id)
            >
                {{ $location->river_name }}
            </option>

        @endforeach

    </select>


    <select name="year" id="trend-year" aria-label="Pilih tahun">

        <option value="">Semua tahun</option>

        @foreach($years as $y)

            <option
                value="{{ $y }}"
                @selected((string) $year === (string) $y)
            >
                {{ $y }}
            </option>

        @endforeach

    </select>


    <select
        name="month"
        id="trend-month"
        aria-label="Pilih bulan"
        @disabled(!$year)
    >

        <option value="">Semua bulan</option>

        @foreach($namaBulan as $n => $nama)

            <option
                value="{{ $n }}"
                @selected((string) $month === (string) $n)
            >
                {{ $nama }}
            </option>

        @endforeach

    </select>


    <button type="submit">
        Terapkan Filter
    </button>


    @if($aktif)

        <a href="{{ route('trends') }}" class="filter-reset">
            Reset
        </a>

    @endif

</form>


{{-- PESAN INFORMASI --}}
@if($notice)

    <div class="st-notice" role="alert">
        {{ $notice }}
    </div>

@endif


{{-- GRAFIK PERKEMBANGAN --}}
<section class="panel trends-panel">

    <div class="panel-head">

        <h2>Jumlah Dokumentasi dan Isi Informasi</h2>

        <span class="pill">
            {{ $periodeTeks }} · per {{ $granularity }}
        </span>

    </div>


    <p class="muted">
        Grafik ini menunjukkan jumlah dokumentasi yang tersedia,
        termasuk dokumentasi yang berisi keluhan, informasi,
        dan kabar baik mengenai sungai.
    </p>


    @if($rows->isNotEmpty())

        <div class="trend-chart-container">

            <canvas id="trend-chart"></canvas>

        </div>

    @else

        <div class="empty-state">
            Belum ada data dokumentasi untuk sungai atau periode
            yang kamu pilih. Silakan pilih periode lainnya.
        </div>

    @endif


    @if($tanpaTanggal > 0)

        <small class="st-muted" style="display:block; margin-top:8px;">

            {{ number_format($tanpaTanggal) }}
            dokumentasi belum memiliki tanggal yang tercatat.
            Dokumentasi tersebut tidak ditampilkan pada grafik
            dan tabel perkembangan berdasarkan periode.

        </small>

    @endif

</section>


{{-- RINGKASAN PERIODE --}}
<section class="panel history-panel">

    <div class="panel-head">

        <h2>Ringkasan Dokumentasi Berdasarkan Periode</h2>

        <span class="pill">
            {{ $rows->count() }} periode
        </span>

    </div>


    <p class="muted">
        Tabel berikut memperlihatkan jumlah dokumentasi dan
        pengelompokan isi informasi pada setiap periode.
    </p>


    <div class="table-wrap">

        <table>

            <thead>

                <tr>

                    <th>{{ ucfirst($granularity) }}</th>

                    <th>Total Dokumentasi</th>

                    <th>Berisi Keluhan</th>

                    <th>Berisi Informasi</th>

                    <th>Berisi Kabar Baik</th>

                </tr>

            </thead>


            <tbody>

                @forelse($rows as $row)

                    <tr>

                        <td>{{ $row->label }}</td>

                        <td>
                            <strong>
                                {{ number_format($row->total) }}
                            </strong>
                        </td>

                        <td>
                            {{ number_format($row->negative) }}
                        </td>

                        <td>
                            {{ number_format($row->neutral) }}
                        </td>

                        <td>
                            {{ number_format($row->positive) }}
                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="5" class="muted">
                            Belum tersedia dokumentasi untuk periode ini.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</section>


{{-- CATATAN --}}
<div class="muted" style="margin-top:16px;">

    <strong>Catatan:</strong>
    Pengelompokan informasi berdasarkan isi keterangan atau caption
    dokumentasi. Hasil ini menggambarkan informasi yang ditemukan,
    bukan pengukuran langsung terhadap kualitas air atau kondisi
    fisik sungai.

</div>

@endsection


{{-- JAVASCRIPT --}}
@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Bulan hanya dapat dipilih setelah tahun dipilih
    const yearEl = document.getElementById('trend-year');
    const monthEl = document.getElementById('trend-month');

    if (yearEl && monthEl) {

        yearEl.addEventListener('change', function () {

            monthEl.disabled = !yearEl.value;

            if (!yearEl.value) {
                monthEl.value = '';
            }

        });

    }

});
</script>


@if($rows->isNotEmpty())

<script>
document.addEventListener('DOMContentLoaded', function () {

    const chartElement = document.getElementById('trend-chart');

    if (!chartElement || typeof Chart === 'undefined') {
        return;
    }

    const rows = {{ Illuminate\Support\Js::from($rows->values()) }};

    const labels = rows.map(row => row.label);


    new Chart(chartElement, {

        type: 'line',

        data: {

            labels: labels,

            datasets: [

                {
                    label: 'Total Dokumentasi',
                    data: rows.map(r => Number(r.total)),
                    borderColor: '#1689c7',
                    backgroundColor: '#1689c7',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                },

                {
                    label: 'Berisi Keluhan',
                    data: rows.map(r => Number(r.negative)),
                    borderColor: '#e34b4b',
                    backgroundColor: '#e34b4b',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                },

                {
                    label: 'Berisi Informasi',
                    data: rows.map(r => Number(r.neutral)),
                    borderColor: '#e5a000',
                    backgroundColor: '#e5a000',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                },

                {
                    label: 'Berisi Kabar Baik',
                    data: rows.map(r => Number(r.positive)),
                    borderColor: '#19a974',
                    backgroundColor: '#19a974',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                }

            ]

        },


        options: {

            responsive: true,

            maintainAspectRatio: false,

            interaction: {
                intersect: false,
                mode: 'index'
            },

            plugins: {

                legend: {
                    display: true,
                    position: 'bottom'
                },

                tooltip: {
                    enabled: true
                }

            },


            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    },

                    title: {
                        display: true,
                        text: 'Jumlah Dokumentasi'
                    }

                },


                x: {

                    title: {
                        display: true,
                        text: {{ Illuminate\Support\Js::from(ucfirst($granularity)) }}
                    },

                    grid: {
                        display: false
                    }

                }

            }

        }

    });

});
</script>

@endif

@endpush
