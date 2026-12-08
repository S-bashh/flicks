<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Repositories\{SettingsRepository, UserRepository};

final class AuthService
{
    private const COMMON = ['password', 'password1', 'password123', '1234567890', '12345678910', 'qwertyuiop', 'letmein123', 'changeme!2026', 'iloveyou123', 'admin12345'];
    private const WINDOW_MINUTES = 15;

    private UserRepository $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    public static function passwordErrors(string $pw, string $username = '', string $email = ''): array
    {
        $e = [];
        if (strlen($pw) < 10) { $e[] = 'Use at least 10 characters.'; }
        if (strlen($pw) > 128) { $e[] = 'Use at most 128 characters.'; }
        if (!preg_match('/\p{L}/u', $pw) || !preg_match('/[^\p{L}]/u', $pw)) { $e[] = 'Include at least one letter and one number or symbol.'; }
        if (in_array(strtolower($pw), self::COMMON, true)) { $e[] = 'That password is too common.'; }
        if (strlen($username) >= 3 && stripos($pw, $username) !== false) { $e[] = 'Your password must not contain your username.'; }
        if ($email !== '' && strcasecmp($pw, $email) === 0) { $e[] = 'Your password must not be your email address.'; }
        return $e;
    }

    public static function usernameError(string $u): ?string
    {
        return preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $u) ? null : 'Username must be 3–30 characters: letters, numbers, dots, dashes or underscores.';
    }

    public static function normaliseEmail(string $e): string
    {
        return strtolower(trim($e));
    }

    // ------------------------------------------------------------ register
    /** @return array{0:array,1:?int,2:bool} errors, new user id, autoLoggedIn */
    public function register(string $username, string $email, string $pw, string $pw2): array
    {
        $username = trim($username);
        $email = self::normaliseEmail($email);
        $errors = [];
        if ($m = self::usernameError($username)) { $errors[] = $m; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) { $errors[] = 'Enter a valid email address.'; }
        $errors = array_merge($errors, self::passwordErrors($pw, $username, $email));
        if ($pw !== $pw2) { $errors[] = 'The passwords do not match.'; }
        if (!$errors && ($this->users->exists('username', $username) || $this->users->exists('email', $email))) {
            $errors[] = 'That username or email is already registered.';
        }
        if ($errors) {
            return [$errors, null, false];
        }
        $mail = Mailer::enabled();
        $id = $this->users->create($username, $email, Auth::hash($pw), $mail ? 'pending' : 'active', $mail ? null : gmdate('Y-m-d H:i:s'));
        ActivityLog::log($id, 'auth.register', 'user', $id);
        if ($mail) {
            $this->sendVerification($id, $email);
            return [[], $id, false];
        }
        return [[], $id, true];
    }

    public function sendVerification(int $userId, string $email): void
    {
        $token = bin2hex(random_bytes(32));
        $this->users->burnTokens('email_verifications', $userId);
        $this->users->createToken('email_verifications', $userId, hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + 86400));
        (new Mailer())->send($email, 'Confirm your FLICKS email', "Welcome to FLICKS.\n\nConfirm your email address (valid for 24 hours):\n" . base_url('verify-email/' . $token) . "\n\nIf you did not create this account, ignore this message.");
    }

    public function verifyEmail(string $token): bool
    {
        $row = $this->users->findToken('email_verifications', hash('sha256', $token));
        if (!$row) { return false; }
        $this->users->activate((int) $row['user_id']);
        $this->users->burnTokens('email_verifications', (int) $row['user_id']);
        ActivityLog::log((int) $row['user_id'], 'auth.email_verified', 'user', (int) $row['user_id']);
        return true;
    }

    public function resendVerification(string $email): void
    {
        if (!Mailer::enabled() && !config('app.debug')) { return; }
        $u = $this->users->byEmail(self::normaliseEmail($email));
        if ($u && $u['email_verified_at'] === null && !$this->limited('verify:' . $u['email'], 3, 60)) {
            $this->record('verify:' . $u['email'], false);
            $this->sendVerification((int) $u['id'], $u['email']);
        }
    }

    // --------------------------------------------------------------- login
    /** @return array{0:?string,1:?array} error message, user row */
    public function attemptLogin(string $identifier, string $password): array
    {
        $ident = mb_lower(trim($identifier));
        if ($this->throttled($ident)) {
            ActivityLog::log(null, 'auth.login_throttled', null, null, ['identifier' => $ident]);
            return ['Too many failed attempts. Please wait ' . self::WINDOW_MINUTES . ' minutes and try again.', null];
        }
        $u = $ident !== '' ? $this->users->byIdentifier($ident) : null;
        // always run a verification so response time does not reveal whether the account exists
        $hash = $u['password_hash'] ?? '$2y$12$usesomesillystringforsaltOQ5aUJ7mXxGqoWc3wGHGgBtGJ6u0Ci';
        $ok = password_verify($password, $hash) && $u;
        $this->record($ident, (bool) $ok);
        if (!$ok) {
            ActivityLog::log($u ? (int) $u['id'] : null, 'auth.login_failed', null, null, ['identifier' => $ident]);
            return ['Incorrect username/email or password.', null];
        }
        if ($u['status'] === 'suspended') { return ['This account has been suspended. Contact support if you think this is a mistake.', null]; }
        if ($u['status'] === 'pending') { return ['Please confirm your email address first. Check your inbox, or request a new link below.', null]; }
        if (password_needs_rehash($u['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
            $this->users->rehash((int) $u['id'], Auth::hash($password));
        }
        Database::pdo()->prepare('DELETE FROM login_attempts WHERE identifier = :i AND succeeded = 0')->execute(['i' => $ident]);
        $this->users->touchLogin((int) $u['id']);
        ActivityLog::log((int) $u['id'], 'auth.login', 'user', (int) $u['id']);
        return [null, $u];
    }

    public function loginWithOAuth(string $provider, array $identity): array
    {
        if (!in_array($provider, ['google', 'apple'], true)
            || !isset($identity['sub']) || !is_string($identity['sub']) || $identity['sub'] === ''
            || strlen($identity['sub']) > 191) {
            throw new OAuthException('The identity provider returned invalid account information.');
        }

        $email = isset($identity['email']) && is_string($identity['email'])
            ? self::normaliseEmail($identity['email'])
            : null;
        $emailVerified = ($identity['email_verified'] ?? false) === true;
        if ($email !== null && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) {
            $email = null;
            $emailVerified = false;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $user = $this->users->byOAuthIdentity($provider, $identity['sub']);
            if (!$user) {
                if (!$email || !$emailVerified) {
                    throw new OAuthException('The provider did not return a verified email address.');
                }

                $user = $this->users->byEmail($email);
                if ($user && $user['status'] === 'suspended') {
                    throw new OAuthException('This FLICKS account has been suspended.');
                }

                if ($user) {
                    $this->users->activate((int) $user['id']);
                    $user = $this->users->byId((int) $user['id']);
                } else {
                    if (!self::registrationOpen()) {
                        throw new OAuthException('New account registration is currently closed.');
                    }

                    $username = $this->oauthUsername($email);
                    $userId = $this->users->create(
                        $username,
                        $email,
                        Auth::hash(bin2hex(random_bytes(32))),
                        'active',
                        gmdate('Y-m-d H:i:s')
                    );
                    $user = $this->users->byId($userId);
                    if (!$user) {
                        throw new OAuthException('The new FLICKS account could not be loaded.');
                    }
                    ActivityLog::log($userId, 'auth.oauth_register', 'user', $userId, ['provider' => $provider]);
                }

                if (!$user) {
                    throw new OAuthException('The FLICKS account could not be loaded.');
                }
                $this->users->createOAuthIdentity($provider, $identity['sub'], (int) $user['id'], $email);
            } elseif ($email && $emailVerified) {
                if ($user['status'] === 'pending') {
                    $this->users->activate((int) $user['id']);
                    $user = $this->users->byId((int) $user['id']);
                }
                $this->users->updateOAuthIdentityEmail($provider, $identity['sub'], $email);
            }

            if (!$user || $user['status'] !== 'active') {
                throw new OAuthException('This FLICKS account is not available for sign-in.');
            }

            $this->users->touchLogin((int) $user['id']);
            ActivityLog::log((int) $user['id'], 'auth.oauth_login', 'user', (int) $user['id'], ['provider' => $provider]);
            $pdo->commit();
            return $user;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private function oauthUsername(string $email): string
    {
        $local = explode('@', $email, 2)[0];
        $base = trim((string) preg_replace('/[^A-Za-z0-9_.-]/', '', $local), '._-');
        if (strlen($base) < 3) {
            $base = 'flicksuser';
        }
        $base = substr($base, 0, 20);
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $username = $base . '_' . bin2hex(random_bytes(3));
            if (!$this->users->exists('username', $username)) {
                return $username;
            }
        }
        throw new OAuthException('A new username could not be generated. Please try again.');
    }

    private function record(string $ident, bool $ok): void
    {
        Database::pdo()->prepare('INSERT INTO login_attempts (identifier, ip_address, succeeded) VALUES (:i,:ip,:s)')
            ->execute(['i' => substr($ident, 0, 190), 'ip' => ip_bin(), 's' => $ok ? 1 : 0]);
    }

    private function throttled(string $ident): bool
    {
        $w = self::WINDOW_MINUTES;
        $a = Database::one("SELECT COUNT(*) AS n FROM login_attempts WHERE identifier = :i AND succeeded = 0 AND attempted_at > (NOW() - INTERVAL $w MINUTE)", ['i' => substr($ident, 0, 190)]);
        $b = Database::one("SELECT COUNT(*) AS n FROM login_attempts WHERE ip_address = :ip AND succeeded = 0 AND attempted_at > (NOW() - INTERVAL $w MINUTE)", ['ip' => ip_bin()]);
        return (int) $a['n'] >= 5 || (int) $b['n'] >= 20;
    }

    private function limited(string $ident, int $max, int $minutes): bool
    {
        $r = Database::one("SELECT COUNT(*) AS n FROM login_attempts WHERE identifier = :i AND attempted_at > (NOW() - INTERVAL " . (int) $minutes . " MINUTE)", ['i' => substr($ident, 0, 190)]);
        return (int) $r['n'] >= $max;
    }

    // ------------------------------------------------------ password reset
    public function requestReset(string $email): void
    {
        if (!Mailer::enabled() && !config('app.debug')) { return; }
        $email = self::normaliseEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $this->limited('reset:' . $email, 3, 60)) {
            return;                                    // same generic response either way
        }
        $this->record('reset:' . $email, false);
        $u = $this->users->byEmail($email);
        if (!$u || $u['status'] === 'suspended') { return; }
        $token = bin2hex(random_bytes(32));
        $this->users->createToken('password_resets', (int) $u['id'], hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + 3600));
        (new Mailer())->send($u['email'], 'Reset your FLICKS password', "Use this link within 1 hour to choose a new password:\n" . base_url('reset-password/' . $token) . "\n\nIf you did not ask for this, ignore this message; your password has not changed.");
        ActivityLog::log((int) $u['id'], 'auth.reset_requested', 'user', (int) $u['id']);
    }

    public function validResetToken(string $token): ?array
    {
        return $this->users->findToken('password_resets', hash('sha256', $token));
    }

    /** @return string[] errors */
    public function resetPassword(string $token, string $pw, string $pw2): array
    {
        $row = $this->validResetToken($token);
        if (!$row) { return ['This reset link is invalid or has expired. Please request a new one.']; }
        $u = $this->users->byId((int) $row['user_id']);
        $errors = self::passwordErrors($pw, $u['username'], $u['email']);
        if ($pw !== $pw2) { $errors[] = 'The passwords do not match.'; }
        if ($errors) { return $errors; }
        $this->users->setPassword((int) $u['id'], Auth::hash($pw));
        $this->users->burnTokens('password_resets', (int) $u['id']);
        Database::pdo()->prepare('DELETE FROM login_attempts WHERE identifier IN (:a, :b)')->execute(['a' => mb_lower($u['email']), 'b' => mb_lower($u['username'])]);
        ActivityLog::log((int) $u['id'], 'auth.password_reset', 'user', (int) $u['id']);
        return [];
    }

    // ------------------------------------------------------ account actions
    /** @return string[] errors */
    public function changePassword(array $user, string $current, string $new, string $new2): array
    {
        $row = $this->users->byId((int) $user['id']);
        if (!password_verify($current, $row['password_hash'])) { return ['Your current password is incorrect.']; }
        $errors = self::passwordErrors($new, $row['username'], $row['email']);
        if ($new !== $new2) { $errors[] = 'The new passwords do not match.'; }
        if (hash_equals($current, $new)) { $errors[] = 'Choose a password different from your current one.'; }
        if ($errors) { return $errors; }
        $this->users->setPassword((int) $user['id'], Auth::hash($new));
        ActivityLog::log((int) $user['id'], 'auth.password_changed', 'user', (int) $user['id']);
        return [];
    }

    /** @return string[] errors */
    public function updateProfile(array $user, string $username, string $email, string $currentPassword): array
    {
        $username = trim($username);
        $email = self::normaliseEmail($email);
        $errors = [];
        if ($m = self::usernameError($username)) { $errors[] = $m; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) { $errors[] = 'Enter a valid email address.'; }
        if ($errors) { return $errors; }
        $row = $this->users->byId((int) $user['id']);
        $emailChanged = $email !== $row['email'];
        if ($emailChanged && !password_verify($currentPassword, $row['password_hash'])) { return ['Enter your current password to change your email address.']; }
        if ($this->users->exists('username', $username, (int) $user['id']) || $this->users->exists('email', $email, (int) $user['id'])) {
            return ['That username or email is already registered.'];
        }
        $verified = $row['email_verified_at'];
        if ($emailChanged) { $verified = Mailer::enabled() ? null : gmdate('Y-m-d H:i:s'); }
        $this->users->updateProfile((int) $user['id'], $username, $email, $verified);
        if ($emailChanged && Mailer::enabled()) { $this->sendVerification((int) $user['id'], $email); }
        ActivityLog::log((int) $user['id'], 'account.profile_updated', 'user', (int) $user['id'], ['email_changed' => $emailChanged]);
        return [];
    }

    /** @return string[] errors */
    public function deleteAccount(array $user, string $password, string $confirm): array
    {
        $row = $this->users->byId((int) $user['id']);
        if (!password_verify($password, $row['password_hash'])) { return ['Your password is incorrect.']; }
        if ($confirm !== 'DELETE') { return ['Type DELETE to confirm.']; }
        if ($this->users->isLastSuperAdmin((int) $user['id'])) { return ['The last Super Administrator account cannot be deleted. Assign another Super Administrator first.']; }
        ActivityLog::log((int) $user['id'], 'account.deleted', 'user', (int) $user['id'], ['username' => $row['username']]);
        $this->users->delete((int) $user['id']);
        return [];
    }

    public static function registrationOpen(): bool
    {
        return SettingsRepository::get('allow_registration', '1') === '1';
    }
}

function mb_lower(string $s): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
}
