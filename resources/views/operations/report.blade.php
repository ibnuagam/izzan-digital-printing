
@extends('layouts.app')
@section('title','Laporan operasional | Izzan Digital Printing')
@section('page-title','Laporan operasional')
@section('content')
<div class="page-heading"><div><span class="section-kicker">REKAP PERIODE</span><h1>Laporan operasional</h1><p>Ringkasan transaksi dan bahan untuk pemeriksaan pengelola.</p></div><a class="button primary" href="{{ route(auth()->user()->role.'.reports.print',['from'=>$report['from'],'to'=>$report['to']]) }}" target="_blank" rel="noopener">Cetak / Simpan PDF</a></div>
@include('operations.filter')
@include('operations.dataset')
@include('operations.metrics')
@include('operations.tables')
<div class="insight-note"><x-icon name="chart"/><p>Jumlah barang dan volume berbeda. Satuan bahan tidak digabung; tidak ada klaim prediksi stok. Stok saat ini dan sisa tagihan dapat berubah setelah periode berakhir karena pembayaran/koreksi baru.</p></div>
@endsection
