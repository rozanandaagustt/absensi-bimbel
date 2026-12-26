<?php
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = require BASE_PATH . '/config/database.php';
            self::$pdo = new PDO(
                "mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4",
                $c['username'],
                $c['password'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ] + self::opsiSsl($c)
            );
            self::$pdo->prepare('SET time_zone = ?')->execute([date('P')]);
        }
        return self::$pdo;
    }

    /** Database cloud wajib memakai koneksi terenkripsi dengan sertifikat terverifikasi. */
    private static function opsiSsl(array $c): array
    {
        if (!$c['ssl']) {
            return [];
        }
        // PHP 8.4+ memindahkan konstanta MySQL ke kelas Pdo\Mysql.
        $baru = class_exists('Pdo\Mysql');
        return [
            constant($baru ? 'Pdo\Mysql::ATTR_SSL_CA' : 'PDO::MYSQL_ATTR_SSL_CA') => $c['ssl_ca'],
            constant($baru ? 'Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT' : 'PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT') => true,
        ];
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::run($sql, $params)->fetch() ?: null;
    }

    public static function value(string $sql, array $params = [])
    {
        return self::run($sql, $params)->fetchColumn();
    }

    public static function insertId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    /** READ COMMITTED agar penjumlahan setelah row lock selalu membaca data terbaru. */
    public static function transaction(callable $fn)
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn(); // ikut transaksi luar: berhasil atau batal bersama
        }
        for ($attempt = 1; ; $attempt++) {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $pdo->beginTransaction();
            try {
                $result = $fn();
                $pdo->commit();
                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $deadlock = $e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1213;
                if (!$deadlock || $attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}
