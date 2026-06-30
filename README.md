# 📒 Manager Notatek Studenta

Prosta aplikacja webowa do zarządzania notatkami studenckimi, napisana w **Laravel 13** z bazą **SQLite**. Pozwala dodawać notatki z przedmiotem, priorytetem, terminem i statusem, a także **załączać do nich pliki** (np. własne notatki w PDF) do pobrania.

Projekt demonstruje: wzorzec **MVC**, **routing**, **kontrolery**, **modele Eloquent**, **migracje**, **relacje 1:N**, **walidację**, **CRUD**, **upload plików** oraz **testy automatyczne**.

---

## ✨ Funkcjonalności

- ✅ Lista notatek (posortowana od najnowszych)
- ✅ Dodawanie, edycja, usuwanie i podgląd notatki (pełny CRUD)
- ✅ Priorytet: niski / średni / wysoki (kolorowe badge)
- ✅ Status: aktywna / zakończona (kolorowe badge)
- ✅ Termin (np. data kolokwium lub oddania zadania)
- ✅ Wyszukiwanie po tytule
- ✅ Filtrowanie po przedmiocie, priorytecie i statusie
- ✅ **Załączniki** — wgrywanie wielu plików do notatki i pobieranie ich
- ✅ Komunikaty o sukcesie i walidacja danych z polskimi komunikatami

---

## 🛠️ Technologie

| Element | Wersja / opis |
|---------|---------------|
| PHP | 8.2+ (testowane na 8.5) |
| Laravel | 13.x |
| Baza danych | SQLite (lokalny plik) |
| Frontend | Blade + czysty CSS (bez frameworków JS) |
| Testy | PHPUnit (SQLite in-memory) |

---

## 📋 Wymagania

- **PHP 8.2+** z włączonymi rozszerzeniami: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `tokenizer`
- **Composer**

> Jak sprawdzić włączone rozszerzenia: `php -m`. Brakujące włącza się w `php.ini`, odkomentowując linie `extension=nazwa`.

---

## 🚀 Instalacja

```bash
# 1. Wejdź do katalogu projektu
cd manager-notatek

# 2. Zainstaluj zależności
composer install

# 3. Skopiuj plik środowiskowy i wygeneruj klucz aplikacji
#    (jeśli plik .env już istnieje, pomiń pierwszą linię)
cp .env.example .env
php artisan key:generate

# 4. Utwórz plik bazy SQLite
#    Windows PowerShell:
New-Item -ItemType File database/database.sqlite
#    Linux / macOS:
#    touch database/database.sqlite

# 5. Uruchom migracje i wypełnij bazę przykładowymi notatkami
php artisan migrate --seed
```

W pliku `.env` połączenie z bazą powinno wyglądać tak:

```env
DB_CONNECTION=sqlite
```

(pozostałe linie `DB_*` mogą być zakomentowane — Laravel użyje pliku `database/database.sqlite`).

---

## ▶️ Uruchomienie

```bash
php artisan serve
```

Następnie otwórz w przeglądarce:

```
http://127.0.0.1:8000
```

Strona główna przekieruje na listę notatek (`/notes`). Serwer zatrzymasz skrótem `Ctrl + C`.

---

## 🧪 Testy

Projekt zawiera **16 testów automatycznych** (CRUD notatek, walidacja, wyszukiwanie, filtrowanie oraz pełna obsługa załączników). Testy działają na bazie SQLite w pamięci — **nie ruszają Twojej lokalnej bazy**.

```bash
php artisan test
```

Pliki testów:
- `tests/Feature/NoteTest.php` — operacje na notatkach
- `tests/Feature/AttachmentTest.php` — upload, pobieranie i usuwanie plików

---

## 🗂️ Struktura projektu (kluczowe pliki)

```
manager-notatek/
├── app/
│   ├── Http/Controllers/
│   │   ├── NoteController.php          # CRUD notatek + obsługa uploadu
│   │   └── AttachmentController.php    # pobieranie i usuwanie plików
│   └── Models/
│       ├── Note.php                    # model notatki (hasMany attachments)
│       └── Attachment.php              # model załącznika (belongsTo note)
├── database/
│   ├── database.sqlite                 # plik bazy
│   ├── migrations/
│   │   ├── ..._create_notes_table.php
│   │   └── ..._create_attachments_table.php
│   └── seeders/DatabaseSeeder.php      # przykładowe notatki
├── public/css/style.css                # style aplikacji
├── resources/views/
│   ├── layouts/app.blade.php           # layout + navbar
│   └── notes/
│       ├── index.blade.php             # lista + filtry + wyszukiwarka
│       ├── create.blade.php
│       ├── edit.blade.php
│       ├── show.blade.php
│       └── _form.blade.php             # wspólny formularz (partial)
├── routes/web.php                      # routing
└── tests/Feature/                      # testy automatyczne
```

---

## 🧱 Model danych

### Tabela `notes`
| Pole | Typ | Opis |
|------|-----|------|
| id | bigint | klucz główny |
| title | string | tytuł |
| subject | string | przedmiot |
| content | text (null) | treść |
| priority | enum | `niski` / `sredni` / `wysoki` |
| due_date | date (null) | termin |
| status | enum | `aktywna` / `zakonczona` |
| created_at / updated_at | timestamp | znaczniki czasu |

### Tabela `attachments` (relacja 1:N — notatka ma wiele załączników)
| Pole | Typ | Opis |
|------|-----|------|
| id | bigint | klucz główny |
| note_id | bigint (FK) | powiązana notatka (kasowanie kaskadowe) |
| original_name | string | oryginalna nazwa pliku |
| path | string | ścieżka pliku na dysku `public` |
| mime_type | string (null) | typ MIME |
| size | bigint (null) | rozmiar w bajtach |

---

## 📎 Jak działają załączniki

- Pliki są zapisywane w `storage/app/public/attachments/` pod losowymi nazwami (bezpieczeństwo), a pobierane pod oryginalną nazwą.
- Pobieranie odbywa się przez kontroler (`Storage::download`), więc **nie trzeba** uruchamiać `php artisan storage:link`.
- Dozwolone formaty: `pdf, doc(x), xls(x), ppt(x), txt, jpg, png, gif, zip, rar`. Limit: **10 MB / plik**.
- Usunięcie notatki kasuje też wszystkie jej pliki (z bazy i z dysku).

---

## ❗ Najczęstsze problemy

| Problem | Rozwiązanie |
|---------|-------------|
| `could not find driver` | Włącz `extension=pdo_sqlite` i `extension=sqlite3` w `php.ini` |
| `database file does not exist` | Utwórz plik `database/database.sqlite` |
| `no such table: notes` | Uruchom `php artisan migrate` |
| `419 Page Expired` przy zapisie | Brak `@csrf` w formularzu (w projekcie jest wszędzie dodany) |
| Biała strona / 500 po edycji `.env` | `php artisan config:clear` i `php artisan cache:clear` |
| Port 8000 zajęty | `php artisan serve --port=8001` |

---

## 🔮 Pomysły na wersję 2.0

- Logowanie użytkowników (Laravel Breeze) i przypisanie notatek do konta
- Kategorie/przedmioty jako osobna tabela z relacją
- Paginacja listy notatek
- Miniatury dla załączników graficznych
- Powiadomienia e-mail o zbliżających się terminach
- Eksport notatek do PDF / CSV

---

## 📄 Licencja

Projekt edukacyjny (studencki). Możesz go dowolnie wykorzystywać i modyfikować.
