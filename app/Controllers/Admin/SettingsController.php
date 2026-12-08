<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\SettingsRepository;
use App\Services\{ActivityLog, SettingsAdminService};

final class SettingsController
{
    private function render(array $values, array $errors): void
    {
        View::render('admin/settings', ['title' => 'Settings | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'settings', 'values' => $values, 'errors' => $errors], 'layouts/admin');
    }

    public function index(Request $r): void
    {
        $this->render(array_map(static fn ($k) => SettingsRepository::get($k), array_combine(array_keys(SettingsRepository::KEYS), array_keys(SettingsRepository::KEYS))), []);
    }

    public function save(Request $r): void
    {
        [$values, $errors] = SettingsAdminService::validate($_POST);
        if ($errors) {
            http_response_code(422);
            $this->render($values, $errors);
            return;
        }
        $changed = [];
        foreach ($values as $k => $v) {
            if ((string) SettingsRepository::get($k) !== $v) { $changed[] = $k; }
            SettingsRepository::set($k, $v);
        }
        \App\Core\Cache::flush();
        ActivityLog::log(Auth::id(), 'settings.updated', 'settings', null, ['changed' => $changed]);
        flash('success', $changed ? 'Settings saved.' : 'No changes to save.');
        redirect('admin/settings');
    }
}
