<?php
/** Logika inti: transaksi penjualan, pembatalan, stok, dan aktivitas terbaru. */

function tl_move_stock($product_id, $user_id, $type, $change, $after, $sale_id, $when)
{
    db_insert(
        'INSERT INTO stock_movements (product_id, user_id, type, quantity_change, stock_after, sale_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        array((int)$product_id, (int)$user_id, $type, (int)$change, (int)$after, $sale_id === null ? null : (int)$sale_id, $when)
    );
}

/** Nomor transaksi berikutnya pada tanggal tertentu, mis. TL-20261208-0004. */
function tl_next_number($ymd)
{
    $prefix = 'TL-' . str_replace('-', '', $ymd) . '-';
    $last = db_val('SELECT transaction_number FROM sales WHERE transaction_number LIKE ? ORDER BY transaction_number DESC LIMIT 1', array($prefix . '%'));
    $seq = $last ? ((int)substr($last, strlen($prefix)) + 1) : 1;
    return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
}

/**
 * Menyimpan satu transaksi penjualan secara atomik.
 * $lines = array(array('id' => produk, 'qty' => jumlah), ...). Harga SELALU diambil dari database, bukan dari klien.
 * Mengembalikan array('id' => id transaksi, 'number' => nomor, 'total' =>, 'change' =>).
 * Melempar TlUserError bila data tidak valid atau stok tidak cukup (tidak ada data yang tersimpan).
 */
function tl_create_sale(array $lines, $paid, $cashier_id, $when = null)
{
    if (!$lines) {
        throw new TlUserError('Keranjang masih kosong.');
    }
    if (count($lines) > MAX_CART_LINES) {
        throw new TlUserError('Jumlah baris keranjang terlalu banyak.');
    }
    $merged = array();
    foreach ($lines as $l) {
        $id = isset($l['id']) ? $l['id'] : null;
        $qty = isset($l['qty']) ? $l['qty'] : null;
        if (!is_int($id) || !is_int($qty) || $id < 1 || $qty < 1 || $qty > 100000) {
            throw new TlUserError('Data keranjang tidak valid.');
        }
        $merged[$id] = (isset($merged[$id]) ? $merged[$id] : 0) + $qty;
    }
    ksort($merged);
    if (!is_int($paid) || $paid < 0 || $paid > 1000000000) {
        throw new TlUserError('Uang yang dibayarkan tidak valid.');
    }
    $when = $when === null ? tl_now() : $when;
    $ymd = substr($when, 0, 10);

    $attempt = 0;
    while (true) {
        $attempt++;
        try {
            return db_transaction(function () use ($merged, $paid, $cashier_id, $when, $ymd) {
                $ids = array_keys($merged);
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $rows = db_all('SELECT id, name, price, stock, unit, is_active FROM products WHERE id IN (' . $ph . ') ORDER BY id' . tl_for_update(), $ids);
                $byid = array();
                foreach ($rows as $r) {
                    $byid[(int)$r['id']] = $r;
                }
                $total = 0;
                foreach ($merged as $id => $qty) {
                    if (!isset($byid[$id]) || (int)$byid[$id]['is_active'] !== 1) {
                        throw new TlUserError('Ada produk di keranjang yang sudah tidak tersedia. Muat ulang halaman kasir.');
                    }
                    if ($qty > (int)$byid[$id]['stock']) {
                        throw new TlUserError('Stok "' . $byid[$id]['name'] . '" tidak cukup. Sisa ' . (int)$byid[$id]['stock'] . ' ' . $byid[$id]['unit'] . '.');
                    }
                    $total += (int)$byid[$id]['price'] * $qty;
                }
                if ($paid < $total) {
                    throw new TlUserError('Uang yang dibayarkan kurang dari total belanja.');
                }
                $number = tl_next_number($ymd);
                $change = $paid - $total;
                $sale_id = db_insert(
                    'INSERT INTO sales (transaction_number, cashier_id, transaction_date, total, amount_paid, change_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    array($number, (int)$cashier_id, $when, $total, $paid, $change, 'completed')
                );
                foreach ($merged as $id => $qty) {
                    // Pengurangan stok bersyarat: hanya berhasil bila stok masih cukup (mencegah stok minus).
                    $n = db_exec('UPDATE products SET stock = stock - ? WHERE id = ? AND is_active = 1 AND stock >= ?', array($qty, $id, $qty));
                    if ($n !== 1) {
                        throw new TlUserError('Stok "' . $byid[$id]['name'] . '" baru saja berubah dan tidak cukup. Muat ulang halaman kasir.');
                    }
                    $after = (int)db_val('SELECT stock FROM products WHERE id = ?', array($id));
                    $price = (int)$byid[$id]['price'];
                    db_insert(
                        'INSERT INTO sale_items (sale_id, product_id, product_name_snapshot, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)',
                        array($sale_id, $id, $byid[$id]['name'], $price, $qty, $price * $qty)
                    );
                    tl_move_stock($id, $cashier_id, 'sale', -$qty, $after, $sale_id, $when);
                }
                return array('id' => $sale_id, 'number' => $number, 'total' => $total, 'change' => $change);
            });
        } catch (PDOException $ex) {
            // Dua transaksi bersamaan bisa mendapat nomor yang sama; ulangi dengan nomor baru.
            if ($attempt < 4 && $ex->getCode() === '23000' && stripos($ex->getMessage(), 'transaction_number') !== false) {
                continue;
            }
            throw $ex;
        }
    }
}

/** Membatalkan transaksi. Stok dikembalikan tepat satu kali. */
function tl_cancel_sale($sale_id, $user_id, $when = null)
{
    $when = $when === null ? tl_now() : $when;
    return db_transaction(function () use ($sale_id, $user_id, $when) {
        $sale = db_one('SELECT id, transaction_number, status FROM sales WHERE id = ?', array((int)$sale_id));
        if (!$sale) {
            throw new TlUserError('Transaksi tidak ditemukan.');
        }
        // Pembatalan bersyarat: hanya satu permintaan yang bisa mengubah completed menjadi cancelled.
        $n = db_exec("UPDATE sales SET status = 'cancelled' WHERE id = ? AND status = 'completed'", array((int)$sale_id));
        if ($n !== 1) {
            throw new TlUserError('Transaksi ini sudah dibatalkan sebelumnya.');
        }
        $items = db_all('SELECT product_id, quantity FROM sale_items WHERE sale_id = ? ORDER BY product_id', array((int)$sale_id));
        foreach ($items as $it) {
            db_exec('UPDATE products SET stock = stock + ? WHERE id = ?', array((int)$it['quantity'], (int)$it['product_id']));
            $after = (int)db_val('SELECT stock FROM products WHERE id = ?', array((int)$it['product_id']));
            tl_move_stock((int)$it['product_id'], $user_id, 'cancel', (int)$it['quantity'], $after, (int)$sale_id, $when);
        }
        return $sale['transaction_number'];
    });
}

/**
 * Penyesuaian stok manual. $mode: 'tambah', 'kurangi', atau 'atur' (stok menjadi jumlah tertentu).
 */
function tl_adjust_stock($product_id, $mode, $qty, $user_id, $when = null)
{
    $when = $when === null ? tl_now() : $when;
    if (!in_array($mode, array('tambah', 'kurangi', 'atur'), true) || !is_int($qty) || $qty < 0 || $qty > 1000000) {
        throw new TlUserError('Data penyesuaian tidak valid.');
    }
    if (($mode === 'tambah' || $mode === 'kurangi') && $qty < 1) {
        throw new TlUserError('Jumlah penyesuaian minimal 1.');
    }
    return db_transaction(function () use ($product_id, $mode, $qty, $user_id, $when) {
        $p = db_one('SELECT id, name, stock, unit FROM products WHERE id = ?' . tl_for_update(), array((int)$product_id));
        if (!$p) {
            throw new TlUserError('Produk tidak ditemukan.');
        }
        $old = (int)$p['stock'];
        if ($mode === 'tambah') {
            if ($old + $qty > 100000000) {
                throw new TlUserError('Stok akhir terlalu besar.');
            }
            db_exec('UPDATE products SET stock = stock + ? WHERE id = ?', array($qty, (int)$product_id));
        } elseif ($mode === 'kurangi') {
            $n = db_exec('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', array($qty, (int)$product_id, $qty));
            if ($n !== 1) {
                throw new TlUserError('Stok tidak boleh minus. Stok saat ini ' . $old . ' ' . $p['unit'] . '.');
            }
        } else {
            db_exec('UPDATE products SET stock = ? WHERE id = ?', array($qty, (int)$product_id));
        }
        $after = (int)db_val('SELECT stock FROM products WHERE id = ?', array((int)$product_id));
        $change = $after - $old;
        if ($change === 0) {
            throw new TlUserError('Stok tidak berubah karena jumlahnya sama dengan stok saat ini.');
        }
        tl_move_stock((int)$product_id, $user_id, 'adjustment', $change, $after, null, $when);
        return array('name' => $p['name'], 'unit' => $p['unit'], 'old' => $old, 'new' => $after, 'change' => $change);
    });
}

/** Mengatur ulang SKU otomatis: TL-0001, TL-0002, ... */
function tl_next_sku()
{
    $max = 0;
    foreach (db_all("SELECT sku FROM products WHERE sku LIKE 'TL-%'") as $r) {
        if (preg_match('/^TL-(\d{1,6})$/', $r['sku'], $m)) {
            $max = max($max, (int)$m[1]);
        }
    }
    return 'TL-' . str_pad((string)($max + 1), 4, '0', STR_PAD_LEFT);
}

function movement_label($type)
{
    $l = array('initial' => 'Stok awal', 'sale' => 'Penjualan', 'cancel' => 'Pembatalan transaksi', 'adjustment' => 'Penyesuaian');
    return isset($l[$type]) ? $l[$type] : $type;
}

/** Aktivitas terbaru: transaksi, pembatalan, dan penyesuaian stok, digabung dan diurutkan dari yang terbaru. */
function tl_recent_activity($limit = 5)
{
    $acts = array();
    foreach (db_all('SELECT s.transaction_number AS trx_no, s.total, s.transaction_date AS evt_at, u.name AS who FROM sales s JOIN users u ON u.id = s.cashier_id ORDER BY s.transaction_date DESC, s.id DESC LIMIT ' . (int)$limit) as $r) {
        $acts[] = array('at' => $r['evt_at'], 'text' => $r['who'] . ' mencatat transaksi ' . $r['trx_no'] . ' (' . rupiah($r['total']) . ')');
    }
    $cancels = db_all("SELECT m.sale_id, MIN(m.created_at) AS evt_at, MIN(m.user_id) AS uid, s.transaction_number AS trx_no FROM stock_movements m JOIN sales s ON s.id = m.sale_id WHERE m.type = 'cancel' GROUP BY m.sale_id, s.transaction_number ORDER BY MIN(m.created_at) DESC LIMIT " . (int)$limit);
    foreach ($cancels as $r) {
        $who = db_val('SELECT name FROM users WHERE id = ?', array((int)$r['uid']));
        $acts[] = array('at' => $r['evt_at'], 'text' => $who . ' membatalkan transaksi ' . $r['trx_no']);
    }
    foreach (db_all("SELECT m.created_at AS evt_at, m.quantity_change AS ch, m.stock_after AS af, p.name AS pname, p.unit, u.name AS who FROM stock_movements m JOIN products p ON p.id = m.product_id JOIN users u ON u.id = m.user_id WHERE m.type = 'adjustment' ORDER BY m.created_at DESC, m.id DESC LIMIT " . (int)$limit) as $r) {
        $ch = (int)$r['ch'];
        $acts[] = array('at' => $r['evt_at'], 'text' => $r['who'] . ' menyesuaikan stok ' . $r['pname'] . ' (' . ($ch > 0 ? '+' : '') . $ch . ', menjadi ' . (int)$r['af'] . ' ' . $r['unit'] . ')');
    }
    usort($acts, function ($a, $b) {
        return strcmp($b['at'], $a['at']);
    });
    return array_slice($acts, 0, $limit);
}
