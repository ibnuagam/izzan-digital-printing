# Acuan sinkronisasi skripsi dan aplikasi

Status: implementasi awal teruji, rancangan metodologi masih perlu persetujuan dosen. Bukan hasil penelitian lapangan. Proposal sumber Seminar Proposal.docx masih menyebut Python; backend aktual seluruhnya PHP–Laravel.

## Pemetaan proposal ke implementasi

| Aspek | Implementasi versi php-lloyd-minmax-v1 |
|---|---|
| Objek pengelompokan | Satu layanan dalam satu bulan yang memiliki pesanan, dianalisis terpisah per satuan volume |
| Jenis layanan | Identitas layanan, bukan bilangan ordinal dalam jarak |
| Periode | Bulan kalender WIB; maksimal 24 bulan penuh yang telah berakhir; bulan identitas, bukan fitur numerik |
| Frekuensi | Jumlah pesanan, bukan jumlah barang; sumber aplikasi satu ID pesanan dihitung sekali |
| Volume | Total volume pesanan per layanan-bulan (pcs/lembar/buku/m/m²/kg/roll sesuai sumber); tidak menggabungkan satuan |
| Sumber aplikasi | Pesanan saat analisis berstatus completed/shipped/collected, tanggal pengelompokan created_at WIB; ini snapshot status saat dijalankan, bukan status historis penutupan bulan |
| Sumber CSV | Rekap historis layanan-bulan yang sudah diagregasi, bukan impor transaksi mentah; kode/bulan unik, kode/nama konsisten, satuan sesuai filter, frekuensi bulat positif dan volume positif |
| Prapemrosesan | Validasi kolom, bulan, duplikasi, angka, satuan dan cakupan; data tidak valid ditolak, bukan diam-diam dibuang. Pesanan besar tidak otomatis dihapus sebagai outlier |
| Normalisasi | Min–Max masing-masing fitur: (x-min)/(max-min); fitur konstan menjadi 0. Parameter min/max disimpan |
| Jarak | Euclidean pada dua fitur ternormalisasi; pemilihan pusat dan SSE menggunakan kuadrat jarak |
| Algoritma | Lloyd: assign ke centroid terdekat, hitung mean, ulangi sampai label stabil; batas 100 iterasi. Hingga 10 inisialisasi deterministik: titik awal tersebar menurut urutan dataset, pusat berikutnya titik terjauh dari pusat terdekat. Pilih run konvergen dengan SSE terkecil; bukan k-means++ acak |
| Pemilihan K | Kandidat K=1 sampai min(6, jumlah baris-1, jumlah titik berbeda). K=1 hanya baseline SSE; admin memilih K>=2 dengan alasan dan dapat menjalankan ulang setelah melihat kurva Elbow/Silhouette. Tidak ada klaim K optimal otomatis |
| SSE | Jumlah kuadrat jarak setiap titik ke centroid clusternya |
| Silhouette | a=mean jarak ke anggota cluster sendiri (tanpa diri), b=minimum mean jarak ke cluster lain; s=(b-a)/max(a,b); anggota tunggal atau a=b=0 mendapat 0; skor dataset rata-rata s. K=1 tidak terdefinisi |
| Batas teknis | 3–300 baris agregat; 300 membatasi biaya Silhouette eksak O(n²), bukan syarat jumlah sampel ilmiah |
| Interpretasi | C1, C2, dst. adalah identitas; lihat rata-rata fitur skala asli dan keanggotaan, jangan otomatis memberi nama tinggi/sedang/rendah |
| Riwayat | analysis_runs menyimpan input agregat, ID pesanan sumber bila tersedia, normalisasi, centroid, keanggotaan, semua evaluasi K, versi algoritma, periode, satuan, label sumber, alasan K dan pelaksana |

Bulan nol tidak diisi otomatis. Baris tanpa pesanan tidak masuk; bulan tidak tercatat tidak boleh disimpulkan nol. Pernyataan cakupan oleh admin bukan verifikasi independen. CSV tidak memverifikasi angka agregat terhadap transaksi mentah. Satuan sama belum menjamin spesifikasi bahan setara (misalnya ukuran lembar berbeda), sehingga profil layanan perlu diperiksa saat menginterpretasikan volume. Data dummy dan transaksi operasional yang belum diverifikasi tidak boleh ditulis sebagai data penelitian tervalidasi.

## Sinkronisasi penulisan

- Bab I: judul/fokus analisis pola pemesanan tetap; sesuaikan batasan PHP–Laravel serta pemesanan, pembayaran, dan stok sebagai fitur pendukung. Jangan mengklaim prediksi kebutuhan pembelian atau penurunan kekurangan stok sudah terbukti.
- Bab II: jelaskan K-Means, Min–Max, Euclidean, SSE/Elbow, Silhouette; pustaka Python hanya boleh muncul sebagai sumber teori/contoh, bukan teknologi implementasi.
- Bab III: nyatakan unit layanan-bulan, dua fitur numerik, pemisahan satuan, status/tanggal sumber, validasi CSV, pengecualian bulan nol, inisialisasi deterministik, batas iterasi dan proses pemilihan K. Bedakan rancangan sementara dengan keputusan dosen.
- Bab IV nanti: gunakan snapshot hasil aktual dengan identitas analisis, sumber dan rentang; jelaskan pemilihan K berdasarkan evaluasi dan interpretasi. Tes contoh kecil membuktikan perhitungan perangkat lunak, bukan validitas penelitian/data toko.
- Bab V nanti: simpulkan sesuai hasil dan keterbatasan yang benar-benar diuji. Hubungan ke bahan ditinjau melalui ledger pemakaian; tidak ada model prediksi, penentuan pembelian otomatis, atau bukti sebab pelanggan membeli.

## Verifikasi contoh yang dapat dihitung manual

Empat baris (frekuensi,volume): (1,1),(2,2),(9,9),(10,10). Min–Max menjadi (0,0),(1/9,1/9),(8/9,8/9),(1,1). Untuk K=2 centroid skala asli (1.5,1.5) dan (9.5,9.5); SSE=2/81. Silhouette rata-rata=(15/17+13/15+13/15+15/17)/4. Pengujian memastikan hasil deterministik, fitur konstan aman, anggota tunggal bernilai nol, titik identik ditolak, CSV tidak valid ditolak dan hak akses dibatasi.

## Acuan teori dan validasi dosen

- Dokumentasi evaluasi Silhouette: https://scikit-learn.org/stable/auto_examples/cluster/plot_kmeans_silhouette_analysis
- Implementasi referensi Silhouette (konvensi singleton): https://github.com/scikit-learn/scikit-learn/blob/main/sklearn/metrics/cluster/_unsupervised.py

Perlu diselaraskan: unit layanan-bulan versus layanan-bahan-bulan, pemilihan status/tanggal, penanganan bulan nol dan kelengkapan sumber, kesetaraan volume per satuan, metode normalisasi, rentang kandidat K, dan ketersediaan data nyata. Rancangan versi ini tidak mengklaim semua keputusan tersebut sudah disetujui dosen.

## Acuan ERD akhir

users 1:N analysis_runs melalui user_id. Tabel analysis_runs berisi source, unit, from, to, data_label, reason, result(JSON), timestamps. Snapshot JSON menjaga hasil walau transaksi/master berubah; ID pesanan dalam JSON adalah jejak sumber tanpa FK baru. Dataset CSV tidak membuat pesanan, pembayaran, bahan ataupun pergerakan stok.
