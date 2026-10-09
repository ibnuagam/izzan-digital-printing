@extends('layouts.app')
@section('title','Hasil K-Means | Izzan Digital Printing')
@section('page-title','Hasil K-Means')
@section('content')
<div class="page-heading"><div><span class="section-kicker">SNAPSHOT ANALISIS #{{ $run->id }}</span><h1>Hasil pengelompokan</h1><p>{{ $run->from }} – {{ $run->to }} · satuan {{ $run->unit }} · {{ $run->data_label }}</p></div><a class="button primary" href="{{ route(auth()->user()->role.'.analysis.export',$run) }}">Unduh hasil CSV</a></div>
<div class="insight-note"><p>Dataset {{ $run->source==='csv'?'CSV rekap':'pesanan aplikasi' }} · {{ count($result['rows']) }} baris · K={{ $result['selected'] }} · SSE={{ number_format($result['sse'],6) }} · Silhouette={{ number_format($result['silhouette'],6) }}. {{ $run->reason }}</p></div>
<section class="panel report-section"><div class="panel-heading"><div><h2>Evaluasi kandidat K (Elbow dan Silhouette)</h2><p>SSE yang menurun saja tidak membuktikan K optimal. Bandingkan perubahan SSE, Silhouette dan makna kelompok; K dipilih admin dengan alasan.</p></div></div><div class="table-scroll"><table><thead><tr><th>K</th><th>SSE</th><th>Kurva SSE relatif</th><th>Silhouette</th><th>Iterasi</th></tr></thead><tbody>
@foreach($result['candidates'] as $c)
<tr><td>{{ $c['k'] }} {{ $c['k']===$result['selected']?'(dipilih)':'' }}</td><td>{{ number_format($c['sse'],6) }}</td><td><div style="width:160px;background:#eef3f2"><div style="height:12px;background:#326b69;width:{{ $result['candidates'][0]['sse']>0?$c['sse']/$result['candidates'][0]['sse']*100:0 }}%"></div></div></td><td>{{ $c['silhouette']===null?'Tidak terdefinisi untuk K=1':number_format($c['silhouette'],6) }}</td><td>{{ $c['iterations'] }}</td></tr>
@endforeach
</tbody></table></div></section>
<div class="content-grid">
<section class="panel report-section"><div class="panel-heading"><h2>Kurva Elbow (SSE)</h2></div>
@php
$points=[]; $maxSse=max(0.000000001,$result['candidates'][0]['sse']); $last=max(1,count($result['candidates'])-1);
foreach($result['candidates'] as $i=>$candidate) $points[]=(45+$i/$last*420).','. (220-$candidate['sse']/$maxSse*180);
@endphp
<svg viewBox="0 0 500 270" role="img" aria-label="Kurva SSE terhadap jumlah cluster"><path d="M45 30V220H475" fill="none" stroke="#bac9c7"/><polyline points="{{ implode(' ',$points) }}" fill="none" stroke="#326b69" stroke-width="3"/>
@foreach($result['candidates'] as $i=>$candidate)
<circle cx="{{ 45+$i/$last*420 }}" cy="{{ 220-$candidate['sse']/$maxSse*180 }}" r="5" fill="#326b69"><title>K={{ $candidate['k'] }}; SSE={{ $candidate['sse'] }}</title></circle><text x="{{ 45+$i/$last*420 }}" y="242" text-anchor="middle" font-size="12">{{ $candidate['k'] }}</text>
@endforeach
<text x="230" y="262" font-size="12">Jumlah cluster K</text><text x="5" y="20" font-size="12">SSE</text></svg></section>
<section class="panel report-section"><div class="panel-heading"><div><h2>Sebaran cluster</h2><p>Frekuensi (horizontal) dan volume (vertikal), skala Min–Max 0–1.</p></div></div>
@php $colors=['#326b69','#d07840','#5365af','#a64472','#667d32','#814eb0']; @endphp
<svg viewBox="0 0 500 270" role="img" aria-label="Sebaran titik frekuensi dan volume terstandardisasi"><path d="M45 30V220H475" fill="none" stroke="#bac9c7"/>
@foreach($result['rows'] as $row)
<circle cx="{{ 45+$row['normalized'][0]*420 }}" cy="{{ 220-$row['normalized'][1]*180 }}" r="5" fill="{{ $colors[$row['cluster']-1] }}" fill-opacity=".8"><title>{{ $row['service'] }} {{ $row['month'] }} C{{ $row['cluster'] }}</title></circle>
@endforeach
<text x="45" y="242" font-size="12">0</text><text x="460" y="242" font-size="12">1</text><text x="5" y="40" font-size="12">1</text><text x="5" y="220" font-size="12">0</text></svg>
<p>
@foreach($result['clusters'] as $cluster)
<span style="color:{{ $colors[$cluster['cluster']-1] }};margin-right:15px">● C{{ $cluster['cluster'] }}</span>
@endforeach
</p></section></div>
<section class="panel report-section"><div class="panel-heading"><div><h2>Karakteristik cluster</h2><p>Rata-rata frekuensi dan volume pada skala asli. Nomor tidak berarti rendah/sedang/tinggi.</p></div></div><div class="table-scroll"><table><thead><tr><th>Cluster</th><th>Anggota</th><th>Frekuensi rata-rata</th><th>Volume rata-rata ({{ $run->unit }})</th></tr></thead><tbody>
@foreach($result['clusters'] as $c)
<tr><td>C{{ $c['cluster'] }}</td><td>{{ $c['count'] }}</td><td>{{ number_format($c['frequency'],3,',','.') }}</td><td>{{ number_format($c['volume'],4,',','.') }}</td></tr>
@endforeach
</tbody></table></div></section>
<section class="panel report-section"><div class="panel-heading"><div><h2>Dataset dan keanggotaan</h2><p>Hanya layanan-bulan yang memiliki pesanan; tidak mengklaim seluruh kalender lengkap.</p></div></div><div class="table-scroll"><table><thead><tr><th>Layanan / kode</th><th>Bulan</th><th>Frekuensi</th><th>Volume</th><th>Normalisasi frekuensi / volume</th><th>Cluster</th></tr></thead><tbody>
@foreach($result['rows'] as $r)
<tr><td>{{ $r['service'] }} / {{ $r['code'] }}</td><td>{{ $r['month'] }}</td><td>{{ $r['frequency'] }}</td><td>{{ $r['volume'] }} {{ $run->unit }}</td><td>{{ number_format($r['normalized'][0],6) }} / {{ number_format($r['normalized'][1],6) }}</td><td>C{{ $r['cluster'] }}</td></tr>
@endforeach
</tbody></table></div></section>
<div class="readiness-note"><p>Metode {{ $result['version'] }}: Min–Max per fitur (fitur konstan menjadi 0), Euclidean, Lloyd maksimal 100 iterasi, hingga 10 inisialisasi deterministik dengan pusat berikutnya paling jauh; hasil konvergen dengan SSE terkecil. Silhouette dihitung tepat, anggota tunggal bernilai 0.</p><p>Min fitur: {{ implode(' / ',$result['scaler']['min']) }}; max: {{ implode(' / ',$result['scaler']['max']) }}. Nilai ekstrem tidak dihapus otomatis. Jenis layanan dan bulan adalah identitas, bukan kode angka untuk jarak.</p><p>Hubungan kebutuhan bahan perlu ditinjau lewat riwayat pemakaian aktual; cluster ini tidak menghitung pembelian bahan otomatis atau membuktikan penurunan kekurangan stok. Data simulasi bukan hasil penelitian.</p></div>
@endsection
