<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\{AdminGenreRepository, AdminLinkRepository, AdminTitleRepository};
use App\Services\TitleAdminService;

final class MovieController
{
    private AdminTitleRepository $repo;

    public function __construct()
    {
        $this->repo = new AdminTitleRepository('movie');
    }

    private function render(string $view, array $data): void
    {
        View::render('admin/movies/' . $view, $data + ['robots' => 'noindex,nofollow', 'nav' => 'movies', 'genres' => (new AdminGenreRepository())->all()], 'layouts/admin');
    }

    public function index(Request $r): void
    {
        $q = trim((string) ($r->query()['q'] ?? ''));
        $status = (string) ($r->query()['status'] ?? '');
        $page = ctype_digit((string) ($r->query()['page'] ?? '')) ? (int) $r->query()['page'] : 1;
        $result = $this->repo->paginate(str_cut($q, 100), $status, $page);
        $this->render('index', [
            'title' => 'Movies | FLICKS Admin', 'result' => $result, 'q' => $q, 'status' => $status,
            'query' => array_filter(['q' => $q, 'status' => $status]), 'route' => 'admin/movies',
        ]);
    }

    public function create(Request $r): void
    {
        $this->render('form', ['title' => 'Add movie | FLICKS Admin', 'movie' => null, 'form' => ['status' => 'draft', 'genre_ids' => [], 'cast_text' => '', 'trailer' => ''], 'errors' => [], 'links' => []]);
    }

    public function store(Request $r): void
    {
        [$errors, $id, $form] = (new TitleAdminService('movie'))->save(null, $_POST, $_FILES, Auth::id());
        if ($errors) {
            http_response_code(422);
            $this->render('form', ['title' => 'Add movie | FLICKS Admin', 'movie' => null, 'form' => $form, 'errors' => $errors, 'links' => []]);
            return;
        }
        $this->flushCaches();
        flash('success', 'Movie created. You can now add download sources below.');
        redirect('admin/movies/' . $id . '/edit');
    }

    public function edit(Request $r, string $id): void
    {
        $m = ctype_digit($id) ? $this->repo->find((int) $id) : null;
        if (!$m) { View::notFound(); return; }
        $form = $m + ['genre_ids' => $this->repo->genreIds((int) $m['id']), 'cast_text' => $this->repo->castText((int) $m['id']), 'trailer' => $m['trailer_youtube_id'] ?? ''];
        $this->render('form', [
            'title' => 'Edit ' . $m['title'] . ' | FLICKS Admin', 'movie' => $m, 'form' => $form, 'errors' => [],
            'links' => (new AdminLinkRepository())->forParent('movie', (int) $m['id']),
        ]);
    }

    public function update(Request $r, string $id): void
    {
        $m = ctype_digit($id) ? $this->repo->find((int) $id) : null;
        if (!$m) { View::notFound(); return; }
        [$errors, , $form] = (new TitleAdminService('movie'))->save((int) $m['id'], $_POST, $_FILES, Auth::id());
        if ($errors) {
            http_response_code(422);
            $this->render('form', [
                'title' => 'Edit ' . $m['title'] . ' | FLICKS Admin', 'movie' => $m, 'form' => $form, 'errors' => $errors,
                'links' => (new AdminLinkRepository())->forParent('movie', (int) $m['id']),
            ]);
            return;
        }
        $this->flushCaches();
        flash('success', 'Movie saved.');
        redirect('admin/movies/' . $m['id'] . '/edit');
    }

    public function destroy(Request $r, string $id): void
    {
        if (ctype_digit($id) && (new TitleAdminService('movie'))->delete((int) $id, Auth::id())) {
            $this->flushCaches();
            flash('success', 'Movie deleted.');
        }
        redirect('admin/movies');
    }

    private function flushCaches(): void
    {
        \App\Core\Cache::flush();
    }
}
