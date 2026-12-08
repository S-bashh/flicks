<?php
declare(strict_types=1);
namespace App\Services;

final class OAuthService
{
    private const GOOGLE_AUTH = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const GOOGLE_TOKEN = 'https://oauth2.googleapis.com/token';
    private const GOOGLE_KEYS = 'https://www.googleapis.com/oauth2/v3/certs';
    private const APPLE_AUTH = 'https://appleid.apple.com/auth/authorize';
    private const APPLE_TOKEN = 'https://appleid.apple.com/auth/token';
    private const APPLE_KEYS = 'https://appleid.apple.com/auth/keys';

    public function enabled(string $provider): bool
    {
        if (!extension_loaded('curl') || !extension_loaded('openssl')) {
            return false;
        }

        if ($provider === 'google') {
            return $this->config('google.client_id') !== '' && $this->config('google.client_secret') !== '';
        }

        if ($provider !== 'apple'
            || $this->config('apple.service_id') === ''
            || $this->config('apple.team_id') === ''
            || $this->config('apple.key_id') === '') {
            return false;
        }

        $callback = parse_url($this->callbackUrl('apple'));
        $host = strtolower((string) ($callback['host'] ?? ''));
        if (($callback['scheme'] ?? '') !== 'https'
            || $host === ''
            || $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')
            || filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }

        $keyPath = $this->appleKeyPath();
        return $keyPath !== null && is_file($keyPath) && is_readable($keyPath);
    }

    public function authorizationUrl(string $provider, string $state, string $nonce, ?string $verifier = null): string
    {
        if (!$this->enabled($provider)) {
            throw new OAuthException('This sign-in provider is not configured.');
        }

        if ($provider === 'google') {
            if ($verifier === null) {
                throw new OAuthException('The sign-in request could not be prepared.');
            }
            $params = [
                'client_id' => $this->config('google.client_id'),
                'redirect_uri' => $this->callbackUrl('google'),
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'nonce' => $nonce,
                'code_challenge' => $this->base64Url(hash('sha256', $verifier, true)),
                'code_challenge_method' => 'S256',
                'prompt' => 'select_account',
            ];
            return self::GOOGLE_AUTH . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        $params = [
            'client_id' => $this->config('apple.service_id'),
            'redirect_uri' => $this->callbackUrl('apple'),
            'response_type' => 'code',
            'response_mode' => 'form_post',
            'scope' => 'name email',
            'state' => $state,
            'nonce' => $nonce,
        ];
        return self::APPLE_AUTH . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $provider, string $code, array $flow): array
    {
        if (!$this->enabled($provider) || $code === '' || strlen($code) > 4096) {
            throw new OAuthException('The sign-in response could not be verified.');
        }

        $params = [
            'code' => $code,
            'client_id' => $provider === 'google' ? $this->config('google.client_id') : $this->config('apple.service_id'),
            'client_secret' => $provider === 'google' ? $this->config('google.client_secret') : $this->appleClientSecret(),
            'redirect_uri' => $this->callbackUrl($provider),
            'grant_type' => 'authorization_code',
        ];
        if ($provider === 'google') {
            $params['code_verifier'] = (string) ($flow['verifier'] ?? '');
        }

        $endpoint = $provider === 'google' ? self::GOOGLE_TOKEN : self::APPLE_TOKEN;
        $tokens = $this->postForm($endpoint, $params);
        if (!isset($tokens['id_token']) || !is_string($tokens['id_token'])) {
            throw new OAuthException('The identity provider did not return a valid sign-in token.');
        }

        return $this->verifyIdToken($provider, $tokens['id_token'], (string) ($flow['nonce'] ?? ''));
    }

    private function verifyIdToken(string $provider, string $token, string $nonce): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new OAuthException('The identity provider returned a malformed sign-in token.');
        }

        $headerJson = $this->decodeBase64Url($parts[0]);
        $claimsJson = $this->decodeBase64Url($parts[1]);
        if ($headerJson === null || $claimsJson === null) {
            throw new OAuthException('The identity provider returned invalid token data.');
        }
        $header = $this->decodeJson($headerJson);
        $claims = $this->decodeJson($claimsJson);
        if (($header['alg'] ?? null) !== 'RS256' || !is_string($header['kid'] ?? null)) {
            throw new OAuthException('The identity provider returned an unsupported sign-in token.');
        }

        $jwks = $this->getJson($provider === 'google' ? self::GOOGLE_KEYS : self::APPLE_KEYS);
        $key = null;
        foreach (($jwks['keys'] ?? []) as $candidate) {
            if (is_array($candidate) && ($candidate['kid'] ?? null) === $header['kid']
                && ($candidate['kty'] ?? null) === 'RSA'
                && (!isset($candidate['alg']) || $candidate['alg'] === 'RS256')
                && (!isset($candidate['use']) || $candidate['use'] === 'sig')) {
                $key = $candidate;
                break;
            }
        }
        if (!$key || !isset($key['n'], $key['e'])) {
            throw new OAuthException('The identity provider signing key could not be found.');
        }

        $publicKey = openssl_pkey_get_public($this->rsaJwkToPem((string) $key['n'], (string) $key['e']));
        $signature = $this->decodeBase64Url($parts[2]);
        if ($publicKey === false || $signature === null
            || openssl_verify($parts[0] . '.' . $parts[1], $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw new OAuthException('The identity provider token signature is invalid.');
        }

        $clientId = $provider === 'google' ? $this->config('google.client_id') : $this->config('apple.service_id');
        $issuerValid = $provider === 'google'
            ? in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
            : ($claims['iss'] ?? null) === 'https://appleid.apple.com';
        $audience = $claims['aud'] ?? null;
        $audienceValid = is_string($audience)
            ? hash_equals($clientId, $audience)
            : (is_array($audience) && in_array($clientId, $audience, true));

        if (!$issuerValid || !$audienceValid
            || (isset($claims['azp']) && !hash_equals($clientId, (string) $claims['azp']))
            || !isset($claims['exp'], $claims['iat'])
            || !is_numeric($claims['exp']) || (int) $claims['exp'] < time()
            || !is_numeric($claims['iat']) || (int) $claims['iat'] > time() + 60
            || !isset($claims['nonce']) || !is_string($claims['nonce'])
            || !hash_equals($nonce, $claims['nonce'])
            || !isset($claims['sub']) || !is_string($claims['sub'])
            || $claims['sub'] === '' || strlen($claims['sub']) > 191) {
            throw new OAuthException('The identity provider token claims are invalid.');
        }

        $email = isset($claims['email']) && is_string($claims['email']) ? strtolower(trim($claims['email'])) : null;
        $verified = ($claims['email_verified'] ?? false) === true
            || ($claims['email_verified'] ?? null) === 'true';
        if (!$verified || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $email = null;
            $verified = false;
        }

        return ['sub' => $claims['sub'], 'email' => $email, 'email_verified' => $verified];
    }

    private function appleClientSecret(): string
    {
        $now = time();
        $header = $this->base64Url(json_encode(['alg' => 'ES256', 'kid' => $this->config('apple.key_id')], JSON_THROW_ON_ERROR));
        $claims = $this->base64Url(json_encode([
            'iss' => $this->config('apple.team_id'),
            'iat' => $now,
            'exp' => $now + 15777000,
            'aud' => 'https://appleid.apple.com',
            'sub' => $this->config('apple.service_id'),
        ], JSON_THROW_ON_ERROR));

        $keyPath = $this->appleKeyPath();
        $keyContents = $keyPath === null ? false : file_get_contents($keyPath);
        $privateKey = is_string($keyContents) ? openssl_pkey_get_private($keyContents) : false;
        if ($privateKey === false) {
            throw new OAuthException('The Apple sign-in key could not be loaded.');
        }
        $details = openssl_pkey_get_details($privateKey);
        if (($details['type'] ?? null) !== OPENSSL_KEYTYPE_EC || ($details['bits'] ?? null) !== 256) {
            throw new OAuthException('The Apple sign-in key must be an ES256 P-256 key.');
        }

        $input = $header . '.' . $claims;
        if (!openssl_sign($input, $derSignature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new OAuthException('The Apple sign-in client secret could not be generated.');
        }
        return $input . '.' . $this->base64Url($this->derEcdsaToJose($derSignature));
    }

    private function postForm(string $url, array $params): array
    {
        return $this->requestJson($url, http_build_query($params, '', '&', PHP_QUERY_RFC3986), true);
    }

    private function getJson(string $url): array
    {
        return $this->requestJson($url, null, false);
    }

    private function requestJson(string $url, ?string $body, bool $post): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new OAuthException('The identity provider could not be reached.');
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $post ? ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'] : ['Accept: application/json'],
            CURLOPT_POST => $post,
            CURLOPT_POSTFIELDS => $post ? $body : null,
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if (!is_string($response) || $status < 200 || $status >= 300) {
            error_log('OAuth HTTPS request failed with status ' . $status . ($error !== '' ? ': ' . $error : ''));
            throw new OAuthException('The identity provider could not complete sign-in.');
        }
        return $this->decodeJson($response);
    }

    private function decodeJson(string $encoded): array
    {
        try {
            $value = json_decode($encoded, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new OAuthException('The identity provider returned invalid JSON data.', 0, $e);
        }
        if (!is_array($value)) {
            throw new OAuthException('The identity provider returned invalid JSON data.');
        }
        return $value;
    }

    private function rsaJwkToPem(string $modulus, string $exponent): string
    {
        $n = $this->decodeBase64Url($modulus);
        $e = $this->decodeBase64Url($exponent);
        if ($n === null || $e === null || $n === '' || $e === '') {
            throw new OAuthException('The identity provider signing key is malformed.');
        }

        $rsaKey = "\x30" . $this->derLength(strlen($this->derInteger($n) . $this->derInteger($e)))
            . $this->derInteger($n) . $this->derInteger($e);
        $algorithm = hex2bin('300d06092a864886f70d0101010500');
        $bitString = "\x03" . $this->derLength(strlen($rsaKey) + 1) . "\x00" . $rsaKey;
        $subjectPublicKeyInfo = "\x30" . $this->derLength(strlen($algorithm . $bitString)) . $algorithm . $bitString;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private function derInteger(string $bytes): string
    {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '' || (ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00" . $bytes;
        }
        return "\x02" . $this->derLength(strlen($bytes)) . $bytes;
    }

    private function derLength(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }
        $encoded = '';
        while ($length > 0) {
            $encoded = chr($length & 0xff) . $encoded;
            $length >>= 8;
        }
        return chr(0x80 | strlen($encoded)) . $encoded;
    }

    private function derEcdsaToJose(string $der): string
    {
        $offset = 0;
        if (strlen($der) < 8 || ord($der[$offset++]) !== 0x30) {
            throw new OAuthException('The Apple sign-in signature is malformed.');
        }
        $sequenceLength = $this->readDerLength($der, $offset);
        $end = $offset + $sequenceLength;
        if ($end !== strlen($der)) {
            throw new OAuthException('The Apple sign-in signature is malformed.');
        }
        $components = [];
        for ($i = 0; $i < 2; $i++) {
            if ($offset >= $end || ord($der[$offset++]) !== 0x02) {
                throw new OAuthException('The Apple sign-in signature is malformed.');
            }
            $length = $this->readDerLength($der, $offset);
            $component = substr($der, $offset, $length);
            if (strlen($component) !== $length) {
                throw new OAuthException('The Apple sign-in signature is malformed.');
            }
            $offset += $length;
            $component = ltrim($component, "\x00");
            if (strlen($component) > 32) {
                throw new OAuthException('The Apple sign-in signature is malformed.');
            }
            $components[] = str_pad($component, 32, "\x00", STR_PAD_LEFT);
        }
        if ($offset !== $end) {
            throw new OAuthException('The Apple sign-in signature is malformed.');
        }
        return implode('', $components);
    }

    private function readDerLength(string $der, int &$offset): int
    {
        if ($offset >= strlen($der)) {
            throw new OAuthException('The Apple sign-in signature is malformed.');
        }
        $length = ord($der[$offset++]);
        if (($length & 0x80) === 0) {
            return $length;
        }
        $bytes = $length & 0x7f;
        if ($bytes < 1 || $bytes > 2 || $offset + $bytes > strlen($der)) {
            throw new OAuthException('The Apple sign-in signature is malformed.');
        }
        $length = 0;
        for ($i = 0; $i < $bytes; $i++) {
            $length = ($length << 8) | ord($der[$offset++]);
        }
        return $length;
    }

    private function decodeBase64Url(string $encoded): ?string
    {
        if ($encoded === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $encoded)) {
            return null;
        }
        $decoded = base64_decode(strtr($encoded, '-_', '+/') . str_repeat('=', (4 - strlen($encoded) % 4) % 4), true);
        return $decoded === false ? null : $decoded;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function callbackUrl(string $provider): string
    {
        return base_url('oauth/' . $provider . '/callback');
    }

    private function appleKeyPath(): ?string
    {
        $path = $this->config('apple.private_key_path');
        if ($path === '') {
            return null;
        }
        if (!preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path)) {
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $path;
        }
        $resolved = realpath($path);
        $public = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public');
        if ($resolved === false || ($public !== false && str_starts_with(strtolower($resolved), strtolower($public . DIRECTORY_SEPARATOR)))) {
            return null;
        }
        return $resolved;
    }

    private function config(string $key): string
    {
        $value = config('app.oauth.' . $key, '');
        return is_string($value) ? trim($value) : '';
    }
}
