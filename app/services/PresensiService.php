<?php
class PresensiService
{
    /** Data tabel bulanan: kalender, siswa, dan seluruh presensinya. */
    public static function grid(int $year, int $month, string $search, int $page, int $perPage, string $jenis = ''): array
    {
        KalenderService::prepare($year, $month);
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));

        // Siswa nonaktif tetap tampil pada bulan yang memiliki riwayat.
        $where = "(s.status_siswa = 'aktif' OR EXISTS (SELECT 1 FROM presensi_siswa p WHERE p.id_siswa = s.id_siswa AND p.tanggal BETWEEN ? AND ?))";
        $params = [$from, $to];
        if ($search !== '') {
            $where .= ' AND s.nama_siswa LIKE ?';
            $params[] = '%' . addcslashes($search, '%_\\') . '%';
        }
        if (in_array($jenis, ['reguler', 'privat'], true)) {
            $where .= ' AND s.jenis_siswa = ?';
            $params[] = $jenis;
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM siswa s WHERE $where", $params);
        $offset = ($page - 1) * $perPage;
        $students = array_map([Siswa::class, 'format'], Database::all(
            "SELECT s.id_siswa, s.nama_siswa, s.tarif_pertemuan, s.status_siswa, s.jenis_kelamin, s.jenis_siswa,
                    (SELECT COALESCE(SUM(t.sisa),0) FROM (" . Presensi::SQL_TAGIHAN . ") t WHERE t.id_siswa = s.id_siswa) AS sisa_tagihan
             FROM siswa s WHERE $where
             ORDER BY s.nama_siswa, s.id_siswa LIMIT $perPage OFFSET $offset",
            $params
        ));

        return [[
            'tahun'    => $year,
            'bulan'    => $month,
            'hari_ini' => date('Y-m-d'),
            'kalender' => Kalender::between($from, $to),
            'siswa'    => $students,
            'presensi' => Presensi::between(array_column($students, 'id_siswa'), $from, $to),
        ], Response::paginationMeta($total, $page, $perPage)];
    }

    public static function create(array $input, int $idUser): array
    {
        $data = Validator::check($input, [
            'id_siswa'         => 'required|integer',
            'tanggal'          => 'required|date',
            'status_kehadiran' => 'required|in:hadir,izin,sakit,alpa',
            'jam_presensi'     => 'time',
        ]);
        $pay = self::wantsPayment($input, $data['status_kehadiran']);
        self::assertOpenDate($data['tanggal']);

        try {
            $id = Database::transaction(function () use ($data, $idUser, $pay) {
                $student = Siswa::find((int) $data['id_siswa'], true);
                if ($student['status_siswa'] !== 'aktif') {
                    throw new HttpException('Siswa nonaktif tidak dapat dipresensi.', 422);
                }
                Database::run(
                    'INSERT INTO presensi_siswa (id_siswa,tanggal,jam_presensi,status_kehadiran,tarif_saat_presensi,id_user) VALUES (?,?,?,?,?,?)',
                    [$student['id_siswa'], $data['tanggal'], $data['jam_presensi'], $data['status_kehadiran'], $student['tarif_pertemuan'], $idUser]
                );
                $id = Database::insertId();
                if ($pay) {
                    self::settle($id, $idUser);
                }
                return $id;
            });
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                throw new HttpException('Siswa sudah dipresensi pada tanggal tersebut.', 409);
            }
            throw $e;
        }
        return Presensi::find($id);
    }

    public static function update(int $id, array $input, int $idUser): array
    {
        $current = Presensi::find($id);
        $data = Validator::check($input + ['status_kehadiran' => $current['status_kehadiran'], 'jam_presensi' => $current['jam_presensi']], [
            'status_kehadiran' => 'required|in:hadir,izin,sakit,alpa',
            'jam_presensi'     => 'time',
        ]);
        $pay = self::wantsPayment($input, $data['status_kehadiran']);
        self::assertOpenDate($current['tanggal']);

        Database::transaction(function () use ($id, $current, $data, $idUser, $pay) {
            Siswa::find($current['id_siswa'], true); // kunci yang sama dengan proses pembayaran
            if ($data['status_kehadiran'] !== 'hadir' && self::paid($id) > 0) {
                throw new HttpException('Pertemuan ini sudah memiliki pembayaran, status harus tetap Hadir.', 409);
            }
            Database::run(
                'UPDATE presensi_siswa SET status_kehadiran = ?, jam_presensi = ?, id_user = ? WHERE id_presensi = ?',
                [$data['status_kehadiran'], $data['jam_presensi'], $idUser, $id]
            );
            if ($pay) {
                self::settle($id, $idUser);
            }
        });
        return Presensi::find($id);
    }

    /** Untuk membatalkan salah klik. Ditolak bila sudah ada pembayaran. */
    public static function delete(int $id): void
    {
        $current = Presensi::find($id);
        self::assertOpenDate($current['tanggal']);
        Database::transaction(function () use ($id, $current) {
            Siswa::find($current['id_siswa'], true);
            if (self::paid($id) > 0) {
                throw new HttpException('Presensi yang sudah dibayar tidak dapat dihapus.', 409);
            }
            Database::run('DELETE FROM presensi_siswa WHERE id_presensi = ?', [$id]);
        });
    }

    private static function wantsPayment(array $input, string $status): bool
    {
        $pay = filter_var($input['bayar'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($pay && $status !== 'hadir') {
            throw new HttpException('Pembayaran hanya untuk status Hadir.', 422);
        }
        return $pay;
    }

    /** Melunasi sisa satu pertemuan (centang "Sudah bayar"). Tidak berbuat apa-apa bila sudah lunas. */
    private static function settle(int $id, int $idUser): void
    {
        $record = Presensi::find($id);
        if ($record['sisa'] > 0) {
            PembayaranService::bayar([
                'id_siswa' => $record['id_siswa'], 'id_presensi' => [$id],
                'jumlah_bayar' => $record['sisa'], 'metode_pembayaran' => 'harian',
            ], $idUser);
        }
    }

    private static function paid(int $id): float
    {
        return (float) Database::value('SELECT COALESCE(SUM(jumlah_dibayar),0) FROM detail_pembayaran WHERE id_presensi = ?', [$id]);
    }

    private static function assertOpenDate(string $date): void
    {
        if ($date > date('Y-m-d')) {
            throw new HttpException('Presensi belum dapat diisi untuk tanggal yang akan datang.', 422);
        }
        KalenderService::prepare((int) substr($date, 0, 4), (int) substr($date, 5, 2));
        $day = Kalender::find($date);
        if ($day['status_hari'] === 'libur') {
            throw new HttpException('Tanggal libur (' . $day['nama_libur'] . '). Ubah kalender menjadi MASUK terlebih dahulu.', 422);
        }
    }
}
