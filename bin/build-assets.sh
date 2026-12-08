#!/usr/bin/env bash
# Builds public/assets/css/app.min.css and js/app.min.js (used automatically when APP_ENV=production).
# Needs Node.js once, on your dev machine; the server itself does not need Node. Re-run after editing app.css or app.js.
set -euo pipefail
cd "$(dirname "$0")/.."
npx --yes csso-cli@4 public/assets/css/app.css --output public/assets/css/app.min.css
npx --yes terser@5 public/assets/js/app.js --compress --mangle --output public/assets/js/app.min.js
ls -l public/assets/css/app.min.css public/assets/js/app.min.js
