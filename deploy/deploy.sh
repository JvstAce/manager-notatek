#!/usr/bin/env bash
# =============================================================================
# Wdrożenie wskazanej wersji (tagu git) na serwerze produkcyjnym.
# Kolejność zgodna z Częścią 3, rozdz. 6.3: kopia -> kod -> zależności -> tryb serwisowy
# -> migracje -> cache -> wyjście z trybu serwisowego -> weryfikacja.
#
# Użycie:   deploy/deploy.sh v1.1.0
# Zmienne:  APP_DIR (domyślnie /var/www/manager-notatek), APP_URL_CHECK (domyślnie http://127.0.0.1)
#           SKIP_BACKUP=1 – tylko na środowisku testowym
# Przy błędzie skrypt przerywa pracę, zostawia aplikację w trybie serwisowym
# i wypisuje polecenia wycofania (rozdz. 6.5).
# =============================================================================
set -euo pipefail

TAG="${1:?Podaj wersję do wdrożenia, np. v1.1.0}"
APP_DIR="${APP_DIR:-/var/www/manager-notatek}"
CHECK_URL="${APP_URL_CHECK:-http://127.0.0.1}"
cd "$APP_DIR"
PREV="$(git describe --tags --always)"

IN_MAINTENANCE=0
on_error() {
  echo
  if [ "$IN_MAINTENANCE" = "1" ]; then
    echo "[deploy] BŁĄD w kroku powyżej. Aplikacja pozostaje w trybie serwisowym."
  else
    echo "[deploy] BŁĄD w kroku powyżej – przed włączeniem trybu serwisowego; aplikacja działa w wersji $PREV, ale kod mógł zostać już przełączony – sprawdź: git describe --tags"
  fi
  echo "[deploy] Wycofanie do $PREV (Część 3, rozdz. 6.5):"
  echo "         git checkout $PREV && composer install --no-dev --optimize-autoloader"
  echo "         php artisan migrate:rollback --step=<liczba nowych migracji> --force   # albo deploy/restore.sh <kopia>"
  echo "         php artisan optimize && php artisan up"
}
trap on_error ERR

echo "[deploy] 1/8 kontrola przed wdrożeniem ($PREV -> $TAG)"
grep -q '^APP_ENV=production' .env || { echo "APP_ENV musi być production"; exit 1; }
grep -q '^APP_DEBUG=false' .env || { echo "APP_DEBUG musi być false"; exit 1; }
FREE_MB="$(df -Pm "$APP_DIR" | awk 'NR==2 {print $4}')"
[ "$FREE_MB" -gt 1024 ] || { echo "Za mało miejsca na dysku: ${FREE_MB} MB (wymagane > 1024 MB)"; exit 1; }

if [ "${SKIP_BACKUP:-0}" != "1" ]; then
  echo "[deploy] 2/8 kopia zapasowa"
  "$APP_DIR/deploy/backup.sh" "przed-$TAG"
else
  echo "[deploy] 2/8 kopia zapasowa POMINIĘTA (SKIP_BACKUP=1)"
fi

echo "[deploy] 3/8 pobranie kodu $TAG"
git fetch --tags --quiet
git checkout --quiet "$TAG"

echo "[deploy] 4/8 zależności"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "[deploy] 5/8 tryb serwisowy i migracje"
php artisan down --retry=60
IN_MAINTENANCE=1
php artisan migrate --pretend --force > "/tmp/migracje_$TAG.txt"   # zapis planowanych zapytań SQL
php artisan migrate --force

echo "[deploy] 6/8 cache konfiguracji, tras i widoków"
php artisan optimize

echo "[deploy] 7/8 wyjście z trybu serwisowego"
php artisan up
IN_MAINTENANCE=0

echo "[deploy] 8/8 weryfikacja"
CODE="$(curl -s -o /dev/null -w '%{http_code}' "$CHECK_URL/up")"
[ "$CODE" = "200" ] || { echo "Health check /up zwrócił $CODE"; false; }
LOGIN="$(curl -s -o /dev/null -w '%{http_code}' "$CHECK_URL/login")"
[ "$LOGIN" = "200" ] || { echo "Strona logowania zwróciła $LOGIN"; false; }

trap - ERR
echo "[deploy] OK: wdrożono $TAG (poprzednio $PREV). Wykonaj test logowania i głównego procesu (rozdz. 6.3, krok W) i wpisz wdrożenie do CHANGELOG.md."
