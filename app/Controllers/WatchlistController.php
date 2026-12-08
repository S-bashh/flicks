<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Request};
use App\Repositories\{CatalogRepository, LibraryRepository};

final class WatchlistController
{
    /** The redirect target is rebuilt from the database, never taken from the request (no open redirect). */
    public function toggle(Request $r): void
    {
        $type = (string) $r->input('type', '');
        $id = (string) $r->input('id', '');
        $state = ctype_digit($id) ? (new LibraryRepository())->toggle(Auth::id(), $type, (int) $id) : null;
        $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
        if ($ajax) {
            header('Content-Type: application/json');
            http_response_code($state === null ? 404 : 200);
            echo json_encode(['saved' => $state]);
            return;
        }
        if ($state === null) { redirect(''); }
        $repo = new CatalogRepository($type);
        $row = \App\Core\Database::one('SELECT slug FROM ' . ($type === 'movie' ? 'movies' : 'tv_shows') . ' WHERE id = :id', ['id' => (int) $id]);
        flash('success', $state ? 'Added to your watchlist.' : 'Removed from your watchlist.');
        redirect($repo->route() . '/' . $row['slug']);
    }
}
