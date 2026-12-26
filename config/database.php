<?php
// Diisi lewat Environment Variables di Vercel. Nama TIDB_* dipakai integrasi TiDB Cloud.
$env = static function (string $nama, string $bawaan = ''): string {
    foreach (["DB_$nama", "TIDB_$nama"] as $kunci) {
        $nilai = getenv($kunci);
        if ($nilai !== false && $nilai !== '') {
            return $nilai;
        }
    }
    return $bawaan;
};

$config = [
    'host'     => $env('HOST', '127.0.0.1'),
    'port'     => $env('PORT', '3306'),
    'database' => $env('DATABASE', (string) getenv('DB_NAME') ?: 'bimbel_ahha'),
    'username' => $env('USER', (string) getenv('DB_USERNAME') ?: 'root'),
    'password' => $env('PASSWORD', (string) getenv('DB_PASS')),
];
$config['ssl']    = getenv('DB_SSL') !== '0';
$config['ssl_ca'] = getenv('DB_SSL_CA') ?: __DIR__ . '/cacert.pem';

return $config;
