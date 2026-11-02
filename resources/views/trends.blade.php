@extends('layout')

@section('title', 'Perkembangan Kondisi')

@section('content')

{{-- HEADER HALAMAN --}}
<div class="page-heading">
    <span class="eyebrow">TREN INFORMASI</span>

    <h1>Perkembangan Kondisi Sungai</h1>

    <p>
        Lihat perkembangan jumlah informasi dan hasil analisis
        sentimen sungai di Surabaya dari waktu ke waktu.
    </p>
</div>


{{-- FILTER LOKASI --}}
<form
    class="filter-bar"
    action="{{ route('trends') }}"
    method="GET"
>
    <select name="location_id" aria-label="Pilih lokasi sungai">
        <option value="">Semua lokasi sungai</option>

        @foreach($locations as $location)
            <option
                value="{{ $location->id }}"
                @selected((string) $selected === (string) $location->id)
            >
                {{ $location->river_name }}
            </option>
        @endforeach
    </select>

    <button type="submit">
        Tampilkan
    </button>

    @if($selected)
        <a href="{{ route('trends') }}" class="filter-reset">
            Reset
        </a>
    @endif
</form>


{{-- GRAFIK PERKEMBANGAN --}}
<section class="panel trends-panel">

    <div class="panel-head">
        <h2>Grafik Perkembangan Data dan Sentimen</h2>

        <span class="pill">
            12 bulan terakhir
        </span>
    </div>

    @if($trendRows->isNotEmpty())

        <div class="trend-chart-container">
            <canvas id="trend-chart"></canvas>
        </div>

    @else

        <div class="empty-state">
            Belum tersedia data informasi untuk ditampilkan
            pada periode ini.
        </div>

    @endif

</section>


{{-- RINGKASAN DATA --}}
<section class="panel history-panel">

    <div class="panel-head">
        <h2>Ringkasan Periode</h2>

        <span class="pill">
            {{ $trendRows->count() }} periode
        </span>
    </div>

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Total Data</th>
                    <th>Positif</th>
                    <th>Negatif</th>
                    <th>Netral</th>
                </tr>
            </thead>

            <tbody>

                @forelse($trendRows as $row)

                    <tr>
                        <td>
                            {{ \Carbon\Carbon::createFromFormat('Y-m-d', $row->month . '-01')->locale('id')->translatedFormat('F Y') }}
                        </td>

                        <td>
                            <strong>
                                {{ number_format($row->total) }}
                            </strong>
                        </td>

                        <td>
                            {{ number_format($row->positive) }}
                        </td>

                        <td>
                            {{ number_format($row->negative) }}
                        </td>

                        <td>
                            {{ number_format($row->neutral) }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="muted">
                            Belum ada data untuk periode ini.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</section>

@endsection


{{-- JAVASCRIPT GRAFIK --}}
@push('scripts')

@if($trendRows->isNotEmpty())

<script>
document.addEventListener('DOMContentLoaded', function () {

    const chartElement = document.getElementById('trend-chart');

    if (!chartElement || typeof Chart === 'undefined') {
        return;
    }

    const rows = {{ Illuminate\Support\Js::from($trendRows->values()) }};

    // Format label bulan ke bahasa Indonesia
    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    const labels = rows.map(function (row) {
        const [year, month] = row.month.split('-');

        return monthNames[parseInt(month, 10) - 1] + ' ' + year;
    });

    // Data grafik
    const totalData = rows.map(row => Number(row.total));
    const positiveData = rows.map(row => Number(row.positive));
    const negativeData = rows.map(row => Number(row.negative));
    const neutralData = rows.map(row => Number(row.neutral));

    new Chart(chartElement, {

        type: 'line',

        data: {
            labels: labels,

            datasets: [
                {
                    label: 'Total Data',
                    data: totalData,
                    borderColor: '#1689c7',
                    backgroundColor: '#1689c7',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                },
                {
                    label: 'Positif',
                    data: positiveData,
                    borderColor: '#19a974',
                    backgroundColor: '#19a974',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                },
                {
                    label: 'Netral',
                    data: neutralData,
                    borderColor: '#e5a000',
                    backgroundColor: '#e5a000',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                },
                {
                    label: 'Negatif',
                    data: negativeData,
                    borderColor: '#e34b4b',
                    backgroundColor: '#e34b4b',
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
                        text: 'Jumlah Informasi'
                    }
                },

                x: {
                    title: {
                        display: true,
                        text: 'Periode'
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