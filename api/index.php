<?php
/** Satu-satunya pintu masuk di Vercel. Semua URL dialihkan ke sini oleh vercel.json. */

// Jalur dasar selalu "/" (bukan "/api").
$_SERVER['SCRIPT_NAME'] = '/index.php';

// Vercel mengakhiri HTTPS di depan fungsi dan meneruskan informasinya lewat header.
if (getenv('VERCEL')) {
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        $_SERVER['HTTPS'] = 'on';
    }
    // IP asli pengunjung, dipakai pembatasan percobaan login. Header ini diisi oleh Vercel.
    if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_REAL_IP'];
    }
}

require dirname(__DIR__) . '/app/web.php';
