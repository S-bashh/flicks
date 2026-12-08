<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Auth;
use App\Repositories\{AdminUserRepository, UserRepository};

/** All user-management rules in one place so privilege escalation is blocked regardless of which route calls it. */
final class UserAdminService
{
    private AdminUserRepository $repo;

    public function __construct()
    {
        $this->repo = new AdminUserRepository();
    }

    /** Returns an error message, or null when the actor may act on the target. */
    private function guard(int $actorId, int $targetId, bool $allowSelf = false): ?string
    {
        if ($actorId === $targetId && !$allowSelf) {
            return 'You cannot do this to your own account. Use your account settings instead.';
        }
        $roles = $this->repo->roleNames($targetId);
        if (array_intersect(['super_admin', 'admin'], $roles) && !Auth::hasRole('super_admin')) {
            return 'Only a Super Administrator can change an administrator account.';
        }
        return null;
    }

    /** True only when the target is an ACTIVE Super Administrator and no other active one exists. */
    private function isLastSuperAdmin(int $targetId): bool
    {
        $u = $this->repo->find($targetId);
        return $u && $u['status'] === 'active' && in_array('super_admin', $this->repo->roleNames($targetId), true) && $this->repo->superAdminCount() <= 1;
    }

    public function setStatus(int $actorId, int $targetId, string $status): ?string
    {
        if (!in_array($status, ['active', 'suspended'], true)) { return 'Unknown status.'; }
        $u = $this->repo->find($targetId);
        if (!$u) { return 'User not found.'; }
        if ($e = $this->guard($actorId, $targetId)) { return $e; }
        if ($status === 'suspended' && $this->isLastSuperAdmin($targetId)) { return 'The last active Super Administrator cannot be suspended.'; }
        $this->repo->setStatus($targetId, $status);
        ActivityLog::log($actorId, $status === 'suspended' ? 'user.suspended' : 'user.activated', 'user', $targetId, ['username' => $u['username']]);
        return null;
    }

    public function delete(int $actorId, int $targetId): ?string
    {
        $u = $this->repo->find($targetId);
        if (!$u) { return 'User not found.'; }
        if ($e = $this->guard($actorId, $targetId)) { return $e; }
        if ($this->isLastSuperAdmin($targetId)) { return 'The last Super Administrator cannot be deleted.'; }
        ActivityLog::log($actorId, 'user.deleted', 'user', $targetId, ['username' => $u['username']]);
        (new UserRepository())->delete($targetId);
        return null;
    }

    public function requirePasswordChange(int $actorId, int $targetId): ?string
    {
        $u = $this->repo->find($targetId);
        if (!$u) { return 'User not found.'; }
        if ($e = $this->guard($actorId, $targetId)) { return $e; }
        $this->repo->requirePasswordChange($targetId);
        ActivityLog::log($actorId, 'user.password_change_required', 'user', $targetId, ['username' => $u['username']]);
        return null;
    }

    /** @param int[] $roleIds */
    public function setRoles(int $actorId, int $targetId, array $roleIds): ?string
    {
        if (!Auth::can('roles.assign')) { return 'You are not allowed to assign roles.'; }
        $u = $this->repo->find($targetId);
        if (!$u) { return 'User not found.'; }
        if ($actorId === $targetId) { return 'You cannot change your own roles.'; }
        if ($e = $this->guard($actorId, $targetId)) { return $e; }

        $all = array_column($this->repo->allRoles(), 'name', 'id');
        $new = array_values(array_unique(array_filter(array_map('intval', $roleIds), static fn ($id) => isset($all[$id]))));
        $before = $this->repo->roleNames($targetId);
        $after = array_map(static fn ($id) => $all[$id], $new);
        $touchesSuper = in_array('super_admin', $before, true) !== in_array('super_admin', $after, true);
        $touchesAdmin = in_array('admin', $before, true) !== in_array('admin', $after, true);
        if (($touchesSuper || $touchesAdmin) && !Auth::hasRole('super_admin')) { return 'Only a Super Administrator can grant or remove administrator roles.'; }
        if (in_array('super_admin', $before, true) && !in_array('super_admin', $after, true) && $this->isLastSuperAdmin($targetId)) {
            return 'There must always be at least one active Super Administrator.';
        }
        $this->repo->setRoles($targetId, $new);
        ActivityLog::log($actorId, 'user.roles_changed', 'user', $targetId, ['username' => $u['username'], 'from' => $before, 'to' => $after]);
        return null;
    }
}
