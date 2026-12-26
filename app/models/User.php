<?php
class User
{
    public static function findByUsername(string $username): ?array
    {
        return Database::one('SELECT * FROM users WHERE username = ?', [$username]);
    }

    public static function findActive(int $id): ?array
    {
        return Database::one("SELECT * FROM users WHERE id_user = ? AND status = 'aktif'", [$id]);
    }

    public static function findByToken(string $token): ?array
    {
        return Database::one(
            "SELECT u.* FROM api_tokens t JOIN users u ON u.id_user = t.id_user
             WHERE t.token_hash = ? AND (t.expires_at IS NULL OR t.expires_at > NOW()) AND u.status = 'aktif'",
            [hash('sha256', $token)]
        );
    }

    /** Hanya hash yang disimpan; token asli dikembalikan satu kali saat login. */
    public static function createToken(int $idUser, int $days): array
    {
        Database::run('DELETE FROM api_tokens WHERE expires_at IS NOT NULL AND expires_at <= NOW()');
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime("+$days days"));
        Database::run('INSERT INTO api_tokens (id_user, token_hash, expires_at) VALUES (?,?,?)', [$idUser, hash('sha256', $token), $expires]);
        return [$token, $expires];
    }

    public static function deleteToken(string $token): void
    {
        Database::run('DELETE FROM api_tokens WHERE token_hash = ?', [hash('sha256', $token)]);
    }

    public static function updatePassword(int $idUser, string $password): void
    {
        Database::run('UPDATE users SET password = ? WHERE id_user = ?', [password_hash($password, PASSWORD_DEFAULT), $idUser]);
        Database::run('DELETE FROM api_tokens WHERE id_user = ?', [$idUser]);
    }

    public static function publicData(array $user): array
    {
        return [
            'id_user'  => (int) $user['id_user'],
            'nama'     => $user['nama'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ];
    }

    /**
     * Database baru belum punya pengguna. Akun admin dibuat dari environment variable
     * ADMIN_PASSWORD, sehingga situs publik tidak pernah memakai password bawaan.
     */
    public static function buatAdminPertama(): void
    {
        $password = (string) getenv('ADMIN_PASSWORD');
        if (strlen($password) < 8 || (int) Database::value('SELECT COUNT(*) FROM users') > 0) {
            return;
        }
        Database::run(
            "INSERT IGNORE INTO users (nama, username, password, role, status) VALUES ('Administrator', 'admin', ?, 'admin', 'aktif')",
            [password_hash($password, PASSWORD_DEFAULT)]
        );
    }
}
