<?php
class PembayaranService
{
    /** Tagihan satu siswa; periode (dari/sampai) opsional. */
    public static function tagihan(int $idSiswa, ?string $from = null, ?string $to = null): array
    {
        $siswa = Siswa::find($idSiswa);
        $sql = 'SELECT * FROM (' . Presensi::SQL_TAGIHAN . ') t WHERE t.id_siswa = ?';
        $params = [$idSiswa];
        if ($from) {
            $sql .= ' AND t.tanggal >= ?';
            $params[] = $from;
        }
        if ($to) {
            $sql .= ' AND t.tanggal <= ?';
            $params[] = $to;
        }
        $rows = Database::all("$sql ORDER BY t.tanggal", $params);

        $total = $paid = $left = 0.0;
        $items = [];
        foreach ($rows as $r) {
            $total += $r['tarif'];
            $paid += $r['dibayar'];
            $left += $r['sisa'];
            if ($r['sisa'] > 0) {
                $items[] = [
                    'id_presensi' => (int) $r['id_presensi'],
                    'tanggal'     => $r['tanggal'],
                    'tarif'       => (float) $r['tarif'],
                    'dibayar'     => (float) $r['dibayar'],
                    'sisa'        => (float) $r['sisa'],
                ];
            }
        }
        return [
            'siswa'            => ['id_siswa' => $siswa['id_siswa'], 'nama_siswa' => $siswa['nama_siswa']],
            'jumlah_pertemuan' => count($rows),
            'total_tagihan'    => round($total, 2),
            'sudah_dibayar'    => round($paid, 2),
            'sisa_tagihan'     => round($left, 2),
            'pertemuan'        => $items, // hanya yang belum lunas
        ];
    }

    /**
     * Mencatat transaksi dan mengalokasikan nominal ke pertemuan terpilih, mulai dari yang terlama.
     * @return array{0:array,1:bool} [transaksi, apakah_baru]
     */
    public static function bayar(array $input, int $idUser): array
    {
        $data = Validator::check($input, [
            'id_siswa'          => 'required|integer',
            'jumlah_bayar'      => 'required|numeric',
            'metode_pembayaran' => 'required|in:harian,sekaligus',
            'keterangan'        => 'max:500',
            'kunci_idempoten'   => 'min:8|max:64',
        ]);
        $ids = $input['id_presensi'] ?? [];
        if (!is_array($ids) || !$ids || count($ids) > 500 || array_filter($ids, fn($v) => !is_scalar($v) || !ctype_digit((string) $v))) {
            throw new HttpException('Pilih minimal satu pertemuan yang akan dibayar.', 422, ['id_presensi' => 'Wajib diisi.']);
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $amount = (int) round((float) $data['jumlah_bayar'] * 100); // hitung dalam sen
        if ($amount <= 0) {
            throw new HttpException('Nominal pembayaran harus lebih dari 0.', 422, ['jumlah_bayar' => 'Harus lebih dari 0.']);
        }
        $idSiswa = (int) $data['id_siswa'];

        [$id, $new] = Database::transaction(function () use ($data, $ids, $amount, $idSiswa, $idUser) {
            // Semua pembayaran satu siswa diproses berurutan.
            Siswa::find($idSiswa, true);

            if ($data['kunci_idempoten']) {
                $old = Database::one('SELECT id_pembayaran, id_siswa, jumlah_bayar FROM pembayaran WHERE kunci_idempoten = ?', [$data['kunci_idempoten']]);
                if ($old) {
                    if ((int) $old['id_siswa'] !== $idSiswa || (int) round($old['jumlah_bayar'] * 100) !== $amount) {
                        throw new HttpException('Kunci idempoten sudah dipakai untuk transaksi lain.', 409);
                    }
                    return [(int) $old['id_pembayaran'], false];
                }
            }

            $marks = implode(',', array_fill(0, count($ids), '?'));
            $rows = Database::all(
                "SELECT id_presensi, id_siswa, status_kehadiran, tarif_saat_presensi, tanggal
                 FROM presensi_siswa WHERE id_presensi IN ($marks) ORDER BY tanggal, id_presensi FOR UPDATE",
                $ids
            );
            if (count($rows) !== count($ids)) {
                throw new HttpException('Sebagian pertemuan tidak ditemukan.', 422);
            }

            $allocation = [];
            $remaining = $amount;
            $totalDue = 0;
            foreach ($rows as $r) {
                if ((int) $r['id_siswa'] !== $idSiswa || $r['status_kehadiran'] !== 'hadir') {
                    throw new HttpException('Pertemuan yang dipilih tidak dapat ditagihkan ke siswa ini.', 422);
                }
                $paid = (float) Database::value('SELECT COALESCE(SUM(jumlah_dibayar),0) FROM detail_pembayaran WHERE id_presensi = ?', [$r['id_presensi']]);
                $due = (int) round($r['tarif_saat_presensi'] * 100) - (int) round($paid * 100);
                if ($due <= 0) {
                    throw new HttpException('Pertemuan ' . tanggal_id($r['tanggal']) . ' sudah lunas.', 409);
                }
                $totalDue += $due;
                $part = min($due, $remaining);
                if ($part > 0) {
                    $allocation[(int) $r['id_presensi']] = $part / 100;
                    $remaining -= $part;
                }
            }
            if ($remaining > 0) {
                throw new HttpException('Nominal melebihi sisa tagihan (' . rupiah($totalDue / 100) . ').', 422, ['jumlah_bayar' => 'Melebihi sisa tagihan.']);
            }

            $code = 'PBY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            Database::run(
                'INSERT INTO pembayaran (kode_pembayaran,id_siswa,tanggal_pembayaran,jumlah_bayar,metode_pembayaran,keterangan,id_user,kunci_idempoten)
                 VALUES (?,?,?,?,?,?,?,?)',
                [$code, $idSiswa, date('Y-m-d H:i:s'), $amount / 100, $data['metode_pembayaran'], $data['keterangan'], $idUser, $data['kunci_idempoten']]
            );
            $idPembayaran = Database::insertId();
            foreach ($allocation as $idPresensi => $value) {
                DetailPembayaran::create($idPembayaran, $idPresensi, $value);
            }
            return [$idPembayaran, true];
        });

        return [Pembayaran::find($id), $new];
    }
}
