<?php
class Pengaturan
{
    public static function get(string $nama, string $default = ''): string
    {
        $value = Database::value('SELECT nilai_pengaturan FROM pengaturan WHERE nama_pengaturan = ?', [$nama]);
        return $value === false ? $default : (string) $value;
    }

    public static function set(string $nama, string $nilai): void
    {
        Database::run(
            'INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES (?,?)
             ON DUPLICATE KEY UPDATE nilai_pengaturan = VALUES(nilai_pengaturan)',
            [$nama, $nilai]
        );
    }
}
