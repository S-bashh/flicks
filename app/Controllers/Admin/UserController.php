<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\AdminUserRepository;
use App\Services\UserAdminService;

final class UserController
{
    private AdminUserRepository $repo;
    private UserAdminService $svc;

    public function __construct()
    {
        $this->repo = new AdminUserRepository();
        $this->svc = new UserAdminService();
    }

    public function index(Request $r): void
    {
        $q = trim((string) ($r->query()['q'] ?? ''));
        $status = (string) ($r->query()['status'] ?? '');
        $page = ctype_digit((string) ($r->query()['page'] ?? '')) ? (int) $r->query()['page'] : 1;
        View::render('admin/users/index', [
            'title' => 'Users | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'users',
            'result' => $this->repo->paginate(str_cut($q, 100), $status, $page), 'q' => $q, 'status' => $status,
            'query' => array_filter(['q' => $q, 'status' => $status]), 'route' => 'admin/users',
        ], 'layouts/admin');
    }

    public function show(Request $r, string $id): void
    {
        $u = ctype_digit($id) ? $this->repo->find((int) $id) : null;
        if (!$u) { View::notFound(); return; }
        View::render('admin/users/show', [
            'title' => $u['username'] . ' | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'users',
            'u' => $u, 'roles' => $this->repo->allRoles(), 'userRoleIds' => $this->repo->roleIds((int) $u['id']),
            'self' => (int) $u['id'] === Auth::id(),
        ], 'layouts/admin');
    }

    private function done(?string $error, string $ok, string $id): never
    {
        flash($error ? 'error' : 'success', $error ?? $ok);
        redirect('admin/users/' . $id);
    }

    public function status(Request $r, string $id): void
    {
        if (!ctype_digit($id)) { View::notFound(); return; }
        $s = (string) $r->input('status', '');
        $this->done($this->svc->setStatus((int) Auth::id(), (int) $id, $s), $s === 'suspended' ? 'Account suspended. Any active session ends on its next request.' : 'Account activated.', $id);
    }

    public function forcePassword(Request $r, string $id): void
    {
        if (!ctype_digit($id)) { View::notFound(); return; }
        $this->done($this->svc->requirePasswordChange((int) Auth::id(), (int) $id), 'The user must set a new password at their next sign-in.', $id);
    }

    public function roles(Request $r, string $id): void
    {
        if (!ctype_digit($id)) { View::notFound(); return; }
        $ids = array_map('intval', (array) ($_POST['roles'] ?? []));
        $this->done($this->svc->setRoles((int) Auth::id(), (int) $id, $ids), 'Roles updated.', $id);
    }

    public function destroy(Request $r, string $id): void
    {
        if (!ctype_digit($id)) { View::notFound(); return; }
        $err = $this->svc->delete((int) Auth::id(), (int) $id);
        if ($err) { flash('error', $err); redirect('admin/users/' . $id); }
        flash('success', 'Account deleted.');
        redirect('admin/users');
    }
}
