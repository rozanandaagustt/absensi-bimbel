<?php
// Nilai dapat ditimpa lewat environment variable atau file config/local.php.
$config = [
    'nama'              => 'Bimbel AHHA',
    'timezone'          => 'Asia/Jakarta',
    'debug'             => getenv('APP_DEBUG') === '1',
    'token_berlaku_hari'=> 30,
    'sesi_berlaku_hari' => 400, // batas umur cookie di Chrome; diperpanjang setiap dipakai
    'login_maks_gagal'  => 5,
    'login_blokir_menit'=> 15,
    'api_libur_url'     => getenv('API_LIBUR_URL') ?: 'https://indonesian-holidays.ahrulsyamil.com',
    'api_libur_timeout' => 8,
    // Origin yang boleh memanggil API dari browser (Flutter Web). Aplikasi mobile tidak memerlukan CORS.
    // Isi environment variable CORS_ORIGINS (pisahkan dengan koma) bila perlu.
    'cors_origins'      => array_values(array_filter(array_map('trim', explode(',', (string) getenv('CORS_ORIGINS'))))),
];

if (is_file(__DIR__ . '/local.php')) {
    $config = array_replace($config, (array) (require __DIR__ . '/local.php')['app'] ?? []);
}

return $config;
