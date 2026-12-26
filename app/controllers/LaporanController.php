<?php
/**
 * Setiap laporan berbentuk {judul, kolom: [{key,label,tipe}], baris, ringkasan}
 * sehingga tabel web, ekspor CSV, dan API memakai satu sumber data.
 */
class LaporanController
{
    public const PRESENSI = ['bulanan' => 'Presensi Bulanan', 'per_siswa' => 'Kehadiran per Siswa'];
    public const PEMBAYARAN = [
        'per_siswa' => 'Pembayaran per Siswa', 'per_bulan' => 'Pembayaran per Bulan', 'tagihan' => 'Tagihan Belum Lunas',
        'transaksi' => 'Riwayat Transaksi', 'pemasukan' => 'Pemasukan per Tanggal',
    ];

    public function page(Request $r): void
    {
        view('laporan/index', ['title' => 'Laporan', 'active' => 'laporan', 'scripts' => []]);
    }

    public function presensiPage(Request $r): void
    {
        view('laporan/presensi', ['title' => 'Laporan Presensi', 'active' => 'laporan', 'scripts' => ['laporan']]);
    }

    public function pembayaranPage(Request $r): void
    {
        view('laporan/pembayaran', ['title' => 'Laporan Pembayaran', 'active' => 'laporan', 'scripts' => ['laporan']]);
    }

    public function presensi(Request $r): void
    {
        $this->respond($r, $this->buildPresensi($r));
    }

    public function pembayaran(Request $r): void
    {
        $this->respond($r, $this->buildPembayaran($r));
    }

    public function export(Request $r): void
    {
        $report = $r->get('kelompok') === 'presensi' ? $this->buildPresensi($r) : $this->buildPembayaran($r);
        $rows = array_map(fn($row) => array_map(fn($c) => $row[$c['key']] ?? '', $report['kolom']), $report['baris']);
        $name = preg_replace('/[^a-z0-9]+/', '-', strtolower($report['judul']));
        Response::csv("$name-" . date('Ymd') . '.csv', array_column($report['kolom'], 'label'), $rows);
    }

    private function respond(Request $r, array $report): void
    {
        [$page, $perPage] = $r->paging(100, 1000);
        $total = count($report['baris']);
        $report['baris'] = array_slice($report['baris'], ($page - 1) * $perPage, $perPage);
        Response::success($report, 'Berhasil', 200, Response::paginationMeta($total, $page, $perPage));
    }

    private static function col(string $key, string $label, string $type = 'teks'): array
    {
        return ['key' => $key, 'label' => $label, 'tipe' => $type];
    }

    private function range(Request $r): array
    {
        $from = valid_date($r->get('dari')) ? $r->get('dari') : date('Y-m-01');
        $to = valid_date($r->get('sampai')) ? $r->get('sampai') : date('Y-m-t');
        if ($from > $to) {
            throw new HttpException('Tanggal awal harus sebelum tanggal akhir.', 422);
        }
        return [$from, $to];
    }

    private function buildPresensi(Request $r): array
    {
        $type = $r->get('jenis', 'bulanan');
        if (!isset(self::PRESENSI[$type])) {
            throw new HttpException('Jenis laporan tidak dikenal.', 422);
        }
        $count = fn($s) => "COALESCE(SUM(p.status_kehadiran = '$s'),0) AS $s";

        if ($type === 'bulanan') {
            $month = $r->int('bulan', (int) date('n'));
            $year = $r->int('tahun', (int) date('Y'));
            if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
                throw new HttpException('Bulan atau tahun tidak valid.', 422);
            }
            $from = sprintf('%04d-%02d-01', $year, $month);
            $to = date('Y-m-t', strtotime($from));
            $rows = Database::all(
                'SELECT s.nama_siswa, ' . implode(',', array_map($count, STATUS_KEHADIRAN)) . "
                 FROM siswa s LEFT JOIN presensi_siswa p ON p.id_siswa = s.id_siswa AND p.tanggal BETWEEN ? AND ?
                 GROUP BY s.id_siswa, s.nama_siswa, s.status_siswa
                 HAVING s.status_siswa = 'aktif' OR COUNT(p.id_presensi) > 0 ORDER BY s.nama_siswa",
                [$from, $to]
            );
            $columns = [self::col('nama_siswa', 'Nama Siswa')];
            $title = 'Presensi ' . NAMA_BULAN[$month] . " $year";
        } else {
            [$from, $to] = $this->range($r);
            $student = Siswa::find($r->int('id_siswa'));
            $rows = Database::all(
                'SELECT p.tanggal, p.status_kehadiran, p.tarif_saat_presensi AS tarif
                 FROM presensi_siswa p WHERE p.id_siswa = ? AND p.tanggal BETWEEN ? AND ? ORDER BY p.tanggal',
                [$student['id_siswa'], $from, $to]
            );
            $columns = [self::col('tanggal', 'Tanggal', 'tanggal'), self::col('status_kehadiran', 'Status'), self::col('tarif', 'Tarif', 'uang')];
            $title = 'Kehadiran ' . $student['nama_siswa'];
        }

        $summary = [];
        foreach (STATUS_KEHADIRAN as $status) {
            $summary[ucfirst($status)] = $type === 'bulanan'
                ? (int) array_sum(array_column($rows, $status))
                : count(array_filter($rows, fn($x) => $x['status_kehadiran'] === $status));
        }
        if ($type === 'bulanan') {
            foreach (STATUS_KEHADIRAN as $status) {
                $columns[] = self::col($status, ucfirst($status), 'angka');
                foreach ($rows as &$row) {
                    $row[$status] = (int) $row[$status];
                }
                unset($row);
            }
        }
        return ['judul' => $title, 'periode' => ['dari' => $from, 'sampai' => $to], 'kolom' => $columns, 'baris' => $rows,
            'ringkasan' => array_map(fn($k, $v) => ['label' => $k, 'nilai' => $v, 'tipe' => 'angka'], array_keys($summary), $summary)];
    }

    private function buildPembayaran(Request $r): array
    {
        $type = $r->get('jenis', 'transaksi');
        if (!isset(self::PEMBAYARAN[$type])) {
            throw new HttpException('Jenis laporan tidak dikenal.', 422);
        }
        $title = self::PEMBAYARAN[$type];
        $period = null;
        $money = fn(array $rows, array $keys) => array_map(function ($row) use ($keys) {
            foreach ($keys as $k) {
                $row[$k] = (float) $row[$k];
            }
            return $row;
        }, $rows);

        if ($type === 'tagihan') {
            $rows = $money(Database::all(
                'SELECT s.nama_siswa, s.nama_wali, s.no_hp_wali, COUNT(*) AS pertemuan, SUM(t.tarif) AS total, SUM(t.dibayar) AS dibayar, SUM(t.sisa) AS sisa
                 FROM (' . Presensi::SQL_TAGIHAN . ') t JOIN siswa s ON s.id_siswa = t.id_siswa WHERE t.sisa > 0
                 GROUP BY s.id_siswa, s.nama_siswa, s.nama_wali, s.no_hp_wali ORDER BY s.nama_siswa'
            ), ['total', 'dibayar', 'sisa']);
            $columns = [self::col('nama_siswa', 'Nama Siswa'), self::col('nama_wali', 'Wali'), self::col('no_hp_wali', 'No. HP'),
                self::col('pertemuan', 'Pertemuan Belum Lunas', 'angka'), self::col('total', 'Tarif', 'uang'),
                self::col('dibayar', 'Sudah Dibayar', 'uang'), self::col('sisa', 'Sisa', 'uang')];
            $sumKey = 'sisa';
            $sumLabel = 'Total tagihan belum lunas';
        } elseif ($type === 'per_bulan') {
            $year = $r->int('tahun', (int) date('Y'));
            $title .= " $year";
            $rows = $money(Database::all(
                'SELECT MONTH(tanggal_pembayaran) AS bulan_ke, COUNT(*) AS transaksi, SUM(jumlah_bayar) AS total
                 FROM pembayaran WHERE tanggal_pembayaran BETWEEN ? AND ? GROUP BY MONTH(tanggal_pembayaran) ORDER BY bulan_ke',
                ["$year-01-01 00:00:00", "$year-12-31 23:59:59"]
            ), ['total']);
            foreach ($rows as &$row) {
                $row['bulan'] = NAMA_BULAN[(int) $row['bulan_ke']];
            }
            unset($row);
            $columns = [self::col('bulan', 'Bulan'), self::col('transaksi', 'Jumlah Transaksi', 'angka'), self::col('total', 'Pemasukan', 'uang')];
            $sumKey = 'total';
            $sumLabel = 'Total pemasukan';
        } else {
            [$from, $to] = $this->range($r);
            $period = ['dari' => $from, 'sampai' => $to];
            $range = ["$from 00:00:00", "$to 23:59:59"];
            $sumLabel = 'Total pemasukan';
            if ($type === 'transaksi') {
                [$rows] = Pembayaran::filter(['dari' => $from, 'sampai' => $to, 'id_siswa' => $r->int('id_siswa')]);
                $columns = [self::col('kode_pembayaran', 'Kode'), self::col('tanggal_pembayaran', 'Waktu'), self::col('nama_siswa', 'Siswa'),
                    self::col('metode_pembayaran', 'Metode'), self::col('nama_admin', 'Admin'), self::col('jumlah_bayar', 'Nominal', 'uang')];
                $sumKey = 'jumlah_bayar';
            } elseif ($type === 'per_siswa') {
                $sql = 'SELECT s.nama_siswa, COUNT(*) AS transaksi, SUM(b.jumlah_bayar) AS total, MAX(b.tanggal_pembayaran) AS terakhir
                    FROM pembayaran b JOIN siswa s ON s.id_siswa = b.id_siswa WHERE b.tanggal_pembayaran BETWEEN ? AND ?';
                if ($r->int('id_siswa')) {
                    $sql .= ' AND b.id_siswa = ?';
                    $range[] = $r->int('id_siswa');
                }
                $rows = $money(Database::all("$sql GROUP BY s.id_siswa, s.nama_siswa ORDER BY s.nama_siswa", $range), ['total']);
                $columns = [self::col('nama_siswa', 'Nama Siswa'), self::col('transaksi', 'Jumlah Transaksi', 'angka'),
                    self::col('terakhir', 'Terakhir Bayar'), self::col('total', 'Total Dibayar', 'uang')];
                $sumKey = 'total';
            } else {
                $rows = $money(Database::all(
                    'SELECT DATE(tanggal_pembayaran) AS tanggal, COUNT(*) AS transaksi, SUM(jumlah_bayar) AS total
                     FROM pembayaran WHERE tanggal_pembayaran BETWEEN ? AND ? GROUP BY DATE(tanggal_pembayaran) ORDER BY tanggal',
                    $range
                ), ['total']);
                $columns = [self::col('tanggal', 'Tanggal', 'tanggal'), self::col('transaksi', 'Jumlah Transaksi', 'angka'), self::col('total', 'Pemasukan', 'uang')];
                $sumKey = 'total';
            }
        }

        return ['judul' => $title, 'periode' => $period, 'kolom' => $columns, 'baris' => $rows,
            'ringkasan' => [['label' => $sumLabel, 'nilai' => (float) array_sum(array_column($rows, $sumKey)), 'tipe' => 'uang']]];
    }
}
