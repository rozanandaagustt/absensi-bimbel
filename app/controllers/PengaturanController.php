<?php
class PengaturanController
{
    private const KEYS = [
        'nama_bimbel'    => 'required|max:100',
        'alamat_bimbel'  => 'max:255',
        'telepon_bimbel' => 'max:20',
        'tarif_default'  => 'required|numeric',
    ];

    public function page(Request $r): void
    {
        $values = [];
        foreach (array_keys(self::KEYS) as $key) {
            $values[$key] = Pengaturan::get($key);
        }
        view('pengaturan/index', ['title' => 'Pengaturan', 'active' => 'pengaturan', 'scripts' => [], 'values' => $values]);
    }

    /** Dipakai aplikasi mobile: nilai pengaturan dan penanda password bawaan. */
    public function show(Request $r): void
    {
        $values = [];
        foreach (array_keys(self::KEYS) as $key) {
            $values[$key] = Pengaturan::get($key);
        }
        $values['password_bawaan'] = password_verify('admin123', Auth::user()['password'] ?? '');
        Response::success($values);
    }

    public function update(Request $r): void
    {
        $data = Validator::check($r->body(), self::KEYS);
        foreach ($data as $key => $value) {
            Pengaturan::set($key, $value ?? '');
        }
        Response::success($data, 'Pengaturan disimpan');
    }

    public function password(Request $r): void
    {
        $body = $r->body();
        $data = Validator::check($body, ['password_lama' => 'required|max:200', 'password' => 'required|min:8|max:72']);
        if ($data['password'] !== ($body['konfirmasi'] ?? null)) {
            throw new HttpException('Konfirmasi password tidak sama.', 422);
        }
        $user = Auth::user();
        if (!password_verify($data['password_lama'], $user['password'])) {
            throw new HttpException('Password lama salah.', 422);
        }
        User::updatePassword((int) $user['id_user'], $data['password']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            Auth::login(User::findActive((int) $user['id_user']));
        }
        Response::success(['csrf' => $_SESSION['csrf'] ?? null], 'Password diubah. Token API lama sudah dicabut.');
    }
}
