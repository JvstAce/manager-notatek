#!/usr/bin/env bash
# =============================================================================
# Odtworzenie bazy i załączników z kopii utworzonej przez deploy/backup.sh.
# UWAGA: nadpisuje bieżącą bazę i katalog załączników. Aplikacja przechodzi w tryb serwisowy.
#
# Użycie:   deploy/restore.sh /var/backups/manager-notatek/2026-12-13_0300_auto
# Zmienne:  APP_DIR (domyślnie /var/www/manager-notatek)
# =============================================================================
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/manager-notatek}"
SRC="${1:?Podaj katalog kopii, np. /var/backups/manager-notatek/2026-12-13_0300_auto}"

env_value() { grep -E "^$1=" "$APP_DIR/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
DB_HOST="$(env_value DB_HOST)"; DB_PORT="$(env_value DB_PORT)"
DB_DATABASE="$(env_value DB_DATABASE)"; DB_USERNAME="$(env_value DB_USERNAME)"
export PGPASSWORD="$(env_value DB_PASSWORD)"
PSQL=(psql -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" -d "$DB_DATABASE" -v ON_ERROR_STOP=1 -q)

echo "[restore] 1/6 weryfikacja sum kontrolnych"
(cd "$SRC" && sha256sum -c SHA256SUMS)
echo "[restore]     kopia wersji: $(cat "$SRC/wersja.txt")"

echo "[restore] 2/6 tryb serwisowy"
php "$APP_DIR/artisan" down --retry=60 || true

echo "[restore] 3/6 odtworzenie bazy $DB_DATABASE"
"${PSQL[@]}" -c "DROP SCHEMA public CASCADE; CREATE SCHEMA public;"
pg_restore -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" -d "$DB_DATABASE" --no-owner "$SRC/baza.dump"

echo "[restore] 4/6 odtworzenie załączników"
rm -rf "$APP_DIR/storage/app/private" "$APP_DIR/storage/app/public"
tar -xzf "$SRC/pliki.tar.gz" -C "$APP_DIR/storage/app"

echo "[restore] 5/6 kontrola poprawności"
NOTES="$("${PSQL[@]}" -tAc "SELECT count(*) FROM notes")"
ATT_DB="$("${PSQL[@]}" -tAc "SELECT count(*) FROM attachments")"
ATT_FILES="$(find "$APP_DIR/storage/app" -path '*/attachments/*' -type f | wc -l)"
echo "[restore]     notatek: $NOTES, załączników w bazie: $ATT_DB, plików na dysku: $ATT_FILES"
[ "$ATT_DB" -eq "$ATT_FILES" ] || echo "[restore]     UWAGA: liczba plików różni się od liczby rekordów załączników" >&2

echo "[restore] 6/6 wyjście z trybu serwisowego"
php "$APP_DIR/artisan" optimize:clear >/dev/null
php "$APP_DIR/artisan" up
echo "[restore] OK – sprawdź logowanie i listę notatek (Część 3, rozdz. 6.3, krok W)"
