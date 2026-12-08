<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\{AdminGenreRepository, AdminLinkRepository, AdminSeasonRepository, AdminTitleRepository};
use App\Services\TitleAdminService;

final class TvShowController
{
    private AdminTitleRepository $repo;

    public function __construct()
    {
        $this->repo = new AdminTitleRepository('tv_show');
    }

    private function render(string $view, array $data): void
    {
        View::render('admin/tv/' . $view, $data + ['robots' => 'noindex,nofollow', 'nav' => 'tv', 'genres' => (new AdminGenreRepository())->all()], 'layouts/admin');
    }

    private function flush(): void
    {
        \App\Core\Cache::flush();
    }

    public function index(Request $r): void
    {
        $q = trim((string) ($r->query()['q'] ?? ''));
        $status = (string) ($r->query()['status'] ?? '');
        $page = ctype_digit((string) ($r->query()['page'] ?? '')) ? (int) $r->query()['page'] : 1;
        $this->render('index', [
            'title' => 'TV shows | FLICKS Admin', 'result' => $this->repo->paginate(str_cut($q, 100), $status, $page),
            'q' => $q, 'status' => $status, 'query' => array_filter(['q' => $q, 'status' => $status]), 'route' => 'admin/tv-shows',
        ]);
    }

    public function create(Request $r): void
    {
        $this->render('form', ['title' => 'Add TV show | FLICKS Admin', 'show' => null, 'form' => ['status' => 'draft', 'genre_ids' => [], 'cast_text' => '', 'trailer' => ''], 'errors' => [], 'seasons' => [], 'current' => null, 'episodes' => [], 'links' => []]);
    }

    public function store(Request $r): void
    {
        [$errors, $id, $form] = (new TitleAdminService('tv_show'))->save(null, $_POST, $_FILES, Auth::id());
        if ($errors) {
            http_response_code(422);
            $this->render('form', ['title' => 'Add TV show | FLICKS Admin', 'show' => null, 'form' => $form, 'errors' => $errors, 'seasons' => [], 'current' => null, 'episodes' => [], 'links' => []]);
            return;
        }
        $this->flush();
        flash('success', 'TV show created. Add seasons and episodes below.');
        redirect('admin/tv-shows/' . $id . '/edit');
    }

    private function editData(array $s, ?array $form, array $errors, ?int $seasonNo): array
    {
        $sr = new AdminSeasonRepository();
        $seasons = $sr->seasons((int) $s['id']);
        $current = null;
        foreach ($seasons as $se) {
            if ($current === null || (int) $se['season_number'] === $seasonNo) { $current = $se; }
        }
        $episodes = $current ? $sr->episodes((int) $current['id']) : [];
        return [
            'title' => 'Edit ' . $s['title'] . ' | FLICKS Admin', 'show' => $s, 'errors' => $errors,
            'form' => $form ?? ($s + ['genre_ids' => $this->repo->genreIds((int) $s['id']), 'cast_text' => $this->repo->castText((int) $s['id']), 'trailer' => $s['trailer_youtube_id'] ?? '']),
            'seasons' => $seasons, 'current' => $current, 'episodes' => $episodes,
            'links' => (new AdminLinkRepository())->forParents('episode', array_column($episodes, 'id')),
        ];
    }

    public function edit(Request $r, string $id): void
    {
        $s = ctype_digit($id) ? $this->repo->find((int) $id) : null;
        if (!$s) { View::notFound(); return; }
        $n = ctype_digit((string) ($r->query()['season'] ?? '')) ? (int) $r->query()['season'] : null;
        $this->render('form', $this->editData($s, null, [], $n));
    }

    public function update(Request $r, string $id): void
    {
        $s = ctype_digit($id) ? $this->repo->find((int) $id) : null;
        if (!$s) { View::notFound(); return; }
        [$errors, , $form] = (new TitleAdminService('tv_show'))->save((int) $s['id'], $_POST, $_FILES, Auth::id());
        if ($errors) {
            http_response_code(422);
            $this->render('form', $this->editData($s, $form, $errors, null));
            return;
        }
        $this->flush();
        flash('success', 'TV show saved.');
        redirect('admin/tv-shows/' . $s['id'] . '/edit');
    }

    public function destroy(Request $r, string $id): void
    {
        if (ctype_digit($id) && (new TitleAdminService('tv_show'))->delete((int) $id, Auth::id())) {
            $this->flush();
            flash('success', 'TV show deleted with its seasons, episodes and download sources.');
        }
        redirect('admin/tv-shows');
    }
}
