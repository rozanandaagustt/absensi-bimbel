<?php
class DashboardController
{
    public function page(Request $r): void
    {
        view('dashboard/index', ['title' => 'Dashboard', 'active' => 'dashboard', 'scripts' => ['dashboard', 'pembayaran']]);
    }

    public function data(Request $r): void
    {
        $today = date('Y-m-d');
        KalenderService::prepare((int) date('Y'), (int) date('n'));
        $day = Kalender::find($today);

        $active = (int) Database::value("SELECT COUNT(*) FROM siswa WHERE status_siswa = 'aktif'");
        $present = (int) Database::value("SELECT COUNT(*) FROM presensi_siswa WHERE tanggal = ? AND status_kehadiran = 'hadir'", [$today]);
        $unmarked = $day['status_hari'] === 'libur' ? 0 : (int) Database::value(
            "SELECT COUNT(*) FROM siswa s WHERE s.status_siswa = 'aktif'
             AND NOT EXISTS (SELECT 1 FROM presensi_siswa p WHERE p.id_siswa = s.id_siswa AND p.tanggal = ?)",
            [$today]
        );

        $chart = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = strtotime(date('Y-m-01') . " -$i month");
            $chart[] = [
                'label' => mb_substr(NAMA_BULAN[(int) date('n', $start)], 0, 3) . ' ' . date('y', $start),
                'total' => Pembayaran::totalBetween(date('Y-m-01', $start), date('Y-m-t', $start)),
            ];
        }

        $activities = Database::all(
            "(SELECT 'presensi' AS jenis, s.nama_siswa, CONCAT(p.status_kehadiran, '|', p.tanggal) AS info, p.updated_at AS waktu
                FROM presensi_siswa p JOIN siswa s ON s.id_siswa = p.id_siswa ORDER BY p.updated_at DESC LIMIT 8)
             UNION ALL
             (SELECT 'pembayaran', s.nama_siswa, b.jumlah_bayar, b.created_at
                FROM pembayaran b JOIN siswa s ON s.id_siswa = b.id_siswa ORDER BY b.created_at DESC LIMIT 8)
             ORDER BY waktu DESC LIMIT 8"
        );
        foreach ($activities as &$a) {
            if ($a['jenis'] === 'pembayaran') {
                $a['keterangan'] = 'membayar ' . rupiah($a['info']);
            } else {
                [$status, $date] = explode('|', $a['info']);
                $a['keterangan'] = "presensi $status untuk " . tanggal_id($date);
            }
            unset($a['info']);
        }

        Response::success([
            'hari_ini'              => ['tanggal' => $today, 'status_hari' => $day['status_hari'], 'nama_libur' => $day['nama_libur']],
            'siswa_aktif'           => $active,
            'hadir_hari_ini'        => $present,
            'belum_presensi'        => $unmarked,
            'pemasukan_hari_ini'    => Pembayaran::totalBetween($today, $today),
            'pemasukan_bulan_ini'   => Pembayaran::totalBetween(date('Y-m-01'), date('Y-m-t')),
            'tagihan_belum_lunas'   => (float) Database::value('SELECT COALESCE(SUM(sisa),0) FROM (' . Presensi::SQL_TAGIHAN . ') t'),
            'grafik_pemasukan'      => $chart,
            'aktivitas'             => $activities,
        ]);
    }
}
