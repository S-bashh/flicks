<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Request, View};
use App\Repositories\LibraryRepository;
use App\Services\AuthService;

final class AccountController
{
    private function page(string $view, string $title, array $data = []): void
    {
        View::render('pages/account/' . $view, $data + ['title' => $title . ' | FLICKS', 'robots' => 'noindex,nofollow', 'user' => Auth::user(), 'section' => $view]);
    }

    public function index(Request $r): void
    {
        $lib = new LibraryRepository();
        $uid = Auth::id();
        $this->page('index', 'My account', [
            'counts'   => $lib->counts($uid),
            'saved'    => $lib->watchlist($uid, null, 12),
            'recent'   => $lib->recent($uid, 12),
            'searches' => $lib->searches($uid),
        ]);
    }

    public function watchlist(Request $r): void
    {
        $t = $r->query()['type'] ?? '';
        $type = in_array($t, ['movie', 'tv_show'], true) ? $t : null;
        $this->page('watchlist', 'My watchlist', ['type' => $type, 'items' => (new LibraryRepository())->watchlist(Auth::id(), $type)]);
    }

    public function recent(Request $r): void
    {
        $this->page('recent', 'Recently viewed', ['items' => (new LibraryRepository())->recent(Auth::id())]);
    }

    public function clearHistory(Request $r): void
    {
        (new LibraryRepository())->clearSearches(Auth::id());
        flash('success', 'Search history cleared.');
        redirect('account');
    }

    public function settings(Request $r): void
    {
        $this->page('settings', 'Account settings', ['errors' => []]);
    }

    public function saveSettings(Request $r): void
    {
        $user = Auth::user();
        $errors = (new AuthService())->updateProfile($user, (string) $r->input('username', ''), (string) $r->input('email', ''), (string) $r->input('current_password', ''));
        if ($errors) {
            http_response_code(422);
            $this->page('settings', 'Account settings', ['errors' => $errors, 'form' => ['username' => (string) $r->input('username', ''), 'email' => (string) $r->input('email', '')]]);
            return;
        }
        flash('success', 'Your details have been updated.');
        redirect('account/settings');
    }

    public function passwordForm(Request $r): void
    {
        $this->page('password', 'Change password', ['errors' => [], 'forced' => (int) Auth::user()['must_change_password'] === 1]);
    }

    public function changePassword(Request $r): void
    {
        $user = Auth::user();
        $errors = (new AuthService())->changePassword($user, (string) $r->input('current_password', ''), (string) $r->input('password', ''), (string) $r->input('password2', ''));
        if ($errors) {
            http_response_code(422);
            $this->page('password', 'Change password', ['errors' => $errors, 'forced' => (int) $user['must_change_password'] === 1]);
            return;
        }
        \App\Core\Session::regenerate();
        flash('success', 'Password changed.');
        redirect('account');
    }

    public function deleteForm(Request $r): void
    {
        $this->page('delete', 'Delete account', ['errors' => []]);
    }

    public function delete(Request $r): void
    {
        $errors = (new AuthService())->deleteAccount(Auth::user(), (string) $r->input('password', ''), (string) $r->input('confirm', ''));
        if ($errors) {
            http_response_code(422);
            $this->page('delete', 'Delete account', ['errors' => $errors]);
            return;
        }
        Auth::logout();
        session_start();
        flash('info', 'Your account and personal data have been deleted.');
        redirect('');
    }
}
