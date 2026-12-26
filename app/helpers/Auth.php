<?php
/** Autentikasi web (session) dan API (Bearer token) dengan satu identitas pengguna. */
class Auth
{
    private static ?array $user = null;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        $umur = config('sesi_berlaku_hari') * 86400;
        ini_set('session.gc_maxlifetime', (string) $umur);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        // Vercel tidak punya disk bersama antar permintaan, jadi session disimpan di database.
        session_set_save_handler(new SesiDatabase(), true);
        session_name('bimbel_ahha');
        $cookie = [
            'path'     => base_path_url() . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            // Di Vercel, HTTPS berakhir di proxy sehingga perlu melihat header-nya juga.
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        ];
        session_set_cookie_params(['lifetime' => $umur] + $cookie);
        session_start();

        // Tetap masuk sampai logout: masa berlaku cookie diperpanjang setiap kali dipakai.
        if (!empty($_SESSION['id_user'])) {
            setcookie(session_name(), session_id(), ['expires' => time() + $umur] + $cookie);
        }
    }

    public static function user(): ?array
    {
        if (self::$user === null && !empty($_SESSION['id_user'])) {
            $user = User::findActive((int) $_SESSION['id_user']);
            // Sesi gugur bila password sudah diganti atau akun dinonaktifkan.
            if ($user && hash_equals($_SESSION['sidik'] ?? '', hash('sha256', $user['password']))) {
                self::$user = $user;
            }
        }
        return self::$user;
    }

    public static function id(): int
    {
        return (int) (self::user()['id_user'] ?? 0);
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['id_user'] = (int) $user['id_user'];
        $_SESSION['sidik'] = hash('sha256', $user['password']);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$user = $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        session_destroy();
    }

    public static function requireWeb(): void
    {
        self::startSession();
        if (!self::user()) {
            redirect('login');
        }
    }

    public static function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verifyCsrf(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_csrf'] ?? '';
        if (!is_string($token) || !hash_equals(self::csrfToken(), $token)) {
            throw new HttpException('Sesi formulir kedaluwarsa. Muat ulang halaman.', 419);
        }
    }

    public static function bearerToken(): string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($header === '' && function_exists('getallheaders')) {
            $header = array_change_key_case(getallheaders())['authorization'] ?? '';
        }
        return preg_match('/^Bearer\s+([A-Fa-f0-9]{64})$/', trim($header), $m) ? $m[1] : '';
    }

    public static function requireToken(): void
    {
        $token = self::bearerToken();
        self::$user = $token ? User::findByToken($token) : null;
        if (!self::$user) {
            header('WWW-Authenticate: Bearer');
            throw new HttpException('Token tidak valid atau sudah kedaluwarsa.', 401);
        }
    }

    public static function requireAdmin(): void
    {
        if ((self::user()['role'] ?? '') !== 'admin') {
            throw new HttpException('Anda tidak memiliki hak akses.', 403);
        }
    }
}
