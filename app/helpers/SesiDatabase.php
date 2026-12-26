<?php
/** Penyimpanan session PHP di tabel `sesi`. */
class SesiDatabase implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    /** ID yang barisnya sudah ada saat dibaca. */
    private array $ada = [];

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function validateId(string $id): bool
    {
        return (bool) Database::value('SELECT 1 FROM sesi WHERE id_sesi = ? AND diperbarui >= ?', [$id, $this->batas()]);
    }

    public function read(string $id): string
    {
        $baris = Database::one('SELECT data FROM sesi WHERE id_sesi = ? AND diperbarui >= ?', [$id, $this->batas()]);
        if ($baris) {
            $this->ada[$id] = true;
        }
        return $baris['data'] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        if (isset($this->ada[$id])) {
            // Hanya UPDATE: permintaan lama tidak boleh menghidupkan lagi session yang sudah logout.
            Database::run('UPDATE sesi SET data = ?, diperbarui = ? WHERE id_sesi = ?', [$data, time(), $id]);
        } else {
            Database::run(
                'INSERT INTO sesi (id_sesi, data, diperbarui) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), diperbarui = VALUES(diperbarui)',
                [$id, $data, time()]
            );
            $this->ada[$id] = true;
        }
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        Database::run('DELETE FROM sesi WHERE id_sesi = ?', [$id]);
        unset($this->ada[$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        // Sesi yang belum login (hanya membuka halaman login) cukup disimpan sehari.
        return Database::run("DELETE FROM sesi WHERE diperbarui < ? OR (diperbarui < ? AND data NOT LIKE '%id_user|%')",
            [time() - $max_lifetime, time() - 86400])->rowCount();
    }

    private function batas(): int
    {
        return time() - (int) ini_get('session.gc_maxlifetime');
    }
}
