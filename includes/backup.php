<?php
/**
 * Cadangan data: menyusun berkas SQL berisi seluruh isi 7 tabel (perintah INSERT).
 * Pulihkan dengan: buat database kosong, impor database/taniloka.sql, lalu impor berkas cadangan.
 */

function tl_backup_tables()
{
    // Urutan mengikuti ketergantungan kunci asing (induk lebih dulu).
    return array('users', 'categories', 'products', 'sales', 'sale_items', 'stock_movements', 'store_settings');
}

function tl_sql_value($v)
{
    if ($v === null) {
        return 'NULL';
    }
    if (is_int($v)) {
        return (string)$v;
    }
    if (is_float($v)) {
        return rtrim(rtrim(sprintf('%.10F', $v), '0'), '.');
    }
    return db()->quote((string)$v);
}

/**
 * Mengalirkan cadangan ke $emit (fungsi yang menerima potongan teks).
 * Baris dibaca per 500 baris berdasarkan id agar hemat memori.
 */
function tl_backup_stream($emit)
{
    $emit("-- Cadangan data TaniLoka\n");
    $emit('-- Dibuat: ' . tl_now() . ' (' . APP_TIMEZONE . ")\n");
    $emit("-- Pulihkan: buat database kosong, impor database/taniloka.sql, lalu impor berkas ini.\n");
    $emit("-- Berkas ini memuat hash kata sandi pengguna; simpan di tempat yang aman.\n\n");
    if (tl_is_mysql()) {
        $emit("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");
    }
    foreach (tl_backup_tables() as $t) {
        $n = (int)db_val('SELECT COUNT(*) FROM ' . $t);
        $emit('-- ' . $t . ' (' . $n . " baris)\n");
        $last = 0;
        $cols = null;
        while (true) {
            $rows = db_all('SELECT * FROM ' . $t . ' WHERE id > ? ORDER BY id LIMIT 500', array($last));
            if (!$rows) {
                break;
            }
            if ($cols === null) {
                $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
                if (!tl_is_mysql()) {
                    $cols = str_replace('`', '"', $cols);
                }
            }
            $chunks = array_chunk($rows, 100);
            foreach ($chunks as $chunk) {
                $vals = array();
                foreach ($chunk as $r) {
                    $one = array();
                    foreach ($r as $v) {
                        $one[] = tl_sql_value($v);
                    }
                    $vals[] = '(' . implode(', ', $one) . ')';
                }
                $emit('INSERT INTO ' . $t . ' (' . $cols . ") VALUES\n" . implode(",\n", $vals) . ";\n");
            }
            $lastrow = end($rows);
            $last = (int)$lastrow['id'];
            if (count($rows) < 500) {
                break;
            }
        }
        $emit("\n");
    }
    if (tl_is_mysql()) {
        $emit("SET FOREIGN_KEY_CHECKS = 1;\n");
    }
    $emit('-- Selesai.' . "\n");
}
