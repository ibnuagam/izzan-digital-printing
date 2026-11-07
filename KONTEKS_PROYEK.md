# Konteks proyek Izzan Digital Printing

Terakhir diperbarui: 7 November 2026.

## Penyempurnaan tampilan publik (7 November 2026)

- Permintaan pengguna: halaman awal dan katalog yang lebih profesional, variatif, informatif, dengan animasi ringan dan tema yang selaras dengan aplikasi percetakan.
- Implementasi lokal: layout storefront terpisah dari dashboard/login; palet hijau tua, warna kertas dan aksen tinta hangat, komposisi hero dari gambar produk lokal, kartu layanan, alur pemesanan, FAQ, navigasi masuk/daftar/ruang kerja dan footer. Katalog publik `/catalog` memakai pencarian serta pagination; harga tetap diberi keterangan acuan, bukan final.
- CTA layanan menuju formulir pesanan yang tetap dilindungi login. Animasi menggunakan IntersectionObserver dengan fallback tanpa JavaScript dan menghormati prefers-reduced-motion. Tidak menambahkan statistik, testimoni, alamat atau janji layanan yang belum dikonfirmasi.
- Verifikasi: 67 tes/672 assertion lulus, Blade dikompilasi, HTTP lokal `/` dan `/catalog` berstatus 200, sintaks JS valid. Pemeriksaan visual melalui browser belum dilakukan pada tahap ini. Perubahan belum dipush atau diunggah ke hosting.

## Tujuan dan sumber awal

Pengguna ingin memisahkan chat diskusi, chat pengembangan aplikasi, dan chat penulisan skripsi, dengan folder proyek yang sama sebagai acuan bersama. Aplikasi Laravel 13 sudah dibuat dengan koneksi database, login, logout, dan dashboard awal tiga peran. Proposal belum diubah.

Judul pada proposal: **Implementasi Algoritma K-Means Clustering untuk Analisis Pola Pemesanan Layanan Percetakan pada Toko Percetakan Izzan Digital Printing**.

Dokumen sumber: `/Users/ibnuagam/Desktop/Skripsi ICA/Sempro/Seminar Proposal.docx`.

Arahan dosen yang disampaikan pengguna:

- Aplikasi berbasis web mengelola data pemesanan, melakukan analisis, dan menampilkan hasil pengelompokan pola pemesanan.
- Karakteristik meliputi jenis layanan, frekuensi, jumlah atau volume, dan periode waktu pemesanan.
- Data transaksi diolah menjadi informasi untuk mendukung operasional toko.
- Masalah praktisnya adalah toko kadang kekurangan stok karena belum mengetahui pola pemesanan.

Proposal awal menyebut Python untuk pengembangan web, K-Means sebagai metode utama, Elbow Method untuk membantu memilih jumlah cluster, dan Silhouette Score untuk evaluasi. Pengguna kini telah memilih PHP dan Laravel; dokumen proposal belum direvisi untuk mencerminkan keputusan tersebut. Batasan awal berfokus pada analisis dan visualisasi tanpa membangun manajemen produksi secara menyeluruh.

## Perangkat dan alat yang dikonfirmasi pengguna

- Perangkat: **MacBook M1**, menggunakan macOS. Versi macOS belum diperiksa.
- Editor pengembangan: **Visual Studio Code (VS Code)**.
- Database lokal: pengguna menggunakan **XAMPP dan phpMyAdmin**. phpMyAdmin adalah antarmuka pengelolaan; jenis dan versi server database serta versi PHP harus diperiksa saat implementasi.
- Pengguna terbiasa dengan **Laravel**, memiliki kemampuan coding dasar, dan belum terbiasa dengan **Python**.
- Pengguna berencana membuat chat baru dalam folder yang sama untuk vibe coding. Perlu arahan bertahap dan penjelasan kode penting.
- Pemeriksaan awal pada 30 September 2026: PHP terminal/Homebrew 8.3.30, Composer 2.8.9 (menggunakan PHP Homebrew), Node.js 22.17.0, npm 10.9.2, dan PHP XAMPP 8.2.4. Klien database bawaan XAMPP melaporkan MariaDB 10.4.28 (x86_64); versi server aktif dan koneksinya belum diperiksa. Ada dua PHP berbeda, sehingga runtime saat menjalankan aplikasi perlu konsisten. Instalasi Laravel dan konfigurasi database sudah dilakukan; gunakan PHP 8.3 untuk menjalankan aplikasi.

## Arah fitur hasil diskusi

Tiga peran yang diinginkan:

- **Admin:** mengelola layanan atau produk, bahan, harga, pesanan, pembayaran, serta melihat dan menjalankan analisis pola pemesanan.
- **Manajer atau pemilik:** dashboard berfokus pada layanan terlaris, tren periode, volume, penerimaan pembayaran, kelompok pola pemesanan, dan informasi yang berguna untuk kebutuhan bahan.
- **Pelanggan:** arah diskusi sebelumnya mencakup katalog, pemilihan spesifikasi, pemesanan, unggah desain, pembayaran, dan pemantauan status. Pengguna juga sempat mempertanyakan apakah pelanggan hanya melihat katalog; belum ada keputusan final untuk mengurangi cakupan tersebut.

Pemesanan dan pembayaran adalah fitur pendukung. Implementasi dan evaluasi K-Means tetap menjadi pusat penelitian.

Usulan pembayaran awal adalah transfer bank dengan unggah bukti dan verifikasi admin. Payment gateway belum diputuskan. Jika menerima DP, bedakan nilai pesanan, pembayaran diterima, dan sisa tagihan. Penerimaan pembayaran bukan laba.

Untuk percetakan, admin mungkin perlu memeriksa desain dan spesifikasi sebelum mengonfirmasi harga; aturan harga final belum ditentukan.

## Data dan analisis

- Pengguna ingin memulai dengan **data dummy**. Data historis nyata, periode, dan kelengkapan data toko belum tersedia untuk analisis.
- Usulan simulasi: 6–10 layanan, 12 bulan, dan sekitar 500–1.000 transaksi. Ini contoh cakupan pengembangan, bukan batas minimum ilmiah atau keputusan final.
- Dua jalur input yang disarankan: impor CSV transaksi historis dan input manual pesanan harian. Keduanya menuju database yang sama dengan pemeriksaan duplikasi.
- Jumlah produk dan volume harus berbeda. Contoh: 3 spanduk, masing-masing 2 m × 1 m, menghasilkan total luas 6 m². Brosur dapat memakai lembar. Satuan yang digunakan toko harus dikonfirmasi.
- Tanggal transaksi menentukan periode analisis. Frekuensi dihitung otomatis dari transaksi, bukan diinput sebagai angka manual.
- Usulan unit analisis: ringkasan satu kombinasi layanan–bahan dalam satu periode tetap, seperti bulan. Unit final bergantung pada data nyata dan kesepakatan metodologi.
- Usulan fitur awal K-Means adalah frekuensi dan volume, dengan fitur tambahan hanya jika beralasan. Jenis layanan, bahan, dan periode dapat menjadi identitas ringkasan; perlakuan setiap variabel harus dijelaskan dalam skripsi.
- Jangan membandingkan lembar, pcs, meter panjang, dan m² seolah memiliki makna yang sama. Normalisasi angka tidak menyelesaikan perbedaan satuan; strategi analisis atau konversi bahan harus ditentukan sebelum implementasi.
- Bedakan periode tanpa pesanan dari periode yang datanya tidak tersedia. Jangan menghapus pesanan besar secara otomatis sebagai outlier.
- Status pesanan diperlukan agar pesanan batal dan kebutuhan bahan yang terealisasi dapat dibedakan. Kebijakan pemilihan status untuk analisis belum final.
- Rekap layanan terlaris dan grafik waktu berasal dari perhitungan transaksi biasa. K-Means menambahkan pengelompokan berdasarkan kemiripan fitur numerik.
- Jangan memaksakan tiga cluster atau nama tinggi, sedang, rendah sebelum membaca hasil. Interpretasikan karakteristik cluster setelah evaluasi.
- K-Means tidak otomatis menentukan jumlah pembelian bahan masa depan, membuktikan penurunan kekurangan stok, atau menjelaskan alasan pelanggan membeli. Hubungkan hasil dengan prioritas bahan secara terukur dan batasi klaim sesuai bukti.
- Bukti pola musiman membutuhkan riwayat beberapa siklus yang sebanding.

## Keputusan teknologi dan rencana pengerjaan

**Keputusan final pengguna pada 30 September 2026: bahasa backend PHP dengan framework Laravel, termasuk pengolahan data dan implementasi K-Means.** Pengguna akan melanjutkan pengerjaan di chat vibe coding dalam folder yang sama. Kombinasi Laravel dan Python yang sempat disarankan sudah digantikan oleh keputusan ini.

- Laravel dan PHP digunakan untuk login, hak akses, katalog, transaksi, pembayaran, dashboard, pengolahan data, K-Means, SSE untuk Elbow, dan Silhouette Score.
- Blade, HTML, CSS, dan JavaScript tetap menjadi usulan untuk tampilan serta grafik; pilihan komponen frontend belum ditetapkan.
- Server database lokal menggunakan lingkungan XAMPP pengguna, setelah jenis dan versinya diperiksa. MySQL sempat disarankan, tetapi kompatibilitas lingkungan aktual belum diperiksa.
- Tidak ada modul atau layanan Python dalam rancangan yang dipilih. Jangan menambahkannya tanpa perubahan keputusan dari pengguna.
- Pilihan pustaka PHP untuk analisis belum ditetapkan. PHP-ML adalah salah satu kandidat dengan dokumentasi K-Means: `https://php-ml.readthedocs.io/en/latest/machine-learning/clustering/k-means/`. Periksa kompatibilitas dan kebutuhan evaluasi sebelum memilih.
- Jika sebagian perhitungan ditulis sendiri, verifikasi normalisasi, iterasi centroid, SSE, dan Silhouette menggunakan contoh yang dapat dihitung atau dibandingkan secara independen.
- Revisi keterangan Python dan pustaka terkait di proposal sesuai implementasi PHP dan Laravel, serta selaraskan dengan dosen saat membahas skripsi. Dokumen proposal belum diubah. Penambahan pemesanan pelanggan dan pembayaran juga perlu tercermin dalam batasan serta kebutuhan sistem.
- Pengguna memisahkan chat diskusi dari implementasi. Mulai implementasi saat chat coding meminta pengerjaan; keputusan teknologi ini sendiri bukan permintaan untuk mulai membangun di chat diskusi.

Urutan awal yang disarankan: fondasi dan hak akses → layanan, bahan, pesanan, dan dummy → dashboard rekap → modul K-Means → fitur pelanggan dan pembayaran → pengujian dan dokumentasi. Sesuaikan urutan dengan permintaan pada chat implementasi.

Flowchart dan ERD diminta untuk dibahas nanti, setelah kebutuhan lebih jelas. Jangan membuatnya hanya karena tercantum dalam catatan ini.

## Hal yang perlu dipastikan saat memulai implementasi

- Versi PHP pada XAMPP, Composer, Laravel yang cocok, server database, dan alat frontend yang tersedia; perhatikan lingkungan Apple Silicon. Python bukan kebutuhan proyek yang telah dipilih.
- Layanan, jenis bahan, satuan, serta aturan harga toko.
- Cakupan pelanggan, pemeriksaan pesanan, dan pembayaran versi awal.
- Unit pengelompokan, periode, fitur numerik, dan strategi menangani satuan volume berbeda.
- Ketersediaan data nyata untuk penelitian dan penyesuaian proposal dengan dosen.

## Lokasi aplikasi

Folder utama aplikasi: `/Applications/XAMPP/xamppfiles/htdocs/Project-Skripsi`. Aplikasi Laravel 13 berada dalam `izzan-printing`. Konfigurasi database menggunakan host `127.0.0.1`, port `8111`, database `izzan_printing`, dan pengguna `root`; koneksi berhasil diverifikasi melalui migration pada 30 September 2026. Tabel bawaan Laravel berhasil dibuat tanpa menghapus data. Password hanya disimpan di `.env`.

Perintah `php` pada sesi eksekusi ini mengarah ke PHP 8.2.29 dan gagal memenuhi kebutuhan Laravel 13. Gunakan `/opt/homebrew/opt/php@8.3/bin/php` untuk perintah Artisan; PHP 8.3 ini berhasil menjalankan migration.

## Implementasi fondasi akun (30 September 2026)

- Backend tetap PHP dan Laravel; tidak ada modul Python. Tampilan awal memakai Blade dan CSS, tanpa dependensi frontend tambahan.
- Login berbasis sesi, regenerasi sesi saat login, logout POST dengan CSRF, pembatasan lima percobaan login per email/IP selama 60 detik, dan middleware untuk peran admin, manajer, pelanggan sudah dibuat. Registrasi pelanggan publik sudah dibuat; peran pelanggan ditetapkan server, tanpa pilihan peran di formulir.
- Dashboard tiap peran masih berupa halaman awal; modul transaksi dan K-Means belum tersedia. Pengguna tanpa kolom peran sebelumnya mendapat peran pelanggan melalui migration.
- Seeder DemoUserSeeder hanya bisa dijalankan pada lingkungan local dan membuat akun admin@izzan.test, manajer@izzan.test, pelanggan@izzan.test tanpa menimpa akun yang sudah ada. Akun ini untuk pengembangan, bukan pengguna nyata toko.
- Pengujian SQLite terpisah: lima tes, 58 assertion lulus untuk login, pembatasan peran, password salah, pembatasan percobaan, dan logout. Migration kolom role dan seeder lokal berhasil pada database proyek.

## Pembaruan tampilan (30 September 2026)

- Pengguna meminta UI lebih profesional dan mengizinkan Codex mengubah kode serta menjalankan terminal berdasarkan arahan pengguna.
- Login dan dashboard diperbarui dengan sidebar teal gelap, kartu ringkasan, navigasi sesuai peran, status kesiapan fitur, tombol tampilkan password, dan menu seluler. Blade, CSS lokal, dan JavaScript ringan digunakan; backend tetap PHP/Laravel.
- Menu layanan dan bahan admin serta katalog pelanggan sudah aktif. Menu pesanan, layanan, dan bahan sudah aktif. Ringkasan jumlah serta pesanan terbaru berasal dari database; pembayaran dan analisis belum tersedia. Daftar fitur luas pada diskusi sebelumnya tetap usulan sampai cakupannya ditetapkan.
- Lima tes autentikasi (58 assertion) lulus, Blade berhasil dikompilasi, HTTP login 200, login admin dan buka/tutup sidebar seluler berhasil dicoba di browser. Tampilan desktop dan seluler diperiksa. Server yang sudah berjalan di 127.0.0.1:8000 menggunakan PHP 8.3.30 dan dipakai kembali.

## Pendaftaran dan data master (30 September 2026)

- Permintaan pengguna: pendaftaran pelanggan dengan UI profesional dan melengkapi data aplikasi secara bertahap. Pendaftaran mencakup nama, email, telepon/WhatsApp, kata sandi dan konfirmasi; otomatis login sebagai pelanggan. Email dinormalisasi, divalidasi unik; password minimal delapan karakter dengan huruf dan angka serta disimpan sebagai hash. Endpoint registrasi dibatasi lima percobaan per menit/IP. Verifikasi email dan pemulihan password belum tersedia.
- Admin dapat menambah, mengedit, mencari, memfilter status, dan menonaktifkan layanan/bahan. Tidak ada penghapusan data pada fitur ini. Kode unik, satuan, keterangan, status, serta harga acuan opsional untuk layanan disimpan. Harga akhir dan hubungan konsumsi layanan–bahan belum ditentukan.
- Pelanggan dapat melihat katalog layanan aktif dan harga acuan. Manager belum mendapat akses pengubahan data master. Form pesanan dan unggah desain sudah dibuat. Pembayaran, stok/pergerakan bahan, dan K-Means belum dibuat.
- Seeder lokal MasterDemoSeeder menambah tiga layanan dan tiga bahan berlabel simulasi; harga dan spesifikasi contoh bukan data nyata toko. Seeder memakai firstOrCreate, tidak menimpa data yang sudah ada.
- Migration berjalan tanpa menghapus data. Pengujian otomatis mencakup registrasi, penolakan role palsu, validasi, pembatasan percobaan, akses data master, perubahan status, filter, katalog aktif, dan escaping keterangan. Form daftar, tabel layanan, form layanan serta tampilan pendaftaran HP diperiksa di browser.

## Usulan notifikasi WhatsApp (30 September 2026)

Pengguna menanyakan kelayakan notifikasi WhatsApp otomatis untuk nota/ringkasan pesanan, pesanan diproses, selesai, dan siap dikirim. Ini usulan fitur pendukung; integrasi belum dibuat dan penyedia/biaya belum dipilih. Rancangan yang disarankan: perubahan status pesanan memicu antrean notifikasi, dengan persetujuan pelanggan, nomor terformat internasional, template sesuai aturan penyedia, log status pengiriman, percobaan ulang terbatas, dan pencegahan pesan ganda. Bangun alur pesanan terlebih dahulu; simulasi pengiriman lokal sebelum menghubungkan API nyata. Tidak ada izin mengirim pesan nyata kepada pelanggan pada diskusi ini. Registrasi saat ini langsung menyimpan nama/email/telepon/hash password di tabel users dan login sebagai pelanggan, tanpa persetujuan admin, verifikasi email, atau verifikasi kepemilikan nomor WhatsApp.

## Keputusan pemberitahuan dan gambar layanan (30 September 2026)

- Keputusan pengguna: pemberitahuan pelanggan dikirim manual oleh admin melalui WhatsApp, dengan template pesan, kontak pelanggan, dan kartu status JPG/nota cetak. Integrasi WhatsApp berbayar dan Telegram belum dipilih untuk implementasi. Perubahan status pesanan, nota, kartu JPG, tombol WhatsApp serta catatan kirim manual belum dibuat. Kartu status dan nota pembayaran harus dipisah; tanda kirim admin bukan bukti terkirim/dibaca.
- Pengguna meminta unggah gambar pada layanan agar terlihat di katalog pelanggan. Satu gambar per layanan disimpan lokal pada disk public, dengan pratinjau di formulir dan gambar pengganti jika belum diunggah. Validasi JPG/PNG/WebP maksimal 2 MB dan dimensi maksimal 6000 × 6000; nama berkas dibuat otomatis. Tidak ada gambar toko nyata yang diasumsikan atau ditambahkan.

- Verifikasi unggah gambar: 15 tes/164 assertion lulus, migration kolom image_path dan storage:link berhasil. Form edit/pratinjau diperiksa di browser. Gambar layanan lama dipertahankan jika tidak ada unggahan; gambar pengganti dibersihkan setelah penyimpanan database berhasil.

## Modul pesanan (30 September 2026)

- Pengguna menyetujui alur satu layanan/satu desain per pesanan, termasuk ukuran spanduk lebih dari 1 × 1 meter dan jumlah brosur/kartu nama lebih dari 100.
- Pelanggan memilih layanan aktif, jumlah bulat (1–1.000.000), ukuran per barang untuk m/m² (0,001–1.000 meter, maksimal tiga desimal), desain sendiri atau bantuan desain, catatan, serta ambil di toko atau pengiriman dengan alamat. Satuan lain memakai jumlah bulat sesuai satuan layanan pada versi ini; pecahan kg/roll belum didukung. Minimal jumlah diatur per layanan dengan default satu. Batas di atas bersifat teknis pengembangan, bukan aturan toko final.
- Volume dihitung server: m² = jumlah × panjang × lebar; m = jumlah × panjang; lembar/pcs = jumlah. Volume disimpan empat desimal, estimasi uang dua desimal memakai BCMath yang tersedia pada PHP 8.3 lokal. Satuan tidak digabung untuk analisis. Harga final total ditentukan admin termasuk biaya desain/kirim yang dijelaskan di catatan; pembayaran belum dicatat.
- File desain JPG/PNG/WebP/PDF maksimal 2 MB disimpan privat di storage/app/private/order-designs. Unduhan hanya melalui route autentikasi untuk admin atau pemilik pesanan; bukan public/storage. File pengganti dapat dikirim ketika admin meminta revisi.
- Status: pending → quoted → confirmed → processing → completed → collected/shipped. Admin dapat meminta revisi sebelum persetujuan, lalu pelanggan mengirim kembali ke pending. Pelanggan bisa membatalkan sebelum harga disetujui. Status tidak bisa dilompati, dan picked-up/shipped mengikuti metode penyerahan.
- Nama layanan, satuan, harga acuan, ukuran, volume, dan estimasi disimpan pada pesanan agar perubahan master tidak mengubah riwayat. Persetujuan harga memeriksa bahwa harga yang dilihat pelanggan masih sama. Perubahan status dan aktor dicatat dalam order_events, dengan transaksi dan penguncian baris. Tidak ada pembayaran/pesan nyata pada pengujian.
- Verifikasi: 27 tes/262 assertion lulus, migration berhasil tanpa menghapus data. Di browser dibuat satu pesanan dummy pelanggan@izzan.test (IZN-20260930-TSTIOFWX): 3 spanduk 2,5 × 1,2 m = 9 m², estimasi Rp225.000, penawaran final simulasi Rp250.000. Pesanan tersebut berstatus menunggu persetujuan harga dan diberi catatan simulasi. Pengujian otomatis juga mencakup pengiriman, pengambilan, revisi desain, pembatalan, akses lintas pelanggan, dan penolakan harga lama.
- Nota, pembayaran, kartu status JPG, tombol/template WhatsApp manual, stok, dan K-Means tetap pekerjaan berikutnya.


## Pembayaran dan nota (1 Oktober 2026)

- Keputusan pengguna: pesanan wajib lunas sebelum diambil/dikirim; pelanggan dan admin dapat mencetak informasi pesanan. Pilihan bank dan QRIS memakai dummy untuk pengujian.
- Implementasi: pelanggan memilih BCA/Mandiri/BRI simulasi atau QRIS simulasi, mengunggah bukti privat JPG/PNG/WebP/PDF maksimal 2 MB, tanggal, nama pengirim, dan nominal DP/pelunasan. Nomor rekening berlabel dummy; QRIS berupa slot ilustrasi tanpa kode pembayaran aktif. Konfigurasi metode berada di config/printing.php; belum terhubung penyedia pembayaran.
- Admin memverifikasi atau menolak dengan alasan. Hanya nominal diverifikasi mengurangi tagihan; bukti pending mencadangkan nominal pengajuan, bukti ditolak membebaskannya. Pengajuan ganda dan nominal melebihi sisa ditolak, dengan transaksi serta penguncian pesanan. Tidak ada aturan DP minimal atau kewajiban DP sebelum produksi pada versi ini.
- Penyerahan collected/shipped ditolak server sebelum lunas. Nota A4 memuat spesifikasi, harga final, riwayat pembayaran, nominal diverifikasi, dan sisa; tombol Cetak / Simpan PDF memakai dialog browser. Akses bukti dan nota dibatasi admin/pemilik pesanan. Seluruh metode dan nota pengembangan diberi label simulasi.
- Migration tabel payments berhasil tanpa menghapus data. Verifikasi otomatis: 33 tes, 338 assertion lulus, termasuk DP, pelunasan, kedua metode penyerahan, penolakan, duplikasi, validasi bukti, akses privat dan nota. Ringkasan keuangan dashboard masih perlu disambungkan; WhatsApp manual/kartu JPG, stok, laporan, dan K-Means belum dibuat.


## Chat privat pesanan (1 Oktober 2026)

- Permintaan pengguna: percakapan privat pelanggan dengan admin untuk pertanyaan, konfirmasi pembayaran, serta negosiasi agar alur pemesanan lebih mudah dipahami.
- Implementasi: menu Chat pesanan pada ruang kerja admin/pelanggan, daftar percakapan dengan pesan terakhir dan pencarian nomor/layanan, serta tombol chat dari detail pesanan. Satu percakapan mengikuti satu pesanan; hanya pemilik pesanan dan admin toko dapat membaca/mengirim, manajer tidak memiliki akses. Admin menggunakan kotak masuk toko bersama; bukan percakapan terpisah per staf admin.
- Pesan teks maksimal 3.000 karakter tersimpan di order_messages dengan aktor, peran pengirim, waktu WIB dan kunci pengajuan unik. Pengiriman dibatasi 30/menit; duplikasi pengajuan dicegah. Riwayat dipaginasi 50 pesan dan pesan terbaru diperiksa otomatis setiap 8 detik ketika halaman chat aktif. Belum ada lampiran, tanda dibaca, atau notifikasi HP di modul chat.
- Pesan tidak mengubah harga/status/pembayaran. Negosiasi dilakukan sebelum persetujuan harga; admin mencatat penawaran resmi melalui detail pesanan dan pelanggan menyetujuinya sebelum pengajuan pembayaran. Harga setelah disetujui tetap terkunci sesuai alur pesanan yang ada.
- Migration berhasil tanpa menghapus data. Seluruh 37 tes/403 assertion lulus: pertukaran pesan kedua peran, akses lintas pelanggan/manajer/tamu, validasi/escaping, pengajuan ganda, pencarian, paginasi dan tidak berubahnya harga/pembayaran akibat pesan. Tampilan chat admin diperiksa di browser memakai pesanan simulasi yang ada; tidak mengirim pesan nyata kepada pelanggan.


## Format rupiah dan pemberitahuan manual (1 Oktober 2026)

- Keluhan pengguna: nominal dengan koma tidak bisa diketik. Input nominal transfer, harga final admin, dan harga acuan layanan kini berupa teks dengan papan angka dan pratinjau Rp. Format Indonesia 250000 / 250.000 / 250.000,00 / 250000,00 diterima; format angka internal 250000.50 dan pemisah ribuan Inggris 250,000 juga dipahami. Server menormalisasi tanpa pembulatan diam-diam, tetap memeriksa batas dan dua desimal. Format 250,00000 ditolak dengan petunjuk; maksud nominal tidak ditebak.
- Fitur lanjutan keputusan WhatsApp manual: panel pemberitahuan pada detail pesanan admin, template mengikuti status dan sisa pembayaran, salin pesan, buka WhatsApp dengan teks siap diedit, unduh kartu JPG lokal melalui canvas, dan cetak nota. Tidak ada API/pengiriman otomatis. Admin menekan Kirim dan melampirkan JPG sendiri di WhatsApp; aplikasi tidak melakukannya.
- Kontak 08/+62 dinormalisasi; tombol WhatsApp/catat kirim dinonaktifkan jika kontak kosong atau tidak valid. Kartu memisahkan status pengerjaan dan status pembayaran, memuat ukuran/volume sesuai satuan, serta berlabel simulasi. Kartu memakai data saat halaman dibuka; muat ulang untuk data terbaru.
- Catatan manual tersimpan di order_notifications setelah admin mencentang sudah mengirim, dengan pesan, nomor tujuan, aktor, waktu dan status saat dicatat. Catatan bukan bukti diterima/dibaca. Pembukaan WhatsApp/salin/unduh tidak mencatat pengiriman. Pengajuan ganda dicegah; riwayat menampilkan 10 catatan terbaru.
- Migration berhasil tanpa menghapus data. Verifikasi 42 tes/463 assertion lulus; pratinjau nominal benar dan petunjuk format salah diperiksa di browser tanpa menyimpan perubahan harga. JPG simulasi berhasil diunduh dan diperiksa secara visual. Tidak ada pesan nyata atau transfer uang pada pengujian.
- Stok/pergerakan bahan, dashboard keuangan, laporan dan K-Means masih tahap berikutnya.


## Stok, bahan produk dan acuan ERD (2 Oktober 2026)

- Permintaan pengguna: melanjutkan stok/pemakaian dengan fitur profesional sesuai kebutuhan aplikasi. Referensi katalog gambar berisi undangan custom, sertifikat, stempel otomatis, undangan, nota per buku, dan undangan amplop. ERD diminta untuk dibuat pada akhir penyusunan skripsi; belum menggambar ERD sekarang.
- Ditambahkan enam layanan SIM-LYN-* dan sebelas bahan SIM-BHN-* berlabel simulasi: ivory, art carton A3, blanko/amplop undangan, pita, NCR A5, kraft, lem, badan/karet/tinta stempel. Harga contoh berasal dari referensi pengguna dan diberi label simulasi; harga final tetap melalui pemeriksaan. Nota contoh 50 set × dua rangkap = 100 lembar per buku. Susunan cetak, jenis/ukuran bahan dan koefisien wajib dikonfirmasi toko. Gambar produk belum diambil dari foto katalog; slot unggah gambar tetap tersedia.
- Seeder PrintingInventoryDemoSeeder khusus local menambah contoh saldo awal/ambang minimum dan acuan bahan tanpa menimpa master atau menggandakan pergerakan. Bahan lama tetap bersaldo nol sampai dicatat saldo awal/penerimaannya; tidak diasumsikan memiliki stok nyata. Semua saldo contoh bukan data penelitian lapangan.
- Admin mengelola kategori, lokasi, minimum, saldo awal, penerimaan bahan (referensi pemasok/nota), koreksi tambah/kurang, pencarian, indikator kosong/menipis, kartu stok dan filter tanggal/jenis. Manajer hanya membaca stok dan riwayat. Pelanggan tidak mendapat akses. Indikator minimum membandingkan ambang yang ditentukan admin, bukan prediksi.
- Pemakaian aktual dari detail pesanan hanya pada processing/completed sebelum penyerahan: jumlah produksi + bahan terbuang mengurangi stok dalam satu transaksi. Bahan aktif dipilih admin; acuan bahan layanan memberikan estimasi koefisien × jumlah atau volume, tidak mengurangi stok. Estimasi lembar/pcs/buku dibulatkan ke atas. Tidak ada konversi otomatis roll–meter–m² atau penjumlahan lintas satuan. Acuan dapat diperbarui/dinonaktifkan; pemakaian aktual historis tetap dipertahankan.
- Saldo disimpan empat desimal dengan BCMath dan penguncian baris; saldo negatif/kelebihan batas ditolak. Lembar/pcs/buku berupa bilangan bulat, satuan lainnya boleh empat desimal; input jumlah tanpa pemisah ribuan, koma boleh untuk desimal. Satuan master dikunci setelah mempunyai pergerakan/acuan bahan. Nama dan satuan transaksi disimpan sebagai snapshot. Tanggal bahan bisa berbeda dengan waktu pencatatan; saldo mengikuti urutan pencatatan.
- Kesalahan pergerakan dibuatkan pembalik, bukan dihapus/diedit. Pembalik hanya sekali dan tidak boleh membuat stok negatif; riwayat asli dan alasan koreksi tetap tersimpan. Kunci pengajuan unik mencegah pengiriman ulang form tercatat dua kali. Pemakaian setelah penyerahan harus ditinjau melalui koreksi/pembalik, bukan transaksi pemakaian baru.
- Struktur untuk ERD akhir: materials (master dan saldo/ambang); service_materials (FK service_id, material_id; pasangan unik; basis, factor, is_active); stock_movements (FK material_id, user_id, order_id opsional, reverses_id opsional unik ke stock_movements). Layanan dan bahan M:N melalui service_materials; bahan 1:N pergerakan; pesanan 1:N pergerakan pemakaian; pengguna 1:N pencatatan; setiap transaksi memiliki paling banyak satu pembalik. Tabel pesanan/chat/pembayaran sebelumnya tetap dipakai. materials.stock adalah saldo ringkas yang diperbarui atomik bersama ledger, bukan transaksi terpisah.
- Verifikasi: migration berhasil tanpa menghapus data; 52 tes/554 assertion lulus mencakup saldo desimal, terbuang, stok kurang, duplikasi, pembalik, satuan terkunci, larangan injeksi saldo lewat master, hak akses, estimasi/pengaturan acuan, filter tanggal dan seeder berulang. Tampilan daftar stok dan kartu NCR diperiksa di browser. Tidak mengubah pesanan lama atau mencatat pemakaian nyata pada pengujian browser.
- Tahap berikut: dashboard keuangan/operasional, laporan dan analisis K-Means setelah unit analisis/fitur disejajarkan dengan kebutuhan penelitian. Sistem stok ini belum memiliki reservasi bahan, pembelian pemasok terstruktur atau penilaian biaya persediaan.


## Penyesuaian stok dan notifikasi sidebar (2 Oktober 2026)

- Keputusan pengguna: panel Produksi & bahan tidak tampil di detail pesanan admin. Semua pencatatan pemakaian dipindahkan ke Stok bahan → Kartu stok → Pemakaian bahan pesanan, dengan pemilihan pesanan processing/completed. Hubungan pemakaian ke pesanan tetap ada untuk jejak stok/ERD. Endpoint pemakaian lama dari menu pesanan tidak tersedia lagi.
- Istilah UI stok menggantikan saldo: Stok saat ini, Stok awal, Stok sesudah. Kolom database balance_before/balance_after tetap menyimpan nilai stok sebelum/sesudah; perubahan istilah tidak mengubah datanya. Acuan perkiraan bahan yang aktif tersedia setelah memilih pesanan di kartu stok; tetap tidak mengurangi stok otomatis.
- Sidebar admin/pelanggan memiliki badge angka untuk chat dan pembayaran baru; 99+ untuk lebih dari 99. Hitungan diperiksa setiap 8 detik ketika halaman aktif, juga saat tab kembali aktif. Daftar chat menampilkan jumlah pesan belum dibaca per pesanan. Nol menyembunyikan badge.
- Chat menghitung pesan masuk (bukan pesan sendiri), hanya pesanan pelanggan tersebut. read_at disimpan pada order_messages; membuka percakapan terbaru menandai pesan sampai ID yang tampil sebagai dibaca. Pesan setelahnya tetap baru. Pada chat terbuka, pesan baru ditandai dibaca ketika tampil dekat akhir percakapan. Admin memakai kotak masuk bersama: dibaca satu admin dianggap dibaca tim toko, bukan status baca per staf. Penanda baca bukan notifikasi WhatsApp.
- Pembayaran admin menghitung bukti pending yang belum dilihat (admin_seen_at). Membuka halaman pembayaran hanya menandai item pada halaman/filter yang tampil; detail pesanan/unduhan bukti juga menandai item terkait. Membaca tidak memverifikasi atau menerima dana. Pelanggan mendapat badge untuk hasil verifikasi/penolakan yang belum dilihat (customer_seen_at). Tampilan pending tetap tersedia setelah badge hilang.
- Migration hanya menambah penanda baca; pesan/pembayaran lama tanpa penanda akan tampil sebagai baru sesuai peran/status. Struktur penanda ini perlu masuk ERD akhir. Tidak ada pesan/pembayaran yang dihapus atau status pembayaran diubah oleh penanda.
- Verifikasi otomatis: 57 tes/604 assertion lulus, termasuk penanda baca, hitungan privat, pagination/filter pembayaran, endpoint baca live, pemakaian melalui kartu stok, serta ketiadaan panel produksi di pesanan. Migration dan kompilasi tampilan dijalankan setelah tes.

- Pemeriksaan browser: label Stok saat ini 500 pcs dan form pemakaian terlihat di kartu stok amplop; badge sidebar menampilkan lima pesan masuk yang belum ditandai dibaca. Tidak membuka percakapan/bukti pelanggan untuk mengubah penandanya selama pemeriksaan tampilan.

## Dashboard operasional dan laporan (3 Oktober 2026)

- Admin/manajer kini mendapat dashboard operasional dengan filter tanggal WIB (maksimal 366 hari), tren harian/bulanan termasuk hari kosong, status, lima layanan berdasarkan jumlah pesanan, antrean bukti pending dan stok minimum saat ini. Dashboard pelanggan tetap terpisah.
- Menu Laporan aktif untuk admin/manajer dengan rekap layanan dan pemakaian aktual per satuan serta tampilan cetak / simpan PDF melalui browser. Pelanggan tidak mengakses laporan pengelola.
- Jumlah/nilai pesanan mengikuti tanggal pembuatan; nilai final hanya status confirmed/processing/completed/shipped/collected. Penerimaan mengikuti tanggal verifikasi pembayaran, bukan tanggal unggah/transfer dan bukan laba. Sisa tagihan pesanan periode memakai seluruh pembayaran terverifikasi sampai saat ini; pending/rejected tidak mengurangi tagihan. Pesanan dibatalkan tidak masuk peringkat layanan.
- Pemakaian mengikuti occurred_on dan mengecualikan transaksi yang sudah dibalik. Jumlah produksi, terbuang dan total ditampilkan per bahan/satuan tanpa menjumlahkan lintas satuan. Laporan mencerminkan koreksi/pembayaran terkini, bukan snapshot penutupan periode.
- Tidak menambah tabel/relasi database; ERD masih memakai tabel yang telah ada. K-Means belum diterapkan, menunggu penyelarasan unit analisis/fitur dengan proposal. Contoh simulasi bukan hasil penelitian lapangan.
- Verifikasi: 59 tes / 629 assertion lulus, termasuk batas WIB, pemisahan penerimaan dan sisa tagihan, pembatasan peran, validasi tanggal dan rendering cetak. Template dikompilasi; dashboard dan laporan admin diperiksa di browser tanpa mengubah pesanan/pembayaran.


## Implementasi awal K-Means dan sinkronisasi skripsi (3 Oktober 2026)

- Pengguna mengizinkan implementasi data/modul K-Means serta meminta penulisan sinkron dengan aplikasi. Backend tetap PHP–Laravel. Proposal sumber Seminar Proposal.docx telah diperiksa; mencakup layanan, frekuensi, volume, periode, normalisasi, Elbow dan Silhouette tetapi belum menetapkan unit analisis rinci.
- Rancangan teknis versi awal (belum keputusan metodologi dosen): satu layanan-bulan positif, dua fitur frekuensi dan total volume, terpisah per satuan. Layanan/bulan menjadi identitas, bukan kode ordinal untuk jarak. Maksimal 24 bulan penuh yang telah berakhir, 3–300 baris agregat. Bulan kosong tidak otomatis dianggap nol.
- Sumber aplikasi: completed/shipped/collected pada saat run, pengelompokan berdasarkan created_at WIB; frekuensi satu per ID pesanan. Sumber CSV: rekap layanan-bulan, bukan transaksi mentah, dengan validasi header/kode/nama konsisten/duplikasi/angka/periode/satuan. CSV tidak mengubah tabel transaksi/stok. Label simulasi atau operasional belum divalidasi selalu tersimpan.
- Algoritma php-lloyd-minmax-v1: Min–Max, fitur konstan 0, Euclidean, Lloyd hingga label stabil (maks100), hingga10 inisialisasi deterministik dengan pemilihan pusat terjauh; pilih hasil konvergen SSE terkecil. Kandidat K1..min(6,n-1,titik berbeda), K1 baseline SSE saja. Silhouette eksak (singleton0). Admin memilih K>=2 dan mencatat alasan; aplikasi tidak menetapkan K optimal otomatis atau menamai cluster tinggi/sedang/rendah.
- Menu Analisis K-Means aktif: admin menjalankan CSV/aplikasi, melihat riwayat, SSE/Silhouette, kurva Elbow, sebaran, centroid skala asli, tabel dataset/normalisasi/keanggotaan dan ekspor CSV; manajer membaca/ekspor, pelanggan ditolak. Satu contoh analisis #1 enam baris CSV SIMULASI disiapkan terpisah dari pesanan untuk percobaan UI, bukan hasil penelitian.
- ERD akhir: users1:N analysis_runs (user_id FK). analysis_runs menyimpan source, unit, from, to, data_label, reason, result JSON, timestamps. JSON memuat dataset, ID sumber aplikasi, min/max, centroid, evaluasi kandidat, label, versi, iterasi dan SSE/Silhouette. Tidak ada FK ID pesanan dalam JSON. Snapshot tidak berubah ketika master/transaksi diperbarui.
- Acuan lengkap penulisan dan contoh hitung manual: /Applications/XAMPP/xamppfiles/htdocs/Project-Skripsi/izzan-printing/docs/METODOLOGI_KMEANS.md. Dokumen skripsi Word belum diedit pada tahap ini. Sinkronkan batasan, PHP–Laravel, unit/fitur/status, normalisasi, inisialisasi, K dan evaluasi sebelum menulis hasil penelitian.
- Batas klaim: tidak meramalkan stok/pembelian, tidak membuktikan penurunan stockout, tidak menjelaskan sebab pembelian. Hubungan ke bahan memerlukan tinjauan ledger aktual. Satuan sama belum menjamin ukuran/spesifikasi layanan setara; cakupan data, bulan nol, unit layanan vs layanan-bahan, metode normalisasi dan pilihan K perlu diselaraskan dengan dosen/data nyata.
- Verifikasi: 65 tes/661 assertion lulus (SSE2/81 dan Silhouette manual, determinisme, konstanta/singleton/identik, CSV invalid, bulan WIB/status/satuan, akses dan rendering). Migration hanya menambah analysis_runs, tanpa menghapus data. Halaman input/hasil, evaluasi dan grafik diperiksa di browser.
