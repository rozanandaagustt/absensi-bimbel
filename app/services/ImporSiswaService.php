<?php
class ImporSiswaService
{
    public const MAKS = 500;

    /** Teks pilihan tarif di template, contoh: "Privat - SMP - 50.000". */
    public static function labelTarif(array $t): string
    {
        $desimal = fmod((float) $t['nominal'], 1.0) === 0.0 ? 0 : 2;
        return ucfirst($t['jenis']) . ' - ' . $t['nama_tarif'] . ' - ' . number_format($t['nominal'], $desimal, ',', '.');
    }

    /** @return array<string,array> Tarif aktif, dikunci dengan label yang sudah disederhanakan. */
    private static function tarifAktif(): array
    {
        $peta = [];
        foreach (MasterTarif::all('', 'aktif') as $t) {
            $peta[self::kunciTarif(self::labelTarif($t))] = $t;
        }
        return $peta;
    }

    public static function pilihanTarif(): array
    {
        return array_values(array_map([self::class, 'labelTarif'], self::tarifAktif()));
    }

    private static function kunciTarif(string $teks): string
    {
        return preg_replace('/rp|[\s.]+/u', '', mb_strtolower($teks));
    }

    private static function kunciSiswa(string $nama, string $wali): string
    {
        $rapi = fn(string $s) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)));
        return $rapi($nama) . '|' . $rapi($wali);
    }

    /** Excel sering membuang angka 0 di depan nomor HP. */
    private static function rapikanHp(string $hp): string
    {
        $hp = preg_replace('/[\s().\-]+/', '', $hp);
        return preg_match('/^8\d{7,12}$/', $hp) ? "0$hp" : $hp;
    }

    private static function periksaBaris(array $baris, array $tarif): array
    {
        $teks = fn(string $k) => is_scalar($baris[$k] ?? null) ? trim((string) $baris[$k]) : '';
        $jk = ['l' => 'L', 'lakilaki' => 'L', 'p' => 'P', 'perempuan' => 'P'];
        $input = [
            'nama_siswa'    => $teks('nama_siswa'),
            'jenis_kelamin' => $jk[preg_replace('/[^a-z]/', '', mb_strtolower($teks('jenis_kelamin')))] ?? $teks('jenis_kelamin'),
            'nama_wali'     => $teks('nama_wali'),
            'no_hp_wali'    => self::rapikanHp($teks('no_hp_wali')),
            'alamat'        => $teks('alamat'),
        ];
        $pesan = [];
        try {
            $data = Validator::check($input, [
                'nama_siswa'    => 'required|max:100',
                'jenis_kelamin' => 'required|in:L,P',
                'nama_wali'     => 'required|max:100',
                'no_hp_wali'    => 'phone|max:20',
                'alamat'        => 'max:1000',
            ]);
        } catch (HttpException $e) {
            $data = $input;
            $pesan = array_values($e->errors);
        }
        $pilihan = $tarif[self::kunciTarif($teks('tarif'))] ?? null;
        if (!$pilihan) {
            $pesan[] = $teks('tarif') === '' ? 'Tarif wajib diisi.' : 'Tarif tidak ada di daftar pilihan.';
        }
        return [$input['nama_siswa'], $pesan, $pesan ? null : $data + [
            'jenis_siswa'     => $pilihan['jenis'],
            'id_tarif'        => $pilihan['id_tarif'],
            'tarif_pertemuan' => $pilihan['nominal'],
            'status_siswa'    => 'aktif',
        ]];
    }

    /**
     * Memeriksa setiap baris; bila $simpan, menambahkan baris yang lolos.
     * Siswa dengan nama dan nama wali yang sama dilewati, jadi file yang sama aman diimpor ulang.
     */
    public static function jalankan(mixed $baris, bool $simpan): array
    {
        if (!is_array($baris) || !$baris) {
            throw new HttpException('Tidak ada data siswa di file.', 422);
        }
        if (count($baris) > self::MAKS) {
            throw new HttpException('Maksimal ' . self::MAKS . ' siswa sekali import.', 422);
        }
        return Database::transaction(function () use ($baris, $simpan) {
            $tarif = self::tarifAktif();
            $ada = [];
            foreach (Database::all('SELECT nama_siswa, nama_wali FROM siswa') as $s) {
                $ada[self::kunciSiswa($s['nama_siswa'], $s['nama_wali'])] = true;
            }
            $hasil = $baru = [];
            foreach (array_values($baris) as $i => $b) {
                $b = is_array($b) ? $b : [];
                [$nama, $pesan, $data] = self::periksaBaris($b, $tarif);
                $status = 'siap';
                if ($data) {
                    $kunci = self::kunciSiswa($data['nama_siswa'], $data['nama_wali']);
                    if (isset($ada[$kunci])) {
                        $status = 'lewati';
                        $pesan = ['Nama dan wali sama dengan siswa yang sudah ada.'];
                    } else {
                        $ada[$kunci] = true;
                        $baru[] = $data;
                    }
                } else {
                    $status = 'salah';
                }
                $hasil[] = [
                    'baris'      => is_numeric($b['baris'] ?? null) ? (int) $b['baris'] : $i + 2,
                    'nama_siswa' => $nama,
                    'status'     => $status,
                    'pesan'      => implode(' ', $pesan),
                ];
            }
            if ($simpan) {
                Siswa::createMany($baru);
            }
            $jumlah = array_count_values(array_column($hasil, 'status'));
            return [
                'siap'      => $jumlah['siap'] ?? 0,
                'dilewati'  => $jumlah['lewati'] ?? 0,
                'salah'     => $jumlah['salah'] ?? 0,
                'tersimpan' => $simpan ? count($baru) : 0,
                'baris'     => $hasil,
            ];
        });
    }
}
