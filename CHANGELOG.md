# Changelog

Wszystkie istotne zmiany w projekcie są opisane w tym pliku.
Format: [Keep a Changelog](https://keepachangelog.com/pl/1.1.0/), wersjonowanie: [SemVer](https://semver.org/lang/pl/).
Identyfikatory RF / RNF / API / ADR odnoszą się do dokumentacji projektowej (części 1–3).

## [Nieopublikowane] – plan wersji 2.0

### Do zrobienia
- Przypomnienia e-mail o terminie (RF-13): komenda `reminders:dispatch`, `SendReminderJob`, `ReminderMail`, tabela `reminders`, ustawienia konta (API-18, API-19).
- Udostępnianie notatek w trybie tylko do odczytu (RF-14): tabela `note_shares`, API-16, API-17.
- Eksport listy notatek do CSV (RF-15): API-13.

## [1.1.0] – 2026-12-13

### Dodane
- Konta użytkowników: rejestracja (RF-01), logowanie i wylogowanie (RF-02); hasła jako skrót bcrypt.
- Ograniczenie prób logowania: 5 nieudanych prób na adres e-mail → blokada na 15 min.
- Role `student` i `admin` (middleware `role:*`), administrator tworzony komendą `php artisan user:create-admin`.
- Każda notatka ma właściciela (`notes.user_id`); student widzi i zmienia wyłącznie własne notatki i załączniki – pozostałe żądania kończą się kodem 403 (RNF-03, `NotePolicy`, `AttachmentPolicy`).
- Panel administratora `/admin/users`: lista kont, blokowanie z powodem i odblokowywanie (RF-16); blokada natychmiast unieważnia sesje użytkownika (middleware `account.active`).
- Log audytowy `audit_logs` (logowania, odmowy dostępu 403, zmiany statusu notatek, usunięcia, blokady) z retencją 12 miesięcy (`php artisan audit:prune`, codziennie o 02:30).
- Stronicowanie listy notatek po 20 pozycji (RF-04); licznik „strona X z Y”.
- Polskie strony błędów 403, 404, 419, 429, 500, 503 bez szczegółów technicznych.
- Komendy migracji danych z wersji 1.0: `notes:assign-owner`, `attachments:move-to-private`.
- Fabryki modeli (`UserFactory`, `NoteFactory`) i seeder z kontami demonstracyjnymi (blokowany w produkcji).
- 38 nowych testów (łącznie 53): `AuthTest`, `AuthorizationTest`, `AdminTest`, `NoteListTest`, `ConsoleCommandsTest`.
- `README.md` z instrukcją szybkiego uruchomienia, `.env.example` z opisem zmiennych, ten `CHANGELOG.md`.

### Zmienione
- Załączniki zapisywane na prywatnym dysku `local` (`storage/app/private`) zamiast `public` – brak publicznego adresu pliku (RNF-04, ADR-03); typ MIME wykrywany z zawartości pliku.
- Wyszukiwanie po tytule nie rozróżnia wielkości liter, jednakowo w SQLite i PostgreSQL (Z-03).
- Zapis notatki i jej plików w jednej transakcji; przy błędzie zapisane pliki są usuwane.
- Strefa czasowa aplikacji: `Europe/Warsaw`; język: polski.
- Zależności przeliczone dla PHP 8.3 (`config.platform.php = 8.3.0`): Laravel 13.46, Symfony 7.4.

### Naprawione
- `composer install` kończył się błędem na PHP 8.3 (Ubuntu 24.04 LTS), bo `composer.lock` zawierał pakiety Symfony 8.1 wymagające PHP ≥ 8.4.1, mimo deklaracji `"php": "^8.3"`.
- Świeży klon repozytorium kończył się błędem „Please provide a valid cache path”, ponieważ `.gitignore` wykluczał całe katalogi `storage/app/` i `storage/framework/`.
- Pasek nawigacji nie zawijał się na ekranach o szerokości 360 px (poziome przewijanie o 111 px, RNF-07).
- Plik prywatny (`local`) mógł być serwowany przez wbudowaną trasę frameworka (`'serve' => true`) – wyłączone.

### Bezpieczeństwo
- Wszystkie trasy notatek i załączników wymagają zalogowania; wcześniej każdy mógł czytać, zmieniać i usuwać wszystkie notatki.

## [1.0.0] – 2026-06-30

### Dodane
- CRUD notatek (tytuł, przedmiot, treść, priorytet, status, termin) z walidacją i polskimi komunikatami.
- Wyszukiwanie po tytule i filtry: przedmiot, priorytet, status.
- Załączniki: wiele plików do 10 MB na notatkę, pobieranie pod oryginalną nazwą, usuwanie.
- 15 testów funkcjonalnych PHPUnit (`NoteTest`, `AttachmentTest`).
