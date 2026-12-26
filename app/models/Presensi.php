<?php
class Presensi
{
    /** Total alokasi per presensi. */
    public const SQL_DIBAYAR = 'SELECT id_presensi, SUM(jumlah_dibayar) AS dibayar FROM detail_pembayaran GROUP BY id_presensi';

    /** Pertemuan yang ditagih (hanya status hadir) beserta sisanya. */
    public const SQL_TAGIHAN = "SELECT p.id_siswa, p.id_presensi, p.tanggal,
            p.tarif_saat_presensi AS tarif,
            COALESCE((SELECT SUM(d.jumlah_dibayar) FROM detail_pembayaran d WHERE d.id_presensi = p.id_presensi),0) AS dibayar,
            GREATEST(p.tarif_saat_presensi - COALESCE((SELECT SUM(d.jumlah_dibayar) FROM detail_pembayaran d WHERE d.id_presensi = p.id_presensi),0), 0) AS sisa
        FROM presensi_siswa p WHERE p.status_kehadiran = 'hadir'";

    private const SELECT = 'SELECT p.*, COALESCE((SELECT SUM(d.jumlah_dibayar) FROM detail_pembayaran d WHERE d.id_presensi = p.id_presensi),0) AS dibayar
        FROM presensi_siswa p';

    public static function format(array $r): array
    {
        $tarif = (float) $r['tarif_saat_presensi'];
        $dibayar = (float) ($r['dibayar'] ?? 0);
        $hadir = $r['status_kehadiran'] === 'hadir';
        if (!$hadir) {
            $status = 'tidak_ditagih';
        } elseif ($dibayar >= $tarif) {
            $status = 'lunas';
        } else {
            $status = $dibayar > 0 ? 'sebagian' : 'belum';
        }
        return [
            'id_presensi'         => (int) $r['id_presensi'],
            'id_siswa'            => (int) $r['id_siswa'],
            'tanggal'             => $r['tanggal'],
            'jam_presensi'        => $r['jam_presensi'] ? substr($r['jam_presensi'], 0, 5) : null,
            'status_kehadiran'    => $r['status_kehadiran'],
            'tarif_saat_presensi' => $tarif,
            'dibayar'             => $dibayar,
            'sisa'                => $hadir ? max(0, round($tarif - $dibayar, 2)) : 0.0,
            'status_pembayaran'   => $status,
        ];
    }

    public static function find(int $id): array
    {
        $row = Database::one(self::SELECT . ' WHERE p.id_presensi = ?', [$id]);
        if (!$row) {
            throw new HttpException('Data presensi tidak ditemukan.', 404);
        }
        return self::format($row);
    }

    public static function between(array $idSiswa, string $from, string $to): array
    {
        if (!$idSiswa) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($idSiswa), '?'));
        $rows = Database::all(
            self::SELECT . " WHERE p.id_siswa IN ($marks) AND p.tanggal BETWEEN ? AND ? ORDER BY p.tanggal",
            [...$idSiswa, $from, $to]
        );
        return array_map([self::class, 'format'], $rows);
    }
}
