<?php
class MasterTarif
{
    public static function format(array $row): array
    {
        $row['id_tarif'] = (int) $row['id_tarif'];
        $row['nominal'] = (float) $row['nominal'];
        if (isset($row['jumlah_siswa'])) {
            $row['jumlah_siswa'] = (int) $row['jumlah_siswa'];
        }
        return $row;
    }

    public static function all(string $jenis = '', string $status = ''): array
    {
        $where = [];
        $params = [];
        if (in_array($jenis, ['reguler', 'privat'], true)) {
            $where[] = 't.jenis = ?';
            $params[] = $jenis;
        }
        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $where[] = 't.status_tarif = ?';
            $params[] = $status;
        }
        $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        return array_map([self::class, 'format'], Database::all(
            "SELECT t.*, (SELECT COUNT(*) FROM siswa s WHERE s.id_tarif = t.id_tarif) AS jumlah_siswa
             FROM master_tarif t$sql ORDER BY t.jenis, t.nominal, t.id_tarif",
            $params
        ));
    }

    public static function find(int $id): ?array
    {
        $row = Database::one('SELECT * FROM master_tarif WHERE id_tarif = ?', [$id]);
        return $row ? self::format($row) : null;
    }

    public static function create(array $d): int
    {
        if (Database::value('SELECT COUNT(*) FROM master_tarif WHERE jenis = ? AND nama_tarif = ? AND nominal = ?',
            [$d['jenis'], $d['nama_tarif'], $d['nominal']])) {
            throw new HttpException('Tarif yang sama sudah ada. Bila nonaktif, aktifkan kembali.', 422);
        }
        Database::run('INSERT INTO master_tarif (jenis, nama_tarif, nominal) VALUES (?, ?, ?)',
            [$d['jenis'], $d['nama_tarif'], $d['nominal']]);
        return Database::insertId();
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE master_tarif SET status_tarif = ? WHERE id_tarif = ?', [$status, $id]);
    }
}
