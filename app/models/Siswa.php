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
        Database::run("INSERT INTO siswa ($cols) VALUES ($marks)", self::nilai($data));
        return Database::insertId();
    }

    /** Satu INSERT per 100 siswa agar import tidak bolak-balik ke database. */
    public static function createMany(array $daftar): void
    {
        $cols = implode(',', self::KOLOM);
        $satu = '(' . implode(',', array_fill(0, count(self::KOLOM), '?')) . ')';
        foreach (array_chunk($daftar, 100) as $bagian) {
            Database::run("INSERT INTO siswa ($cols) VALUES " . implode(',', array_fill(0, count($bagian), $satu)),
                array_merge(...array_map([self::class, 'nilai'], $bagian)));
        }
    }

    /** Alamat dan nomor HP boleh kosong; disimpan sebagai teks kosong. */
    private static function nilai(array $data): array
    {
        return array_map(fn($k) => in_array($k, ['alamat', 'no_hp_wali'], true) ? (string) ($data[$k] ?? '') : $data[$k], self::KOLOM);
    }

    public static function update(int $id, array $data): void
    {
        $set = implode(',', array_map(fn($k) => "$k = ?", self::KOLOM));
        Database::run("UPDATE siswa SET $set WHERE id_siswa = ?", [...self::nilai($data), $id]);
    }

    /**
     * Menghapus siswa secara permanen. Riwayat presensi dan pembayaran hanya ikut dihapus
     * bila diminta; tanpa itu, siswa yang punya riwayat ditolak.
     */
    public static function delete(int $id, bool $withHistory): void
    {
        Database::transaction(function () use ($id, $withHistory) {
            $siswa = self::find($id, true); // kunci yang sama dengan presensi dan pembayaran
            $presensi = (int) Database::value('SELECT COUNT(*) FROM presensi_siswa WHERE id_siswa = ?', [$id]);
            $bayar = (int) Database::value('SELECT COUNT(*) FROM pembayaran WHERE id_siswa = ?', [$id]);
            if (($presensi || $bayar) && !$withHistory) {
                throw new HttpException('Siswa punya riwayat. Centang "Hapus juga semua riwayat" atau nonaktifkan saja.', 422);
            }
            Database::run('DELETE FROM detail_pembayaran WHERE id_pembayaran IN (SELECT id_pembayaran FROM pembayaran WHERE id_siswa = ?)
                OR id_presensi IN (SELECT id_presensi FROM presensi_siswa WHERE id_siswa = ?)', [$id, $id]);
            Database::run('DELETE FROM pembayaran WHERE id_siswa = ?', [$id]);
            Database::run('DELETE FROM presensi_siswa WHERE id_siswa = ?', [$id]);
            Database::run('DELETE FROM siswa WHERE id_siswa = ?', [$id]);
            error_log("Siswa dihapus: id=$id nama={$siswa['nama_siswa']} presensi=$presensi pembayaran=$bayar");
        });
    }
}
