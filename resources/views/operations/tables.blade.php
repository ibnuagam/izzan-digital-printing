<section class="panel report-section"><div class="panel-heading"><div><h2>Rekap layanan</h2><p>Diurutkan berdasarkan jumlah pesanan; pesanan dibatalkan dikecualikan.</p></div></div><div class="table-scroll"><table><thead><tr><th>Layanan</th><th>Pesanan</th><th>Jumlah barang</th><th>Volume</th><th>Satuan volume</th></tr></thead><tbody>
@forelse($report['services'] as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['orders'] }}</td><td>{{ \App\Services\InventoryLedger::display($row['quantity']) }}</td><td>{{ \App\Services\InventoryLedger::display($row['volume']) }}</td><td>{{ $row['unit']==='m2'?'m²':$row['unit'] }}</td></tr>
@empty<tr><td colspan="5">Belum ada pesanan layanan dalam periode ini.</td></tr>
@endforelse</tbody></table></div></section>
<section class="panel report-section"><div class="panel-heading"><div><h2>Pemakaian bahan aktual</h2><p>Berdasarkan tanggal pemakaian; transaksi yang sudah dibalik dikecualikan.</p></div></div><div class="table-scroll"><table><thead><tr><th>Bahan</th><th>Produksi</th><th>Terbuang</th><th>Total dipakai</th><th>Satuan</th></tr></thead><tbody>
@forelse($report['usage'] as $row)<tr><td>{{ $row['name'] }}</td><td>{{ \App\Services\InventoryLedger::display($row['quantity']) }}</td><td>{{ \App\Services\InventoryLedger::display($row['waste']) }}</td><td>{{ \App\Services\InventoryLedger::display($row['total']) }}</td><td>{{ $row['unit']==='m2'?'m²':$row['unit'] }}</td></tr>
@empty<tr><td colspan="5">Belum ada pemakaian aktual yang dicatat dalam periode ini.</td></tr>
@endforelse</tbody></table></div></section>
