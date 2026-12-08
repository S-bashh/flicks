<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Request, View};
use App\Repositories\ActivityRepository;

final class LogController
{
    public function index(Request $r): void
    {
        $repo = new ActivityRepository();
        $action = (string) ($r->query()['action'] ?? '');
        $user = str_cut(trim((string) ($r->query()['user'] ?? '')), 40);
        $page = ctype_digit((string) ($r->query()['page'] ?? '')) ? (int) $r->query()['page'] : 1;
        $actions = $repo->actions();
        if (!in_array($action, $actions, true)) { $action = ''; }
        View::render('admin/logs', [
            'title' => 'Activity log | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'logs',
            'result' => $repo->paginate($action, $user, $page), 'actions' => $actions, 'action' => $action, 'user' => $user,
            'query' => array_filter(['action' => $action, 'user' => $user]), 'route' => 'admin/logs',
        ], 'layouts/admin');
    }
}
