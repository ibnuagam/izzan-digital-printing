<section class="panel dataset-export" aria-labelledby="dataset-title">
<style>
.dataset-export{margin-bottom:24px}
.dataset-export .panel-heading{border-bottom:1px solid var(--line);align-items:flex-start}
.dataset-export .dx-title{display:flex;gap:14px;align-items:flex-start}
.dataset-export .dx-title .metric-icon{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#e6f3ef,#d5ebe5);color:#1a6865}
.dataset-export .dx-title .metric-icon .icon{width:20px;height:20px}
.dataset-export .section-kicker{display:block;margin-bottom:6px}
.dataset-export .panel-heading p{max-width:640px;line-height:1.7}
.dataset-export .dx-body{padding:24px;display:grid;gap:26px}
.dataset-export .dx-label{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 12px;font-size:12px;font-weight:650;color:var(--ink)}
.dataset-export .dx-label small{font-size:10px;font-weight:500;color:var(--muted)}
.dataset-export .dx-types{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.dataset-export .dx-card,.dataset-export .dx-chip{position:relative;display:block;margin:0;cursor:pointer}
.dataset-export .dx-card input,.dataset-export .dx-chip input{position:absolute;opacity:0;width:1px;height:1px;padding:0;border:0;pointer-events:none}
.dataset-export .dx-card>span{display:flex;gap:13px;align-items:flex-start;height:100%;padding:16px 18px;border:1px solid var(--line);border-radius:11px;background:#fff;transition:border-color .15s,box-shadow .15s,background .15s}
.dataset-export .dx-card:hover>span{border-color:#b7d2cd}
.dataset-export .dx-radio{flex-shrink:0;width:18px;height:18px;border:2px solid #c3d1d3;border-radius:50%;margin-top:2px;display:grid;place-items:center;transition:.15s}
.dataset-export .dx-radio:after{content:"";width:8px;height:8px;border-radius:50%;background:#fff;transform:scale(0);transition:transform .15s}
.dataset-export .dx-card strong{display:block;font-size:13px;font-weight:650;color:var(--ink)}
.dataset-export .dx-card em{display:block;font-style:normal;font-size:11px;line-height:1.6;color:var(--muted);margin-top:4px}
.dataset-export .dx-badge{display:inline-block;margin-top:9px;padding:3px 8px;border-radius:5px;background:#edf5f3;color:#2b7a74;font-size:9px;font-weight:700;letter-spacing:.6px}
.dataset-export .dx-card input:checked+span{border-color:#1a6865;background:#f3faf8;box-shadow:0 0 0 3px #1a68651f}
.dataset-export .dx-card input:checked+span .dx-radio{background:#1a6865;border-color:#1a6865}
.dataset-export .dx-card input:checked+span .dx-radio:after{transform:scale(1)}
.dataset-export .dx-tools{display:flex;gap:8px}
.dataset-export .dx-link{border:0;background:#f0f4f5;color:#4a6670;font-size:10px;font-weight:600;padding:6px 10px;border-radius:6px}
.dataset-export .dx-link:hover{background:#e3eeee;color:#1a6865}
.dataset-export .dx-services{display:flex;flex-wrap:wrap;gap:10px}
.dataset-export .dx-chip>span{display:inline-flex;align-items:center;gap:9px;padding:9px 13px;border:1px solid var(--line);border-radius:999px;background:#fff;font-size:12px;color:#40545e;transition:.15s}
.dataset-export .dx-chip>span i{font-style:normal;font-size:9px;font-weight:700;letter-spacing:.4px;padding:2px 7px;border-radius:999px;background:#f0f4f5;color:#71818c}
.dataset-export .dx-chip:hover>span{border-color:#b7d2cd}
.dataset-export .dx-chip input:checked+span{background:#1a6865;border-color:#1a6865;color:#fff}
.dataset-export .dx-chip input:checked+span i{background:#ffffff2e;color:#e4f1eb}
.dataset-export .dx-card input:focus-visible+span,.dataset-export .dx-chip input:focus-visible+span{outline:3px solid #da9944;outline-offset:2px}
.dataset-export .dx-empty{font-size:11px;color:var(--muted)}
.dataset-export .dx-hint{display:flex;gap:10px;align-items:flex-start;margin-top:12px;font-size:11px;line-height:1.65;color:#6c857a}
.dataset-export .dx-hint .icon{width:14px;height:14px;margin-top:3px;color:#5c9a8e}
.dataset-export .dx-foot{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 24px;background:#fafcfc;border-top:1px solid var(--line)}
.dataset-export .dx-foot p{display:flex;align-items:center;gap:9px;font-size:10px;color:#829198;margin:0}
.dataset-export .dx-foot p .icon{width:14px;height:14px}
.dataset-export .dx-submit{padding:13px 20px;box-shadow:0 6px 14px -6px #1a6865aa;transition:transform .15s,box-shadow .15s}
.dataset-export .dx-submit:hover{transform:translateY(-1px);box-shadow:0 9px 18px -6px #1a6865cc}
.dataset-export .dx-submit svg{width:16px;height:16px}
@media(max-width:700px){.dataset-export .dx-types{grid-template-columns:1fr}.dataset-export .dx-body{padding:20px}.dataset-export .dx-foot{padding:16px 20px}.dataset-export .dx-submit{width:100%}.dataset-export .panel-heading{flex-direction:column}}
</style>

<div class="panel-heading">
<div class="dx-title">
<span class="metric-icon"><x-icon name="chart"/></span>
<div>
<span class="section-kicker">DATASET PENJUALAN</span>
<h2 id="dataset-title">Unduh dataset untuk analisis K-Means</h2>
<p>Dibuat dari pesanan berstatus selesai, dikirim, atau diambil pada periode di atas, sehingga sama dengan data yang dikelompokkan fitur analisis.</p>
</div>
</div>
<span class="neutral-chip">Format CSV</span>
</div>

<form method="get" action="{{ route(auth()->user()->role.'.reports.dataset') }}">
<input type="hidden" name="from" value="{{ $report['from'] }}">
<input type="hidden" name="to" value="{{ $report['to'] }}">

<div class="dx-body">
<div>
<div class="dx-label">Jenis dataset</div>
<div class="dx-types">
<label class="dx-card"><input type="radio" name="type" value="service_month" checked><span><b class="dx-radio"></b><span><strong>Layanan-bulan</strong><em>Satu baris per layanan per bulan berisi frekuensi dan volume. Langsung bisa diunggah ke analisis K-Means.</em><span class="dx-badge">SIAP K-MEANS</span></span></span></label>
<label class="dx-card"><input type="radio" name="type" value="transactions"><span><b class="dx-radio"></b><span><strong>Transaksi per pesanan</strong><em>Satu baris per pesanan lengkap dengan tanggal, ukuran, volume, status, dan total akhir.</em><span class="dx-badge">DATA RINCI</span></span></span></label>
</div>
</div>

<div>
<div class="dx-label"><span>Layanan yang disertakan</span>
<span class="dx-tools"><button type="button" class="dx-link" data-dx="all">Pilih semua</button><button type="button" class="dx-link" data-dx="none">Kosongkan</button></span></div>
<div class="dx-services">
@forelse($services as $service)
<label class="dx-chip"><input type="checkbox" name="services[]" value="{{ $service->id }}"><span>{{ $service->name }} <i>{{ strtoupper($service->unit) }}</i></span></label>
@empty
<p class="dx-empty">Belum ada layanan.</p>
@endforelse
</div>
<p class="dx-hint"><x-icon name="check"/>Tanpa pilihan berarti semua layanan. Analisis K-Means memerlukan satu satuan per analisis, jadi pilih layanan dengan satuan yang sama (mis. hanya m²).</p>
</div>
</div>

<div class="dx-body" style="padding-top:0">
<div>
<div class="dx-label">Format file</div>
<div class="dx-types">
<label class="dx-card"><input type="radio" name="format" value="excel" checked><span><b class="dx-radio"></b><span><strong>Excel (Indonesia)</strong><em>Pemisah titik koma dan desimal koma, terbuka rapi per kolom di Excel. Tetap bisa diunggah ke analisis K-Means.</em></span></span></label>
<label class="dx-card"><input type="radio" name="format" value="csv"><span><b class="dx-radio"></b><span><strong>CSV standar</strong><em>Pemisah koma dan desimal titik, untuk Excel berbahasa Inggris, Python, atau aplikasi lain.</em></span></span></label>
</div>
</div>
</div>

<div class="dx-foot">
<p><x-icon name="chart"/>Dataset layanan-bulan memerlukan periode bulan penuh (tanggal 1 sampai akhir bulan).</p>
<button class="button primary dx-submit" type="submit">
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 20h16"/></svg>
Unduh CSV</button>
</div>
</form>

<script>
document.querySelectorAll('.dataset-export [data-dx]').forEach(function(b){b.addEventListener('click',function(){var on=b.dataset.dx==='all';document.querySelectorAll('.dataset-export .dx-chip input').forEach(function(i){i.checked=on;});});});
</script>
</section>
