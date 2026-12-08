<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\AdminGenreRepository;
use App\Services\{ActivityLog, Slugger};

final class GenreController
{
    private AdminGenreRepository $repo;

    public function __construct()
    {
        $this->repo = new AdminGenreRepository();
    }

    public function index(Request $r): void
    {
        View::render('admin/genres', ['title' => 'Genres | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'genres', 'genres' => $this->repo->all()], 'layouts/admin');
    }

    private function name(Request $r): ?string
    {
        $n = trim((string) $r->input('name', ''));
        return ($n !== '' && str_len($n) <= 60 && !preg_match('/[\x00-\x1F<>]/', $n)) ? $n : null;
    }

    private function flush(): void
    {
        \App\Core\Cache::flush();
    }

    public function store(Request $r): void
    {
        $name = $this->name($r);
        $slug = $name ? Slugger::make($name) : '';
        if (!$name) { flash('error', 'Enter a genre name (up to 60 characters).'); }
        elseif ($this->repo->exists($name, $slug)) { flash('error', 'A genre with that name already exists.'); }
        else {
            $id = $this->repo->create($name, $slug);
            ActivityLog::log(Auth::id(), 'genre.created', 'genre', $id, ['name' => $name]);
            $this->flush();
            flash('success', 'Genre added.');
        }
        redirect('admin/genres');
    }

    public function update(Request $r, string $id): void
    {
        $g = ctype_digit($id) ? $this->repo->find((int) $id) : null;
        if (!$g) { View::notFound(); return; }
        $name = $this->name($r);
        $slug = $name ? Slugger::make($name) : '';
        if (!$name) { flash('error', 'Enter a genre name (up to 60 characters).'); }
        elseif ($this->repo->exists($name, $slug, (int) $g['id'])) { flash('error', 'Another genre already uses that name.'); }
        else {
            $this->repo->rename((int) $g['id'], $name, $slug);
            ActivityLog::log(Auth::id(), 'genre.renamed', 'genre', (int) $g['id'], ['from' => $g['name'], 'to' => $name]);
            $this->flush();
            flash('success', 'Genre renamed.');
        }
        redirect('admin/genres');
    }

    public function destroy(Request $r, string $id): void
    {
        $g = ctype_digit($id) ? $this->repo->find((int) $id) : null;
        if ($g) {
            $this->repo->delete((int) $g['id']);
            ActivityLog::log(Auth::id(), 'genre.deleted', 'genre', (int) $g['id'], ['name' => $g['name']]);
            $this->flush();
            flash('success', 'Genre deleted. Titles keep their other genres.');
        }
        redirect('admin/genres');
    }
}
