#!/usr/bin/env bash
# Builds the upload-ready release: the application with vendor/ (no dev packages) and the built
# assets already inside, so a shared host needs neither Composer nor Node.
#
#   scripts/build-release.sh 1.0.0            # runs the gates, then builds dist/royalhousingbd-1.0.0.zip
#   scripts/build-release.sh 1.0.0 --skip-gates
#
# Only files tracked by git go in (so .env, keys and local files can never leak), minus the
# developer-only and hosting-specific ones listed in EXCLUDE.
set -euo pipefail

version="${1:?usage: scripts/build-release.sh <version> [--skip-gates]}"
skip_gates="${2:-}"
root="$(cd "$(dirname "$0")/.." && pwd)"
dist="${DIST:-$root/dist}"
stage="$dist/royalhousingbd"
name="royalhousingbd-$version"
cd "$root"

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  echo "Uncommitted changes: commit first so the release matches a commit." >&2
  exit 1
fi

if [ "$skip_gates" != "--skip-gates" ]; then
  php artisan test
  vendor/bin/pint --test
fi
pnpm install --frozen-lockfile
pnpm build

rm -rf "$dist"
mkdir -p "$stage"

# Tracked files only, without what a client's server must not receive or never uses.
EXCLUDE='^(\.lunova\.yml|\.lunova/|\.github/|\.gitattributes$|\.editorconfig$|CLAUDE\.md$|REDESIGN_INVENTORY\.md$|TRANSLATION_GAPS\.md$|tests/|mobile/|deploy/nginx/|components\.json$|phpunit\.xml$|package\.json$|pnpm-lock\.yaml$|tsconfig.*\.json$|vite\.config\.ts$|\.npmrc$|Modules/[^/]+/Tests/|docs/.*\.gif$|scripts/(build-release|licenses)\.sh$)'
git ls-files -z | grep -zvE "$EXCLUDE" | rsync -a --from0 --files-from=- "$root"/ "$stage"/

# Built assets (not in git).
rsync -a "$root/public/build/" "$stage/public/build/"

# Dependencies without dev packages, optimised autoloader.
composer install --working-dir="$stage" --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts --no-plugins
(cd "$stage" && php artisan package:discover --ansi >/dev/null)

# Empty folders the app writes to.
mkdir -p "$stage"/storage/app/public "$stage"/storage/app/private "$stage"/storage/framework/{cache/data,sessions,views,og} "$stage"/storage/logs "$stage"/bootstrap/cache

# Which build this is.
{
  echo "Royal Housing BD $version"
  echo "commit $(git rev-parse HEAD)"
  echo "built  $(date -u +%Y-%m-%dT%H:%M:%SZ)"
} > "$stage/RELEASE.txt"

# Nothing private may be in the package.
if grep -rIlE '(BEGIN [A-Z ]*PRIVATE KEY|152\.42\.|lunova-digital/lunova-deploy|env\.sealed)' "$stage" --exclude-dir=vendor --exclude=build-release.sh >/dev/null 2>&1; then
  echo "A private marker was found in the package; stopping." >&2
  grep -rIlE '(BEGIN [A-Z ]*PRIVATE KEY|152\.42\.|lunova-digital/lunova-deploy|env\.sealed)' "$stage" --exclude-dir=vendor --exclude=build-release.sh >&2
  exit 1
fi
[ ! -e "$stage/.env" ] || { echo ".env must not be in the package" >&2; exit 1; }

(cd "$dist" && zip -qr "$name.zip" royalhousingbd && sha256sum "$name.zip" > "$name.zip.sha256")
echo "Built $dist/$name.zip"
cat "$dist/$name.zip.sha256"
