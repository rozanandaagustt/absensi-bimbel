<?php
class Siswa
{
    private const KOLOM = ['nama_siswa', 'jenis_kelamin', 'jenis_siswa', 'id_tarif', 'alamat', 'nama_wali', 'no_hp_wali', 'tarif_pertemuan', 'status_siswa'];

    public static function format(array $row): array
    {
        $row['id_siswa'] = (int) $row['id_siswa'];
        $row['tarif_pertemuan'] = (float) $row['tarif_pertemuan'];
        $row['id_tarif'] = isset($row['id_tarif']) ? (int) $row['id_tarif'] : null;
        if (isset($row['sisa_tagihan'])) {
            $row['sisa_tagihan'] = (float) $row['sisa_tagihan'];
        }
        return $row;
    }

    public static function find(int $id, bool $lock = false): array
    {
        $row = Database::one('SELECT * FROM siswa WHERE id_siswa = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
        if (!$row) {
            throw new HttpException('Siswa tidak ditemukan.', 404);
        }
        return self::format($row);
    }

    /** @return array{0:array,1:int} */
    public static function paginate(string $search, string $status, int $page, int $perPage, string $jenis = ''): array
    {
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(s.nama_siswa LIKE ? OR s.nama_wali LIKE ? OR s.no_hp_wali LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $where[] = 's.status_siswa = ?';
            $params[] = $status;
        }
        if (in_array($jenis, ['reguler', 'privat'], true)) {
            $where[] = 's.jenis_siswa = ?';
            $params[] = $jenis;
        }
        $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) Database::value("SELECT COUNT(*) FROM siswa s$sql", $params);
        $offset = ($page - 1) * $perPage;
        $rows = Database::all(
            "SELECT s.*, (SELECT COALESCE(SUM(t.sisa),0) FROM (" . Presensi::SQL_TAGIHAN . ") t WHERE t.id_siswa = s.id_siswa) AS sisa_tagihan
             FROM siswa s$sql ORDER BY s.nama_siswa, s.id_siswa LIMIT $perPage OFFSET $offset",
            $params
        );
        return [array_map([self::class, 'format'], $rows), $total];
    }

    public static function create(array $data): int
    {
        $cols = implode(',', self::KOLOM);
        $marks = implode(',', array_fill(0, count(self::KOLOM), '?'));
        Database::run("INSERT INTO siswa ($cols) VALUES ($marks)", array_map(fn($k) => $data[$k], self::KOLOM));
        return Database::insertId();
    }

    public static function update(int $id, array $data): void
    {
        $set = implode(',', array_map(fn($k) => "$k = ?", self::KOLOM));
        Database::run("UPDATE siswa SET $set WHERE id_siswa = ?", [...array_map(fn($k) => $data[$k], self::KOLOM), $id]);
    }
}
