
@if($errors->any())<div class="error-summary" role="alert">
@foreach($errors->all() as $error)<p>{{ $error }}</p>
@endforeach</div>
@endif
<section class="panel period-filter"><form method="get"><div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="{{ $report['from'] }}" required></div><div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="{{ $report['to'] }}" max="{{ now()->timezone('Asia/Jakarta')->toDateString() }}" required></div><button class="button primary">Tampilkan periode</button><span class="field-hint">Waktu WIB · maksimal 366 hari</span></form></section>
