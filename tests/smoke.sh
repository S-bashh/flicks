#!/usr/bin/env bash
# Post-deployment smoke test. Usage: tests/smoke.sh https://your-site.example   (no credentials needed)
# Checks that public pages work, security headers are present, and private files are NOT reachable.
set -u
BASE="${1:-http://localhost}"; BASE="${BASE%/}"
pass=0; fail=0
check() { # name, expected, actual
  if [ "$2" = "$3" ]; then pass=$((pass+1)); printf "  ok    %s\n" "$1"; else fail=$((fail+1)); printf "  FAIL  %s (expected %s, got %s)\n" "$1" "$2" "$3"; fi
}
code() { curl -s -o /dev/null -m 15 -w '%{http_code}' "$BASE$1"; }
hdr()  { curl -s -o /dev/null -m 15 -D - "$BASE$1" | tr -d '\r' | grep -i "^$2:" | head -1 | cut -d' ' -f2- ; }
has()  { [ -n "$(hdr "$1" "$2")" ] && echo yes || echo no; }

echo "Public pages"
for p in / /movies /tv-shows /genre/drama "/search?q=a" /login /register /forgot-password /about /contact /robots.txt /sitemap.xml /sitemap-pages.xml; do check "GET $p" 200 "$(code "$p")"; done
check "unknown page is 404" 404 "$(code /this-page-does-not-exist)"
check "unknown movie is 404" 404 "$(code /movies/definitely-not-a-movie)"
check "invalid sitemap part is 404" 404 "$(code /sitemap-foo.xml)"
for p in /privacy /terms /copyright; do check "unpublished page $p is 404" 404 "$(code "$p")"; done

echo "Access control"
check "anonymous /admin redirects to login" 303 "$(code /admin)"
check "anonymous /account redirects to login" 303 "$(code /account)"
check "POST without CSRF token is rejected" 403 "$(curl -s -o /dev/null -m 15 -w '%{http_code}' -X POST -d 'identifier=x&password=y' "$BASE/login")"

echo "Security headers (on /)"
for h in Content-Security-Policy X-Content-Type-Options X-Frame-Options Referrer-Policy; do check "$h present" yes "$(has / $h)"; done

echo "Private files must not be reachable"
for p in /.env /.env.example /.git/config /app/Core/Auth.php /config/app.php /database/cinemora.sql /storage/logs/php-error.log /bin/cron.php /composer.json /README.md /docs/PROGRESS.md /tests/run.php; do
  c="$(code "$p")"; case "$c" in 403|404) check "$p blocked ($c)" ok ok;; *) check "$p blocked" "403 or 404" "$c";; esac
done
check "uploads directory has no listing" 0 "$(curl -s -m 15 "$BASE/uploads/" | grep -ci 'index of')"
check "PHP is not executed in uploads (403/404)" ok "$(case "$(code /uploads/x.php)" in 403|404) echo ok;; *) echo bad;; esac)"

echo "Content"
check "sitemap index lists children" yes "$(curl -s -m 15 "$BASE/sitemap.xml" | grep -q '<sitemap>' && echo yes || echo no)"
check "robots.txt blocks /admin" yes "$(curl -s -m 15 "$BASE/robots.txt" | grep -q '^Disallow: .*/admin' && echo yes || echo no)"
check "home page has one canonical link" 1 "$(curl -s -m 15 "$BASE/" | grep -c 'rel="canonical"')"

echo; echo "passed: $pass  failed: $fail"
[ "$fail" -eq 0 ]
