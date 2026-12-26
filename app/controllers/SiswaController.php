<?php
class SiswaController
{
    private const RULES = [
        'nama_siswa'      => 'required|max:100',
        'jenis_kelamin'   => 'required|in:L,P',
        'jenis_siswa'     => 'required|in:reguler,privat',
        'id_tarif'        => 'integer',
        'alamat'          => 'max:1000',
        'nama_wali'       => 'required|max:100',
        'no_hp_wali'      => 'phone|max:20',
        'status_siswa'    => 'required|in:aktif,nonaktif',
    ];

    public function page(Request $r): void
    {
        view('siswa/index', ['title' => 'Data Siswa', 'active' => 'siswa', 'scripts' => ['siswa', 'xlsx-mini', 'impor'],
            'daftarTarif' => MasterTarif::all()]);
    }

    public function detailPage(Request $r): void
    {
        $siswa = Siswa::find($r->id());
        view('siswa/detail', ['title' => 'Detail Siswa', 'active' => 'siswa', 'scripts' => ['siswa', 'pembayaran'],
            'siswa' => $siswa,
            'daftarTarif' => MasterTarif::all()]);
    }

    public function index(Request $r): void
    {
        [$page, $perPage] = $r->paging();
        [$rows, $total] = Siswa::paginate($r->get('cari'), $r->get('status'), $page, $perPage, $r->get('jenis'));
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
        $siswa['nama_tarif'] = $siswa['id_tarif'] ? (MasterTarif::find($siswa['id_tarif'])['nama_tarif'] ?? null) : null;
        $siswa['jumlah_pembayaran'] = (int) Database::value('SELECT COUNT(*) FROM pembayaran WHERE id_siswa = ?', [$siswa['id_siswa']]);
        $siswa['total_dibayarkan'] = (float) Database::value('SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE id_siswa = ?', [$siswa['id_siswa']]);
        $siswa['total_tagihan'] = $bill['total_tagihan'];
        $siswa['sudah_dibayar'] = $bill['sudah_dibayar'];
        $siswa['sisa_tagihan'] = $bill['sisa_tagihan'];
        Response::success($siswa);
    }

    public function store(Request $r): void
    {
        $body = $r->body() + ['status_siswa' => 'aktif', 'jenis_siswa' => 'reguler'];
        $data = Validator::check($body, ['id_tarif' => 'required|integer'] + self::RULES);
        $data['tarif_pertemuan'] = $this->nominalTarif($data);
        $id = Siswa::create($data);
        Response::success(Siswa::find($id), 'Siswa berhasil ditambahkan', 201);
    }

    /** Mendukung pembaruan sebagian, misalnya hanya status_siswa. */
    public function update(Request $r): void
    {
        $current = Siswa::find($r->id());
        $data = Validator::check($r->body() + $current, self::RULES);
        $data['id_tarif'] = $data['id_tarif'] === null ? null : (int) $data['id_tarif'];
        $berubah = $data['id_tarif'] !== $current['id_tarif'] || $data['jenis_siswa'] !== $current['jenis_siswa'];
        // Nominal tidak pernah diambil dari kiriman klien.
        $data['tarif_pertemuan'] = $berubah ? $this->nominalTarif($data) : $current['tarif_pertemuan'];
        Siswa::update($current['id_siswa'], $data);
        Response::success(Siswa::find($current['id_siswa']), 'Data siswa diperbarui');
    }

    public function imporInfo(Request $r): void
    {
        Response::success(['pilihan_tarif' => ImporSiswaService::pilihanTarif(), 'maks' => ImporSiswaService::MAKS]);
    }

    public function impor(Request $r): void
    {
        $body = $r->body();
        $simpan = filter_var($body['simpan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $hasil = ImporSiswaService::jalankan($body['baris'] ?? null, $simpan);
        Response::success($hasil, $simpan ? $hasil['tersimpan'] . ' siswa diimpor' : 'File diperiksa');
    }

    public function destroy(Request $r): void
    {
        $hapusRiwayat = filter_var($r->body()['hapus_riwayat'] ?? false, FILTER_VALIDATE_BOOLEAN);
        Siswa::delete($r->id(), $hapusRiwayat);
        Response::success(null, 'Siswa dihapus');
    }

    private function nominalTarif(array $data): float
    {
        if (empty($data['id_tarif'])) {
            throw new HttpException('Pilih tarif dari Master Tarif.', 422, ['id_tarif' => 'Wajib dipilih.']);
        }
        $tarif = MasterTarif::find((int) $data['id_tarif']);
        if (!$tarif || $tarif['jenis'] !== $data['jenis_siswa']) {
            throw new HttpException('Tarif tidak sesuai dengan jenis siswa.', 422);
        }
        if ($tarif['status_tarif'] !== 'aktif') {
            throw new HttpException('Tarif tersebut sudah nonaktif.', 422);
        }
        return $tarif['nominal'];
    }
}
