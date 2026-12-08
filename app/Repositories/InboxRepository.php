<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class InboxRepository
{
    public function recentCount(string $table, string $ipHash, int $minutes = 60): int
    {
        $t = $table === 'removal' ? 'removal_requests' : 'contact_messages';
        return (int) Database::one("SELECT COUNT(*) AS n FROM $t WHERE ip_hash = :h AND created_at > (NOW() - INTERVAL " . (int) $minutes . ' MINUTE)', ['h' => $ipHash])['n'];
    }

    public function addMessage(array $d, string $ipHash): int
    {
        Database::pdo()->prepare('INSERT INTO contact_messages (name, email, subject, message, ip_hash) VALUES (:n,:e,:s,:m,:h)')
            ->execute(['n' => $d['name'], 'e' => $d['email'], 's' => $d['subject'], 'm' => $d['message'], 'h' => $ipHash]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function addRemoval(array $d, string $ipHash): string
    {
        $ins = Database::pdo()->prepare('INSERT INTO removal_requests (reference, requester_name, requester_email, organization, target_url, details, signature, ip_hash) VALUES (:r,:n,:e,:o,:u,:d,:s,:h)');
        for ($try = 0; $try < 5; $try++) {
            $ref = 'CR-' . implode('', array_map(static fn () => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)], range(1, 8)));
            try {
                $ins->execute(['r' => $ref, 'n' => $d['name'], 'e' => $d['email'], 'o' => $d['organization'], 'u' => $d['url'], 'd' => $d['details'], 's' => $d['signature'], 'h' => $ipHash]);
                return $ref;
            } catch (\PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) { throw $e; }
            }
        }
        throw new \RuntimeException('Could not allocate a reference');
    }

    public function removals(string $status, int $page, int $per = 20): array
    {
        $w = in_array($status, ['open', 'reviewing', 'resolved', 'rejected'], true) ? 'WHERE status = :s' : '';
        $p = $w ? ['s' => $status] : [];
        $total = (int) Database::one("SELECT COUNT(*) AS n FROM removal_requests $w", $p)['n'];
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $items = Database::all("SELECT id, reference, requester_name, target_url, status, created_at FROM removal_requests $w ORDER BY FIELD(status,'open','reviewing','resolved','rejected'), id DESC LIMIT " . (int) $per . ' OFFSET ' . (($page - 1) * $per), $p);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function removal(int $id): ?array
    {
        return Database::one('SELECT r.*, u.username AS handler FROM removal_requests r LEFT JOIN users u ON u.id = r.handled_by WHERE r.id = :id', ['id' => $id]);
    }

    public function updateRemoval(int $id, string $status, ?string $notes, int $userId): void
    {
        Database::pdo()->prepare('UPDATE removal_requests SET status = :s, admin_notes = :n, handled_by = :u WHERE id = :id')->execute(['s' => $status, 'n' => $notes, 'u' => $userId, 'id' => $id]);
    }

    public function messages(string $status, int $page, int $per = 20): array
    {
        $w = in_array($status, ['new', 'read', 'archived'], true) ? 'WHERE status = :s' : '';
        $p = $w ? ['s' => $status] : [];
        $total = (int) Database::one("SELECT COUNT(*) AS n FROM contact_messages $w", $p)['n'];
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $items = Database::all("SELECT * FROM contact_messages $w ORDER BY status = 'archived', id DESC LIMIT " . (int) $per . ' OFFSET ' . (($page - 1) * $per), $p);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function setMessageStatus(int $id, string $status): void
    {
        Database::pdo()->prepare('UPDATE contact_messages SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $id]);
    }

    public function deleteMessage(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM contact_messages WHERE id = :id')->execute(['id' => $id]);
    }

    public function messageExists(int $id): bool
    {
        return (bool) Database::one('SELECT id FROM contact_messages WHERE id = :id', ['id' => $id]);
    }

    public function counts(): array
    {
        return [
            'removals' => (int) Database::one("SELECT COUNT(*) AS n FROM removal_requests WHERE status IN ('open','reviewing')")['n'],
            'messages' => (int) Database::one("SELECT COUNT(*) AS n FROM contact_messages WHERE status = 'new'")['n'],
        ];
    }

    /** Resolves a FLICKS movie/TV URL to its admin edit page, so a removal request can be actioned in one click. */
    public function titleForUrl(string $url): ?array
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $base = rtrim((string) (parse_url((string) config('app.url'), PHP_URL_PATH) ?: ''), '/');
        if ($base !== '' && str_starts_with($path, $base)) { $path = substr($path, strlen($base)); }
        if (!preg_match('#^/(movies|tv-shows)/([a-z0-9-]+)/?$#', $path, $m)) { return null; }
        $row = $m[1] === 'movies'
            ? Database::one('SELECT id, title FROM movies WHERE slug = :s', ['s' => $m[2]])
            : Database::one('SELECT id, title FROM tv_shows WHERE slug = :s', ['s' => $m[2]]);
        return $row ? ['title' => $row['title'], 'admin' => ($m[1] === 'movies' ? 'admin/movies/' : 'admin/tv-shows/') . $row['id'] . '/edit'] : null;
    }
}
