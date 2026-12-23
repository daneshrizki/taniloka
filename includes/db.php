<?php
/** Koneksi dan fungsi bantu database (PDO + prepared statement). */

class TlUserError extends Exception
{
    // Pesan yang boleh ditampilkan langsung kepada pengguna.
}

/**
 * Mengembalikan koneksi PDO tunggal. Boleh diberi PDO sendiri (dipakai installer dan skrip uji).
 */
function db($set = null)
{
    static $pdo = null;
    if ($set !== null) {
        $pdo = $set;
    }
    if ($pdo === null) {
        $pdo = tl_connect();
    }
    return $pdo;
}

function tl_connect($with_db = true)
{
    if (DB_DRIVER === 'sqlite') {
        $pdo = new PDO('sqlite:' . DB_SQLITE_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ($with_db ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ));
    return $pdo;
}

function tl_is_mysql()
{
    return DB_DRIVER !== 'sqlite';
}

/** Tambahan untuk mengunci baris di MySQL; SQLite tidak membutuhkannya. */
function tl_for_update()
{
    return tl_is_mysql() ? ' FOR UPDATE' : '';
}

function tl_bind(PDOStatement $st, array $params)
{
    $i = 1;
    foreach ($params as $k => $v) {
        $name = is_int($k) ? $i++ : $k;
        if (is_int($v)) {
            $st->bindValue($name, $v, PDO::PARAM_INT);
        } elseif ($v === null) {
            $st->bindValue($name, null, PDO::PARAM_NULL);
        } else {
            $st->bindValue($name, (string)$v, PDO::PARAM_STR);
        }
    }
}

function db_run($sql, array $params = array())
{
    $st = db()->prepare($sql);
    tl_bind($st, $params);
    $st->execute();
    return $st;
}

function db_all($sql, array $params = array())
{
    return db_run($sql, $params)->fetchAll();
}

function db_one($sql, array $params = array())
{
    $row = db_run($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_val($sql, array $params = array())
{
    $row = db_run($sql, $params)->fetch(PDO::FETCH_NUM);
    return $row === false ? null : $row[0];
}

/** Menjalankan perubahan dan mengembalikan jumlah baris yang terpengaruh. */
function db_exec($sql, array $params = array())
{
    return db_run($sql, $params)->rowCount();
}

function db_insert($sql, array $params = array())
{
    db_run($sql, $params);
    return (int)db()->lastInsertId();
}

/**
 * Menjalankan fungsi di dalam transaksi database; otomatis rollback bila terjadi galat.
 * Bila MySQL melaporkan deadlock (1213) atau antrean kunci terlalu lama (1205), transaksi diulang sampai 3 kali.
 */
function db_transaction($fn)
{
    $pdo = db();
    for ($try = 1; ; $try++) {
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $retry = $ex instanceof PDOException && $try < 3 && isset($ex->errorInfo[1]) && in_array((int)$ex->errorInfo[1], array(1213, 1205), true);
            if (!$retry) {
                throw $ex;
            }
            usleep(50000 * $try);
        }
    }
}
