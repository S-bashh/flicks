<?php
// Minimal dependency-free test runner: php tests/run.php
declare(strict_types=1);
ob_start();
$root = dirname(__DIR__);
require $root . '/app/Core/Autoloader.php';
require $root . '/app/Core/helpers.php';
App\Core\Autoloader::register($root);

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? 'PASS' : 'FAIL') . "  $name\n"; if (!$ok) { $fail++; } }

check('e() escapes script tags', e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');
check('e() handles null', e(null) === '');
session_start();
$t = App\Core\Csrf::token();
check('CSRF accepts valid token', App\Core\Csrf::valid($t));
check('CSRF rejects wrong token', !App\Core\Csrf::valid('nope'));
check('CSRF rejects null', !App\Core\Csrf::valid(null));
check('Return path: internal route and query preserved', safe_return_to('/movies/example?q=hello%20world&genre[]=drama') === '/movies/example?q=hello%20world&genre[]=drama');
check('Return path: root accepted', safe_return_to('/') === '/');
foreach (['https://evil.example/', '//evil.example/', 'javascript:alert(1)', '/login', '/oauth/google/callback', '/movies/%GG', "/movies/x\r\nLocation: https://evil.example"] as $badReturn) {
    check('Return path rejected: ' . addcslashes($badReturn, "\r\n"), safe_return_to($badReturn) === null);
}
$_ENV['K'] = 'v';
check('env() reads value', env('K') === 'v');
check('env() default', env('MISSING_KEY', 'd') === 'd');

$localDeployment = ['env' => 'local', 'url' => 'http://localhost/cinemora/public'];
check('Deployment config: local XAMPP settings allowed', App\Core\ProductionConfig::errors($localDeployment, ['SERVER_NAME' => 'localhost'], []) === []);
check('Deployment config: local mode rejected on public host', App\Core\ProductionConfig::errors($localDeployment, ['SERVER_NAME' => 'flicks.example'], []) !== []);
$productionDeployment = [
    'env' => 'production',
    'url' => 'https://flicks.example',
    'debug' => false,
    'key' => str_repeat('a', 64),
    'session_secure' => true,
    'db' => ['host' => 'mysql.example', 'name' => 'flicks', 'user' => 'flicks_app', 'pass' => 'long-password'],
];
$requiredExtensions = ['PDO_MYSQL', 'GD', 'FILEINFO'];
check('Deployment config: valid production settings accepted without SMTP', App\Core\ProductionConfig::errors($productionDeployment, [], $requiredExtensions) === []);
$unsafeProduction = $productionDeployment;
$unsafeProduction['debug'] = true;
$unsafeProduction['session_secure'] = false;
$unsafeProduction['db']['user'] = 'root';
check('Deployment config: unsafe public settings rejected', count(App\Core\ProductionConfig::errors($unsafeProduction, [], ['gd', 'fileinfo'])) >= 4);

use App\Services\{SearchQuery, UrlValidator};
use App\Repositories\CatalogRepository;

foreach (['https://example.com/f.mkv', 'http://example.org/a?b=1'] as $u) {
    check("URL allowed: $u", UrlValidator::safeExternal($u) === $u);
}
foreach (['javascript:alert(1)', 'data:text/html,x', 'ftp://example.com/f', '//evil.com', 'https://user:pw@example.com/', 'https://exa mple.com', 'file:///etc/passwd', '', 'https:///nohost', "https://example.com/\r\nX: y"] as $u) {
    check('URL rejected: ' . addcslashes($u, "\r\n"), UrlValidator::safeExternal($u) === null);
}
check('URL host lowercased', UrlValidator::host('https://Example.COM/x') === 'example.com');

[$sql, $params] = SearchQuery::clause("the last' OR 1=1 --");
check('Search: no raw input in SQL', !str_contains($sql, '1=1') && !str_contains($sql, "'"));
check('Search: words use FULLTEXT only (no LIKE scan)', str_contains($sql, 'MATCH(') && !str_contains($sql, 'LIKE'));
check('Search: stopword dropped, terms prefixed', ($params['ft'] ?? '') === '+last* +OR*' || ($params['ft'] ?? '') === '+last*');
[$sql2, $p2] = SearchQuery::clause('ab');
check('Search: short query uses an indexed prefix LIKE only', !isset($p2['ft']) && str_contains($sql2, 'LIKE') && !str_contains($sql2, 'MATCH'));
[$sql4, $p4] = SearchQuery::clause('the who');
check('Search: stop-word-only input falls back to prefix LIKE', !isset($p4['ft']) && str_contains($sql4, 'LIKE'));
[, $p3] = SearchQuery::clause('a%_x');
check('Search: LIKE wildcards escaped', ($p3['lk1'] ?? '') === 'a\\%\\_x%');
check('Search: query length capped', strlen(SearchQuery::clean(str_repeat('a', 500))) === 100);

$f = CatalogRepository::filtersFrom(['sort' => 'DROP TABLE', 'year' => '1x', 'genre' => 'Bad Slug!', 'min_rating' => '99', 'q' => '  hi  ']);
check('Filters: bad sort falls back', $f['sort'] === 'popularity');
check('Filters: bad year/genre/rating dropped', !isset($f['year']) && !isset($f['genre']) && !isset($f['min_rating']));
check('Filters: q trimmed', $f['q'] === 'hi');
$f = CatalogRepository::filtersFrom(['sort' => 'rating', 'year' => '2025', 'genre' => 'sci-fi', 'min_rating' => '7.5']);
check('Filters: valid values kept', $f['sort'] === 'rating' && $f['year'] === 2025 && $f['genre'] === 'sci-fi' && $f['min_rating'] === 7.5);
check('image_url: TMDB path', image_url('/abc.jpg', 'w342') === 'https://image.tmdb.org/t/p/w342/abc.jpg');
check('image_url: rejects http and javascript', image_url('http://x/y.jpg') === null && image_url('javascript:x') === null);
check('youtube_id validates', youtube_id('dQw4w9WgXcQ') === 'dQw4w9WgXcQ' && youtube_id('"><script>') === null);

use App\Services\{AuthService, Mailer};
check('Password: too short flagged', in_array('Use at least 10 characters.', AuthService::passwordErrors('Ab1!'), true));
check('Password: common password blocked', AuthService::passwordErrors('password') !== []);
check('Password: letters only flagged', AuthService::passwordErrors('onlyletterslong') !== []);
check('Password: digits only flagged', AuthService::passwordErrors('1234509876543') !== []);
check('Password: contains username flagged', AuthService::passwordErrors('maria-Strong-77', 'maria') !== []);
check('Password: 129 chars flagged', AuthService::passwordErrors(str_repeat('a1', 65)) !== []);
check('Password: good passphrase accepted', AuthService::passwordErrors('Brand-new-pass9', 'maria', 'm@example.com') === []);
check('Username: valid', AuthService::usernameError('maria_k.1') === null);
check('Username: rejects spaces, tags, short', AuthService::usernameError('a b') !== null && AuthService::usernameError('<script>') !== null && AuthService::usernameError('ab') !== null);
check('Email normalised', AuthService::normaliseEmail('  Maria@Example.COM ') === 'maria@example.com');
$h = App\Core\Auth::hash('Brand-new-pass9');
check('Auth::hash verifies and is not plaintext', password_verify('Brand-new-pass9', $h) && !str_contains($h, 'Brand'));
$oauth = new App\Services\OAuthService();
$oauthMethods = new ReflectionClass($oauth);
$base64Url = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
$opensslConfig = tempnam(sys_get_temp_dir(), 'flicks-openssl-');
if ($opensslConfig !== false && file_put_contents($opensslConfig, "[ req ]\ndistinguished_name = req_distinguished_name\n[ req_distinguished_name ]\n") !== false) {
    $rsaKey = openssl_pkey_new(['config' => $opensslConfig, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
    $rsaDetails = $rsaKey !== false ? openssl_pkey_get_details($rsaKey) : false;
    if ($rsaKey !== false && is_array($rsaDetails)) {
        $rsaJwkToPem = $oauthMethods->getMethod('rsaJwkToPem');
        $rsaJwkToPem->setAccessible(true);
        $rsaPem = $rsaJwkToPem->invoke($oauth, $base64Url($rsaDetails['rsa']['n']), $base64Url($rsaDetails['rsa']['e']));
        $rsaPayload = 'flicks-oauth-rsa-jwk';
        openssl_sign($rsaPayload, $rsaSignature, $rsaKey, OPENSSL_ALGO_SHA256);
        check('OAuth: RSA JWK conversion produces a usable public key', openssl_verify($rsaPayload, $rsaSignature, openssl_pkey_get_public($rsaPem), OPENSSL_ALGO_SHA256) === 1);
    } else {
        check('OAuth: RSA JWK conversion produces a usable public key', false);
    }

    $ecKey = openssl_pkey_new(['config' => $opensslConfig, 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    $ecDetails = $ecKey !== false ? openssl_pkey_get_details($ecKey) : false;
    if ($ecKey !== false && is_array($ecDetails)) {
        $ecPayload = 'flicks-oauth-apple-es256';
        openssl_sign($ecPayload, $ecDerSignature, $ecKey, OPENSSL_ALGO_SHA256);
        $derToJose = $oauthMethods->getMethod('derEcdsaToJose');
        $derToJose->setAccessible(true);
        $joseSignature = $derToJose->invoke($oauth, $ecDerSignature);
        $joseInteger = static function (string $bytes): string {
            $bytes = ltrim($bytes, "\x00");
            if ($bytes === '' || (ord($bytes[0]) & 0x80) !== 0) { $bytes = "\x00" . $bytes; }
            return "\x02" . chr(strlen($bytes)) . $bytes;
        };
        $ecR = $joseInteger(substr($joseSignature, 0, 32));
        $ecS = $joseInteger(substr($joseSignature, 32, 32));
        $ecJoseDer = "\x30" . chr(strlen($ecR . $ecS)) . $ecR . $ecS;
        check('OAuth: Apple ES256 JOSE signature conversion verifies', strlen($joseSignature) === 64 && openssl_verify($ecPayload, $ecJoseDer, $ecDetails['key'], OPENSSL_ALGO_SHA256) === 1);
    } else {
        check('OAuth: Apple ES256 JOSE signature conversion verifies', false);
    }
    unlink($opensslConfig);
} else {
    check('OAuth: temporary OpenSSL config created', false);
}
use App\Services\{ImageUploader, TitleAdminService, Slugger};
foreach (['dQw4w9WgXcQ' => 'dQw4w9WgXcQ', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=9s' => 'dQw4w9WgXcQ', 'https://youtu.be/dQw4w9WgXcQ?t=5' => 'dQw4w9WgXcQ',
    'https://www.youtube.com/embed/dQw4w9WgXcQ' => 'dQw4w9WgXcQ', '' => ''] as $in => $want) {
    check('Trailer parse: ' . ($in ?: '(empty)'), TitleAdminService::parseTrailer($in) === $want);
}
foreach (['https://evil.com/watch?v=dQw4w9WgXcQ', 'javascript:alert(1)', 'short', 'https://youtu.be/dQw4w9WgXcQ"><script>'] as $bad) {
    check('Trailer rejected: ' . $bad, TitleAdminService::parseTrailer($bad) === false);
}
check('Slugger: accents and punctuation', Slugger::make('  Amélie: The <Movie> & Co! ') === 'amelie-the-movie-co' || Slugger::make('  Amélie: The <Movie> & Co! ') === 'amlie-the-movie-co');
check('Slugger: empty fallback', Slugger::make('!!!') === 'title');
check('Slugger: length capped', strlen(Slugger::make(str_repeat('word ', 100))) <= 150);
check('Upload path: valid local path', ImageUploader::isLocalPath('uploads/posters/' . str_repeat('a1', 16) . '.webp'));
foreach (['uploads/posters/../../.env', 'uploads/posters/x.php', '../uploads/posters/' . str_repeat('a', 32) . '.webp', '/etc/passwd', 'uploads/posters/' . str_repeat('a', 32) . '.webp/../x'] as $bad) {
    check('Upload path rejected: ' . $bad, !ImageUploader::isLocalPath($bad));
}
check('Admin URL: https ok', UrlValidator::adminError('https://example.com/f') === null);
foreach (['http://localhost/x', 'http://127.0.0.1/x', 'http://10.0.0.5/x', 'http://169.254.169.254/x', 'http://[::1]/x', 'http://printer.local/x', 'javascript:alert(1)', 'https://u:p@example.com/'] as $bad) {
    check('Admin URL rejected: ' . $bad, UrlValidator::adminError($bad) !== null);
}
check('Allow-list: exact and subdomain pass', UrlValidator::adminError('https://example.com/a', 'example.com') === null && UrlValidator::adminError('https://cdn.example.com/a', "other.org,\nexample.com") === null);
check('Allow-list: look-alike domain fails', UrlValidator::adminError('https://evilexample.com/a', 'example.com') !== null && UrlValidator::adminError('https://example.com.evil.io/a', 'example.com') !== null);
check('Str helpers: multibyte safe', str_len('héllo') === 5 && str_cut('héllo', 2) === 'hé');

use App\Services\{SettingsAdminService, TitleForm};
[$v, $e] = SettingsAdminService::validate(['site_tagline' => 'Hi', 'contact_email' => 'a@b.co', 'allow_registration' => '1', 'link_domain_allowlist' => "Example.com, files.example.org\nexample.com"]);
check('Settings: valid input accepted and normalised', $e === [] && $v['link_domain_allowlist'] === 'example.com, files.example.org' && $v['allow_registration'] === '1' && $v['search_history_enabled'] === '0');
foreach (['https://x.com', 'nodots', '-bad.com', 'a b.com', 'x.com/path'] as $bad) {
    [, $e] = SettingsAdminService::validate(['link_domain_allowlist' => $bad]);
    check('Settings: bad domain rejected: ' . $bad, $e !== []);
}
[, $e] = SettingsAdminService::validate(['contact_email' => 'nope']);
check('Settings: bad contact email rejected', $e !== []);
[, $e] = SettingsAdminService::validate(['site_tagline' => str_repeat('x', 161)]);
check('Settings: tagline length capped', $e !== []);
[, $e] = SettingsAdminService::validate(['site_tagline' => "bad\x00char"]);
check('Settings: control characters rejected', $e !== []);
$errs = [];
check('Date: valid', TitleForm::date('2026-02-28', $errs, 'date') === '2026-02-28' && $errs === []);
foreach (['2026-02-30', '2026-13-01', '1800-01-01', 'yesterday', '26-1-1'] as $bad) {
    $errs = [];
    check('Date rejected: ' . $bad, TitleForm::date($bad, $errs, 'date') === null && $errs !== []);
}
$errs = [];
$cast = TitleForm::cast("Ana Ruiz | Lead\n\n  Bo Chen\nCy Dee|Villain | extra", $errs);
check('Cast: parsed, blanks skipped, split on first pipe', $errs === [] && count($cast) === 3 && $cast[0] === ['Ana Ruiz', 'Lead'] && $cast[1] === ['Bo Chen', ''] && $cast[2] === ['Cy Dee', 'Villain | extra']);
$errs = [];
TitleForm::cast(str_repeat("N\n", 41), $errs);
check('Cast: more than 40 rejected', $errs !== []);
$errs = [];
TitleForm::cast(' | Nameless', $errs);
check('Cast: empty name rejected', $errs !== []);
$a = []; $b = [];
check('Image field: TMDB path accepted', TitleForm::image('poster', null, ['poster_path' => '/abc123.jpg'], [], $a, $b) === '/abc123.jpg' && $a === []);
foreach (['javascript:alert(1)', 'http://x.com/a.jpg', '../../etc/passwd', '/a b.jpg', 'ftp://x.com/a.jpg'] as $bad) {
    $a = []; $b = [];
    TitleForm::image('poster', null, ['poster_path' => $bad], [], $a, $b);
    check('Image field rejected: ' . $bad, $a !== []);
}

use App\Services\Tmdb\{TmdbClient, TmdbException, TmdbMapper};
$localGenres = [['id' => 1, 'name' => 'Action', 'slug' => 'action'], ['id' => 2, 'name' => 'Adventure', 'slug' => 'adventure'], ['id' => 3, 'name' => 'Science Fiction', 'slug' => 'science-fiction'], ['id' => 4, 'name' => 'Fantasy', 'slug' => 'fantasy'], ['id' => 5, 'name' => 'Drama', 'slug' => 'drama']];
[$ids, $un] = TmdbMapper::genres([['name' => 'Science Fiction'], ['name' => 'drama'], ['name' => 'Weird']], $localGenres);
check('TMDB genres: exact/case-insensitive match, unmatched listed', $ids === [3, 5] && $un === ['Weird']);
[$ids, $un] = TmdbMapper::genres([['name' => 'Sci-Fi & Fantasy'], ['name' => 'Action & Adventure'], ['name' => 'Kids']], $localGenres);
check('TMDB genres: TV combined names map to several', $ids === [3, 4, 1, 2] && $un === ['Kids']);
$m = [
    'title' => 'T', 'original_title' => 'T', 'overview' => "Line\x00one\ntwo", 'release_date' => '2025-02-30', 'runtime' => 0, 'vote_average' => 99, 'popularity' => -5,
    'poster_path' => 'javascript:alert(1)', 'backdrop_path' => 'http://evil/x.jpg', 'genres' => [],
    'credits' => ['cast' => [['name' => 'B', 'character' => 'x|y', 'order' => 2], ['name' => 'A', 'character' => '', 'order' => 1]], 'crew' => [['name' => 'D', 'job' => 'Director']]],
    'videos' => ['results' => [['site' => 'YouTube', 'key' => 'bad key!', 'type' => 'Trailer'], ['site' => 'YouTube', 'key' => 'AAAAAAAAAAA', 'type' => 'Teaser'], ['site' => 'YouTube', 'key' => 'BBBBBBBBBBB', 'type' => 'Trailer', 'official' => true]]],
];
[$f] = TmdbMapper::movie($m, $localGenres);
check('TMDB movie: invalid date/runtime become null', $f['release_date'] === null && $f['release_year'] === null && $f['runtime_minutes'] === null);
check('TMDB movie: rating/popularity clamped', $f['rating'] === 10.0 && $f['popularity'] === 0.0);
check('TMDB movie: hostile image paths dropped', $f['poster_path'] === null && $f['backdrop_path'] === null);
check('TMDB movie: control chars removed, imports are published', !str_contains($f['synopsis'], "\x00") && $f['status'] === 'published');
check('TMDB movie: cast ordered, pipes neutralised', $f['cast_text'] === "A\nB | x/y");
check('TMDB movie: best valid YouTube trailer chosen', $f['trailer'] === 'BBBBBBBBBBB');
check('TMDB movie: director found', $f['director'] === 'D');
[$f] = TmdbMapper::movie(['title' => 'X', 'original_title' => 'Y', 'poster_path' => '/ok1.jpg', 'release_date' => '2025-12-31'], $localGenres);
check('TMDB movie: valid path/date kept, original title kept when different', $f['poster_path'] === '/ok1.jpg' && $f['release_year'] === 2025 && $f['original_title'] === 'Y');
[$f] = TmdbMapper::tv(['name' => 'S', 'first_air_date' => '2024-01-02', 'status' => 'Ended', 'networks' => [['name' => 'N']], 'number_of_seasons' => 2, 'number_of_episodes' => 9, 'created_by' => [['name' => 'C']]], $localGenres);
check('TMDB tv: series info assembled', $f['first_air_year'] === 2024 && $f['series_info'] === 'Status: Ended · Network: N · 2 seasons, 9 episodes · Created by C');
$sum = TmdbMapper::seasonSummary(['seasons' => [['season_number' => 0, 'name' => 'Specials', 'episode_count' => 2], ['season_number' => 'x'], ['season_number' => 999], ['season_number' => 1, 'episode_count' => 3]]]);
check('TMDB seasons: specials and invalid numbers skipped', count($sum) === 1 && $sum[0]['number'] === 1 && $sum[0]['episodes'] === 3);
$eps = TmdbMapper::episodes(['episodes' => [['episode_number' => 1, 'name' => '', 'air_date' => 'bad', 'runtime' => 0], ['episode_number' => 0, 'name' => 'zero'], ['episode_number' => 1, 'name' => 'dup'], ['episode_number' => 2, 'name' => 'Two', 'air_date' => '2024-05-06', 'runtime' => 45]]]);
check('TMDB episodes: fallback title, bad date null, invalid/duplicate numbers dropped', count($eps) === 2 && $eps[0]['title'] === 'dup' && $eps[1]['air_date'] === '2024-05-06');
foreach (['/etc/passwd', '/movie/abc', '/movie/1/../2', '/search/person', '/trending/person/day', '/tv/1/season/1000', 'https://evil.com/x', '/movie/1?x=1', '/movie/12345678901'] as $bad) {
    $threw = false;
    try { (new TmdbClient())->get($bad); } catch (\InvalidArgumentException $e) { $threw = true; }
    check('TMDB client rejects endpoint: ' . $bad, $threw);
}
$threw = null;
try { (new TmdbClient())->get('/movie/603'); } catch (TmdbException $e) { $threw = $e->kind; }
check('TMDB client without key -> config error, no network', $threw === 'config');
$threw = null;
try { (new TmdbClient())->get('/trending/movie/week'); } catch (TmdbException $e) { $threw = $e->kind; }
check('TMDB client allows fixed trending list endpoint', $threw === 'config');

use App\Services\PublicFormService;
$_SERVER['HTTP_HOST'] = 'cinemora.test';
check('site_url: builds from Host in dev', site_url('movies/x') === 'http://cinemora.test/movies/x');
$_SERVER['HTTP_HOST'] = 'evil.com/<script>';
check('site_url: hostile Host header ignored', site_url('a') === 'http://localhost/a');
$_SERVER['HTTP_HOST'] = 'cinemora.test';
foreach (['/movies/x' => 'http://cinemora.test/movies/x', 'https://cinemora.test/movies/x' => 'https://cinemora.test/movies/x', 'http://www.cinemora.test/tv-shows/y' => 'http://www.cinemora.test/tv-shows/y'] as $in => $want) {
    check('Removal URL accepted: ' . $in, PublicFormService::siteUrl($in) === $want);
}
foreach (['https://evil.com/movies/x', '//evil.com/x', 'javascript:alert(1)', 'https://cinemora.test.evil.com/x', 'https://user@cinemora.test/x', 'ftp://cinemora.test/x', '', 'https://cinemora.test/a b', 'data:text/html,x'] as $bad) {
    check('Removal URL rejected: ' . $bad, PublicFormService::siteUrl($bad) === null);
}
$svc = new PublicFormService();
[$d, $e] = $svc->validateContact(['name' => 'A', 'email' => 'nope', 'subject' => 'x', 'message' => 'short']);
check('Contact: all four problems reported', count($e) === 4);
[$d, $e] = $svc->validateContact(['name' => "Ana\x00 Ruiz", 'email' => ' ANA@Example.COM ', 'subject' => 'Hello there', 'message' => 'A perfectly fine message.']);
check('Contact: valid input normalised, control chars stripped', $e === [] && $d['email'] === 'ana@example.com' && $d['name'] === 'Ana Ruiz');
[$d, $e] = $svc->validateRemoval(['name' => 'Rights Holder', 'email' => 'r@example.com', 'url' => '/movies/test', 'details' => str_repeat('d', 25), 'signature' => 'Rights Holder', 'statement_good_faith' => '1', 'statement_accuracy' => '1']);
check('Removal: valid request accepted, URL made absolute', $e === [] && $d['url'] === 'http://cinemora.test/movies/test' && $d['organization'] === null);
[, $e] = $svc->validateRemoval(['name' => 'R', 'email' => 'r@example.com', 'url' => 'https://other.site/x', 'details' => 'short', 'signature' => '']);
check('Removal: off-site URL, short text, no signature/statements all reported', count($e) >= 5);
$_SESSION = [];
check('FormGuard: honeypot rejects', App\Services\FormGuard::check('contact', ['website' => 'http://spam']) !== null);
check('FormGuard: submission without a rendered form rejected', App\Services\FormGuard::check('contact', []) !== null);
App\Services\FormGuard::issue('contact');
check('FormGuard: instant submission rejected (too fast)', App\Services\FormGuard::check('contact', []) !== null);
$_SESSION['ft_contact'] = time() - 10;
check('FormGuard: human-speed submission accepted', App\Services\FormGuard::check('contact', []) === null);
$_SESSION['ft_contact'] = time() - 9000;
check('FormGuard: expired form rejected', App\Services\FormGuard::check('contact', []) !== null);

$_ENV['APP_ENV'] = 'local';
$_ENV['SMTP_HOST'] = '';
putenv('SMTP_HOST');
App\Core\Config::load($root . '/config');
@mkdir($root . '/storage/logs', 0775, true);
$log = $root . '/storage/logs/mail.log';
@unlink($log);
(new Mailer())->send("victim@example.com\r\nBcc: attacker@example.com", "Hi\r\nBcc: evil@example.com", 'body');
$mail = (string) @file_get_contents($log);
check('Mailer: CRLF injection stripped from To/Subject', substr_count($mail, "\nBcc:") === 0 && str_contains($mail, 'To: victim@example.comBcc: attacker@example.com'));
@unlink($log);
$_ENV['APP_ENV'] = 'production';
App\Core\Config::load($root . '/config');
$sentWithoutSmtp = (new Mailer())->send('victim@example.com', 'Password reset', 'sensitive reset token');
check('Mailer: production refuses file fallback', !$sentWithoutSmtp && !is_file($log));

exit($fail ? 1 : 0);
