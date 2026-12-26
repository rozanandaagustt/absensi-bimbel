<?php
require __DIR__ . '/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim(substr($uri, strlen(base_path_url())), '/');
$path = preg_replace('#^/index\.php#', '', $path) ?: '/';

// REST API (tanpa session)
if (str_starts_with($path, '/api/v1')) {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin && in_array($origin, config('cors_origins'), true)) {
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Headers: Authorization, Content-Type, Idempotency-Key');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Vary: Origin');
    }
    if (Request::method() === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    (require APP_PATH . '/dispatcher.php')(substr($path, 7) ?: '/', 'token');
    exit;
}

// Endpoint JSON untuk web admin
if (str_starts_with($path, '/ajax/')) {
    (require APP_PATH . '/dispatcher.php')(substr($path, 5), 'session');
    exit;
}

header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

$routes = [
    'GET /'                   => [DashboardController::class, 'page'],
    'GET /dashboard'          => [DashboardController::class, 'page'],
    'GET /siswa'              => [SiswaController::class, 'page'],
    'GET /siswa/{id}'         => [SiswaController::class, 'detailPage'],
    'GET /tarif'              => [TarifController::class, 'page'],
    'GET /presensi'           => [PresensiController::class, 'page'],
    'GET /pembayaran'         => [PembayaranController::class, 'page'],
    'GET /pembayaran/riwayat' => [PembayaranController::class, 'riwayatPage'],
    'GET /pembayaran/{id}'    => [PembayaranController::class, 'detailPage'],
    'GET /kalender'           => [KalenderController::class, 'page'],
    'GET /laporan'            => [LaporanController::class, 'page'],
    'GET /laporan/presensi'   => [LaporanController::class, 'presensiPage'],
    'GET /laporan/pembayaran' => [LaporanController::class, 'pembayaranPage'],
    'GET /laporan/ekspor'     => [LaporanController::class, 'export'],
    'GET /pengaturan'         => [PengaturanController::class, 'page'],
];

try {
    Auth::startSession();
    $method = Request::method() === 'HEAD' ? 'GET' : Request::method();

    // Halaman pasang aplikasi terbuka tanpa login.
    if ($path === '/pasang' && $method === 'GET') {
        view('pasang', [], false);
        exit;
    }

    if ($path === '/login') {
        $auth = new AuthController();
        $method === 'POST' ? $auth->loginWeb(new Request()) : $auth->loginPage();
        exit;
    }
    Auth::requireWeb();
    if ($path === '/logout' && $method === 'POST') {
        (new AuthController())->logoutWeb(new Request());
    }

    foreach ($routes as $route => $handler) {
        [$verb, $pattern] = explode(' ', $route);
        $regex = '#^' . str_replace('{id}', '(?<id>\d+)', $pattern) . '$#';
        if ($verb === $method && preg_match($regex, $path, $match)) {
            [$class, $action] = $handler;
            (new $class())->$action(new Request(isset($match['id']) ? ['id' => $match['id']] : []));
            exit;
        }
    }
    throw new HttpException('Halaman tidak ditemukan.', 404);
} catch (HttpException $e) {
    http_response_code($e->status);
    view('components/error', ['title' => 'Kesalahan', 'message' => $e->getMessage(), 'status' => $e->status], false);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    $message = config('debug') ? $e->getMessage() : 'Terjadi kesalahan pada server. Periksa environment variable database dan log di dasbor Vercel.';
    view('components/error', ['title' => 'Kesalahan', 'message' => $message, 'status' => 500], false);
}
