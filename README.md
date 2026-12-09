# HexTavern

Strona oferuje darmowe tworzenie lobby do sesji online w gry TTRPG (Tabletop Role-Playing Game). Pozwala na posiadanie lobby gdzie widoczne są rzuty kości wszystkich graczy i dm-a (Dungeon Master), gracze mogą również zobaczyć podstawowe statystyki swoich kompanów, a dm ma możliwość pełnego wglądu w karty postaci bądź swoje notatki.

## Funkcje

| Obszar | Co robi |
|---|---|
| Strona startowa | Wybór ścieżki gracza lub Dungeon Mastera (DM). |
| Dołączanie do lobby | Gracze dołączają prawdziwym kodem pokoju z bazy (`HEX-XXXXXX`) i nickiem bez zakładania konta. |
| Konto DM-a i bezpieczeństwo | Rejestracja i logowanie oparte na PostgreSQL (`password_hash`/`password_verify`), odzyskiwanie hasła, bezpieczne ciasteczko sesyjne (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`), ochrona CSRF (`csrf_token` / `X-CSRF-Token`) oraz RBAC z kontrolą własności zasobów i widokiem `403`. |
| Sesja i interfejs | Rozróżnienie ról (`admin` / `dm` / `guest`) w menu użytkownika oraz przełącznik motywu (ciemny / jasny). |
| Menedżer kampanii | Lista kampanii z PostgreSQL izolowana per DM (pełny podgląd z etykietą właściciela dla `admin`), formularz tworzenia kampanii (`Forge New Campaign`) z generowaniem unikalnych kodów `HEX-XXXXXX`, data ostatniej rozgrywki i kopiowanie kodu pokoju. |
| Stół do rozgrywki | Widok sesji z listą graczy z bazy, rzutami kośćmi, notatkami DM-a oraz pływającym oknem karty postaci. |
| Karty postaci (Scrolls) | Lista kart DM-a z tworzeniem i usuwaniem oraz pełna 5-zakładkowa karta w konwencji *CWD* (edycja, bronie, zdolności z licznikami, zaklęcia, upload portretu i ostrzeżenie przed niezapisanym wyjściem). |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (własne MVC, Composer PSR-4) |
| Frontend | HTML, CSS, Vanilla JS |
| Serwer HTTP | Nginx |
| Baza danych | PostgreSQL 16, PDO |
| Konteneryzacja i narzędzia | Docker Compose (Mailpit, pgAdmin) |

## Architektura

Aplikacja korzysta z lekkiego, autorskiego modelu MVC bez zewnętrznego frameworka PHP — logika żądań jest rozdzielona między router, cienkie kontrolery, warstwę modeli DAO i repozytoriów PDO oraz szablony widoków w `public/views/`:

```text
Przeglądarka -> Nginx -> public/index.php -> Routing -> Controller -> Repository / Model (DAO) / PostgreSQL -> View
```

## Szybki start

1. Sklonuj repozytorium:

```bash
git clone https://github.com/MrKacper828/HexTavern.git
cd HexTavern
```

2. Przed uruchomieniem utwórz lokalny plik `.env` na podstawie szablonu `.env.example` i uzupełnij własne dane dostępowe (plik `.env` jest ignorowany przez Git i nie należy go nigdzie udostępniać):

```bash
cp .env.example .env
```

3. Pierwsze uruchomienie (budowanie kontenerów):

```bash
docker compose up --build -d
docker compose exec php composer dump-autoload
```

Codzienne uruchamianie i zatrzymywanie bez ponownego budowania obrazów:

```bash
docker compose up -d
docker compose stop
```

Adresy lokalne (domyślne porty):
- Aplikacja: http://localhost:8080
- Mailpit: http://localhost:8025
- pgAdmin: http://localhost:5050

## Baza danych

- **Inicjalizacja:** skrypty startowe w `docker/db/init/` (`001_create_users.sql`, `002_create_campaigns.sql`, `003_seed_demo.sql`, `004_create_characters.sql`, `005_seed_characters.sql`) wykonują się automatycznie przy pierwszym starcie, gdy wolumen `pg-data` jest pusty. Tabela `users` posiada unikalne indeksy `LOWER(email)` i `LOWER(username)`, a `003_seed_demo.sql` zasila bazę kontami demo z hashami `PASSWORD_BCRYPT`. Lokalny reset bazy od zera (uwaga: usuwa dane wolumenu): `docker compose down -v && docker compose up --build -d`.
- **Schemat kart postaci (3NF):** 4 relacyjne tabele (`characters`, `character_weapons`, `character_features`, `character_spells`) powiązane kluczami obcymi `ON DELETE CASCADE`, obsługiwane transakcyjnie przez `src/Repository/CharacterRepository.php`.
- **Połączenie w PHP:** singleton `src/Database.php` (`App\Database`) udostępnia współdzielone połączenie PDO konfigurowane przez zmienne środowiskowe z `.env`, a bazowa klasa `src/Repository/Repository.php` przyjmuje opcjonalne `PDO` w konstruktorze.
- **Podgląd w pgAdmin:** `http://localhost:5050` — serwer z hostem `db`, portem `5432` oraz danymi `POSTGRES_DB` / `POSTGRES_USER` / `POSTGRES_PASSWORD` z `.env`.

## Struktura projektu

- `public/` — punkt wejścia (`index.php`), widoki (`views/`, w tym `campaign-create.html.php` i `forbidden.html.php`), style (`css/`), skrypty (`js/`) oraz katalog wgrywanych portretów (`uploads/avatars/`).
- `src/` — router (`Routing.php`), połączenie PDO (`Database.php`), warstwa modeli DAO (`Model/`: `User`, `Campaign`, `Character`, `CharacterWeapon`, `CharacterFeature`, `CharacterSpell`), repozytoria (`Repository/`: `UserRepository`, `CampaignRepository`, `CharacterRepository`), serwisy (`Service/`, m.in. `AvatarUploader`) oraz kontrolery (`controllers/`).
- `docker/` — konfiguracja obrazów Nginx, PHP-FPM i PostgreSQL oraz startowe skrypty SQL (`db/init/`).
- `docker-compose.yaml`, `.env.example`, `composer.json` — definicje usług kontenerowych, szablon zmiennych środowiskowych oraz autoloading PSR-4.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Kacper Korpacki
