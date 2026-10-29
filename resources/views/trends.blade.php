@extends('suratrend.layout')
@section('title', 'Perkembangan Kondisi')
@section('content')
<div class="page-heading"><span class="eyebrow">TREN INFORMASI</span><h1>Perkembangan Kondisi Sungai</h1><p>Lihat perubahan jumlah informasi dan hasil sentimen dari waktu ke waktu.</p></div>
<form class="filter-bar" action="{{ route('trends') }}" method="GET">
    <select name="location_id"><option value="">Semua lokasi sungai</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected((string)$selected===(string)$location->id)>{{ $location->river_name }}</option>@endforeach</select>
    <button type="submit">Tampilkan</button>
</form>
<section class="panel trends-panel"><div class="panel-head"><h2>Grafik Perkembangan Data dan Sentimen</h2><span class="pill">12 bulan terakhir</span></div><canvas id="trend-chart" height="100"></canvas></section>
<section class="panel history-panel"><div class="panel-head"><h2>Ringkasan Periode</h2></div><div class="table-wrap"><table><thead><tr><th>Bulan</th><th>Total data</th><th>Positif</th><th>Negatif</th><th>Netral</th></tr></thead><tbody>
@forelse($trendRows as $row)<tr><td>{{ \Carbon\Carbon::parse($row->month.'-01')->translatedFormat('F Y') }}</td><td>{{ $row->total }}</td><td>{{ $row->positive }}</td><td>{{ $row->negative }}</td><td>{{ $row->neutral }}</td></tr>@empty<tr><td colspan="5" class="muted">Belum ada data untuk periode ini.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
@push('scripts')
<script>
const rows = @json($trendRows->values());
new Chart(document.getElementById('trend-chart'),{type:'line',data:{labels:rows.map(r=>r.month),datasets:[
{label:'Positif',data:rows.map(r=>Number(r.positive)),borderColor:'#19a974',backgroundColor:'#19a974',tension:.3},
{label:'Netral',data:rows.map(r=>Number(r.neutral)),borderColor:'#e5a000',backgroundColor:'#e5a000',tension:.3},
{label:'Negatif',data:rows.map(r=>Number(r.negative)),borderColor:'#e34b4b',backgroundColor:'#e34b4b',tension:.3}
]},options:{responsive:true,scales:{y:{beginAtZero:true}}}});
</script>
@endpush
