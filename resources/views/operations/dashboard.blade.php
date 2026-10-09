
@extends('layouts.app')
@section('title','Dashboard operasional | Izzan Digital Printing')
@section('page-title','Dashboard operasional')
@section('content')
@php $role=auth()->user()->role;$filters=['from'=>$report['from'],'to'=>$report['to']]; 
@endphp
<div class="page-heading"><div><span class="section-kicker">RUANG KERJA {{ strtoupper($role) }}</span><h1>Ringkasan operasional</h1><p>Pesanan, penerimaan pembayaran, dan kebutuhan perhatian bahan.</p></div><a class="button primary" href="{{ route($role.'.reports.index',$filters) }}">Lihat laporan</a></div>
@include('operations.filter')
@include('operations.metrics')
<div class="insight-note"><x-icon name="wallet"/><p>Penerimaan bukan laba. Sisa tagihan memakai seluruh pembayaran terverifikasi sampai saat ini untuk pesanan yang dibuat dalam periode. Angka penerimaan mengikuti tanggal verifikasi, sehingga tidak harus sama dengan nilai pesanan periode ini.</p></div>
<div class="content-grid"><section class="panel report-section"><div class="panel-heading"><div><h2>Tren pesanan {{ $report['monthly']?'bulanan':'harian' }}</h2><p>Termasuk pesanan dibatalkan. Bar kosong berarti tidak ada pesanan.</p></div></div>
@php $max=max(1,max(array_column($report['trend'],'count'))); 
@endphp<div class="order-chart" role="img" aria-label="Grafik jumlah pesanan per {{ $report['monthly']?'bulan':'hari' }}"><div class="chart-columns">
@foreach($report['trend'] as $point)<div class="chart-column"><strong>{{ $point['count'] }}</strong><div class="chart-track"><div class="chart-fill" style="height:{{ $point['count']/$max*100 }}%" title="{{ $point['label'] }}: {{ $point['count'] }} pesanan"></div></div><span>{{ $point['label'] }}</span></div>
@endforeach</div></div></section>
<section class="panel report-section"><div class="panel-heading"><div><h2>Status pesanan</h2><p>Pesanan yang dibuat dalam periode dipilih.</p></div></div>
@foreach($report['statuses'] as $status=>$count)
@if($count>0)<div class="status-summary"><span class="order-status status-{{ $status }}">{{ \App\Models\Order::STATUSES[$status] }}</span><strong>{{ $count }}</strong></div>
@endif
@endforeach
@if($report['orders']===0)<p class="payment-empty">Belum ada pesanan dalam periode ini.</p>
@endif</section></div>
<div class="content-grid"><section class="panel report-section"><div class="panel-heading"><div><h2>Layanan terlaris</h2><p>Lima layanan dengan jumlah pesanan terbanyak, bukan jumlah pcs/m².</p></div></div>
@forelse(array_slice($report['services'],0,5) as $index=>$row)<div class="top-service"><span>{{ $index+1 }}</span><div><strong>{{ $row['name'] }}</strong><p>{{ $row['orders'] }} pesanan · {{ $row['unit']==='m2'?'m²':$row['unit'] }}</p></div></div>
@empty<p class="payment-empty">Belum ada layanan untuk dirangking.</p>
@endforelse</section>
<section class="panel report-section"><div class="panel-heading"><div><h2>Perlu perhatian sekarang</h2><p>Stok dan antrean saat ini, tidak mengikuti filter tanggal.</p></div></div><div class="attention-count"><span>Bukti menunggu verifikasi</span><strong>{{ $report['pending_proofs'] }}</strong>
@if($role==='admin')<a href="{{ route('admin.payments.index',['status'=>'pending']) }}">Periksa →</a>
@endif</div><div class="attention-count"><span>Bahan kosong / menipis</span><strong>{{ $report['low_count'] }}</strong><a href="{{ route($role.'.inventory.index') }}">Lihat stok →</a></div>
@foreach($report['low_materials'] as $material)<div class="attention-material"><a href="{{ route($role.'.inventory.show',$material) }}">{{ $material->name }}</a><span>{{ \App\Services\InventoryLedger::display($material->stock) }} {{ $material->unit }}</span></div>
@endforeach</section></div>
<section class="panel report-section"><div class="panel-heading"><div><h2>Pesanan terbaru dalam periode</h2><p>Delapan pesanan terbaru.</p></div></div><div class="table-scroll"><table><thead><tr><th>Nomor pesanan</th><th>Layanan</th><th>Status</th></tr></thead><tbody>
@forelse($report['recent_orders'] as $order)<tr><td>
@if($role==='admin')<a class="edit-link" href="{{ route('admin.orders.show',$order) }}">{{ $order->number }}</a>
@else{{ $order->number }}
@endif</td><td>{{ $order->service_name }}</td><td>{{ \App\Models\Order::STATUSES[$order->status] }}</td></tr>
@empty<tr><td colspan="3">Belum ada pesanan.</td></tr>
@endforelse</tbody></table></div></section>
<div class="readiness-note">Rekap ini menggambarkan transaksi aplikasi. K-Means belum diterapkan. Data pengembangan berlabel simulasi tidak digunakan sebagai hasil penelitian lapangan.</div>
@endsection
