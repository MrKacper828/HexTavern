# HexTavern

Strona oferuje darmowe tworzenie lobby do sesji online w gry TTRPG (Tabletop Role-Playing Game). Pozwala na posiadanie lobby gdzie widoczne są rzuty kości wszystkich graczy i dm-a (Dungeon Master), gracze mogą również zobaczyć podstawowe statystyki swoich kompanów, a dm ma możliwość pełnego wglądu w karty postaci bądź swoje notatki.

## Funkcje

| Obszar | Co robi |
|---|---|
| Strona startowa | Wybór ścieżki gracza lub Dungeon Mastera (DM). |
| Dołączanie do lobby | Gracze dołączają prawdziwym kodem pokoju z bazy (`HEX-XXXXXX`) i nickiem bez zakładania konta. |
| Konto DM-a i bezpieczeństwo | Rejestracja z weryfikacją 6-cyfrowym kodem z maila, logowanie na PostgreSQL, prawdziwy reset hasła 6-cyfrowym kodem, bezpieczne ciasteczko sesyjne, CSRF, RBAC z kontrolą własności (`403`) oraz szczelna blokada zawieszonych kont przy logowaniu i w aktywnych sesjach. |
| Sesja i interfejs | Rozróżnienie ról (`admin` / `dm` / `guest`) w menu użytkownika, przełącznik motywu (ciemny / jasny), pełne tłumaczenia PL / EN oraz automatyczny cache-busting lokalnych zasobów CSS/JS. |
| Menedżer kampanii | Lista kampanii z PostgreSQL izolowana per DM (pełny podgląd z etykietą właściciela dla `admin`), odznaka statusu pokoju (`Open` / `Locked`), formularz tworzenia kampanii z generowaniem unikalnych kodów `HEX-XXXXXX`, data ostatniej rozgrywki (`d M Y`) i kopiowanie kodu pokoju. |
| Stół do rozgrywki | Trwały stół w PostgreSQL przez Fetch API: serwerowe rzuty kośćmi, notatki DM-a, blokada lobby, zakładki `Party` / `Guests` z podglądem obecności i wypraszaniem gości, synchronizacja na żywo graczy (HP/DEF/portret) i rzutów, pływająca karta postaci oraz godziny w lokalnej strefie czasowej przeglądarki. |
| Panel administratora | Zarządzanie kontami przez REST API, statystyki kont, blokada samoblokady/samousunięcia oraz ochrona DM-ów z aktywnymi kampaniami. |
| Karty postaci (Scrolls) | Lista kart DM-a z tworzeniem i usuwaniem oraz pełna 5-zakładkowa karta w konwencji *CWD* (edycja, bronie, zdolności z licznikami, zaklęcia, upload portretu i ostrzeżenie przed niezapisanym wyjściem). |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (własne MVC, Composer PSR-4, PHPMailer) |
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

- **Inicjalizacja:** skrypty startowe w `docker/db/init/` (`001_create_users.sql`, `002_create_campaigns.sql`, `003_seed_demo.sql`, `004_create_characters.sql`, `005_seed_characters.sql`, `006_create_auth_verification_tables.sql`, `007_create_session_data_tables.sql`, `008_add_users_is_blocked.sql`, `009_add_campaigns_is_locked.sql`, `010_create_guest_sessions.sql`) wykonują się automatycznie przy pierwszym starcie, gdy wolumen `pg-data` jest pusty. Tabela `users` posiada unikalne indeksy `LOWER(email)` i `LOWER(username)` oraz kolumnę `is_blocked`, tabela `campaigns` posiada flagę `is_locked`, a `003_seed_demo.sql` zasila bazę kontami demo z hashami `PASSWORD_BCRYPT`.
- **Aktualizacja istniejącej bazy:** nowe skrypty SQL na działającym wolumenie `pg-data` można zaaplikować bez utraty danych poleceniem `Get-Content -Raw 'docker/db/init/010_create_guest_sessions.sql' | docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"'` (analogicznie dla `007`–`009`; w bash: `docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/init/010_create_guest_sessions.sql`). Lokalny reset bazy od zera (uwaga: usuwa dane wolumenu): `docker compose down -v && docker compose up --build -d`.
- **Schemat kart postaci (3NF), stołu gry i weryfikacji:** 4 relacyjne tabele kart (`characters`, `character_weapons`, `character_features`, `character_spells` z `ON DELETE CASCADE`, transakcje w `CharacterRepository.php`), 3 tabele sesji (`dice_rolls` z `JSONB`, `dm_notes` z `CHECK` na 4 zakładki i `UNIQUE (campaign_id, tab_key)` + trigger `trg_dice_rolls_update_last_played` aktualizujący `campaigns.last_played_at` maksymalnie raz dziennie UTC, oraz `guest_sessions` śledząca aktywne sesje gości przez hash SHA-256 tokenu z `ON DELETE CASCADE` na `campaigns` i `ON DELETE SET NULL` na `characters`) oraz 2 tabele weryfikacyjne (`pending_registrations` z `UNIQUE (LOWER(email))` oraz `password_reset_tokens` z `ON DELETE CASCADE` na `users`).
- **Połączenie w PHP:** singleton `src/Database.php` (`App\Database`) udostępnia współdzielone połączenie PDO konfigurowane przez zmienne środowiskowe z `.env`, a bazowa klasa `src/Repository/Repository.php` przyjmuje opcjonalne `PDO` w konstruktorze.
- **Podgląd w pgAdmin:** `http://localhost:5050` — serwer z hostem `db`, portem `5432` oraz danymi `POSTGRES_DB` / `POSTGRES_USER` / `POSTGRES_PASSWORD` z `.env`.

## Poczta SMTP (Mailpit) i zadanie CRON

- **Konfiguracja SMTP:** zmienne `APP_URL`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM` oraz `MAIL_FROM_NAME` znajdują się w `.env.example`. W `docker-compose.yaml` mają one domyślne wartości pod lokalnego Mailpita (`mailpit:1025`, `MAIL_ENCRYPTION=none`), więc poczta działa lokalnie bez dodatkowej edycji `.env`.
- **Podgląd wysłanych maili:** `http://localhost:8025` (kody weryfikacyjne rejestracji, maile powitalne oraz kody resetu hasła). Awaria Mailpit jest obsługiwana łagodnie — szczegóły SMTP trafiają wyłącznie do `error_log()`, a użytkownik dostaje bezpieczny komunikat.
- **Sprzątanie wygasłych kodów i nieaktywnych sesji gości (CRON):** idempotentny skrypt CLI `bin/cleanup-expired-tokens.php` usuwa wygasłe wpisy z `pending_registrations`, wygasłe/zużyte wpisy z `password_reset_tokens` oraz przestarzałe wpisy z `guest_sessions` (>24 h po wyproszeniu/wyjściu lub >7 dni bezczynności), dopisując timestamp UTC i liczbę usuniętych wierszy do ignorowanego przez Git pliku `var/log/cleanup-expired-tokens.log`.
- **Ręczne uruchomienie testowe:**

```bash
docker compose exec -T php php bin/cleanup-expired-tokens.php
```

- **Przykładowy wpis `crontab` (co 15 minut):**

```cron
*/15 * * * * docker compose -f /sciezka/do/HexTavern/docker-compose.yaml exec -T php php bin/cleanup-expired-tokens.php
```

## Struktura projektu

- `bin/` — skrypty CLI (m.in. `cleanup-expired-tokens.php` dla CRON-a).
- `public/` — punkt wejścia (`index.php`), widoki (`views/`, w tym `verify-email.html.php`, `campaign-create.html.php`, `admin-users.html.php`, `forbidden.html.php`, `not-found.html.php`, `server-error.html.php`), style (`css/`, w tym `admin_users.css`), skrypty (`js/`, w tym `admin-users.js`) oraz katalog wgrywanych portretów (`uploads/avatars/`).
- `src/` — router (`Routing.php`), połączenie PDO (`Database.php`), modele DAO (`Model/`: `User`, `Campaign`, `GuestSession`, `Character`, `CharacterWeapon`, `CharacterFeature`, `CharacterSpell`, `DiceRoll`, `DmNote`, `PendingRegistration`, `PasswordResetToken`), repozytoria (`Repository/`: `UserRepository`, `CampaignRepository`, `GuestSessionRepository`, `CharacterRepository`, `DiceRollRepository`, `DmNoteRepository`, `PendingRegistrationRepository`, `PasswordResetTokenRepository`), serwisy (`Service/`: `AvatarUploader`, `LoginRateLimiter`, `MailService`, `Translator`, `VerificationCodeService`) oraz kontrolery (`controllers/`: `AppController`, `DefaultController`, `SecurityController`, `CampaignController`, `GameTableController`, `CharacterController`, `AdminUserController`).
- `translations/` — słowniki tłumaczeń EN/PL (`en.php`, `pl.php`; domyślny język `en`, przełącznik `PL / EN` przez `POST /locale`.
- `docker/` — konfiguracja obrazów Nginx, PHP-FPM i PostgreSQL oraz startowe skrypty SQL (`db/init/`).
- `docker-compose.yaml`, `.env.example`, `composer.json` — definicje usług kontenerowych, szablon zmiennych środowiskowych oraz zależności/autoloading PSR-4.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Kacper Korpacki
