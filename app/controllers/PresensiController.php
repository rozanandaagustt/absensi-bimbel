<?php
class PresensiController
{
    public function page(Request $r): void
    {
        view('presensi/index', ['title' => 'Presensi Bulanan', 'active' => 'presensi', 'scripts' => ['pembayaran', 'kalender', 'presensi']]);
    }

    public function index(Request $r): void
    {
        $year = $r->int('tahun', (int) date('Y'));
        $month = $r->int('bulan', (int) date('n'));
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            throw new HttpException('Bulan atau tahun tidak valid.', 422);
        }
        [$page, $perPage] = $r->paging(50, 500);
        [$data, $meta] = PresensiService::grid($year, $month, $r->get('cari'), $page, $perPage, $r->get('jenis'));
        Response::success($data, 'Berhasil', 200, $meta);
    }

    public function store(Request $r): void
    {
        Response::success(PresensiService::create($r->body(), Auth::id()), 'Presensi disimpan', 201);
    }

    public function update(Request $r): void
    {
        Response::success(PresensiService::update($r->id(), $r->body(), Auth::id()), 'Presensi diperbarui');
    }

    public function destroy(Request $r): void
    {
        PresensiService::delete($r->id());
        Response::success(null, 'Presensi dihapus');
    }
}
