#!/usr/bin/env bash
# Exports the site's data for a move or a backup: the database and the uploaded files, with checksums.
# Run it on the server that has the database (it reads DB_* from .env), from the application folder:
#
#   scripts/export-data.sh [output-folder]              a full backup (everything, for restoring on the same site)
#   scripts/export-data.sh --delivery [output-folder]   the pack handed to a new owner: the same, but WITHOUT
#       the admin account, saved email-server password, live sessions, cache, queued jobs and reset codes
#       (their tables are kept, empty). The new owner creates their own admin with `php artisan db:seed --force`.
set -euo pipefail

mode=backup
if [ "${1:-}" = "--delivery" ]; then mode=delivery; shift; fi

cd "$(cd "$(dirname "$0")/.." && pwd)"
out="${1:-./backup-$(date +%F-%H%M)}"
mkdir -p "$out"

env_value() { grep -E "^$1=" .env | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
host="$(env_value DB_HOST)"; port="$(env_value DB_PORT)"; db="$(env_value DB_DATABASE)"
user="$(env_value DB_USERNAME)"; pass="$(env_value DB_PASSWORD)"

# The password goes through a temporary option file, not the command line (where other users could see it).
cnf="$(mktemp)"; trap 'rm -f "$cnf"' EXIT; chmod 600 "$cnf"
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword="%s"\n' "${host:-127.0.0.1}" "${port:-3306}" "$user" "$pass" > "$cnf"

dump="$(command -v mariadb-dump || command -v mysqldump)"
opts=(--defaults-extra-file="$cnf" --single-transaction --routines --no-tablespaces --default-character-set=utf8mb4)
if [ "$mode" = delivery ]; then
  private=(users sessions cache cache_locks jobs job_batches failed_jobs password_reset_tokens member_password_reset_tokens phone_otps mail_settings admin_notifications)
  ignore=(); for t in "${private[@]}"; do ignore+=("--ignore-table=$db.$t"); done
  { "$dump" "${opts[@]}" "${ignore[@]}" "$db"; "$dump" "${opts[@]}" --no-data "$db" "${private[@]}"; } > "$out/database.sql"
else
  "$dump" "${opts[@]}" "$db" > "$out/database.sql"
fi
tar -czf "$out/uploads.tar.gz" -C storage/app public
(cd "$out" && sha256sum database.sql uploads.tar.gz > SHA256SUMS)

echo "Wrote $out/ (database.sql, uploads.tar.gz, SHA256SUMS) [$mode]"
[ "$mode" = delivery ] || echo "Keep APP_KEY from .env with it: the saved email password can only be read with the same key."
