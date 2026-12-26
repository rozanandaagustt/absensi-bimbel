<?php
class Pembayaran
{
    private const SELECT = 'SELECT b.id_pembayaran, b.kode_pembayaran, b.id_siswa, s.nama_siswa, b.tanggal_pembayaran,
            b.jumlah_bayar, b.metode_pembayaran, b.keterangan, u.nama AS nama_admin
        FROM pembayaran b
        JOIN siswa s ON s.id_siswa = b.id_siswa
        JOIN users u ON u.id_user = b.id_user';

    public static function format(array $r): array
    {
        $r['id_pembayaran'] = (int) $r['id_pembayaran'];
        $r['id_siswa'] = (int) $r['id_siswa'];
        $r['jumlah_bayar'] = (float) $r['jumlah_bayar'];
        return $r;
    }

    public static function find(int $id): array
    {
        $row = Database::one(self::SELECT . ' WHERE b.id_pembayaran = ?', [$id]);
        if (!$row) {
            throw new HttpException('Transaksi tidak ditemukan.', 404);
        }
        return self::format($row) + ['detail' => DetailPembayaran::byPembayaran($id)];
    }

    /**
     * Filter: id_siswa, dari, sampai, cari. perPage 0 = tanpa batas (laporan).
     * @return array{0:array,1:int,2:float}
     */
    public static function filter(array $f, int $page = 1, int $perPage = 0): array
    {
        $where = [];
        $params = [];
        if (!empty($f['id_siswa'])) {
            $where[] = 'b.id_siswa = ?';
            $params[] = (int) $f['id_siswa'];
        }
        if (!empty($f['dari'])) {
            $where[] = 'b.tanggal_pembayaran >= ?';
            $params[] = $f['dari'] . ' 00:00:00';
        }
        if (!empty($f['sampai'])) {
            $where[] = 'b.tanggal_pembayaran <= ?';
            $params[] = $f['sampai'] . ' 23:59:59';
        }
        if (!empty($f['cari'])) {
            $where[] = '(s.nama_siswa LIKE ? OR b.kode_pembayaran LIKE ?)';
            $like = '%' . addcslashes($f['cari'], '%_\\') . '%';
            array_push($params, $like, $like);
        }
        $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $sum = Database::one("SELECT COUNT(*) AS n, COALESCE(SUM(b.jumlah_bayar),0) AS total
            FROM pembayaran b JOIN siswa s ON s.id_siswa = b.id_siswa$sql", $params);
        $limit = $perPage ? ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage) : '';
        $rows = Database::all(self::SELECT . "$sql ORDER BY b.tanggal_pembayaran DESC, b.id_pembayaran DESC$limit", $params);
        return [array_map([self::class, 'format'], $rows), (int) $sum['n'], (float) $sum['total']];
    }

    public static function totalBetween(string $from, string $to): float
    {
        return (float) Database::value(
            'SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE tanggal_pembayaran BETWEEN ? AND ?',
            ["$from 00:00:00", "$to 23:59:59"]
        );
    }
}
