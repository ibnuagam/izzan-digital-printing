@extends('layouts.app')
@section('title','Analisis K-Means | Izzan Digital Printing')
@section('page-title','Analisis K-Means')
@section('content')
<style>
.ax .ax-cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.ax .ax-card,.ax .ax-pill,.ax .ax-check{position:relative;display:block;margin:0;cursor:pointer}
.ax .ax-card input,.ax .ax-pill input,.ax .ax-check input{position:absolute;opacity:0;width:1px;height:1px;padding:0;border:0;pointer-events:none}
.ax .ax-card>span{display:flex;gap:13px;align-items:flex-start;height:100%;padding:16px 18px;border:1px solid var(--line);border-radius:11px;background:#fff;transition:border-color .15s,box-shadow .15s,background .15s}
.ax .ax-card:hover>span{border-color:#b7d2cd}
.ax .ax-radio{flex-shrink:0;width:18px;height:18px;border:2px solid #c3d1d3;border-radius:50%;margin-top:2px;display:grid;place-items:center;transition:.15s}
.ax .ax-radio:after{content:"";width:8px;height:8px;border-radius:50%;background:#fff;transform:scale(0);transition:transform .15s}
.ax .ax-card strong{display:block;font-size:13px;font-weight:650;color:var(--ink)}
.ax .ax-card em{display:block;font-style:normal;font-size:11px;line-height:1.6;color:var(--muted);margin-top:4px}
.ax .ax-badge{display:inline-block;margin-top:9px;padding:3px 8px;border-radius:5px;background:#edf5f3;color:#2b7a74;font-size:9px;font-weight:700;letter-spacing:.6px}
.ax .ax-card input:checked+span{border-color:#1a6865;background:#f3faf8;box-shadow:0 0 0 3px #1a68651f}
.ax .ax-card input:checked+span .ax-radio{background:#1a6865;border-color:#1a6865}
.ax .ax-card input:checked+span .ax-radio:after{transform:scale(1)}
.ax .ax-pill input:focus-visible+span,.ax .ax-card input:focus-visible+span,.ax .ax-check input:focus-visible+span{outline:3px solid #da9944;outline-offset:2px}
.ax .panel-heading{border-bottom:1px solid var(--line);align-items:flex-start}
.ax .ax-title{display:flex;gap:14px;align-items:flex-start}
.ax .ax-title .metric-icon{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#e6f3ef,#d5ebe5);color:#1a6865}
.ax .ax-title .metric-icon .icon{width:20px;height:20px}
.ax .section-kicker{display:block;margin-bottom:6px}
.ax .panel-heading p{max-width:640px;line-height:1.7}
.ax .ax-ghost{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:1px solid var(--line);border-radius:8px;background:#fff;font-size:11px;font-weight:600;color:#1a6865;white-space:nowrap;transition:.15s}
.ax .ax-ghost:hover{background:#f3faf8;border-color:#b7d2cd}
.ax .ax-ghost svg{width:15px;height:15px}
.ax .ax-body{padding:24px;display:grid;gap:28px}
.ax .ax-step{display:flex;align-items:center;gap:10px;margin:0 0 14px;font-size:12px;font-weight:650;color:var(--ink)}
.ax .ax-step b{display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:#1a6865;color:#fff;font-size:10px}
.ax .ax-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}
.ax .ax-field{display:block;margin:0}
.ax .ax-field>span,.ax .ax-lbl{display:block;font-size:11px;font-weight:600;color:#40545e;margin:0 0 8px}
.ax .ax-field input,.ax .ax-field select,.ax .ax-field textarea{width:100%;height:46px;padding:0 14px;border:1px solid #dce4e3;border-radius:9px;background:#fff;color:var(--ink);font:inherit;font-size:12px;transition:border-color .15s,box-shadow .15s}
.ax .ax-field textarea{height:auto;min-height:92px;padding:12px 14px;line-height:1.65;resize:vertical}
.ax .ax-field input:focus,.ax .ax-field select:focus,.ax .ax-field textarea:focus{outline:0;border-color:#1a6865;box-shadow:0 0 0 3px #1a68651f}
.ax .ax-field input[type=file]{height:auto;padding:10px;background:#fafcfc;border-style:dashed}
.ax .ax-field input[type=file]::file-selector-button{margin-right:12px;border:0;border-radius:7px;background:#edf5f3;color:#1a6865;font-weight:600;font-size:11px;padding:9px 13px;cursor:pointer}
.ax .ax-k{display:flex;gap:8px}
.ax .ax-pill>span{display:grid;place-items:center;width:46px;height:46px;border:1px solid #dce4e3;border-radius:9px;background:#fff;font-size:13px;font-weight:650;color:#40545e;transition:.15s}
.ax .ax-pill:hover>span{border-color:#b7d2cd}
.ax .ax-pill input:checked+span{background:#1a6865;border-color:#1a6865;color:#fff}
.ax .ax-file[hidden]{display:none}
.ax .ax-rules{display:grid;gap:10px;padding:18px 20px;border:1px solid #dbe8e3;background:#edf4f1;border-radius:11px;margin:0;list-style:none}
.ax .ax-rules li{display:flex;gap:10px;align-items:flex-start;font-size:11px;line-height:1.65;color:#5d7b71}
.ax .ax-rules svg{width:14px;height:14px;margin-top:3px;color:#3c7c78;flex-shrink:0}
.ax .ax-rules code{font-size:10px;background:#fff;border:1px solid #d3e3dd;border-radius:5px;padding:1px 6px;color:#2b5d58;word-break:break-all}
.ax .ax-check>span{display:flex;gap:12px;align-items:flex-start;padding:14px 16px;border:1px solid var(--line);border-radius:10px;background:#fff;font-size:11px;line-height:1.65;color:#40545e;transition:.15s}
.ax .ax-box{flex-shrink:0;width:18px;height:18px;border:2px solid #c3d1d3;border-radius:5px;margin-top:1px;display:grid;place-items:center;color:transparent;transition:.15s}
.ax .ax-box svg{width:12px;height:12px;stroke-width:3}
.ax .ax-check input:checked+span{border-color:#1a6865;background:#f3faf8}
.ax .ax-check input:checked+span .ax-box{background:#1a6865;border-color:#1a6865;color:#fff}
.ax .ax-foot{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 24px;background:#fafcfc;border-top:1px solid var(--line)}
.ax .ax-foot p{display:flex;align-items:center;gap:9px;font-size:10px;color:#829198;margin:0}
.ax .ax-foot p .icon{width:14px;height:14px}
.ax .ax-submit{padding:13px 22px;box-shadow:0 6px 14px -6px #1a6865aa;transition:transform .15s,box-shadow .15s}
.ax .ax-submit:hover{transform:translateY(-1px);box-shadow:0 9px 18px -6px #1a6865cc}
.ax .ax-err{display:flex;gap:10px;align-items:flex-start;padding:14px 18px;border:1px solid #efc9cc;background:#fdf3f3;border-radius:11px;color:#9b2f38;font-size:12px;margin-bottom:22px}
.ax .ax-err ul{margin:0;padding-left:16px}
.ax .ax-hist td,.ax .ax-hist th{white-space:nowrap}
.ax .ax-chip{display:inline-block;padding:3px 9px;border-radius:999px;background:#f0f4f5;color:#4a6670;font-size:10px;font-weight:600}
.ax .ax-chip.sim{background:#edf5f3;color:#2b7a74}
.ax .ax-chip.k{background:#1a6865;color:#fff}
.ax .ax-empty{padding:34px 24px;text-align:center;font-size:12px;color:var(--muted)}
@media(max-width:700px){.ax .ax-cards{grid-template-columns:1fr}.ax .ax-body{padding:20px}.ax .ax-foot{padding:16px 20px}.ax .ax-submit{width:100%}.ax .panel-heading{flex-direction:column}}
</style>
<div class="ax">
<div class="page-heading"><div><span class="section-kicker">POLA PEMESANAN HISTORIS</span><h1>Analisis K-Means</h1><p>Kelompok kemiripan frekuensi dan volume layanan per bulan, dipisahkan per satuan.</p></div></div>
<div class="insight-note"><p>Rancangan metodologi awal untuk diselaraskan dengan dosen. Hasil bukan prediksi stok, laba, atau bukti penyebab pembelian. Nomor cluster hanya identitas kelompok.</p></div>
@if($errors->any())
<div class="ax-err" role="alert" style="margin-top:22px"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
@if(auth()->user()->role==='admin')
<section class="panel report-section" aria-labelledby="ax-title">
<div class="panel-heading">
<div class="ax-title"><span class="metric-icon"><x-icon name="chart"/></span><div><span class="section-kicker">ANALISIS BARU</span><h2 id="ax-title">Jalankan analisis</h2><p>Dataset 3–300 baris positif. Bulan tanpa pesanan tidak ditambahkan otomatis karena kelengkapan data belum diketahui.</p></div></div>
<a class="ax-ghost" href="{{ route('admin.analysis.template') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 20h16"/></svg>Unduh contoh CSV simulasi</a>
</div>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.analysis.store') }}">
@csrf
<div class="ax-body">

<div>
<h3 class="ax-step"><b>1</b>Sumber data</h3>
<div class="ax-cards">
<label class="ax-card"><input type="radio" name="source" value="orders" @checked(old('source','orders')==='orders')><span><b class="ax-radio"></b><span><strong>Pesanan aplikasi</strong><em>Memakai pesanan berstatus selesai, dikirim, atau diambil. Satu pesanan dihitung satu kali.</em><span class="ax-badge">OTOMATIS</span></span></span></label>
<label class="ax-card"><input type="radio" name="source" value="csv" @checked(old('source')==='csv')><span><b class="ax-radio"></b><span><strong>CSV rekap historis</strong><em>Unggah file layanan-bulan, misalnya hasil unduhan dari halaman Laporan.</em><span class="ax-badge">UNGGAH FILE</span></span></span></label>
</div>
<div class="ax-field ax-file" id="ax-file" style="margin-top:16px"><label class="ax-field"><span>File CSV (hanya untuk sumber CSV)</span><input type="file" name="dataset" accept=".csv,text/csv"></label></div>
</div>

<div>
<h3 class="ax-step"><b>2</b>Parameter analisis</h3>
<div class="ax-grid">
<label class="ax-field"><span>Satuan</span><select name="unit">
@foreach(['pcs','lembar','buku','m','m2','kg','roll'] as $unit)
<option @selected(old('unit','pcs')===$unit) value="{{ $unit }}">{{ $unit==='m2'?'m²':$unit }}</option>
@endforeach
</select></label>
<label class="ax-field"><span>Dari tanggal</span><input type="date" name="from" value="{{ old('from','2026-01-01') }}" required></label>
<label class="ax-field"><span>Sampai tanggal</span><input type="date" name="to" value="{{ old('to',now()->subMonth()->endOfMonth()->format('Y-m-d')) }}" required></label>
<label class="ax-field"><span>Asal data</span><select name="data_label"><option value="simulasi" @selected(old('data_label','simulasi')==='simulasi')>Simulasi pengembangan</option><option value="operasional_belum_divalidasi" @selected(old('data_label')==='operasional_belum_divalidasi')>Operasional belum divalidasi untuk penelitian</option></select></label>
</div>
<div style="margin-top:18px"><span class="ax-lbl" style="font-size:11px;font-weight:600;color:#40545e;margin-bottom:8px;display:block">K yang dipilih (jumlah cluster)</span>
<div class="ax-k" role="radiogroup" aria-label="Jumlah cluster">
@foreach(range(2,6) as $k)
<label class="ax-pill"><input type="radio" name="k" value="{{ $k }}" @checked((int)old('k',2)===$k)><span>{{ $k }}</span></label>
@endforeach
</div></div>
</div>

<div>
<h3 class="ax-step"><b>3</b>Catatan analisis</h3>
<label class="ax-field"><span>Alasan pemilihan K / tujuan percobaan</span><textarea name="reason" required minlength="10" maxlength="1000" rows="3" placeholder="Percobaan awal K=2; bandingkan SSE dan Silhouette, lalu catat alasan pemilihan akhir.">{{ old('reason') }}</textarea></label>
</div>

<ul class="ax-rules">
<li><x-icon name="check"/><span>Bulan awal dan akhir harus penuh serta sudah berakhir.</span></li>
<li><x-icon name="check"/><span>Format CSV: <code>service_code,service_name,month,unit,frequency,volume</code>. Volume memakai titik desimal tanpa pemisah ribuan; file titik koma dari Excel Indonesia juga diterima.</span></li>
<li><x-icon name="check"/><span>Sumber aplikasi memakai tanggal pembuatan pesanan yang saat analisis sudah completed/shipped/collected; satu pesanan dihitung satu kali.</span></li>
</ul>

<label class="ax-check"><input type="checkbox" name="coverage" value="1" required><span><b class="ax-box"><x-icon name="check"/></b><span>Saya telah memeriksa cakupan periode, satuan dan asal data; hasil ini belum dianggap hasil penelitian tervalidasi.</span></span></label>
</div>
<div class="ax-foot">
<p><x-icon name="chart"/>Hasil disimpan sebagai snapshot dan bisa dibuka kembali di Riwayat analisis.</p>
<button class="button primary ax-submit" type="submit">Hitung dan simpan analisis</button>
</div>
</form>
</section>
<script>
(function(){var f=document.getElementById('ax-file');if(!f)return;function s(){var c=document.querySelector('.ax input[name=source]:checked');f.hidden=!c||c.value!=='csv';}document.querySelectorAll('.ax input[name=source]').forEach(function(r){r.addEventListener('change',s);});s();})();
</script>
@endif
<section class="panel report-section ax-hist"><div class="panel-heading"><div><h2>Riwayat analisis</h2><p>Snapshot analisis yang pernah dijalankan.</p></div><span class="neutral-chip">{{ $runs->total() }} analisis</span></div>
@if($runs->count())
<div class="table-scroll"><table><thead><tr><th>Analisis</th><th>Periode / satuan</th><th>Asal data</th><th>K / baris</th><th>Pelaksana</th></tr></thead><tbody>
@foreach($runs as $run)
<tr><td><a class="edit-link" href="{{ route(auth()->user()->role.'.analysis.show',$run) }}">#{{ $run->id }} · {{ $run->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</a></td><td>{{ $run->from }} – {{ $run->to }} / <span class="ax-chip">{{ $run->unit==='m2'?'m²':$run->unit }}</span></td><td><span class="ax-chip {{ $run->data_label==='simulasi'?'sim':'' }}">{{ $run->data_label }}</span></td><td><span class="ax-chip k">K={{ $run->result['selected'] }}</span> {{ count($run->result['rows']) }} baris</td><td>{{ $run->user->name }}</td></tr>
@endforeach
</tbody></table></div>
@else
<div class="ax-empty">Belum ada analisis. Contoh CSV menyediakan enam baris simulasi untuk percobaan.</div>
@endif
{{ $runs->links() }}</section>
</div>
@endsection
