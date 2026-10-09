@extends('layouts.app')
@section('title','Analisis K-Means | Izzan Digital Printing')
@section('page-title','Analisis K-Means')
@section('content')
<div class="page-heading"><div><span class="section-kicker">POLA PEMESANAN HISTORIS</span><h1>Analisis K-Means</h1><p>Kelompok kemiripan frekuensi dan volume layanan per bulan, dipisahkan per satuan.</p></div></div>
<div class="insight-note"><p>Rancangan metodologi awal untuk diselaraskan dengan dosen. Hasil bukan prediksi stok, laba, atau bukti penyebab pembelian. Nomor cluster hanya identitas kelompok.</p></div>
@if($errors->any())
<div class="flash-error" role="alert"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
@if(auth()->user()->role==='admin')
<section class="panel report-section"><div class="panel-heading"><div><h2>Jalankan analisis</h2><p>Dataset 3–300 baris positif. Bulan tanpa pesanan tidak ditambahkan otomatis karena kelengkapan data belum diketahui.</p></div><a href="{{ route('admin.analysis.template') }}">Unduh contoh CSV simulasi</a></div>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.analysis.store') }}">
@csrf
<div class="period-filter">
<label>Sumber data<select name="source"><option value="orders" @selected(old('source')==='orders')>Pesanan aplikasi selesai / diserahkan</option><option value="csv" @selected(old('source')==='csv')>CSV rekap historis layanan-bulan</option></select></label>
<label>Satuan<select name="unit">
@foreach(['pcs','lembar','buku','m','m2','kg','roll'] as $unit)
<option @selected(old('unit','pcs')===$unit) value="{{ $unit }}">{{ $unit==='m2'?'m²':$unit }}</option>
@endforeach
</select></label>
<label>Dari tanggal<input type="date" name="from" value="{{ old('from','2026-01-01') }}" required></label><label>Sampai tanggal<input type="date" name="to" value="{{ old('to',now()->subMonth()->endOfMonth()->format('Y-m-d')) }}" required></label>
<label>K yang dipilih<select name="k">
@foreach(range(2,6) as $k)
<option value="{{ $k }}" @selected((int)old('k',2)===$k)>{{ $k }}</option>
@endforeach
</select></label><label>Asal data<select name="data_label"><option value="simulasi">Simulasi pengembangan</option><option value="operasional_belum_divalidasi">Operasional belum divalidasi untuk penelitian</option></select></label>
<label>File CSV (untuk sumber CSV)<input type="file" name="dataset" accept=".csv,text/csv"></label></div>
<label>Alasan pemilihan K / tujuan percobaan<textarea name="reason" required minlength="10" maxlength="1000" rows="3" placeholder="Percobaan awal K=2; bandingkan SSE dan Silhouette, lalu catat alasan pemilihan akhir.">{{ old('reason') }}</textarea></label>
<p>Bulan awal dan akhir harus penuh serta sudah berakhir. CSV: service_code,service_name,month,unit,frequency,volume. Angka volume memakai titik desimal tanpa pemisah ribuan. Sumber aplikasi memakai tanggal pembuatan pesanan yang saat analisis sudah completed/shipped/collected; satu pesanan dihitung satu kali.</p>
<label><input type="checkbox" name="coverage" value="1" required> Saya telah memeriksa cakupan periode, satuan dan asal data; hasil ini belum dianggap hasil penelitian tervalidasi.</label><p><button class="button primary" type="submit">Hitung dan simpan analisis</button></p></form></section>
@endif
<section class="panel report-section"><div class="panel-heading"><h2>Riwayat analisis</h2></div><div class="table-scroll"><table><thead><tr><th>Analisis</th><th>Periode / satuan</th><th>Asal data</th><th>K / baris</th><th>Pelaksana</th></tr></thead><tbody>
@forelse($runs as $run)
<tr><td><a class="edit-link" href="{{ route(auth()->user()->role.'.analysis.show',$run) }}">#{{ $run->id }} · {{ $run->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</a></td><td>{{ $run->from }} – {{ $run->to }} / {{ $run->unit }}</td><td>{{ $run->data_label }}</td><td>{{ $run->result['selected'] }} / {{ count($run->result['rows']) }}</td><td>{{ $run->user->name }}</td></tr>
@empty
<tr><td colspan="5">Belum ada analisis. Contoh CSV menyediakan enam baris simulasi untuk percobaan.</td></tr>
@endforelse
</tbody></table></div>{{ $runs->links() }}</section>
@endsection
