<?php
class Validator
{
    private const LABEL = [
        'nama_siswa' => 'Nama siswa', 'jenis_kelamin' => 'Jenis kelamin', 'alamat' => 'Alamat',
        'nama_wali' => 'Nama wali', 'no_hp_wali' => 'Nomor HP wali', 'tarif_pertemuan' => 'Tarif per pertemuan',
        'jenis_siswa' => 'Jenis siswa', 'id_tarif' => 'Tarif', 'jenis' => 'Jenis', 'nama_tarif' => 'Nama tarif',
        'nominal' => 'Nominal', 'status_tarif' => 'Status tarif',
        'status_siswa' => 'Status siswa', 'username' => 'Username', 'password' => 'Password',
        'id_siswa' => 'Siswa', 'tanggal' => 'Tanggal', 'jam_presensi' => 'Jam presensi',
        'status_kehadiran' => 'Status kehadiran', 'jumlah_bayar' => 'Nominal pembayaran',
        'metode_pembayaran' => 'Metode pembayaran', 'keterangan' => 'Keterangan',
        'status_hari' => 'Status hari', 'nama_libur' => 'Keterangan libur',
    ];

    /**
     * Aturan: required, max:n, min:n, in:a,b, integer, numeric, date, time, phone.
     * Mengembalikan hanya kolom yang terdaftar, sudah di-trim. Field kosong menjadi null.
     */
    public static function check(array $data, array $rules): array
    {
        $clean = $errors = [];
        foreach ($rules as $field => $ruleText) {
            $raw = $data[$field] ?? null;
            $value = is_scalar($raw) ? trim((string) $raw) : '';
            $label = self::LABEL[$field] ?? $field;
            $list = explode('|', $ruleText);

            if ($raw !== null && !is_scalar($raw)) {
                $errors[$field] = "$label tidak valid.";
                continue;
            }
            if ($value === '') {
                if (in_array('required', $list, true)) {
                    $errors[$field] = "$label wajib diisi.";
                }
                $clean[$field] = null;
                continue;
            }
            foreach ($list as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = match ($name) {
                    'max'     => mb_strlen($value) > (int) $arg ? "$label maksimal $arg karakter." : null,
                    'min'     => mb_strlen($value) < (int) $arg ? "$label minimal $arg karakter." : null,
                    'in'      => !in_array($value, explode(',', $arg), true) ? "$label tidak valid." : null,
                    'integer' => !ctype_digit($value) ? "$label harus berupa bilangan bulat positif." : null,
                    'numeric' => !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $value) ? "$label harus berupa angka positif." : null,
                    'date'    => !valid_date($value) ? "$label bukan tanggal yang valid." : null,
                    'time'    => !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value) ? "$label bukan jam yang valid." : null,
                    'phone'   => !preg_match('/^\+?[0-9\- ]{8,20}$/', $value) ? "$label harus 8-20 digit." : null,
                    default   => null,
                };
                if ($error) {
                    $errors[$field] = $error;
                    break;
                }
            }
            $clean[$field] = $value;
        }
        if ($errors) {
            throw new HttpException(reset($errors), 422, $errors);
        }
        return $clean;
    }
}
