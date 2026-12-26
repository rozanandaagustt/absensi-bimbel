<?php
class SiswaController
{
    private const RULES = [
        'nama_siswa'      => 'required|max:100',
        'jenis_kelamin'   => 'required|in:L,P',
        'jenis_siswa'     => 'required|in:reguler,privat',
        'id_tarif'        => 'integer',
        'alamat'          => 'required|max:1000',
        'nama_wali'       => 'required|max:100',
        'no_hp_wali'      => 'required|phone',
        'tarif_pertemuan' => 'required|numeric',
        'status_siswa'    => 'required|in:aktif,nonaktif',
    ];

    public function page(Request $r): void
    {
        view('siswa/index', ['title' => 'Data Siswa', 'active' => 'siswa', 'scripts' => ['siswa'],
            'tarifDefault' => Pengaturan::get('tarif_default', '15000'), 'daftarTarif' => MasterTarif::all()]);
    }

    public function detailPage(Request $r): void
    {
        $siswa = Siswa::find($r->id());
        view('siswa/detail', ['title' => 'Detail Siswa', 'active' => 'siswa', 'scripts' => ['siswa', 'pembayaran'],
            'siswa' => $siswa,
            'tarifDefault' => Pengaturan::get('tarif_default', '15000'), 'daftarTarif' => MasterTarif::all()]);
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
        $siswa['total_tagihan'] = $bill['total_tagihan'];
        $siswa['sudah_dibayar'] = $bill['sudah_dibayar'];
        $siswa['sisa_tagihan'] = $bill['sisa_tagihan'];
        Response::success($siswa);
    }

    public function store(Request $r): void
    {
        $body = $r->body() + ['status_siswa' => 'aktif', 'jenis_siswa' => 'reguler'];
        if (!empty($body['id_tarif'])) {
            $body += ['tarif_pertemuan' => 0]; // diisi dari Master Tarif
        }
        $data = $this->terapkanTarif(Validator::check($body, self::RULES), $r->body());
        $id = Siswa::create($data);
        Response::success(Siswa::find($id), 'Siswa berhasil ditambahkan', 201);
    }

    /** Mendukung pembaruan sebagian, misalnya hanya status_siswa. */
    public function update(Request $r): void
    {
        $current = Siswa::find($r->id());
        $data = Validator::check($r->body() + $current, self::RULES);
        $data = $this->terapkanTarif($data, $r->body(), $current);
        Siswa::update($current['id_siswa'], $data);
        Response::success(Siswa::find($current['id_siswa']), 'Data siswa diperbarui');
    }

    /** Bila memakai Master Tarif, nominal ditentukan server, bukan kiriman klien. */
    private function terapkanTarif(array $data, array $body, ?array $current = null): array
    {
        // Klien lama tidak mengirim id_tarif: lepas tautan bila nominal atau jenis diubah.
        if ($current && !array_key_exists('id_tarif', $body)) {
            if ((float) $data['tarif_pertemuan'] !== $current['tarif_pertemuan'] || $data['jenis_siswa'] !== $current['jenis_siswa']) {
                $data['id_tarif'] = null;
            }
            return $data;
        }
        if (empty($data['id_tarif'])) {
            $data['id_tarif'] = null;
            return $data;
        }
        $tarif = MasterTarif::find((int) $data['id_tarif']);
        if (!$tarif || $tarif['jenis'] !== $data['jenis_siswa']) {
            throw new HttpException('Tarif tidak sesuai dengan jenis siswa.', 422);
        }
        if ($tarif['status_tarif'] !== 'aktif' && ($current['id_tarif'] ?? null) !== $tarif['id_tarif']) {
            throw new HttpException('Tarif tersebut sudah nonaktif.', 422);
        }
        $data['tarif_pertemuan'] = $tarif['nominal'];
        return $data;
    }
}
