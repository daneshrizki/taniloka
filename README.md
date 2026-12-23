# TaniLoka — Sistem Kasir (POS) Toko Pertanian

Proyek Pengembangan TI (CA234) · ITB STIKOM Bali · Kelompok TaniLoka · Versi 1.0 (fitur dibekukan)

Aplikasi web kasir untuk toko pertanian: produk dan kategori, stok, kasir (keranjang, pembayaran, struk),
riwayat transaksi, pembatalan, laporan harian/mingguan/bulanan/tahunan (unduh **PDF** dan CSV), serta pengelolaan pengguna, pengaturan toko,
dan cadangan data. Dua peran: **Pemilik** (semua menu) dan **Kasir** (transaksi dan struk).

Dijalankan lewat **Laragon** (panduan di bawah) dan siap dipasang di **hosting sendiri** (lihat `PANDUAN_HOSTING.md`).

> **Catatan jujur.** Kode ini dibangun ulang dari spesifikasi laporan (ERD 7 tabel, DFD, use case, skenario uji Lampiran 5),
> bukan berkas lama yang sudah hilang. Angka "417 pemeriksaan" pada versi lama **tidak berlaku** untuk kode ini.
> Hasil uji kode ini ada di bagian 7 "Status pengujian".

---

## 1. Kebutuhan

| Komponen | Versi |
|---|---|
| Laragon | 5.0.0 (Apache + MySQL) |
| PHP | 7.4.x (kode ditulis kompatibel 7.4; berjalan juga di 8.x) dengan ekstensi `pdo_mysql` (dan `mbstring`, dianjurkan; `zlib` opsional untuk memperkecil berkas PDF) |
| MySQL | bawaan Laragon, `root` tanpa kata sandi |
| Peramban | Chrome / Edge / Firefox terbaru |

Tidak perlu Composer, npm, atau internet: Bootstrap 5.3.2 sudah ada di `assets/vendor/bootstrap`.

## 2. Pasang di Laragon (±3 menit)

1. Ekstrak zip. Salin folder **`taniloka`** ke `D:\laragon\www\` sehingga ada `D:\laragon\www\taniloka\index.php`.
2. Buka Laragon, klik **Start All** (Apache dan MySQL harus hijau).
3. Buka **http://localhost/taniloka/install.php**
   (atau **http://taniloka.test/install.php** bila "Auto virtual hosts" Laragon menyala; mungkin perlu Menu > Apache > Reload).
4. Halaman pemasangan menampilkan **Pemeriksaan lingkungan** (versi PHP, ekstensi, izin folder). Semua butir wajib berstatus OK.
5. Biarkan isian koneksi bawaan (host `127.0.0.1`, port `3306`, pengguna `root`, kata sandi kosong, database `taniloka`), lalu pilih salah satu cara:
   - **Untuk dipakai sungguhan:** isi bagian *Akun pemilik* (nama usaha, nama, email, username, kata sandi) dan centang **Isi 10 produk contoh** bila ingin langsung mencoba kasir.
   - **Untuk presentasi:** centang **Buat akun demo dan transaksi contoh** (akun pemilik diabaikan).
   - Atau kosongkan akun pemilik dan daftar sendiri lewat halaman **Daftar** setelah pemasangan.
6. Klik **Pasang TaniLoka**. Installer membuat database, 7 tabel, menulis `includes/config.local.php`, dan mengunci pemasangan (`storage/installed.lock`).
7. Setelah selesai, **ganti nama atau hapus `install.php`**.
8. Buka **http://localhost/taniloka/** dan masuk.

### Akun demo (hanya bila opsi demo dicentang)

| Peran | Nama pengguna | Kata sandi |
|---|---|---|
| Pemilik | `pemilik` | `TaniLoka123` |
| Kasir | `kasir` | `TaniLoka123` |

Jangan pakai opsi demo untuk toko sungguhan: kata sandinya diketahui umum.

Tanpa opsi demo dan tanpa akun pemilik di installer: daftar sebagai **Pemilik** terlebih dahulu. Kode toko (format `TL-XXXXXX`)
tampil di Dashboard dan menu Pengguna; kasir memakainya saat mendaftar.

### Bila koneksi MySQL Anda berbeda

Salin `includes/config.local.php.example` menjadi `includes/config.local.php`, lalu isi host, port, pengguna, dan kata sandi.
Bisa juga lewat variabel lingkungan `TANILOKA_DB_HOST`, `TANILOKA_DB_PORT`, `TANILOKA_DB_NAME`, `TANILOKA_DB_USER`, `TANILOKA_DB_PASS`.
Pilihan lain di berkas yang sama (zona waktu, HTTPS, tutup pendaftaran kasir) dijelaskan di komentar `includes/config.php`.

### Pasang manual (tanpa install.php)

Buat database `taniloka` (utf8mb4) di HeidiSQL / phpMyAdmin, impor `database/taniloka.sql`, lalu buat `includes/config.local.php`.

## 3. Menu dan fitur

| Menu | Peran | Isi |
|---|---|---|
| Dashboard | Pemilik, Kasir | Ringkasan hari ini: produk aktif, transaksi, stok menipis, transaksi dibatalkan, aktivitas terbaru; kode toko (pemilik) |
| Transaksi Kasir | Kasir | Pilih produk, keranjang, pembayaran (uang pas / pecahan), kembalian, struk yang **mengikuti ukuran kertas** (Otomatis, atau kunci ke Struk 58 mm, Struk 80 mm, A5, A4) |
| Data Produk, Kategori | Pemilik | Tambah, ubah, nonaktifkan, hapus (bila belum terjual); cari dan filter |
| Stok | Pemilik | Nilai stok, penyesuaian (tambah, kurangi, atur), riwayat perubahan stok |
| Riwayat Transaksi | Pemilik | Daftar, filter, rincian, cetak ulang struk, **pembatalan** (stok kembali) |
| Laporan Penjualan | Pemilik | Harian, mingguan (Senin sampai Minggu), bulanan, dan tahunan; produk terlaris, per kategori; **unduh rekap PDF** untuk keempat periode, unduh CSV, cetak |
| **Pengguna** | Pemilik | Daftar akun; nonaktifkan/aktifkan kasir, atur ulang kata sandi (sementara, tampil sekali), buka kunci akun, buat kode toko baru |
| **Pengaturan** | Pemilik | Nama, alamat, telepon, dan teks bawah struk; **unduh cadangan data (.sql)**; informasi sistem |
| **Akun** (klik nama di sidebar) | Pemilik, Kasir | Ubah nama dan email; ganti kata sandi |

## 4. Alur demo yang disarankan (±5 menit)

1. Masuk sebagai kasir (`kasir`) → **Transaksi Kasir** → pilih beberapa produk → **Pembayaran** → isi uang (atau **Uang pas** / pecahan) → **Simpan Transaksi** → struk → **Cetak Struk** → pilih ukuran kertas di dialog cetak peramban (mode **Otomatis** membuat struk mengikuti kertas itu; atau pilih **Ukuran kertas** 58 mm, 80 mm, A5, A4 di halaman struk).
2. Coba beli melebihi stok → ditolak dengan pesan jelas (stok tidak berubah).
3. Masuk **Pemilik** (`pemilik`) → **Dashboard** → **Stok** → **Sesuaikan** → **Riwayat Stok**.
4. **Riwayat Transaksi** → buka detail → **Batalkan Transaksi** (stok kembali, tercatat di riwayat stok).
5. **Laporan Penjualan** → pilih tab Harian, Mingguan, Bulanan, atau Tahunan → **Unduh PDF** (rekap siap cetak) dan **Unduh CSV** (buka di Excel; pemisah titik koma).
6. **Pengaturan** → ubah nama toko dan teks struk → cetak ulang struk (tampil identitas baru). **Unduh cadangan**.
7. **Pengguna** → nonaktifkan kasir → kasir yang sedang masuk langsung terlempar; atur ulang kata sandinya.
8. Keamanan: buka `http://localhost/taniloka/includes/` (ditolak 403); kasir membuka `produk.php` (403); keluar lalu tekan Back.

## 5. Struktur berkas

```
taniloka/
├─ index.php  login.php  daftar.php  logout.php  install.php
├─ dashboard.php  produk.php  produk_form.php  kategori.php
├─ stok.php  stok_sesuaikan.php  stok_riwayat.php
├─ kasir.php  struk.php  riwayat.php  transaksi_detail.php  laporan.php  laporan_pdf.php
├─ pengguna.php  pengaturan.php  akun.php
├─ api/simpan_transaksi.php      (JSON, dipanggil kasir.js)
├─ includes/   config, db (PDO), helpers, auth, sales, reports, pdf, reports_pdf, installer, backup   (diblokir .htaccess)
├─ partials/   header, footer, tampilan umum                                        (diblokir .htaccess)
├─ database/taniloka.sql         skema 7 tabel                                      (diblokir .htaccess)
├─ storage/    logs/ (galat), sessions/ (sesi), installed.lock                      (diblokir .htaccess)
├─ assets/     css, js, img, vendor/bootstrap
├─ README.md  PANDUAN_HOSTING.md
```

Tabel: `users`, `categories`, `products`, `sales`, `sale_items`, `stock_movements`, `store_settings`.
Fitur pelengkap (Pengguna, Pengaturan, Akun, cadangan) memakai kolom yang **sudah ada** di ERD (`users.is_active`, `failed_logins`, `locked_until`, `store_settings.*`); tidak ada tabel atau kolom baru.

## 6. Rancangan keamanan dan integritas data

- Semua query memakai **PDO prepared statement**; keluaran HTML di-escape.
- **CSRF token** pada semua form POST dan API (gagal → 403).
- **Kontrol peran** di sisi server (Kasir tidak bisa membuka halaman Pemilik → 403). Akun yang dinonaktifkan langsung kehilangan sesinya.
- Kata sandi disimpan dengan `password_hash`; sesi dibuat ulang saat masuk dan saat ganti kata sandi; keluar hanya lewat POST.
- **Kunci login**: 5 kali gagal (termasuk salah kata sandi saat ganti kata sandi) → dikunci 5 menit; pesan gagal sengaja umum.
- **Header keamanan** di setiap halaman (CSP tanpa skrip inline, nosniff, frame, referrer, permissions; HSTS bila lewat HTTPS); cookie sesi `HttpOnly` + `SameSite=Lax` (+ `Secure` bila HTTPS).
- **Mode produksi**: galat PHP tidak ditampilkan ke pengunjung; dicatat di `storage/logs/`. Sesi disimpan di `storage/sessions/`.
- **Pemasangan terkunci**: hanya dari localhost, atau dari luar bila ada `storage/allow_install`; setelah terpasang dikunci oleh `storage/installed.lock`.
- **CSV aman**: sel berawalan `= + - @` diberi tanda petik agar tidak dieksekusi Excel.
- **PDF**: `laporan_pdf.php` hanya untuk Pemilik (kasir 403, pengunjung diarahkan ke login). PDF dibuat langsung oleh PHP lewat kelas `includes/pdf.php` (ditulis untuk proyek ini; tanpa Composer, tanpa pustaka atau layanan luar), dengan periode yang divalidasi dan nama berkas yang disaring.
- **Stok atomik**: pengurangan stok memakai `UPDATE ... WHERE stock >= jumlah` dalam transaksi database
  (produk diurutkan menurut id agar tidak saling mengunci); total dihitung ulang di server dari harga di database.
- **Klik ganda "Simpan"** tidak membuat transaksi ganda (token sekali pakai).
- Nomor transaksi `TL-YYYYMMDD-NNNN`, dicoba ulang otomatis bila bentrok.

## 7. Status pengujian (apa adanya)

Pengujian dilakukan di lingkungan pengembangan saya (Linux), **bukan** di Laragon Anda.

| Uji | Hasil |
|---|---|
| Rangkaian uji HTTP end-to-end (25 skenario Lampiran 5 + keamanan + 2 sesi bersamaan berebut stok terakhir + fitur Pengguna/Pengaturan/Akun/cadangan, termasuk **memulihkan cadangan ke database kosong**), server bawaan PHP 8.3 + **MariaDB 10.11**, lewat `install.php` sungguhan | **437 / 437** lulus, 0 peringatan PHP |
| Sama, di belakang **Apache 2.4 + mod_php 8.3** di subfolder `/taniloka` + MariaDB, ditambah 19 pemeriksaan `.htaccess` (berkas internal 403, daftar folder tertutup, gzip, cache) | **437 / 437** dan **19 / 19** lulus, 0 peringatan PHP |
| Sama, di belakang **Nginx 1.24 + PHP-FPM 8.3** memakai konfigurasi dari `PANDUAN_HOSTING.md`, ditambah 16 pemeriksaan berkas terlarang | **437 / 437** dan **16 / 16** lulus |
| Sama dengan SQLite (hanya sarana uji; uji berebut-stok bersamaan dilonggarkan karena SQLite mengunci seluruh berkas) | 430 / 430 lulus |
| Pemasangan dan hosting: pemasangan dari alamat non-localhost (terkunci tanpa `allow_install`), pengguna database tanpa hak CREATE DATABASE, akun pemilik wajib, kunci setelah terpasang, konfigurasi tidak menimpa kunci lain, galat tidak bocor, pemulihan kata sandi pemilik lewat SQL panduan, pemasangan lokal (pemilik dan demo), mode HTTPS (cookie Secure/HSTS) | **59 / 59** lulus |
| Kode di **PHP 7.4.33 asli** (php-wasm) + SQLite: fungsi inti, alur halaman, API, struk, laporan, CSV, PDF, pembatalan, 403, Pengaturan/Pengguna/Akun/cadangan, serta nilai di atas Rp 2,1 miliar | **149 / 149** lulus |
| Pemeriksa sintaks PHP 7.4 pada 41 berkas | 0 masalah |
| Peramban (Chrome headless, layar laptop 1366 px dan HP 390 px): semua halaman, termasuk halaman baru | 0 galat konsol, tanpa geser horizontal di HP |

Pengujian mendapati dan memperbaiki: tata letak dua kolom (Kategori, Detail Transaksi) yang tidak menumpuk di layar HP, serta
pesan galat pemasangan yang membingungkan saat pengguna database tidak berhak atas database yang belum dibuat.

**Belum diuji (harus dicoba sendiri):**

- Laragon 5.0.0 yang sebenarnya, **MySQL** Laragon (yang diuji MariaDB 10.11), jalur Windows (`D:\laragon\www`).
- **PHP 7.4.19 Win32 x86** persisnya (yang diuji 7.4.33; runtime uji-nya 64-bit, jadi **perilaku bilangan bulat 32-bit tidak teruji langsung**).
  Kode sudah dibuat aman untuk itu (jumlah uang diproses sebagai float), tetapi ini belum dibuktikan di PHP 32-bit sungguhan.
- **Penyedia hosting tertentu** (cPanel/hPanel, dan lain-lain). Konfigurasi hosting diuji secara tiruan, bukan di penyedia sungguhan.
- Printer thermal sungguhan. Struk dicetak lewat dialog cetak peramban. Mode bawaan **Otomatis** membuat struk mengikuti ukuran kertas yang dipilih di dialog cetak; tersedia juga ukuran terkunci Struk 58 mm, Struk 80 mm, A5, dan A4 (pilihan diingat di cookie peramban, bukan di database). Hasil cetak hanya diperiksa sebagai PDF dari Chrome pada kertas 58 mm, 80 mm, A5, A4, dan Letter, bukan di dialog cetak Chrome yang sebenarnya dan bukan di printer fisik. Jika printer tidak menyediakan ukuran kertas yang dipilih, Chrome memakai kertas bawaan printer itu.
- Berkas **PDF** rekap penjualan hanya diperiksa dengan `qpdf` dan `pdftotext`/`pdftoppm` (poppler) di lingkungan pengembang; belum dibuka dengan Adobe Reader atau pembaca PDF di komputer Anda dan belum dicetak di printer fisik.
- Uji keberterimaan oleh pengguna sungguhan (kuesioner).

Berkas bukti uji ada di folder `bukti_uji/` (log keluaran dan skrip uji).

## 8. Masalah umum

| Gejala | Penyebab / solusi |
|---|---|
| `install.php`: "Tidak bisa terhubung ke MySQL" | MySQL belum jalan → klik **Start All** di Laragon; cek port (3306 atau 3307). |
| `install.php`: "Sudah terpasang" padahal ingin mengulang | Hapus database `taniloka` di HeidiSQL, hapus `storage/installed.lock` dan `includes/config.local.php`, lalu buka lagi `install.php` (bila sudah diganti nama, kembalikan namanya). |
| Halaman galat 500 | Buka `storage/logs/error.log`; pesan galat teknis ditulis di sana (tidak ditampilkan ke pengguna). |
| CSS tidak termuat | Pastikan folder bernama `taniloka` dan dibuka lewat `http://localhost/taniloka/` (bukan membuka berkas langsung). |
| Lupa kata sandi demo | `TaniLoka123` (akun `pemilik` dan `kasir`). |
| Kasir lupa kata sandi | Pemilik: **Pengguna → Atur ulang kata sandi**. |
| Pemilik lupa kata sandi | Lihat `PANDUAN_HOSTING.md`, bagian Operasional (satu perintah SQL di phpMyAdmin/HeidiSQL). |
| Tombol Unduh PDF menghasilkan galat atau berkas kosong | Buka `storage/logs/error.log`. PDF dibuat tanpa ekstensi tambahan (`zlib` dan `mbstring` hanya opsional); pastikan Anda masuk sebagai Pemilik dan folder `storage/` bisa ditulis. |
| Excel membuka CSV berantakan | Gunakan Data > From Text/CSV, pemisah titik koma, UTF-8. Berkas sudah berisi BOM sehingga biasanya terbaca benar. |

## 9. Catatan versi

- Penomoran, istilah, dan tampilan mengikuti laporan (nama **TaniLoka**, toko contoh **Toko Tani Makmur**).
- PHP 7.4 tidak lagi mendapat pembaruan keamanan resmi; untuk produksi sungguhan disarankan PHP 8.x. Untuk keperluan tugas ini PHP 7.4 sesuai lingkungan Laragon di perangkat kelompok.
- Fitur dibekukan pada versi 1.0. Cadangan otomatis terjadwal, notifikasi stok, cetak ke printer thermal, dan pencatatan pembelian dari pemasok belum ada (lihat Bab 6 laporan, rekomendasi pengembangan lanjutan).

## Riwayat perubahan versi 1.0

- 19 Des 2026: struk mengikuti ukuran kertas yang dipilih di dialog cetak (mode Otomatis, bawaan), dengan pilihan ukuran terkunci Struk 58 mm, Struk 80 mm, A5, dan A4; tinggi kertas struk gulungan mengikuti isi struk; margin halaman 0 (header dan footer peramban tidak tercetak). Tidak ada perubahan database. Rangkaian uji bertambah menjadi 341 pemeriksaan alur.
- 21 Des 2026: Laporan Penjualan bertambah tab **Mingguan** (Senin sampai Minggu) dan **Tahunan**, serta tombol **Unduh PDF** untuk keempat periode (rekap berisi ringkasan, rincian, produk terlaris, dan penjualan per kategori; dibuat oleh kelas PDF buatan sendiri, tanpa pustaka luar). Unduh CSV kini tersedia untuk keempat periode. Tab laporan dirapikan di layar HP. Tidak ada perubahan database. Rangkaian uji bertambah menjadi 437 pemeriksaan alur.
