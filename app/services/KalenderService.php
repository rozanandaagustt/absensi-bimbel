<?php
/**
 * Aturan prioritas: keputusan admin > libur nasional/cuti bersama > hari Minggu > masuk. Sabtu hari kerja.
 * Sumber libur: API, lalu file cadangan database/libur/{tahun}.json bila API gagal atau kosong.
 */
class KalenderService
{
    /** Pintu masuk untuk semua pembaca kalender: sinkron bila perlu, lalu lengkapi baris bulan. */
    public static function prepare(int $year, int $month): void
    {
        self::bukaSabtu();
        self::autoSync($year);
        self::ensureMonth($year, $month);
    }

    /** Sekali jalan: Sabtu yang dulu tercatat libur akhir pekan dibuka. Keputusan admin tidak diubah. */
    private static function bukaSabtu(): void
    {
        if (Pengaturan::get('sabtu_masuk') === '1') {
            return;
        }
        Database::transaction(function () {
            Database::run("UPDATE kalender_bimbel SET status_hari = 'masuk', jenis_libur = NULL, nama_libur = NULL
                WHERE DAYOFWEEK(tanggal) = 7 AND sumber <> 'admin' AND jenis_libur = 'akhir_pekan'");
            Database::run("UPDATE kalender_bimbel SET jenis_libur = 'khusus', nama_libur = 'Libur khusus'
                WHERE DAYOFWEEK(tanggal) = 7 AND sumber = 'admin' AND jenis_libur = 'akhir_pekan'");
            Database::run("UPDATE kalender_bimbel SET status_otomatis = 'masuk', jenis_otomatis = NULL, nama_otomatis = NULL
                WHERE DAYOFWEEK(tanggal) = 7 AND jenis_otomatis = 'akhir_pekan'");
            Pengaturan::set('sabtu_masuk', '1');
        });
    }

    /** Membuat baris default satu bulan (Minggu libur), tanpa menimpa yang sudah ada. */
    public static function ensureMonth(int $year, int $month): void
    {
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));
        $count = (int) Database::value('SELECT COUNT(*) FROM kalender_bimbel WHERE tanggal BETWEEN ? AND ?', [$from, $to]);
        if ($count >= (int) date('t', strtotime($from))) {
            return;
        }
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime("$d +1 day"))) {
            [$status, $jenis, $nama] = self::automatic($d, []);
            Database::run(
                'INSERT IGNORE INTO kalender_bimbel (tanggal,status_hari,jenis_libur,nama_libur,status_otomatis,jenis_otomatis,nama_otomatis)
                 VALUES (?,?,?,?,?,?,?)',
                [$d, $status, $jenis, $nama, $status, $jenis, $nama]
            );
        }
    }

    /** Sinkron otomatis sekali per tahun; bila gagal dicoba lagi setelah 24 jam. */
    private static function autoSync(int $year): void
    {
        $last = json_decode(Pengaturan::get("sinkron_libur_$year", ''), true);
        $now = (int) date('Y');
        if ($year < $now - 1 || $year > $now + 1) {
            return;
        }
        if (!$last || ($last['sumber'] !== 'api' && time() - $last['waktu'] > 86400)) {
            self::sync($year);
        }
    }

    public static function sync(int $year): array
    {
        $holidays = self::fetchApi($year);
        $source = 'api';
        if (!$holidays) {
            $holidays = self::fallback($year);
            $source = $holidays ? 'cadangan' : 'kosong';
        }

        if ($holidays) {
            Database::transaction(function () use ($year, $holidays) {
                $sql = 'INSERT INTO kalender_bimbel (tanggal,status_hari,jenis_libur,nama_libur,status_otomatis,jenis_otomatis,nama_otomatis)
                    VALUES (?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE
                      status_otomatis = VALUES(status_otomatis),
                      jenis_otomatis  = VALUES(jenis_otomatis),
                      nama_otomatis   = VALUES(nama_otomatis),
                      status_hari = IF(sumber = \'admin\', status_hari, VALUES(status_otomatis)),
                      jenis_libur = IF(sumber = \'admin\', jenis_libur, VALUES(jenis_otomatis)),
                      nama_libur  = IF(sumber = \'admin\', nama_libur,  VALUES(nama_otomatis))';
                $stmt = Database::pdo()->prepare($sql);
                for ($d = "$year-01-01"; $d <= "$year-12-31"; $d = date('Y-m-d', strtotime("$d +1 day"))) {
                    [$status, $jenis, $nama] = self::automatic($d, $holidays);
                    $stmt->execute([$d, $status, $jenis, $nama, $status, $jenis, $nama]);
                }
            });
        } else {
            for ($m = 1; $m <= 12; $m++) {
                self::ensureMonth($year, $m);
            }
        }

        Pengaturan::set("sinkron_libur_$year", json_encode(['waktu' => time(), 'sumber' => $source, 'jumlah' => count($holidays)]));
        $message = match ($source) {
            'api'      => 'Sinkronisasi dari API berhasil: ' . count($holidays) . " tanggal libur tahun $year.",
            'cadangan' => "API tidak tersedia atau belum memiliki data $year. Dipakai data cadangan lokal (" . count($holidays) . ' tanggal).',
            default    => "Data libur $year belum tersedia. Hanya hari Minggu yang ditandai libur; atur tanggal merah secara manual.",
        };
        return ['tahun' => $year, 'sumber' => $source, 'jumlah' => count($holidays), 'pesan' => $message];
    }

    public static function set(string $tanggal, string $status, ?string $nama, int $idUser): array
    {
        self::prepare((int) substr($tanggal, 0, 4), (int) substr($tanggal, 5, 2));
        $row = Database::one('SELECT * FROM kalender_bimbel WHERE tanggal = ?', [$tanggal]);
        if ($status === 'libur') {
            $jenis = $row['status_otomatis'] === 'libur' ? $row['jenis_otomatis'] : 'khusus';
            $nama = $nama ?: ($row['nama_otomatis'] ?: 'Libur khusus');
        } else {
            $jenis = $nama = null;
        }
        Database::run(
            "UPDATE kalender_bimbel SET status_hari = ?, jenis_libur = ?, nama_libur = ?, sumber = 'admin', id_user = ? WHERE tanggal = ?",
            [$status, $jenis, $nama, $idUser, $tanggal]
        );
        return Kalender::find($tanggal);
    }

    public static function reset(string $tanggal): array
    {
        self::prepare((int) substr($tanggal, 0, 4), (int) substr($tanggal, 5, 2));
        Database::run(
            "UPDATE kalender_bimbel SET status_hari = status_otomatis, jenis_libur = jenis_otomatis,
             nama_libur = nama_otomatis, sumber = 'otomatis', id_user = NULL WHERE tanggal = ?",
            [$tanggal]
        );
        return Kalender::find($tanggal);
    }

    private static function automatic(string $date, array $holidays): array
    {
        if (isset($holidays[$date])) {
            return ['libur', $holidays[$date]['jenis'], $holidays[$date]['nama']];
        }
        $day = (int) date('w', strtotime($date));
        if ($day === 0) {
            return ['libur', 'akhir_pekan', 'Hari Minggu'];
        }
        return ['masuk', null, null];
    }

    /** Format respons: {"meta":{...},"data":[{"date","name","type","is_national","description"}]} */
    private static function fetchApi(int $year): array
    {
        $url = rtrim(config('api_libur_url'), '/') . "/holidays/$year";
        $body = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT        => config('api_libur_timeout'),
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) {
                error_log("API libur gagal ($url): " . (curl_error($ch) ?: 'HTTP ' . curl_getinfo($ch, CURLINFO_HTTP_CODE)));
                $body = false;
            }
        } else {
            $body = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => config('api_libur_timeout')]]));
        }
        $json = $body ? json_decode($body, true) : null;
        return self::parse($json['data'] ?? [], $year);
    }

    private static function fallback(int $year): array
    {
        $file = BASE_PATH . "/database/libur/$year.json";
        $json = is_file($file) ? json_decode(file_get_contents($file), true) : null;
        return self::parse($json['data'] ?? [], $year);
    }

    private static function parse(array $items, int $year): array
    {
        $result = [];
        foreach ($items as $item) {
            $date = $item['date'] ?? '';
            if (!is_string($date) || !valid_date($date) || (int) substr($date, 0, 4) !== $year) {
                continue;
            }
            $jenis = ($item['type'] ?? '') === 'joint_leave' ? 'cuti_bersama' : 'nasional';
            // Bila satu tanggal punya dua entri, libur nasional diutamakan.
            if (!isset($result[$date]) || $jenis === 'nasional') {
                $result[$date] = ['jenis' => $jenis, 'nama' => mb_substr((string) ($item['name'] ?? 'Hari libur'), 0, 150)];
            }
        }
        return $result;
    }
}
