# TaniLoka: Panduan Hosting

Panduan memasang TaniLoka di hosting sendiri (shared hosting cPanel atau VPS). Untuk Laragon, lihat `README.md`.

> **Catatan jujur.** Langkah di bawah disusun dari konfigurasi standar PHP/MySQL dan sudah diuji pada skenario tiruan di mesin pengembang
> (pemasangan dari alamat non-localhost, pengguna database tanpa hak CREATE DATABASE, Apache 2.4 dengan `.htaccess`, Nginx 1.24 + PHP-FPM 8.3 dengan
> konfigurasi pada bagian 5, mode HTTPS lewat proxy). **Belum diuji pada penyedia hosting tertentu.** Tampilan panel (cPanel, hPanel, dan lain-lain)
> berbeda antarpenyedia; sesuaikan namanya.

## 1. Syarat server

| Komponen | Syarat |
|---|---|
| PHP | 7.4 atau lebih baru (8.x juga bisa) |
| Ekstensi PHP | `pdo_mysql` (wajib), `mbstring` (dianjurkan), `session`; `zlib` opsional (memperkecil berkas PDF). Unduh PDF tidak butuh pustaka atau ekstensi lain |
| Database | MySQL 5.7+ atau MariaDB 10.3+ |
| Web server | Apache 2.4 (`.htaccess` ikut terpasang) atau Nginx (lihat bagian 5) |
| HTTPS | Sangat dianjurkan (kasir memasukkan kata sandi; SSL gratis tersedia di hampir semua hosting) |

Halaman pemasangan memeriksa PHP, ekstensi, dan izin folder, lalu menandai butir yang perlu diperbaiki.

## 2. Pemasangan di shared hosting (cPanel)

1. **Pilih versi PHP** (MultiPHP Manager atau Select PHP Version): 7.4 atau 8.x, dan pastikan ekstensi `pdo_mysql` dan `mbstring` aktif.
2. **Buat database dan pengguna** (MySQL Databases): buat database, buat pengguna dengan kata sandi kuat, lalu *tambahkan pengguna ke database dengan semua hak (ALL PRIVILEGES)*. Catat tiga nilainya; di cPanel biasanya berawalan nama akun, misalnya `akun_taniloka` dan `akun_kasir`.
3. **Unggah berkas.** Ekstrak zip di komputer, lalu unggah **isi folder `taniloka`** lewat File Manager atau FTP ke:
   - `public_html/` bila TaniLoka dipasang di domain utama, atau
   - `public_html/taniloka/` bila dipasang di subfolder, atau
   - folder dokumen subdomain (misalnya `kasir.contoh.com`).
4. **Izin folder:** folder 755, berkas 644. Folder `storage/` dan `includes/` harus bisa ditulis oleh PHP (di cPanel biasanya sudah demikian; bila halaman pemasangan menandainya merah, ubah ke 775).
5. **Buka kunci pemasangan:** buat **berkas kosong bernama `allow_install` di dalam folder `storage/`** (File Manager > New File). Tanpa berkas ini, `install.php` menolak dibuka dari luar komputer demi keamanan.
6. Buka `https://domain-anda/install.php` (atau `/taniloka/install.php`). Periksa "Pemeriksaan lingkungan", isi:
   - Host `localhost` (atau yang tertera di panel), port `3306`, pengguna, kata sandi, dan nama database dari langkah 2;
   - **Akun pemilik** (wajib di hosting, supaya tidak ada orang lain yang sempat mendaftar lebih dulu);
   - biarkan "Isi 10 produk contoh" tercentang bila ingin bisa langsung mencoba, lalu hapus atau ubah produknya di menu Data Produk.
7. Setelah "Pemasangan selesai": pemasangan terkunci otomatis (`storage/installed.lock` dibuat dan `allow_install` dihapus). **Hapus `install.php`** lewat File Manager.
8. Masuk sebagai pemilik, buka **Pengaturan** dan isi nama, alamat, telepon, dan teks bawah struk toko Anda. Buka **Pengguna** untuk melihat kode toko bagi kasir.

### HTTPS

- Aktifkan SSL (AutoSSL / Let's Encrypt) di panel, lalu buka `.htaccess` dan hapus tanda `#` pada tiga baris "paksa HTTPS".
- Bila situs berada di belakang proxy atau CDN (misalnya Cloudflare) yang meneruskan HTTPS ke server Anda dalam bentuk HTTP biasa, tambahkan `'https' => 'proxy',` ke `includes/config.local.php`. Cookie sesi lalu ditandai `Secure` dan header HSTS dikirim. Tanpa ini, cookie tidak ditandai `Secure`.
- Pilihan `'https'`: `'auto'` (bawaan; hanya percaya HTTPS langsung), `'proxy'` (percaya header `X-Forwarded-Proto`), `'on'` (selalu anggap HTTPS).

### Pengaturan lain (`includes/config.local.php`)

```php
return array(
    // ... koneksi (dibuat otomatis oleh installer) ...
    'timezone' => 'Asia/Jakarta',            // bawaan Asia/Makassar (WITA); Asia/Jayapura untuk WIT
    'allow_cashier_registration' => false,   // tutup pendaftaran kasir mandiri
    'https' => 'proxy',                       // lihat bagian HTTPS
);
```

Installer menambah atau mengubah hanya kunci koneksi; kunci lain tidak ditimpa.

## 3. Pemasangan manual (tanpa install.php)

1. Impor `database/taniloka.sql` ke database yang sudah dibuat (phpMyAdmin > Import).
2. Salin `includes/config.local.php.example` menjadi `includes/config.local.php`, isi koneksi.
3. **Segera** buka `daftar.php` dan daftar sebagai Pemilik. Sebelum pemilik pertama terdaftar, halaman Daftar terbuka untuk siapa pun, jadi jangan biarkan situs publik tanpa pemilik.

Karena itu, jalur installer (bagian 2) lebih aman.

## 4. Operasional

- **Cadangan:** menu *Pengaturan > Unduh cadangan (.sql)*. Simpan berkasnya di tempat aman (berisi hash kata sandi). Lakukan rutin (misalnya mingguan) dan sebelum pembaruan. Cadangan otomatis terjadwal **tidak** tersedia pada versi ini; gunakan fitur backup hosting sebagai pelengkap.
- **Memulihkan:** buat database kosong, impor `database/taniloka.sql`, lalu impor berkas cadangan (phpMyAdmin > Import). Untuk berkas besar, gunakan CLI: `mysql -u pengguna -p namadb < berkas.sql`.
- **Kasir baru:** berikan kode toko (menu Pengguna). Kasir yang berhenti: nonaktifkan, bukan hapus, agar riwayat transaksi tetap utuh. Kasir lupa kata sandi: *Pengguna > Atur ulang kata sandi*.
- **Pemilik lupa kata sandi:** lewat phpMyAdmin, jalankan perintah berikut (mengubah kata sandi pemilik menjadi `Pemulihan2026`, lalu **segera masuk dan ganti** di menu Akun):

  ```sql
  UPDATE users
     SET password_hash = '$2y$10$hFHlkYf5qdrgoknRdTXIQuuGCw7MY.xPrUkCT9n4xU.K.TtTeXzOq',
         failed_logins = 0, locked_until = NULL, is_active = 1
   WHERE role = 'owner';
  ```
- **Log galat:** `storage/logs/error.log` (galat aplikasi) dan `storage/logs/php_error.log` (galat PHP). Pengunjung tidak melihat rincian galat (mode produksi). Untuk mencari masalah sementara, tambahkan `'debug' => true,` ke `config.local.php`, lalu **hapus lagi**.
- **Memperbarui versi:** cadangkan database, lalu timpa berkas aplikasi *kecuali* `includes/config.local.php` dan folder `storage/`.
- **Sesi:** disimpan di `storage/sessions/` (tidak berbagi folder sementara dengan situs lain) dan dibersihkan otomatis setelah 8 jam tidak aktif.

## 5. VPS dengan Nginx + PHP-FPM

`.htaccess` tidak dipakai Nginx, jadi folder internal harus dikunci di konfigurasi server. Contoh (sesuaikan `root` dan soket PHP-FPM):

```nginx
server {
    server_name kasir.contoh.com;
    root /var/www/taniloka;
    index index.php;

    # Folder dan berkas internal tidak boleh diakses dari web
    location ~ ^/(includes|partials|database|storage)/ { deny all; return 404; }
    location ~* \.(sql|md|log|lock|flag|sqlite|example|bak)$ { deny all; return 404; }
    location ~ /\.(ht|git) { deny all; }

    location / { try_files $uri $uri/ =404; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php7.4-fpm.sock;
    }
    location ~* \.(css|js|svg|png)$ { expires 7d; }
}
```

Pasang SSL dengan Certbot. Di balik Nginx yang meneruskan HTTPS ke aplikasi sebagai HTTP, atur `'https' => 'proxy'` dan teruskan `fastcgi_param HTTPS on;` bila terminasi SSL ada di Nginx yang sama.

Setelah pasang, uji bahwa `https://domain/includes/config.php`, `https://domain/database/taniloka.sql`, dan `https://domain/storage/installed.lock` mengembalikan 403 atau 404 (bukan isi berkas).

## 6. Daftar periksa keamanan sebelum dipakai nyata

- [ ] `install.php` sudah dihapus
- [ ] Kata sandi pemilik kuat (bukan contoh di panduan ini) dan kata sandi pengguna database unik
- [ ] HTTPS aktif, dan pengalihan HTTP ke HTTPS dinyalakan
- [ ] `https://domain/includes/` dan `https://domain/storage/` mengembalikan 403/404
- [ ] Produk contoh sudah diganti atau dinonaktifkan; nama dan alamat toko diisi di Pengaturan
- [ ] Opsi akun demo **tidak** dipakai (akun `pemilik` dan `kasir` berkata sandi publik)
- [ ] Cadangan pertama sudah diunduh dan bisa dipulihkan (coba di database kosong)
- [ ] Laporan Penjualan > **Unduh PDF** dicoba untuk satu periode dan berkasnya terbuka dengan baik
- [ ] `'debug'` tidak aktif

## 7. Pemecahan masalah

| Gejala | Penyebab umum |
|---|---|
| Halaman putih atau "Terjadi kesalahan pada server" | Lihat `storage/logs/error.log`. Biasanya versi PHP di bawah 7.4, ekstensi `pdo_mysql` mati, atau koneksi database salah |
| "Tidak bisa terhubung ke MySQL" saat memasang | Host/pengguna/kata sandi/nama database salah; pengguna belum ditambahkan ke database; host bukan `localhost` di penyedia tertentu |
| "Pengguna tidak punya akses ke database" | Database belum dibuat di panel, atau pengguna belum diberi hak atas database itu |
| "Pemasangan dikunci" | Buat berkas kosong `storage/allow_install` (bagian 2 langkah 5) |
| "Sesi formulir kedaluwarsa" terus-menerus | Cookie diblokir, `storage/` tidak bisa ditulis, atau situs HTTPS di balik proxy tanpa `'https' => 'proxy'` |
| Kasir tidak bisa masuk padahal kata sandi benar | Akun terkunci 5 menit setelah 5 kali salah (pemilik bisa membuka kunci di menu Pengguna), atau akun dinonaktifkan |
| Jam transaksi bergeser | Atur `'timezone'` di `config.local.php` |
