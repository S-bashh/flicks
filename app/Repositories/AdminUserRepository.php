<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class AdminUserRepository
{
    public function paginate(string $q, string $status, int $page, int $per = 20): array
    {
        $w = ['1=1'];
        $p = [];
        if ($q !== '') { $w[] = '(u.username LIKE :q OR u.email LIKE :q2)'; $p['q'] = $p['q2'] = '%' . addcslashes($q, '%_\\') . '%'; }
        if (in_array($status, ['active', 'suspended', 'pending'], true)) { $w[] = 'u.status = :st'; $p['st'] = $status; }
        $where = implode(' AND ', $w);
        $total = (int) Database::one("SELECT COUNT(*) AS n FROM users u WHERE $where", $p)['n'];
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $items = Database::all(
            "SELECT u.id, u.username, u.email, u.status, u.created_at, u.last_login_at,
                    (SELECT GROUP_CONCAT(r.label ORDER BY r.id SEPARATOR ', ') FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id) AS roles
             FROM users u WHERE $where ORDER BY u.id DESC LIMIT " . (int) $per . ' OFFSET ' . (($page - 1) * $per), $p
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(int $id): ?array
    {
        return Database::one('SELECT id, username, email, status, must_change_password, email_verified_at, created_at, last_login_at FROM users WHERE id = :id', ['id' => $id]);
    }

    public function roleNames(int $userId): array
    {
        return array_column(Database::all('SELECT r.name FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :u', ['u' => $userId]), 'name');
    }

    public function roleIds(int $userId): array
    {
        return array_map('intval', array_column(Database::all('SELECT role_id FROM user_roles WHERE user_id = :u', ['u' => $userId]), 'role_id'));
    }

    public function allRoles(): array
    {
        return Database::all('SELECT id, name, label FROM roles ORDER BY id');
    }

    public function superAdminCount(): int
    {
        return (int) Database::one("SELECT COUNT(*) AS n FROM user_roles ur JOIN roles r ON r.id = ur.role_id JOIN users u ON u.id = ur.user_id WHERE r.name = 'super_admin' AND u.status = 'active'")['n'];
    }

    public function setStatus(int $id, string $status): void
    {
        Database::pdo()->prepare('UPDATE users SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $id]);
    }

    public function requirePasswordChange(int $id): void
    {
        Database::pdo()->prepare('UPDATE users SET must_change_password = 1 WHERE id = :id')->execute(['id' => $id]);
    }

    public function setRoles(int $userId, array $roleIds): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM user_roles WHERE user_id = :u')->execute(['u' => $userId]);
            $ins = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:u,:r)');
            foreach (array_unique($roleIds) as $r) { $ins->execute(['u' => $userId, 'r' => $r]); }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
