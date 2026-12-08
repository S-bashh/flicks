<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\{AdminStatsRepository, InboxRepository};
use App\Services\HealthCheck;

final class DashboardController
{
    public function index(Request $r): void
    {
        $stats = new AdminStatsRepository();
        View::render('admin/dashboard', [
            'title'    => 'Dashboard | FLICKS Admin',
            'robots'   => 'noindex,nofollow',
            'totals'   => $stats->totals(),
            'clicks'   => $stats->clicksPerDay(14),
            'recent'   => $stats->recentContent(),
            'activity' => Auth::can('logs.view') ? $stats->recentActivity() : null,
            'inbox'    => Auth::can('inbox.manage') ? (new InboxRepository())->counts() : null,
            'health'   => Auth::hasRole('super_admin') ? HealthCheck::run() : null,
            'nav'      => 'dashboard',
        ], 'layouts/admin');
    }
}
