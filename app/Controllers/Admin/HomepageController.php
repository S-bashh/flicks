<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\HomepageRepository;
use App\Services\ActivityLog;

final class HomepageController
{
    private HomepageRepository $repo;

    public function __construct()
    {
        $this->repo = new HomepageRepository();
    }

    private function flush(): void
    {
        \App\Core\Cache::flush();
    }

    public function index(Request $r): void
    {
        View::render('admin/homepage', [
            'title' => 'Homepage | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'homepage',
            'sections' => $this->repo->sections(), 'featured' => $this->repo->featured(), 'candidates' => $this->repo->candidates(),
        ], 'layouts/admin');
    }

    public function saveSections(Request $r): void
    {
        $errors = [];
        $rows = (array) ($_POST['s'] ?? []);
        foreach ($this->repo->sections() as $s) {
            $in = (array) ($rows[$s['id']] ?? []);
            $title = trim((string) ($in['title'] ?? ''));
            $order = (string) ($in['order'] ?? '');
            if ($title === '' || str_len($title) > 60 || preg_match('/[\x00-\x1F<>]/', $title)) { $errors[] = 'Section titles must be 1–60 characters without angle brackets.'; break; }
            if (!preg_match('/^-?\d{1,4}$/', $order)) { $errors[] = 'Section order must be a whole number.'; break; }
            $this->repo->updateSection((int) $s['id'], $title, (int) $order, !empty($in['enabled']));
        }
        if ($errors) { flash('error', implode(' ', $errors)); redirect('admin/homepage'); }
        ActivityLog::log(Auth::id(), 'homepage.sections_updated', 'homepage');
        $this->flush();
        flash('success', 'Homepage sections saved.');
        redirect('admin/homepage');
    }

    public function addFeatured(Request $r): void
    {
        [$type, $id] = array_pad(explode(':', (string) $r->input('title', ''), 2), 2, '');
        if (!in_array($type, ['movie', 'tv_show'], true) || !ctype_digit($id) || !$this->repo->titleExists($type, (int) $id)) {
            flash('error', 'Choose a title to feature.');
        } elseif ($this->repo->featuredExists($type, (int) $id)) {
            flash('error', 'That title is already featured.');
        } else {
            $this->repo->addFeatured($type, (int) $id, count($this->repo->featured()) + 1);
            ActivityLog::log(Auth::id(), 'featured.added', $type, (int) $id);
            $this->flush();
            flash('success', 'Added to the hero. Only the first active, published entry is shown on the homepage.');
        }
        redirect('admin/homepage');
    }

    public function updateFeatured(Request $r, string $id): void
    {
        $order = (string) $r->input('order', '');
        if (ctype_digit($id) && preg_match('/^-?\d{1,4}$/', $order)) {
            $this->repo->updateFeatured((int) $id, (int) $order, (bool) $r->input('active', false));
            ActivityLog::log(Auth::id(), 'featured.updated', 'featured', (int) $id);
            $this->flush();
            flash('success', 'Featured entry saved.');
        } else {
            flash('error', 'Order must be a whole number.');
        }
        redirect('admin/homepage');
    }

    public function deleteFeatured(Request $r, string $id): void
    {
        if (ctype_digit($id)) {
            $this->repo->deleteFeatured((int) $id);
            ActivityLog::log(Auth::id(), 'featured.removed', 'featured', (int) $id);
            $this->flush();
            flash('success', 'Removed from the hero.');
        }
        redirect('admin/homepage');
    }
}
