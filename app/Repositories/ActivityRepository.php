<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class ActivityRepository
{
    public function actions(): array
    {
        return array_column(Database::all('SELECT DISTINCT action FROM activity_logs ORDER BY action'), 'action');
    }

    public function paginate(string $action, string $user, int $page, int $per = 30): array
    {
        $w = ['1=1'];
        $p = [];
        if ($action !== '') { $w[] = 'a.action = :a'; $p['a'] = $action; }
        if ($user !== '') { $w[] = 'u.username LIKE :u'; $p['u'] = '%' . addcslashes($user, '%_\\') . '%'; }
        $where = implode(' AND ', $w);
        $total = (int) Database::one("SELECT COUNT(*) AS n FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $where", $p)['n'];
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $items = Database::all(
            "SELECT a.id, a.action, a.entity_type, a.entity_id, a.details, a.ip_address, a.created_at, u.username
             FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $where ORDER BY a.id DESC LIMIT " . (int) $per . ' OFFSET ' . (($page - 1) * $per), $p
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
}
