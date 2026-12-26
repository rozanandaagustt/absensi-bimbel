<?php
/**
 * Uji REST API. JALANKAN HANYA PADA DATABASE UJI (membuat data baru).
 * php tests/api_test.php http://localhost/bimbel-ahha admin admin123
 */
[$base, $username, $password] = array_slice($argv, 1) + ['http://localhost/bimbel-ahha', 'admin', 'admin123'];
$pass = $fail = 0;
$token = '';

function curl(string $method, string $path, ?array $body = null, ?string $auth = null): CurlHandle
{
    global $base, $token;
    $headers = ['Content-Type: application/json'];
    $auth ??= $token;
    if ($auth) {
        $headers[] = "Authorization: Bearer $auth";
    }
    $ch = curl_init("$base/api/v1$path");
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $body === null ? '' : json_encode($body)]);
    return $ch;
}

function api(string $method, string $path, ?array $body = null, ?string $auth = null): array
{
    $ch = curl($method, $path, $body, $auth);
    $raw = (string) curl_exec($ch);
    return [curl_getinfo($ch, CURLINFO_HTTP_CODE), json_decode($raw, true) ?? [], $raw];
}

/** Mengirim beberapa permintaan benar-benar bersamaan. */
function parallel(array $handles): array
{
    $multi = curl_multi_init();
    foreach ($handles as $h) {
        curl_multi_add_handle($multi, $h);
    }
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi);
    } while ($running);
    $codes = array_map(fn($h) => curl_getinfo($h, CURLINFO_HTTP_CODE), $handles);
    sort($codes);
    return $codes;
}

function check(string $name, bool $ok, $info = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? 'LULUS ' : 'GAGAL ') . $name . ($ok ? '' : '  -> ' . json_encode($info)) . PHP_EOL;
}

echo "== Autentikasi\n";
[$c] = api('GET', '/siswa');
check('tanpa token 401', $c === 401, $c);
[$c] = api('GET', '/siswa', null, str_repeat('a', 64));
check('token palsu 401', $c === 401, $c);
[$c, $r, $raw] = api('POST', '/auth/login', ['username' => $username, 'password' => $password]);
$token = $r['data']['token'] ?? '';
check('login 200 dan token diterima', $c === 200 && strlen($token) === 64, $r);
check('password tidak pernah dikirim', !str_contains($raw, '$2y$'));
[$c] = api('DELETE', '/siswa');
check('method salah 405', $c === 405, $c);

echo "== Siswa\n";
[$c, $r] = api('POST', '/siswa', ['nama_siswa' => '']);
check('validasi 422 dengan rincian', $c === 422 && isset($r['errors']), $r);
$tarif = fn(int $nominal) => api('POST', '/tarif', ['jenis' => 'reguler', 'nama_tarif' => 'Uji ' . uniqid(), 'nominal' => $nominal])[1]['data']['id_tarif'] ?? 0;
[$t15, $t20] = [$tarif(15000), $tarif(20000)];
$student = ['nama_siswa' => 'Uji API ' . time(), 'jenis_kelamin' => 'P', 'alamat' => 'Jl. Uji', 'nama_wali' => 'Wali', 'no_hp_wali' => '081234567890'];
[$c] = api('POST', '/siswa', $student + ['tarif_pertemuan' => 15000]);
check('siswa tanpa Master Tarif ditolak', $c === 422, $c);
$student['id_tarif'] = $t15;
[$c, $r] = api('POST', '/siswa', $student);
$id = $r['data']['id_siswa'] ?? 0;
check('tambah siswa 201', $c === 201 && $id > 0, $r);
[$c, $r] = api('PUT', "/siswa/$id", ['nama_wali' => 'Wali Baru']);
check('edit sebagian', $c === 200 && $r['data']['nama_wali'] === 'Wali Baru' && $r['data']['alamat'] === 'Jl. Uji', $r);
[$c, $r] = api('GET', '/siswa?per_page=1&page=2');
check('pagination', $c === 200 && $r['meta']['per_page'] === 1 && count($r['data']) === 1, $r['meta'] ?? $r);
[$c] = api('GET', '/siswa/999999');
check('siswa tidak ada 404', $c === 404, $c);

echo "== Kalender\n";
$dates = [];
for ($i = 1; $i <= 8; $i++) {
    $dates[] = date('Y-m-d', strtotime("-$i day"));
}
foreach ($dates as $d) {
    api('PUT', "/kalender/$d", ['status_hari' => 'masuk']);
}
[$c, $r] = api('PUT', "/kalender/{$dates[7]}", ['status_hari' => 'libur', 'nama_libur' => 'Libur uji']);
check('set libur', $c === 200 && $r['data']['sumber'] === 'admin', $r);
[$c] = api('POST', '/presensi', ['id_siswa' => $id, 'tanggal' => $dates[7], 'status_kehadiran' => 'hadir']);
check('presensi saat libur ditolak 422', $c === 422, $c);
$year = (int) substr($dates[7], 0, 4);
api('POST', '/kalender/sinkron', ['tahun' => $year]);
[, $r] = api('GET', '/kalender?bulan=' . (int) substr($dates[7], 5, 2) . "&tahun=$year");
$day = array_values(array_filter($r['data'], fn($x) => $x['tanggal'] === $dates[7]))[0];
check('sinkronisasi tidak menimpa keputusan admin', $day['status_hari'] === 'libur' && $day['nama_libur'] === 'Libur uji', $day);

echo "== Presensi\n";
$make = fn($d) => ['id_siswa' => $id, 'tanggal' => $d, 'status_kehadiran' => 'hadir'];
$codes = parallel([curl('POST', '/presensi', $make($dates[0])), curl('POST', '/presensi', $make($dates[0])), curl('POST', '/presensi', $make($dates[0]))]);
check('3 presensi serentak: hanya 1 tersimpan', $codes === [201, 409, 409], $codes);
for ($i = 1; $i < 4; $i++) {
    api('POST', '/presensi', $make($dates[$i]));
}
[$c] = api('POST', '/presensi', $make(date('Y-m-d', strtotime('+10 day'))));
check('tanggal mendatang ditolak', $c === 422, $c);
api('PUT', "/siswa/$id", ['id_tarif' => $t20]);
[, $r] = api('GET', "/pembayaran/tagihan?id_siswa=$id");
check('tarif lama tidak berubah (4 x 15.000)', $r['data']['total_tagihan'] == 60000, $r['data']);
$meet = array_column($r['data']['pertemuan'], 'id_presensi');
$attendance = array_column($r['data']['pertemuan'], 'tanggal', 'id_presensi');

echo "== Pembayaran\n";
$pay = fn(array $ids, $amount, array $extra = []) => ['id_siswa' => $id, 'id_presensi' => $ids, 'jumlah_bayar' => $amount, 'metode_pembayaran' => 'harian'] + $extra;
[$c, $r] = api('POST', '/pembayaran', $pay([$meet[0]], 5000));
check('bayar sebagian 201', $c === 201 && $r['data']['detail'][0]['jumlah_dibayar'] == 5000, $r);
[$c] = api('PUT', "/presensi/{$meet[0]}", ['status_kehadiran' => 'alpa']);
check('status berbayar tidak bisa jadi alpa', $c === 409, $c);
[$c] = api('DELETE', "/presensi/{$meet[0]}");
check('presensi berbayar tidak bisa dihapus', $c === 409, $c);
[$c] = api('POST', '/pembayaran', $pay([$meet[0]], 10001));
check('melebihi sisa ditolak 422', $c === 422, $c);
[$c, $r] = api('POST', '/pembayaran', $pay([$meet[0]], 10000));
check('pelunasan sisa', $c === 201, $r);
[$c] = api('POST', '/pembayaran', $pay([$meet[0]], 1000));
check('pertemuan lunas tidak bisa dibayar lagi 409', $c === 409, $c);

$codes = parallel([curl('POST', '/pembayaran', $pay([$meet[1]], 15000)), curl('POST', '/pembayaran', $pay([$meet[1]], 15000)), curl('POST', '/pembayaran', $pay([$meet[1]], 15000))]);
check('3 pelunasan serentak: hanya 1 tercatat', $codes === [201, 409, 409], $codes);

$key = bin2hex(random_bytes(12));
$codes = parallel([curl('POST', '/pembayaran', $pay([$meet[2]], 4000, ['kunci_idempoten' => $key])), curl('POST', '/pembayaran', $pay([$meet[2]], 4000, ['kunci_idempoten' => $key]))]);
check('kirim ulang dengan kunci sama tidak menggandakan', $codes === [200, 201], $codes);

[$c, $r] = api('POST', '/pembayaran', $pay([$meet[3], $meet[2]], 20000));
$part = array_column($r['data']['detail'] ?? [], 'jumlah_dibayar', 'id_presensi');
check('alokasi mulai dari tanggal terlama', $c === 201 && array_sum($part) == 20000 && count($part) === 2, $r);
[, $r] = api('GET', "/pembayaran/tagihan?id_siswa=$id");
check('sisa tagihan akhir 6.000', $r['data']['sisa_tagihan'] == 6000 && $r['data']['sudah_dibayar'] == 54000, $r['data']);
[$c] = api('POST', '/pembayaran', ['id_siswa' => 1] + $pay([$meet[2]], 1000));
check('tidak bisa membayar pertemuan siswa lain', $c === 422, $c);

echo "== Centang sudah bayar\n";
[$c, $r] = api('POST', '/presensi', $make($dates[4]));
check('hadir tanpa centang: belum dibayar', $c === 201 && $r['data']['status_pembayaran'] === 'belum' && $r['data']['jam_presensi'] === null, $r);
[$c, $r] = api('POST', '/presensi', $make($dates[5]) + ['bayar' => true]);
check('hadir + centang: langsung lunas', $c === 201 && $r['data']['status_pembayaran'] === 'lunas', $r);
$paidId = $r['data']['id_presensi'];
[$c, $r] = api('PUT', "/presensi/$paidId", ['bayar' => true]);
[, $h] = api('GET', "/pembayaran/$paidId");
[, $list] = api('GET', "/pembayaran?id_siswa=$id");
$before = $list['meta']['total'];
api('PUT', "/presensi/$paidId", ['bayar' => true]);
[, $list] = api('GET', "/pembayaran?id_siswa=$id");
check('centang ulang tidak membuat transaksi ganda', $c === 200 && $list['meta']['total'] === $before, [$before, $list['meta']]);
[$c] = api('POST', '/presensi', ['status_kehadiran' => 'izin', 'bayar' => true] + $make($dates[6]));
check('centang pada izin ditolak', $c === 422, $c);

echo "== Laporan\n";
foreach (['presensi?jenis=bulanan', "presensi?jenis=per_siswa&id_siswa=$id", 'pembayaran?jenis=per_siswa', 'pembayaran?jenis=per_bulan',
    'pembayaran?jenis=tagihan', 'pembayaran?jenis=transaksi', 'pembayaran?jenis=pemasukan'] as $q) {
    [$c, $r] = api('GET', "/laporan/$q");
    check("laporan $q", $c === 200 && isset($r['data']['baris']), $r);
}

foreach (array_slice($dates, 0, 8) as $d) {
    api('DELETE', "/kalender/$d");
}

echo "== Hapus siswa\n";
[$c] = api('DELETE', "/siswa/$id");
check('siswa berriwayat tidak terhapus tanpa persetujuan', $c === 422, $c);
[, $r] = api('GET', "/pembayaran?id_siswa=$id");
check('riwayat masih utuh', count($r['data']) > 0, $r);
[$c, $r] = api('DELETE', "/siswa/$id", ['hapus_riwayat' => true]);
check('hapus siswa beserta riwayat', $c === 200, $r);
[$c] = api('GET', "/siswa/$id");
check('siswa hilang', $c === 404, $c);
[, $r] = api('GET', "/pembayaran?id_siswa=$id");
check('pembayaran ikut terhapus', $r['data'] === [], $r);
[$c] = api('DELETE', "/siswa/999999", ['hapus_riwayat' => true]);
check('hapus siswa tidak ada 404', $c === 404, $c);

echo "== Logout dan rate limit\n";
[$c] = api('POST', '/auth/logout');
[$c2] = api('GET', '/auth/profile');
check('token dicabut setelah logout', $c === 200 && $c2 === 401, [$c, $c2]);
$ghost = 'uji' . time();
$codes = [];
for ($i = 0; $i < 6; $i++) {
    [$codes[]] = api('POST', '/auth/login', ['username' => $ghost, 'password' => 'salah'], '');
}
check('percobaan ke-6 diblokir 429', $codes === [401, 401, 401, 401, 401, 429], $codes);

echo PHP_EOL . "Hasil: $pass lulus, $fail gagal" . PHP_EOL;
exit($fail ? 1 : 0);
