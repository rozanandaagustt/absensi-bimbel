<?php
function config(string $key, $default = null)
{
    static $config;
    $config ??= require BASE_PATH . '/config/app.php';
    return $config[$key] ?? $default;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Path dasar aplikasi, mendukung document root di public/ maupun subfolder XAMPP. */
function base_path_url(): string
{
    static $base;
    if ($base !== null) {
        return $base;
    }
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($dir !== '' && !str_starts_with($uri, $dir . '/') && $uri !== $dir) {
        $dir = preg_replace('#/public$#', '', $dir);
    }
    return $base = $dir;
}

function url(string $path = '/'): string
{
    return base_path_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . substr(md5_file($file), 0, 10) : '');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function rupiah($value): string
{
    return 'Rp' . number_format((float) $value, 0, ',', '.');
}

function tanggal_id(string $date, bool $withDay = false): string
{
    $time = strtotime($date);
    $text = date('j', $time) . ' ' . NAMA_BULAN[(int) date('n', $time)] . ' ' . date('Y', $time);
    return $withDay ? NAMA_HARI[(int) date('w', $time)] . ', ' . $text : $text;
}

function valid_date(?string $date): bool
{
    if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $date));
    return checkdate($m, $d, $y) && $y >= 2000 && $y <= 2100;
}

function view(string $name, array $data = [], bool $layout = true): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_PATH . "/views/$name.php";
    $content = ob_get_clean();
    if (!$layout) {
        echo $content;
        return;
    }
    require APP_PATH . '/views/layouts/main.php';
}

function component(string $name, array $props = []): void
{
    // Nama parameter bukan $data agar properti "data" (untuk isi modal) ikut diekstrak.
    extract($props, EXTR_SKIP);
    require APP_PATH . "/views/components/$name.php";
}
