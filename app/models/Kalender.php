<?php
class Kalender
{
    public static function format(array $r): array
    {
        return [
            'tanggal'     => $r['tanggal'],
            'hari'        => NAMA_HARI[(int) date('w', strtotime($r['tanggal']))],
            'status_hari' => $r['status_hari'],
            'jenis_libur' => $r['jenis_libur'],
            'nama_libur'  => $r['nama_libur'],
            'sumber'      => $r['sumber'],
        ];
    }

    public static function find(string $tanggal): ?array
    {
        $row = Database::one('SELECT * FROM kalender_bimbel WHERE tanggal = ?', [$tanggal]);
        return $row ? self::format($row) : null;
    }

    public static function between(string $from, string $to): array
    {
        $rows = Database::all('SELECT * FROM kalender_bimbel WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal', [$from, $to]);
        return array_map([self::class, 'format'], $rows);
    }
}
