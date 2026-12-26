<?php
/**
 * Dispatcher JSON bersama.
 *  - $mode 'token'   : /api/v1/...  (Flutter, Bearer Token)
 *  - $mode 'session' : /ajax/...    (web admin, session + CSRF)
 * Keduanya memakai daftar rute, controller, dan service yang sama.
 */
return function (string $path, string $mode): void {
    try {
        $routes = [];
        foreach (['auth', 'siswa', 'tarif', 'presensi', 'pembayaran', 'kalender', 'laporan'] as $file) {
            array_push($routes, ...require __DIR__ . "/routes/$file.php");
        }

        $method = Request::method();
        $allowed = [];
        foreach ($routes as [$verb, $pattern, $handler]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>[\w\-]+)', $pattern) . '$#';
            if (!preg_match($regex, $path, $match)) {
                continue;
            }
            if ($verb !== $method) {
                $allowed[] = $verb;
                continue;
            }

            $isLogin = $pattern === '/auth/login';
            if ($mode === 'session') {
                if (str_starts_with($pattern, '/auth/')) {
                    break; // web memakai halaman login/logout sendiri
                }
                Auth::startSession();
                if (!Auth::user()) {
                    throw new HttpException('Sesi berakhir. Silakan login kembali.', 401);
                }
                if ($method !== 'GET') {
                    Auth::verifyCsrf();
                }
                Auth::requireAdmin();
                session_write_close();
            } elseif (!$isLogin) {
                Auth::requireToken();
                Auth::requireAdmin();
            }

            $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $action] = $handler;
            // Ganti password perlu session tetap terbuka untuk memperbarui sidik sesi.
            if ($mode === 'session' && $action === 'password') {
                session_start();
            }
            (new $class())->$action(new Request($params));
            return;
        }

        if ($allowed) {
            header('Allow: ' . implode(', ', $allowed));
            throw new HttpException('Method tidak diizinkan.', 405);
        }
        throw new HttpException('Endpoint tidak ditemukan.', 404);
    } catch (HttpException $e) {
        Response::error($e->getMessage(), $e->status, $e->errors);
    } catch (Throwable $e) {
        error_log((string) $e);
        Response::error(config('debug') ? $e->getMessage() : 'Terjadi kesalahan pada server.', 500);
    }
};
