<?php
class AuthController
{
    /** Verifikasi kredensial dengan pembatasan percobaan; dipakai web dan API. */
    private function attempt(array $input): array
    {
        $data = Validator::check($input, ['username' => 'required|max:50', 'password' => 'required|max:200']);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
        $username = mb_strtolower($data['username']);
        $window = date('Y-m-d H:i:s', time() - config('login_blokir_menit') * 60);
        Database::run('DELETE FROM percobaan_login WHERE waktu < ?', [$window]);

        $failed = Database::one(
            'SELECT COALESCE(SUM(username = ?),0) AS akun, COUNT(*) AS ip FROM percobaan_login WHERE alamat_ip = ? AND waktu >= ?',
            [$username, $ip, $window]
        );
        $max = config('login_maks_gagal');
        if ($failed['akun'] >= $max || $failed['ip'] >= $max * 4) {
            throw new HttpException('Terlalu banyak percobaan gagal. Coba lagi dalam ' . config('login_blokir_menit') . ' menit.', 429);
        }

        User::buatAdminPertama();
        $user = User::findByUsername($data['username']);
        // Hash tiruan menjaga waktu respons tetap sama untuk username yang tidak ada.
        $hash = $user['password'] ?? '$2y$10$VAn3xNVYzszj22NG2wHvTevYvsgd7.knnxb4SixphBEU5vj.uDpMq';
        if (!password_verify($data['password'], $hash) || !$user || $user['status'] !== 'aktif') {
            Database::run('INSERT INTO percobaan_login (username, alamat_ip, waktu) VALUES (?,?,NOW())', [$username, $ip]);
            throw new HttpException('Username atau password salah.', 401);
        }
        Database::run('DELETE FROM percobaan_login WHERE username = ? AND alamat_ip = ?', [$username, $ip]);
        return $user;
    }

    public function loginPage(?string $error = null, string $username = ''): void
    {
        if (Auth::user()) {
            redirect('dashboard');
        }
        view('auth/login', ['error' => $error, 'username' => $username], false);
    }

    public function loginWeb(Request $r): void
    {
        try {
            Auth::verifyCsrf();
            Auth::login($this->attempt($_POST));
            redirect('dashboard');
        } catch (HttpException $e) {
            http_response_code($e->status);
            $this->loginPage($e->getMessage(), is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
        }
    }

    public function logoutWeb(Request $r): void
    {
        Auth::verifyCsrf();
        Auth::logout();
        redirect('login');
    }

    public function apiLogin(Request $r): void
    {
        $user = $this->attempt($r->body());
        [$token, $expires] = User::createToken((int) $user['id_user'], config('token_berlaku_hari'));
        Response::success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_at' => $expires,
            'user'       => User::publicData($user),
        ], 'Login berhasil');
    }

    public function apiLogout(Request $r): void
    {
        User::deleteToken(Auth::bearerToken());
        Response::success(null, 'Logout berhasil');
    }

    public function profile(Request $r): void
    {
        Response::success(User::publicData(Auth::user()));
    }
}
