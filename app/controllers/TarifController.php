<?php
class TarifController
{
    public function page(Request $r): void
    {
        view('tarif/index', ['title' => 'Master Tarif', 'active' => 'tarif', 'scripts' => ['tarif']]);
    }

    public function index(Request $r): void
    {
        Response::success(MasterTarif::all($r->get('jenis'), $r->get('status')));
    }

    public function store(Request $r): void
    {
        $data = Validator::check($r->body(), [
            'jenis'      => 'required|in:reguler,privat',
            'nama_tarif' => 'required|max:100',
            'nominal'    => 'required|numeric',
        ]);
        if ((float) $data['nominal'] <= 0) {
            throw new HttpException('Nominal harus lebih dari 0.', 422);
        }
        $id = MasterTarif::create($data);
        Response::success(MasterTarif::find($id), 'Tarif ditambahkan', 201);
    }

    /** Hanya status yang bisa diubah; nominal tetap agar riwayat tarif jelas. */
    public function update(Request $r): void
    {
        if (!MasterTarif::find($r->id())) {
            throw new HttpException('Tarif tidak ditemukan.', 404);
        }
        $data = Validator::check($r->body(), ['status_tarif' => 'required|in:aktif,nonaktif']);
        MasterTarif::setStatus($r->id(), $data['status_tarif']);
        Response::success(MasterTarif::find($r->id()), 'Status tarif diperbarui');
    }
}
