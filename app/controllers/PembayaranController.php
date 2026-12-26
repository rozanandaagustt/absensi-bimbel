<?php
class PembayaranController
{
    public function page(Request $r): void
    {
        view('pembayaran/index', ['title' => 'Pembayaran', 'active' => 'pembayaran', 'scripts' => ['pembayaran']]);
    }

    public function riwayatPage(Request $r): void
    {
        view('pembayaran/riwayat', ['title' => 'Riwayat Transaksi', 'active' => 'pembayaran', 'scripts' => ['pembayaran']]);
    }

    public function detailPage(Request $r): void
    {
        $trx = Pembayaran::find($r->id());
        view('pembayaran/detail', ['title' => 'Bukti Pembayaran', 'active' => 'pembayaran', 'scripts' => [],
            'trx' => $trx,
            'bimbel' => ['nama' => Pengaturan::get('nama_bimbel', config('nama')), 'alamat' => Pengaturan::get('alamat_bimbel'), 'telepon' => Pengaturan::get('telepon_bimbel')]]);
    }

    public function index(Request $r): void
    {
        [$page, $perPage] = $r->paging();
        $filter = [
            'id_siswa' => $r->int('id_siswa'),
            'dari'     => valid_date($r->get('dari')) ? $r->get('dari') : null,
            'sampai'   => valid_date($r->get('sampai')) ? $r->get('sampai') : null,
            'cari'     => $r->get('cari'),
        ];
        [$rows, $total, $sum] = Pembayaran::filter($filter, $page, $perPage);
        Response::success($rows, 'Berhasil', 200, Response::paginationMeta($total, $page, $perPage) + ['total_nominal' => $sum]);
    }

    public function show(Request $r): void
    {
        Response::success(Pembayaran::find($r->id()));
    }

    /** ?id_siswa= untuk rincian satu siswa; tanpa parameter berarti daftar siswa yang masih punya tagihan. */
    public function tagihan(Request $r): void
    {
        if ($r->int('id_siswa')) {
            $from = valid_date($r->get('dari')) ? $r->get('dari') : null;
            $to = valid_date($r->get('sampai')) ? $r->get('sampai') : null;
            Response::success(PembayaranService::tagihan($r->int('id_siswa'), $from, $to));
        }
        [$page, $perPage] = $r->paging();
        $where = 't.sisa > 0';
        $params = [];
        if ($r->get('cari') !== '') {
            $where .= ' AND s.nama_siswa LIKE ?';
            $params[] = '%' . addcslashes($r->get('cari'), '%_\\') . '%';
        }
        $from = 'FROM (' . Presensi::SQL_TAGIHAN . ") t JOIN siswa s ON s.id_siswa = t.id_siswa WHERE $where";
        $summary = Database::one("SELECT COUNT(DISTINCT t.id_siswa) AS n, COALESCE(SUM(t.sisa),0) AS total $from", $params);
        $offset = ($page - 1) * $perPage;
        $rows = Database::all(
            "SELECT s.id_siswa, s.nama_siswa, s.status_siswa, s.jenis_kelamin, COUNT(*) AS jumlah_pertemuan, SUM(t.tarif) AS total_tagihan,
                    SUM(t.dibayar) AS sudah_dibayar, SUM(t.sisa) AS sisa_tagihan
             $from GROUP BY s.id_siswa, s.nama_siswa, s.status_siswa, s.jenis_kelamin ORDER BY sisa_tagihan DESC, s.nama_siswa LIMIT $perPage OFFSET $offset",
            $params
        );
        foreach ($rows as &$row) {
            foreach (['id_siswa', 'jumlah_pertemuan'] as $k) {
                $row[$k] = (int) $row[$k];
            }
            foreach (['total_tagihan', 'sudah_dibayar', 'sisa_tagihan'] as $k) {
                $row[$k] = (float) $row[$k];
            }
        }
        Response::success($rows, 'Berhasil', 200,
            Response::paginationMeta((int) $summary['n'], $page, $perPage) + ['total_nominal' => (float) $summary['total']]);
    }

    public function store(Request $r): void
    {
        $input = $r->body();
        $input['kunci_idempoten'] ??= $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null;
        [$trx, $new] = PembayaranService::bayar($input, Auth::id());
        Response::success($trx, $new ? 'Pembayaran berhasil disimpan' : 'Transaksi sudah tercatat sebelumnya', $new ? 201 : 200);
    }
}
