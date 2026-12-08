<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    private const TOKEN_TABLES = ['password_resets', 'email_verifications'];

    public function byIdentifier(string $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = :e OR username = :u LIMIT 1', ['e' => $id, 'u' => $id]);
    }

    public function byEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = :e', ['e' => $email]);
    }

    public function byOAuthIdentity(string $provider, string $subject): ?array
    {
        return Database::one(
            'SELECT u.* FROM oauth_identities oi JOIN users u ON u.id = oi.user_id WHERE oi.provider = :p AND oi.subject = :s',
            ['p' => $provider, 's' => $subject]
        );
    }

    public function createOAuthIdentity(string $provider, string $subject, int $userId, ?string $email): void
    {
        Database::pdo()->prepare('INSERT INTO oauth_identities (provider, subject, user_id, email) VALUES (:p, :s, :u, :e)')
            ->execute(['p' => $provider, 's' => $subject, 'u' => $userId, 'e' => $email]);
    }

    public function updateOAuthIdentityEmail(string $provider, string $subject, string $email): void
    {
        Database::pdo()->prepare('UPDATE oauth_identities SET email = :e WHERE provider = :p AND subject = :s')
            ->execute(['e' => $email, 'p' => $provider, 's' => $subject]);
    }

    public function byId(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = :id', ['id' => $id]);
    }

    public function exists(string $field, string $value, ?int $exceptId = null): bool
    {
        $col = $field === 'email' ? 'email' : 'username';
        return (bool) Database::one("SELECT id FROM users WHERE $col = :v AND id <> :x", ['v' => $value, 'x' => $exceptId ?? 0]);
    }

    public function create(string $username, string $email, string $hash, string $status, ?string $verifiedAt): int
    {
        Database::pdo()->prepare('INSERT INTO users (username, email, password_hash, status, email_verified_at) VALUES (:u,:e,:h,:s,:v)')
            ->execute(['u' => $username, 'e' => $email, 'h' => $hash, 's' => $status, 'v' => $verifiedAt]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function setPassword(int $id, string $hash): void
    {
        Database::pdo()->prepare('UPDATE users SET password_hash = :h, must_change_password = 0 WHERE id = :id')->execute(['h' => $hash, 'id' => $id]);
    }

    public function rehash(int $id, string $hash): void
    {
        Database::pdo()->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute(['h' => $hash, 'id' => $id]);
    }

    public function updateProfile(int $id, string $username, string $email, ?string $verifiedAt): void
    {
        Database::pdo()->prepare('UPDATE users SET username = :u, email = :e, email_verified_at = :v WHERE id = :id')
            ->execute(['u' => $username, 'e' => $email, 'v' => $verifiedAt, 'id' => $id]);
    }

    public function touchLogin(int $id): void
    {
        Database::pdo()->prepare('UPDATE users SET last_login_at = :t WHERE id = :id')->execute(['t' => gmdate('Y-m-d H:i:s'), 'id' => $id]);
    }

    public function activate(int $id): void
    {
        Database::pdo()->prepare("UPDATE users SET status = IF(status = 'pending', 'active', status), email_verified_at = :t WHERE id = :id")
            ->execute(['t' => gmdate('Y-m-d H:i:s'), 'id' => $id]);
    }

    public function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
    }

    public function isLastSuperAdmin(int $id): bool
    {
        $mine = Database::one("SELECT 1 AS x FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :id AND r.name = 'super_admin'", ['id' => $id]);
        if (!$mine) {
            return false;
        }
        $n = Database::one("SELECT COUNT(*) AS n FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE r.name = 'super_admin'");
        return (int) $n['n'] <= 1;
    }

    // ----- single-use tokens (only the SHA-256 hash is stored)
    public function createToken(string $table, int $userId, string $tokenHash, string $expiresAt): void
    {
        $this->assertTable($table);
        Database::pdo()->prepare("INSERT INTO $table (user_id, token_hash, expires_at) VALUES (:u,:h,:x)")->execute(['u' => $userId, 'h' => $tokenHash, 'x' => $expiresAt]);
    }

    public function findToken(string $table, string $tokenHash): ?array
    {
        $this->assertTable($table);
        $extra = $table === 'password_resets' ? 'AND used_at IS NULL' : '';
        $row = Database::one("SELECT * FROM $table WHERE token_hash = :h $extra", ['h' => $tokenHash]);
        return ($row && strtotime($row['expires_at'] . ' UTC') > time()) ? $row : null;
    }

    public function burnTokens(string $table, int $userId): void
    {
        $this->assertTable($table);
        Database::pdo()->prepare("DELETE FROM $table WHERE user_id = :u")->execute(['u' => $userId]);
    }

    private function assertTable(string $t): void
    {
        if (!in_array($t, self::TOKEN_TABLES, true)) {
            throw new \InvalidArgumentException('bad table');
        }
    }
}
