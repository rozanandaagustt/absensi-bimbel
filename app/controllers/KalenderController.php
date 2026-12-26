<?php
class KalenderController
{
    public function page(Request $r): void
    {
        view('kalender/index', ['title' => 'Kalender Bimbel', 'active' => 'kalender', 'scripts' => ['kalender']]);
    }

    public function index(Request $r): void
    {
        $year = $r->int('tahun', (int) date('Y'));
        $month = $r->int('bulan', (int) date('n'));
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            throw new HttpException('Bulan atau tahun tidak valid.', 422);
        }
        KalenderService::prepare($year, $month);
        $from = sprintf('%04d-%02d-01', $year, $month);
        $info = json_decode(Pengaturan::get("sinkron_libur_$year", 'null'), true);
        Response::success(Kalender::between($from, date('Y-m-t', strtotime($from))), 'Berhasil', 200, ['sinkronisasi' => $info]);
    }

    public function update(Request $r): void
    {
        $data = Validator::check(['tanggal' => $r->params['tanggal'] ?? ''] + $r->body(), [
            'tanggal'     => 'required|date',
            'status_hari' => 'required|in:masuk,libur',
            'nama_libur'  => 'max:150',
        ]);
        $day = KalenderService::set($data['tanggal'], $data['status_hari'], $data['nama_libur'], Auth::id());
        Response::success($day, 'Kalender diperbarui');
    }

    public function reset(Request $r): void
    {
        $data = Validator::check($r->params, ['tanggal' => 'required|date']);
        Response::success(KalenderService::reset($data['tanggal']), 'Tanggal dikembalikan ke pengaturan otomatis');
    }

    public function sync(Request $r): void
    {
        $data = Validator::check($r->body() + ['tahun' => date('Y')], ['tahun' => 'required|integer']);
        $year = (int) $data['tahun'];
        if ($year < 2000 || $year > 2100) {
            throw new HttpException('Tahun tidak valid.', 422);
        }
        $result = KalenderService::sync($year);
        Response::success($result, $result['pesan']);
    }
}
