<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Request, View};
use App\Services\{ActivityLog, AuthService, Mailer, OAuthException, OAuthService};

final class AuthController
{
    private AuthService $auth;
    private OAuthService $oauth;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->oauth = new OAuthService();
    }

    private function guestOnly(): void
    {
        if (Auth::check()) { redirect('account'); }
    }

    private function page(string $view, string $title, array $data = []): void
    {
        View::render('pages/auth/' . $view, $data + ['title' => $title . ' | FLICKS', 'robots' => 'noindex,follow']);
    }

    // ---- register
    public function registerForm(Request $r): void
    {
        $this->guestOnly();
        $this->page('register', 'Create account', ['errors' => [], 'old' => [], 'open' => AuthService::registrationOpen()]);
    }

    public function register(Request $r): void
    {
        $this->guestOnly();
        if (!AuthService::registrationOpen()) { redirect('register'); }
        $old = ['username' => (string) $r->input('username', ''), 'email' => (string) $r->input('email', '')];
        [$errors, $id, $loggedIn] = $this->auth->register($old['username'], $old['email'], (string) $r->input('password', ''), (string) $r->input('password2', ''));
        if ($errors) {
            http_response_code(422);
            $this->page('register', 'Create account', ['errors' => $errors, 'old' => $old, 'open' => true]);
            return;
        }
        if ($loggedIn) {
            Auth::login($id);
            flash('success', 'Welcome to FLICKS! Your account is ready.');
            redirect('account');
        }
        flash('success', 'Account created. We sent a confirmation link to your email. Open it, then sign in.');
        redirect('login');
    }

    // ---- login / logout
    public function loginForm(Request $r): void
    {
        $this->guestOnly();
        $returnTo = safe_return_to(is_string($r->input('return_to')) ? $r->input('return_to') : null)
            ?? safe_return_to(isset($_SESSION['intended']) && is_string($_SESSION['intended']) ? $_SESSION['intended'] : null)
            ?? '/account';
        $this->page('login', 'Sign in', [
            'errors' => [],
            'old' => '',
            'showResend' => false,
            'returnTo' => $returnTo,
            'googleEnabled' => $this->oauth->enabled('google'),
            'appleEnabled' => $this->oauth->enabled('apple'),
        ]);
    }

    public function login(Request $r): void
    {
        $this->guestOnly();
        $returnTo = safe_return_to(is_string($r->input('return_to')) ? $r->input('return_to') : null)
            ?? safe_return_to(isset($_SESSION['intended']) && is_string($_SESSION['intended']) ? $_SESSION['intended'] : null)
            ?? '/account';
        $ident = (string) $r->input('identifier', '');
        [$err, $user] = $this->auth->attemptLogin($ident, (string) $r->input('password', ''));
        if ($err) {
            http_response_code(str_contains($err, 'Too many') ? 429 : 401);
            $this->page('login', 'Sign in', [
                'errors' => [$err],
                'old' => $ident,
                'showResend' => str_contains($err, 'confirm your email'),
                'returnTo' => $returnTo,
                'googleEnabled' => $this->oauth->enabled('google'),
                'appleEnabled' => $this->oauth->enabled('apple'),
            ]);
            return;
        }
        Auth::login((int) $user['id']);
        unset($_SESSION['intended']);
        if ((int) $user['must_change_password'] === 1) {
            flash('warning', 'Please set a new password before continuing.');
            redirect('account/password');
        }
        redirect($returnTo);
    }

    public function oauthStart(Request $r, string $provider): void
    {
        $this->guestOnly();
        if (!in_array($provider, ['google', 'apple'], true) || !$this->oauth->enabled($provider)) {
            http_response_code(404);
            return;
        }

        $returnTo = safe_return_to(is_string($r->input('return_to')) ? $r->input('return_to') : null)
            ?? safe_return_to(isset($_SESSION['intended']) && is_string($_SESSION['intended']) ? $_SESSION['intended'] : null)
            ?? '/account';
        $flow = [
            'state' => bin2hex(random_bytes(32)),
            'nonce' => bin2hex(random_bytes(32)),
            'return_to' => $returnTo,
        ];
        if ($provider === 'google') {
            $flow['verifier'] = bin2hex(random_bytes(32));
        }
        $_SESSION['_oauth_pending'][$provider] = $flow;
        redirect($this->oauth->authorizationUrl($provider, $flow['state'], $flow['nonce'], $flow['verifier'] ?? null));
    }

    public function googleCallback(Request $r): void
    {
        $this->oauthCallback($r, 'google');
    }

    public function appleCallback(Request $r): void
    {
        $this->oauthCallback($r, 'apple');
    }

    private function oauthCallback(Request $r, string $provider): void
    {
        $flow = $_SESSION['_oauth_pending'][$provider] ?? null;
        unset($_SESSION['_oauth_pending'][$provider]);
        $state = $r->input('state');
        if (!is_array($flow) || !is_string($flow['state'] ?? null) || !is_string($state)
            || !hash_equals($flow['state'], $state)) {
            flash('error', 'We could not verify this sign-in request. Please try again.');
            redirect('login');
        }

        $returnTo = safe_return_to(is_string($flow['return_to'] ?? null) ? $flow['return_to'] : null) ?? '/';
        $providerError = $r->input('error');
        if (is_string($providerError) && $providerError !== '') {
            flash('info', $providerError === 'access_denied'
                ? 'Sign-in was cancelled.'
                : 'The identity provider could not complete sign-in.');
            redirect($returnTo);
        }

        $code = $r->input('code');
        if (!is_string($code) || $code === '') {
            flash('error', 'The identity provider did not return an authorization code. Please try again.');
            redirect($returnTo);
        }

        try {
            $identity = $this->oauth->exchangeCode($provider, $code, $flow);
            $user = $this->auth->loginWithOAuth($provider, $identity);
        } catch (OAuthException $e) {
            error_log('OAuth ' . $provider . ' sign-in failed: ' . $e->getMessage());
            flash('error', 'Could not sign in with ' . ucfirst($provider) . '. Please try again or use your password.');
            redirect($returnTo);
        }

        Auth::login((int) $user['id']);
        unset($_SESSION['intended']);
        if ((int) $user['must_change_password'] === 1) {
            flash('warning', 'Please set a new password before continuing.');
            redirect('account/password');
        }
        redirect($returnTo);
    }

    public function logout(Request $r): void
    {
        $id = Auth::id();
        if ($id) { ActivityLog::log($id, 'auth.logout', 'user', $id); }
        Auth::logout();
        session_start();
        flash('info', 'You have been signed out.');
        redirect('');
    }

    // ---- email verification
    public function verify(Request $r, string $token): void
    {
        if ($this->auth->verifyEmail($token)) {
            flash('success', 'Email confirmed. You can now sign in.');
        } else {
            flash('error', 'That confirmation link is invalid or has expired.');
        }
        redirect('login');
    }

    public function resend(Request $r): void
    {
        if (!Mailer::enabled() && !config('app.debug')) {
            flash('warning', 'Email sending is unavailable. Please contact the site administrator for help.');
            redirect('login');
        }
        $this->auth->resendVerification((string) $r->input('email', ''));
        flash('info', 'If that address belongs to an unconfirmed account, a new link is on its way.');
        redirect('login');
    }

    // ---- password reset
    public function forgotForm(Request $r): void
    {
        $this->guestOnly();
        $this->page('forgot', 'Forgot password', ['mail' => Mailer::enabled()]);
    }

    public function forgot(Request $r): void
    {
        $this->guestOnly();
        if (!Mailer::enabled() && !config('app.debug')) {
            flash('warning', 'Password reset is unavailable because this site cannot send email. Please contact the site administrator.');
            redirect('login');
        }
        $this->auth->requestReset((string) $r->input('email', ''));
        flash('info', 'If an account exists for that address, a reset link has been sent. It is valid for 1 hour.');
        redirect('login');
    }

    public function resetForm(Request $r, string $token): void
    {
        if (!$this->auth->validResetToken($token)) {
            http_response_code(410);
            $this->page('reset', 'Reset password', ['token' => null, 'errors' => []]);
            return;
        }
        $this->page('reset', 'Reset password', ['token' => $token, 'errors' => []]);
    }

    public function reset(Request $r, string $token): void
    {
        $errors = $this->auth->resetPassword($token, (string) $r->input('password', ''), (string) $r->input('password2', ''));
        if ($errors) {
            http_response_code(422);
            $this->page('reset', 'Reset password', ['token' => $this->auth->validResetToken($token) ? $token : null, 'errors' => $errors]);
            return;
        }
        flash('success', 'Password updated. Please sign in with your new password.');
        redirect('login');
    }
}
