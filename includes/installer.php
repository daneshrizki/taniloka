<?php
/** Pemasangan awal: membuat database, tabel, dan (opsional) data contoh. Dipakai oleh install.php. */

/** Menjalankan berkas SQL berisi beberapa perintah yang dipisah titik koma di akhir baris. */
function tl_run_sql_file(PDO $pdo, $file)
{
    $sql = file_get_contents($file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*[\r\n]+/', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') {
            $pdo->exec($stmt);
        }
    }
}

function tl_seed_store()
{
    if (!db_one('SELECT id FROM store_settings ORDER BY id LIMIT 1')) {
        db_insert('INSERT INTO store_settings (store_name, address, phone, receipt_footer) VALUES (?, ?, ?, ?)', array('Toko Pertanian', '', '', 'Terima kasih sudah berbelanja di TaniLoka.'));
    }
}

/** Produk contoh toko pertanian (10 produk, 4 kategori). Stok awal dicatat pada stock_movements. */
function tl_seed_products($user_id)
{
    $cats = array('Pupuk', 'Benih', 'Pestisida', 'Alat Pertanian');
    $cid = array();
    foreach ($cats as $c) {
        $row = db_one('SELECT id FROM categories WHERE name = ?', array($c));
        $cid[$c] = $row ? (int)$row['id'] : db_insert('INSERT INTO categories (name) VALUES (?)', array($c));
    }
    $items = array(
        array('Pupuk Urea 50 kg', 'Pupuk', 390000, 18, 'karung', 5, 'Pupuk nitrogen untuk padi dan palawija.'),
        array('Pupuk NPK 50 kg', 'Pupuk', 420000, 24, 'karung', 5, 'Pupuk majemuk NPK.'),
        array('Benih Padi Unggul 5 kg', 'Benih', 85000, 45, 'pak', 10, 'Benih padi varietas unggul.'),
        array('Benih Cabai Rawit 10 g', 'Benih', 28000, 70, 'sachet', 10, ''),
        array('Benih Kangkung 100 g', 'Benih', 22000, 30, 'pak', 5, ''),
        array('Insektisida Cair 250 ml', 'Pestisida', 65000, 35, 'botol', 6, 'Untuk hama ulat dan wereng.'),
        array('Herbisida 1 L', 'Pestisida', 98000, 12, 'botol', 6, 'Pembasmi gulma.'),
        array('Cangkul', 'Alat Pertanian', 85000, 15, 'pcs', 3, ''),
        array('Sabit', 'Alat Pertanian', 35000, 20, 'pcs', 4, ''),
        array('Sprayer Punggung 16 L', 'Alat Pertanian', 265000, 8, 'unit', 2, 'Alat semprot manual.'),
    );
    $n = 0;
    foreach ($items as $it) {
        $n++;
        $sku = 'TL-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
        if (db_one('SELECT id FROM products WHERE sku = ?', array($sku))) {
            continue;
        }
        $pid = db_insert(
            'INSERT INTO products (sku, name, category_id, price, stock, unit, low_stock_threshold, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
            array($sku, $it[0], $cid[$it[1]], $it[2], $it[3], $it[4], $it[5], $it[6] === '' ? null : $it[6])
        );
        tl_move_stock($pid, $user_id, 'initial', $it[3], $it[3], null, tl_now(time() - 7 * 86400));
    }
}

/** Akun demo + beberapa transaksi beberapa hari terakhir. Kata sandi demo: TaniLoka123 */
function tl_seed_demo($password = 'TaniLoka123')
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $code = generate_store_code();
    db_exec('UPDATE store_settings SET store_name = ?, address = ?, phone = ?', array('Toko Tani Makmur', 'Jl. Subak No. 12, Denpasar', 'Telp. 0361-123456'));
    $owner = db_insert("INSERT INTO users (name, email, username, password_hash, role, store_code, is_active, failed_logins, locked_until) VALUES (?, ?, ?, ?, 'owner', ?, 1, 0, NULL)", array('Ayu Lestari', 'pemilik@taniloka.test', 'pemilik', $hash, $code));
    $kasir = db_insert("INSERT INTO users (name, email, username, password_hash, role, store_code, is_active, failed_logins, locked_until) VALUES (?, ?, ?, ?, 'cashier', ?, 1, 0, NULL)", array('Kadek Ayu', 'kasir@taniloka.test', 'kasir', $hash, $code));
    tl_seed_products($owner);

    mt_srand(2026);
    $products = db_all('SELECT id FROM products WHERE is_active = 1 ORDER BY id');
    $ids = array();
    foreach ($products as $p) {
        $ids[] = (int)$p['id'];
    }
    $sale_ids = array();
    for ($d = 5; $d >= 0; $d--) {
        $count = ($d === 0) ? 3 : mt_rand(2, 4);
        for ($k = 0; $k < $count; $k++) {
            $day = strtotime('-' . $d . ' day');
            if ($d === 0) {
                $when_ts = max(strtotime('today') + 60, time() - (($count - $k) * 1500));
            } else {
                $when_ts = strtotime(date('Y-m-d', $day) . ' 08:30:00') + mt_rand(0, 9 * 3600);
            }
            $lines = array();
            $pick = mt_rand(1, 3);
            $chosen = array();
            while (count($lines) < $pick) {
                $pid = $ids[mt_rand(0, count($ids) - 1)];
                if (isset($chosen[$pid])) {
                    continue;
                }
                $chosen[$pid] = true;
                $lines[] = array('id' => $pid, 'qty' => mt_rand(1, 3));
            }
            try {
                $total = 0;
                foreach ($lines as $l) {
                    $total += (int)db_val('SELECT price FROM products WHERE id = ?', array($l['id'])) * $l['qty'];
                }
                $paid = (int)(ceil($total / 50000) * 50000);
                $r = tl_create_sale($lines, $paid, $kasir, tl_now($when_ts));
                $sale_ids[] = $r['id'];
            } catch (TlUserError $e) {
                // Stok contoh tidak cukup: lewati transaksi ini.
            }
        }
    }
    if (count($sale_ids) > 3) {
        tl_cancel_sale($sale_ids[1], $owner, tl_now(time() - 3600));
    }
    tl_adjust_stock($ids[8], 'tambah', 9, $owner, tl_now(time() - 1800));
    tl_adjust_stock($ids[7], 'tambah', 10, $owner, tl_now(time() - 1700));
}

/** Menggabungkan nilai ke includes/config.local.php tanpa menghapus kunci lain (timezone, https, dsb.). */
function tl_write_local_config(array $vals)
{
    $file = TL_ROOT . '/includes/config.local.php';
    $cur = array();
    if (is_file($file)) {
        $loaded = include $file;
        if (is_array($loaded)) {
            $cur = $loaded;
        }
    }
    $cfg = "<?php\n// Dibuat oleh install.php. Boleh diubah manual (lihat komentar di includes/config.php).\nreturn " . var_export(array_merge($cur, $vals), true) . ";\n";
    return @file_put_contents($file, $cfg, LOCK_EX) !== false;
}

/** True bila TaniLoka sudah pernah dipasang: berkas kunci ada, atau database sudah berisi akun. */
function tl_installed()
{
    if (is_file(TL_ROOT . '/storage/installed.lock')) {
        return true;
    }
    return tl_db_ready() && (int)db_val('SELECT COUNT(*) FROM users') > 0;
}

/** Pemasangan boleh dibuka dari komputer ini, atau dari mana saja bila storage/allow_install dibuat (untuk hosting). */
function tl_install_allowed()
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    return in_array($ip, array('127.0.0.1', '::1'), true) || is_file(TL_ROOT . '/storage/allow_install');
}

/** Pemeriksaan lingkungan untuk halaman pemasangan. Setiap butir: array(label, status 'ok'|'warn'|'fail', keterangan). */
function tl_env_checks()
{
    $c = array();
    $c[] = array('Versi PHP', version_compare(PHP_VERSION, '7.4.0', '>=') ? 'ok' : 'fail', PHP_VERSION . ' (' . PHP_INT_SIZE * 8 . '-bit). Dibutuhkan 7.4 atau lebih baru.');
    $c[] = array('Ekstensi pdo_mysql', extension_loaded('pdo_mysql') ? 'ok' : 'fail', extension_loaded('pdo_mysql') ? 'Tersedia.' : 'Tidak aktif. Aktifkan pdo_mysql di PHP (Laragon: Menu > PHP > Extensions).');
    $c[] = array('Ekstensi mbstring', extension_loaded('mbstring') ? 'ok' : 'warn', extension_loaded('mbstring') ? 'Tersedia.' : 'Tidak aktif. Aplikasi tetap jalan, tetapi huruf non-Latin lebih akurat bila mbstring aktif.');
    $c[] = array('Sesi (session)', extension_loaded('session') ? 'ok' : 'fail', extension_loaded('session') ? 'Tersedia.' : 'Tidak aktif.');
    $logs = TL_ROOT . '/storage/logs';
    if (!is_dir($logs)) {
        @mkdir($logs, 0775, true);
    }
    $sess = TL_ROOT . '/storage/sessions';
    if (!is_dir($sess)) {
        @mkdir($sess, 0775, true);
    }
    $w_logs = is_dir($logs) && is_writable($logs);
    $w_sess = is_dir($sess) && is_writable($sess);
    $c[] = array('Folder storage/ bisa ditulis', ($w_logs && $w_sess) ? 'ok' : 'fail', ($w_logs && $w_sess) ? 'Log dan sesi tersimpan di storage/.' : 'Beri izin tulis pada folder storage/ (hosting: izin 755 atau 775).');
    $w_cfg = is_writable(TL_ROOT . '/includes') || (is_file(TL_ROOT . '/includes/config.local.php') && is_writable(TL_ROOT . '/includes/config.local.php'));
    $c[] = array('Folder includes/ bisa ditulis', $w_cfg ? 'ok' : 'warn', $w_cfg ? 'Pengaturan koneksi bisa disimpan otomatis.' : 'Tidak bisa ditulis: koneksi harus disalin manual ke includes/config.local.php (lihat config.local.php.example).');
    return $c;
}

/**
 * Pasang di MySQL/MariaDB: buat database (bila belum ada), tabel, berkas config.local.php, lalu data sesuai pilihan.
 * $owner (opsional): array(name, store_name, email, username, password, password2) untuk langsung membuat akun pemilik.
 * Mengembalikan array pesan hasil. Melempar TlUserError / PDOException bila gagal.
 */
function tl_install_mysql($host, $port, $user, $pass, $dbname, $seed_products, $seed_demo, $owner = null)
{
    $log = array();
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbname)) {
        throw new TlUserError('Nama database hanya boleh huruf, angka, dan garis bawah.');
    }
    if ($owner !== null && !$seed_demo) {
        $e = auth_validate_account(trim($owner['name']), strtolower(trim($owner['email'])), strtolower(trim($owner['username'])), $owner['password'], $owner['password2']);
        if (str_len(trim($owner['store_name'])) < 2 || str_len(trim($owner['store_name'])) > 100) {
            $e[] = 'Nama usaha wajib diisi (2-100 karakter).';
        }
        if ($e) {
            throw new TlUserError(implode(' ', $e));
        }
    }
    $opts = array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC);
    $base = 'mysql:host=' . $host . ';port=' . (int)$port . ';charset=utf8mb4';
    try {
        // Hosting biasa: database sudah dibuat di panel dan pengguna tidak boleh CREATE DATABASE, jadi coba langsung sambung ke database itu.
        $pdo = new PDO($base . ';dbname=' . $dbname, $user, $pass, $opts);
        $log[] = 'Terhubung ke database "' . $dbname . '".';
    } catch (PDOException $ex) {
        // Pada kegagalan sambungan, PDO MySQL menaruh nomor galat MySQL di getCode(); pada galat lain ada di errorInfo[1].
        $mycode = is_numeric($ex->getCode()) ? (int)$ex->getCode() : (int)(isset($ex->errorInfo[1]) ? $ex->errorInfo[1] : 0);
        if ($mycode === 1044) {
            // Hosting: pengguna hanya punya hak pada database yang dibuat lewat panel, jadi database yang belum ada tampil sebagai "akses ditolak".
            throw new TlUserError('Pengguna "' . $user . '" tidak punya akses ke database "' . $dbname . '" (database belum ada, atau pengguna belum diberi hak). Buat database lebih dulu lewat panel hosting (MySQL Databases / phpMyAdmin), tambahkan pengguna ke database itu dengan semua hak, lalu ulangi.');
        }
        if ($mycode !== 1049) {
            throw $ex;
        }
        $pdo = new PDO($base, $user, $pass, $opts);
        try {
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbname . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (PDOException $ex2) {
            throw new TlUserError('Database "' . $dbname . '" belum ada dan pengguna "' . $user . '" tidak boleh membuatnya. Buat database lebih dulu lewat panel hosting (MySQL Databases / phpMyAdmin), lalu ulangi.');
        }
        $pdo->exec('USE `' . $dbname . '`');
        $log[] = 'Database "' . $dbname . '" dibuat.';
    }
    $exists = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn();
    if ($exists) {
        $has_users = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($has_users > 0) {
            throw new TlUserError('Database "' . $dbname . '" sudah berisi akun. Untuk memasang ulang dari nol, hapus database itu lewat phpMyAdmin/HeidiSQL (DROP DATABASE ' . $dbname . ';) lalu jalankan lagi.');
        }
    }
    tl_run_sql_file($pdo, TL_ROOT . '/database/taniloka.sql');
    $log[] = 'Tujuh tabel dibuat.';
    db($pdo);
    tl_seed_store();
    if (!tl_write_local_config(array('driver' => 'mysql', 'host' => $host, 'port' => (int)$port, 'name' => $dbname, 'user' => $user, 'pass' => $pass))) {
        $log[] = 'PERINGATAN: includes/config.local.php tidak bisa ditulis. Salin includes/config.local.php.example menjadi config.local.php dan isi koneksi secara manual.';
    } else {
        $log[] = 'Pengaturan koneksi disimpan.';
    }
    if ($seed_demo) {
        tl_seed_demo();
        $log[] = 'Akun demo dan transaksi contoh dibuat.';
    } elseif ($owner !== null) {
        if ($seed_products) {
            file_put_contents(TL_ROOT . '/storage/seed_products.flag', '1');
        }
        $r = auth_register('owner', $owner);
        if (!$r['ok']) {
            throw new TlUserError(implode(' ', $r['errors']));
        }
        $log[] = 'Akun pemilik "' . strtolower(trim($owner['username'])) . '" dibuat. Kode toko untuk kasir: ' . $r['store_code'] . '.';
        if ($seed_products) {
            $log[] = '10 produk contoh dimasukkan (bisa diubah atau dinonaktifkan pemilik).';
        }
    } elseif ($seed_products) {
        // Tanpa akun pemilik, produk contoh butuh satu pengguna untuk mencatat stok awal: diisi saat pemilik pertama mendaftar.
        $log[] = 'Produk contoh akan terisi saat pemilik pertama mendaftar.';
        file_put_contents(TL_ROOT . '/storage/seed_products.flag', '1');
    }
    @file_put_contents(TL_ROOT . '/storage/installed.lock', 'Dipasang ' . tl_now() . "\n");
    @unlink(TL_ROOT . '/storage/allow_install');
    return $log;
}

/** Dipanggil saat pemilik pertama mendaftar bila produk contoh diminta saat pemasangan. */
function tl_apply_pending_seed($owner_user_id)
{
    $flag = TL_ROOT . '/storage/seed_products.flag';
    if (is_file($flag)) {
        tl_seed_products($owner_user_id);
        @unlink($flag);
    }
}

/** True bila database sudah terhubung dan tabel users ada. */
function tl_db_ready()
{
    try {
        db_val('SELECT COUNT(*) FROM users');
        return true;
    } catch (Exception $ex) {
        return false;
    }
}
