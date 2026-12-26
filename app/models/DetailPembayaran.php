<?php
class DetailPembayaran
{
    public static function create(int $idPembayaran, int $idPresensi, float $jumlah): void
    {
        Database::run(
            'INSERT INTO detail_pembayaran (id_pembayaran, id_presensi, jumlah_dibayar) VALUES (?,?,?)',
            [$idPembayaran, $idPresensi, $jumlah]
        );
    }

    public static function byPembayaran(int $idPembayaran): array
    {
        $rows = Database::all(
            'SELECT d.id_presensi, p.tanggal, p.tarif_saat_presensi, d.jumlah_dibayar
             FROM detail_pembayaran d JOIN presensi_siswa p ON p.id_presensi = d.id_presensi
             WHERE d.id_pembayaran = ? ORDER BY p.tanggal',
            [$idPembayaran]
        );
        return array_map(fn($r) => [
            'id_presensi'         => (int) $r['id_presensi'],
            'tanggal'             => $r['tanggal'],
            'tarif_saat_presensi' => (float) $r['tarif_saat_presensi'],
            'jumlah_dibayar'      => (float) $r['jumlah_dibayar'],
        ], $rows);
    }
}
