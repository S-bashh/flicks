<?php
declare(strict_types=1);
namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;
    private static ?array $roles = null;
    private static ?array $perms = null;

    public static function hash(string $password): string
    {
        return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
    }

    private static function ua(): string
    {
        return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    public static function login(int $userId): void
    {
        Session::regenerate();               // prevents session fixation
        $_SESSION['uid'] = $userId;
        $_SESSION['ua'] = self::ua();
        self::$loaded = false;
        self::$user = null;
        self::$roles = self::$perms = null;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$loaded = true;
        self::$roles = self::$perms = null;
    }

    /** Loads the user from the DB on every request so suspension / deletion takes effect immediately. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = $_SESSION['uid'] ?? null;
        if (!$id) {
            return null;
        }
        if (!hash_equals($_SESSION['ua'] ?? '', self::ua())) {   // light session-hijack check
            self::logout();
            return null;
        }
        $u = Database::one('SELECT id, username, email, status, must_change_password, email_verified_at, created_at FROM users WHERE id = :id', ['id' => $id]);
        if (!$u || $u['status'] !== 'active') {
            self::logout();
            return null;
        }
        return self::$user = $u;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    /** Users flagged must_change_password can only reach the change form and logout. */
    public static function enforcePasswordChange(Request $req): void
    {
        $u = self::user();
        if ($u && (int) $u['must_change_password'] === 1 && !in_array($req->path(), ['/account/password', '/logout'], true)) {
            Session::flash('warning', 'For your security, please set a new password before continuing.');
            redirect('account/password');
        }
    }

    /** @return string[] role names of the signed-in user */
    public static function roles(): array
    {
        if (self::$roles === null) {
            $id = self::id();
            self::$roles = $id ? array_column(Database::all('SELECT r.name FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :u', ['u' => $id]), 'name') : [];
        }
        return self::$roles;
    }

    public static function hasRole(string $name): bool
    {
        return in_array($name, self::roles(), true);
    }

    public static function isStaff(): bool
    {
        return self::roles() !== [];
    }

    /** Super Administrators implicitly hold every permission; everyone else only what their roles grant. */
    public static function can(string $permission): bool
    {
        if (!self::isStaff()) {
            return false;
        }
        if (in_array('super_admin', self::roles(), true)) {
            return true;
        }
        if (self::$perms === null) {
            self::$perms = array_column(Database::all(
                'SELECT DISTINCT p.name FROM user_roles ur JOIN role_permissions rp ON rp.role_id = ur.role_id JOIN permissions p ON p.id = rp.permission_id WHERE ur.user_id = :u',
                ['u' => self::id()]
            ), 'name');
        }
        return in_array($permission, self::$perms, true);
    }
}
