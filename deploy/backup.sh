#!/usr/bin/env bash
# =============================================================================
# Kopia zapasowa: baza PostgreSQL (pg_dump, format custom) + katalog załączników.
# Uruchamiany przez cron codziennie o 03:00 (deploy/cron) oraz ręcznie przed każdym wdrożeniem.
# Retencja: kopie starsze niż RETENTION_DAYS (domyślnie 30) są usuwane.
#
# Użycie:   deploy/backup.sh [etykieta]          np. deploy/backup.sh przed-1.1.0
# Zmienne:  APP_DIR (domyślnie /var/www/manager-notatek)
#           BACKUP_DIR (domyślnie /var/backups/manager-notatek)
#           RETENTION_DAYS (domyślnie 30)
# Dane dostępowe do bazy są czytane z $APP_DIR/.env – skrypt ich nie wypisuje.
# =============================================================================
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/manager-notatek}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/manager-notatek}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
LABEL="${1:-auto}"
STAMP="$(date +%Y-%m-%d_%H%M)"
TARGET="$BACKUP_DIR/${STAMP}_${LABEL}"

env_value() { grep -E "^$1=" "$APP_DIR/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

DB_HOST="$(env_value DB_HOST)"; DB_PORT="$(env_value DB_PORT)"
DB_DATABASE="$(env_value DB_DATABASE)"; DB_USERNAME="$(env_value DB_USERNAME)"
export PGPASSWORD="$(env_value DB_PASSWORD)"

umask 077
mkdir -p "$TARGET"

echo "[backup] baza $DB_DATABASE -> $TARGET/baza.dump"
pg_dump -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" -Fc "$DB_DATABASE" -f "$TARGET/baza.dump"

echo "[backup] załączniki -> $TARGET/pliki.tar.gz"
DIRS=(); for d in private public; do [ -d "$APP_DIR/storage/app/$d" ] && DIRS+=("$d"); done   # w wersji 1.0 brak katalogu private
tar -czf "$TARGET/pliki.tar.gz" -C "$APP_DIR/storage/app" "${DIRS[@]}"

# Wersja aplikacji i sumy kontrolne – do weryfikacji kopii przed odtworzeniem
git -C "$APP_DIR" describe --tags --always > "$TARGET/wersja.txt" 2>/dev/null || echo "nieznana" > "$TARGET/wersja.txt"
(cd "$TARGET" && sha256sum baza.dump pliki.tar.gz > SHA256SUMS)

# Szybka kontrola: czy zrzut da się odczytać i zawiera tabelę notes
pg_restore --list "$TARGET/baza.dump" | grep -q "TABLE public notes" \
  || { echo "[backup] BŁĄD: zrzut nie zawiera tabeli notes" >&2; exit 1; }

find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -mtime "+$RETENTION_DAYS" -print -exec rm -rf {} +

echo "[backup] OK: $TARGET ($(du -sh "$TARGET" | cut -f1))"
