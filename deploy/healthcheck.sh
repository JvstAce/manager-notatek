#!/usr/bin/env bash
# Monitoring dostępności (rozdz. 7.2): sprawdza /up, mierzy czas odpowiedzi,
# po 3 kolejnych błędach wysyła e-mail na ALERT_EMAIL (wymaga skonfigurowanego polecenia mail).
set -uo pipefail
URL="${HEALTH_URL:-https://notatki.example.edu.pl/up}"
STATE=/tmp/manager-notatek-health.fails
ALERT_EMAIL="${ALERT_EMAIL:-admin@example.edu.pl}"
read -r CODE TIME < <(curl -s -o /dev/null -m 10 -w '%{http_code} %{time_total}' "$URL" || echo "000 10")
echo "$(date '+%F %T') $CODE ${TIME}s"
if [ "$CODE" = "200" ]; then
  rm -f "$STATE"
else
  FAILS=$(( $(cat "$STATE" 2>/dev/null || echo 0) + 1 )); echo "$FAILS" > "$STATE"
  if [ "$FAILS" -eq 3 ]; then
    echo "Manager Notatek: $URL zwraca $CODE od 3 minut" | mail -s "[ALARM] Manager Notatek niedostępny" "$ALERT_EMAIL" || true
  fi
fi
