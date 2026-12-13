# 📒 Manager Notatek Studenta

Aplikacja webowa, w której student zapisuje notatki przypisane do przedmiotów (z priorytetem, statusem i terminem), dołącza do nich pliki i szybko je odnajduje dzięki wyszukiwaniu i filtrom. Każdy student widzi wyłącznie własne notatki, a administrator może blokować konta naruszające zasady.

**Wersja:** 1.1.0 · **Zmiany:** [CHANGELOG.md](CHANGELOG.md) · **Licencja:** MIT
**Dokumentacja projektowa:** Część 1 (wymagania), Część 2 (architektura), Część 3 (testy, wdrożenie, utrzymanie).

---

## ⚡ Szybki start (5 minut)

Wymagania: **PHP 8.3–8.5** z rozszerzeniami `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `intl` oraz **Composer 2**. Node.js nie jest potrzebny.

```bash
git clone https://github.com/JvstAce/manager-notatek.git
cd manager-notatek
composer install
cp .env.example .env                 # Windows (PowerShell): Copy-Item .env.example .env
php artisan key:generate
touch database/database.sqlite       # Windows (PowerShell): New-Item -ItemType File database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Otwórz **http://127.0.0.1:8000** i zaloguj się jednym z kont demonstracyjnych:

| Rola | E-mail | Hasło |
|------|--------|-------|
| Student (4 notatki) | `kasia@example.com` | `Haslo123!` |
| Student (1 notatka) | `michal@example.com` | `Haslo123!` |
| Administrator | `admin@example.com` | `Haslo123!` |

> Konta demo tworzy `DatabaseSeeder` – **tylko lokalnie**. W środowisku produkcyjnym seeder odmawia działania, a administratora tworzy się komendą `php artisan user:create-admin <email>`.

## ✅ Jak sprawdzić, że aplikacja działa

1. `curl -I http://127.0.0.1:8000/up` → odpowiedź `HTTP/1.1 200 OK` (wbudowany health check).
2. Wejście na http://127.0.0.1:8000 bez logowania przekierowuje na stronę **Zaloguj się**.
3. Po zalogowaniu jako `kasia@example.com` widać listę **4 notatek** („Liczba notatek: 4 (strona 1 z 1)”).
4. Po zalogowaniu jako `michal@example.com` notatek Kasi **nie widać**, a wejście na adres jej notatki (np. `/notes/1`) daje stronę **403 „Brak dostępu do tego zasobu.”**.
5. `php artisan test` → **53 testy zaliczone** (ok. 3 s, baza SQLite w pamięci – nie zmienia Twojej bazy).

## 🧰 Najczęstsze problemy

| Objaw | Przyczyna | Rozwiązanie |
|-------|-----------|-------------|
| `composer install`: *your php version does not satisfy that requirement* | PHP starszy niż 8.3 | Zainstaluj PHP 8.3+ i sprawdź `php -v`. |
| *could not find driver* przy `migrate` | brak rozszerzenia `pdo_sqlite` | Ubuntu: `sudo apt install php8.3-sqlite3`; Windows: odkomentuj `extension=pdo_sqlite` i `extension=sqlite3` w `php.ini`. |
| *Database file at path [...] does not exist* | nie utworzono pliku bazy | `touch database/database.sqlite` (krok 6 szybkiego startu). |
| *No application encryption key has been specified* | pusty `APP_KEY` | `php artisan key:generate`. |
| *Please provide a valid cache path* | brak katalogów `storage/framework/*` (np. ręcznie skopiowany projekt) | `mkdir -p storage/framework/{cache/data,sessions,views} storage/app/private` |
| *419 – Sesja wygasła* po wysłaniu formularza | wygasła sesja lub zmieniony `APP_KEY` | Odśwież stronę (F5) i wyślij formularz ponownie. |
| *Zbyt wiele prób. Spróbuj ponownie za X min.* | 5 błędnych haseł dla adresu e-mail | Poczekaj 15 min albo lokalnie: `php artisan cache:clear`. |
| Plik nie wgrywa się (bez komunikatu) | limit PHP mniejszy niż 10 MB | W `php.ini`: `upload_max_filesize = 10M`, `post_max_size = 64M`. |

## 🗂️ Struktura projektu

```
app/
  Console/Commands/     komendy: user:create-admin, notes:assign-owner, attachments:move-to-private, audit:prune
  Http/Controllers/     NoteController, AttachmentController, Auth/*, Admin/UserController
  Http/Middleware/      EnsureAccountActive (account.active), EnsureRole (role:student|admin)
  Models/               User, Note, Attachment, AccountBlock, AuditLog
  Policies/             NotePolicy, AttachmentPolicy – kto może czytać i zmieniać notatki
  Services/             AuditLogger, AccountBlockService
database/migrations/    schemat bazy (zgodny z ERD w Części 2)
resources/views/        widoki Blade (notes, auth, admin, errors)
routes/web.php          trasy HTTP (API-01 … API-22, Część 2 rozdz. 6)
routes/console.php      harmonogram zadań (audit:prune)
storage/app/private/    załączniki – NIE są dostępne z internetu
tests/Feature/          53 testy funkcjonalne
```

## 🛠️ Przydatne komendy

| Komenda | Do czego służy |
|---------|----------------|
| `php artisan test` | uruchamia wszystkie testy |
| `php artisan migrate:fresh --seed` | czyści lokalną bazę i ładuje dane demo od nowa |
| `php artisan user:create-admin admin@uczelnia.pl` | tworzy administratora (hasło podawane interaktywnie, min. 12 znaków) |
| `php artisan schedule:work` | lokalnie uruchamia harmonogram zadań (w produkcji: cron) |
| `php artisan route:list --except-vendor` | lista tras aplikacji |
| `php artisan about` | wersje PHP/Laravela, środowisko, sterowniki |

## 🚀 Wdrożenie produkcyjne

Środowisko docelowe: Ubuntu 24.04 LTS, Nginx + PHP-FPM 8.3, PostgreSQL 16, cron, supervisor. Pełna procedura z weryfikacją i wycofaniem wersji (rollback): **Część 3 dokumentacji, rozdz. 6**. Najważniejsze różnice względem środowiska lokalnego: `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=pgsql`, `SESSION_SECURE_COOKIE=true`, `LOG_STACK=daily`.

## 🐞 Zgłaszanie problemów

Zgłoszenia przez **GitHub Issues** tego repozytorium: opisz kroki, oczekiwany i faktyczny wynik, wersję (stopka strony lub `CHANGELOG.md`), przeglądarkę oraz fragment `storage/logs/laravel.log` z chwili błędu – **bez haseł i danych osobowych**. Problemy bezpieczeństwa zgłaszaj bezpośrednio autorowi (nie w publicznym zgłoszeniu).

## 👤 Autor

Bartosz Jojko – Akademia Śląska, Informatyka (Aplikacje Mobilne i Platformy Internetowe), seminarium projektowe 2026.
