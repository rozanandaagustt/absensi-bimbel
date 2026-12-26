<?php
class SiswaController
{
    private const RULES = [
        'nama_siswa'      => 'required|max:100',
        'jenis_kelamin'   => 'required|in:L,P',
        'alamat'          => 'required|max:1000',
        'nama_wali'       => 'required|max:100',
        'no_hp_wali'      => 'required|phone',
        'tarif_pertemuan' => 'required|numeric',
        'status_siswa'    => 'required|in:aktif,nonaktif',
    ];

    public function page(Request $r): void
    {
        view('siswa/index', ['title' => 'Data Siswa', 'active' => 'siswa', 'scripts' => ['siswa'],
            'tarifDefault' => Pengaturan::get('tarif_default', '15000')]);
    }

    public function detailPage(Request $r): void
    {
        $siswa = Siswa::find($r->id());
        view('siswa/detail', ['title' => 'Detail Siswa', 'active' => 'siswa', 'scripts' => ['siswa', 'pembayaran'],
            'siswa' => $siswa, 'tarifDefault' => Pengaturan::get('tarif_default', '15000')]);
    }

    public function index(Request $r): void
    {
        [$page, $perPage] = $r->paging();
        [$rows, $total] = Siswa::paginate($r->get('cari'), $r->get('status'), $page, $perPage);
        Response::success($rows, 'Berhasil', 200, Response::paginationMeta($total, $page, $perPage));
    }

    public function show(Request $r): void
    {
        $siswa = Siswa::find($r->id());
        $bill = PembayaranService::tagihan($siswa['id_siswa']);
        $attendance = Database::all(
            'SELECT status_kehadiran, COUNT(*) AS n FROM presensi_siswa WHERE id_siswa = ? GROUP BY status_kehadiran',
            [$siswa['id_siswa']]
        );
        $siswa['rekap_kehadiran'] = array_replace(
            array_fill_keys(STATUS_KEHADIRAN, 0),
            array_map('intval', array_column($attendance, 'n', 'status_kehadiran'))
        );
        $siswa['total_tagihan'] = $bill['total_tagihan'];
        $siswa['sudah_dibayar'] = $bill['sudah_dibayar'];
        $siswa['sisa_tagihan'] = $bill['sisa_tagihan'];
        Response::success($siswa);
    }

    public function store(Request $r): void
    {
        $data = Validator::check($r->body() + ['status_siswa' => 'aktif'], self::RULES);
        $id = Siswa::create($data);
        Response::success(Siswa::find($id), 'Siswa berhasil ditambahkan', 201);
    }

    /** Mendukung pembaruan sebagian, misalnya hanya status_siswa. */
    public function update(Request $r): void
    {
        $current = Siswa::find($r->id());
        $data = Validator::check($r->body() + $current, self::RULES);
        Siswa::update($current['id_siswa'], $data);
        Response::success(Siswa::find($current['id_siswa']), 'Data siswa diperbarui');
    }
}
