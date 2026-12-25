#!/usr/bin/env bash
# Exports the site's data for a move or a backup: the database and the uploaded files, with checksums.
# Run it on the server that has the database (it reads DB_* from .env), from the application folder:
#
#   scripts/export-data.sh [output-folder]
set -euo pipefail

cd "$(cd "$(dirname "$0")/.." && pwd)"
out="${1:-./backup-$(date +%F-%H%M)}"
mkdir -p "$out"

env_value() { grep -E "^$1=" .env | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
host="$(env_value DB_HOST)"; port="$(env_value DB_PORT)"; db="$(env_value DB_DATABASE)"
user="$(env_value DB_USERNAME)"; pass="$(env_value DB_PASSWORD)"

# The password goes through a temporary option file, not the command line (where other users could see it).
cnf="$(mktemp)"; trap 'rm -f "$cnf"' EXIT; chmod 600 "$cnf"
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword="%s"\n' "${host:-127.0.0.1}" "${port:-3306}" "$user" "$pass" > "$cnf"

mysqldump --defaults-extra-file="$cnf" --single-transaction --routines --no-tablespaces --default-character-set=utf8mb4 "$db" > "$out/database.sql"
tar -czf "$out/uploads.tar.gz" -C storage/app public
(cd "$out" && sha256sum database.sql uploads.tar.gz > SHA256SUMS)

echo "Wrote $out/ (database.sql, uploads.tar.gz, SHA256SUMS)"
echo "Keep APP_KEY from .env with it: the saved email password can only be read with the same key."
