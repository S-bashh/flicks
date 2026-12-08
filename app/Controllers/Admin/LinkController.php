<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Database, Request, View};
use App\Repositories\AdminLinkRepository;
use App\Services\{ActivityLog, LinkAdminService};

final class LinkController
{
    private AdminLinkRepository $repo;

    public function __construct()
    {
        $this->repo = new AdminLinkRepository();
    }

    private function back(string $type, int $parentId): never
    {
        if ($type === 'movie') { redirect("admin/movies/$parentId/edit#links"); }
        $r = Database::one('SELECT se.tv_show_id, se.season_number FROM episodes e JOIN seasons se ON se.id = e.season_id WHERE e.id = :id', ['id' => $parentId]);
        redirect($r ? "admin/tv-shows/{$r['tv_show_id']}/edit?season={$r['season_number']}#episodes" : 'admin');
    }

    private function parentExists(string $type, int $id): bool
    {
        return (bool) Database::one($type === 'movie' ? 'SELECT id FROM movies WHERE id = :id' : 'SELECT id FROM episodes WHERE id = :id', ['id' => $id]);
    }

    public function store(Request $r, string $type, string $id): void
    {
        if (!AdminLinkRepository::validType($type) || !ctype_digit($id) || !$this->parentExists($type, (int) $id)) { View::notFound(); return; }
        [$data, $errors, $warnings] = LinkAdminService::validate($_POST);
        if ($errors) {
            flash('error', 'Link not saved: ' . implode(' ', $errors));
            $this->back($type, (int) $id);
        }
        $linkId = $this->repo->create($type, (int) $id, $data, Auth::id());
        ActivityLog::log(Auth::id(), 'link.created', $type . '_link', $linkId, ['host' => \App\Services\UrlValidator::host($data['url']), 'resolution' => $data['resolution']]);
        flash($warnings ? 'warning' : 'success', $warnings ? 'Link added. ' . implode(' ', $warnings) : 'Download source added.');
        $this->back($type, (int) $id);
    }

    private function load(string $type, string $id): array
    {
        $link = AdminLinkRepository::validType($type) && ctype_digit($id) ? $this->repo->find($type, (int) $id) : null;
        if (!$link) { View::notFound(); exit; }
        return $link;
    }

    public function update(Request $r, string $type, string $id): void
    {
        $link = $this->load($type, $id);
        [$data, $errors, $warnings] = LinkAdminService::validate($_POST);
        if ($errors) {
            flash('error', 'Link not updated: ' . implode(' ', $errors));
            $this->back($type, (int) $link['parent_id']);
        }
        $this->repo->update($type, (int) $link['id'], $data);
        ActivityLog::log(Auth::id(), 'link.updated', $type . '_link', (int) $link['id'], ['host' => \App\Services\UrlValidator::host($data['url'])]);
        flash($warnings ? 'warning' : 'success', $warnings ? 'Link updated. ' . implode(' ', $warnings) : 'Download source updated.');
        $this->back($type, (int) $link['parent_id']);
    }

    public function toggle(Request $r, string $type, string $id): void
    {
        $link = $this->load($type, $id);
        $now = !(bool) $link['is_active'];
        $this->repo->setActive($type, (int) $link['id'], $now);
        ActivityLog::log(Auth::id(), $now ? 'link.enabled' : 'link.disabled', $type . '_link', (int) $link['id']);
        flash('success', $now ? 'Link enabled.' : 'Link disabled. It is no longer shown to visitors.');
        $this->back($type, (int) $link['parent_id']);
    }

    public function destroy(Request $r, string $type, string $id): void
    {
        $link = $this->load($type, $id);
        $this->repo->delete($type, (int) $link['id']);
        ActivityLog::log(Auth::id(), 'link.deleted', $type . '_link', (int) $link['id'], ['host' => \App\Services\UrlValidator::host($link['url'])]);
        flash('success', 'Download source deleted.');
        $this->back($type, (int) $link['parent_id']);
    }
}
