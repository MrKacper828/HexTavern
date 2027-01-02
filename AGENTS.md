# AGENTS.md

Przewodnik dla agentów AI pracujących w repozytorium **HexTavern** (PHP 8.3 + własne MVC/DAO + PostgreSQL 16 + PHPMailer + Docker + Vanilla JS). Czytaj razem z `README.md` i potwierdzaj stan funkcji w plikach przed zmianą. Jeśli plik zostanie obcięty w kontekście startowym, doczytaj jego końcówkę narzędziem `read_file`.

## Workflow współpracy i Git

- **Plan przed kodem:** przy każdym nowym zadaniu najpierw przedstaw plan zmian (baza danych, kontrolery, widoki, CSS/JS) oraz podział na małe, atomowe, nienakładające się commity — nie edytuj plików przed akceptacją użytkownika.
- **Git po stronie użytkownika:** agent nie wykonuje `git add`, `git commit`, `git branch` ani `git checkout`. Po zakończeniu prac podsumowuje zmienione pliki, wypisuje gotowe komendy `git add` + `git commit` oraz instrukcję testu lokalnego.
- **Nazwy commitów:** wyłącznie prefiksy `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:` — **bez** scopów w nawiasach (np. bez `feat(campaigns):`) i **bez** prefiksu `style:`.
- **Ustalenia UI:** stopka w `public/views/layout.html.php` zachowuje układ (etykiety tłumaczone przez `footer.*`); środkową nawigację przekazuj przez `$navbarContent`; wszystkie etykiety UI, API, maili i JS tłumacz przez `Translator` (`translations/en.php` + `translations/pl.php`, zero HTML w słownikach, `data-i18n` + `window.HexTavernI18n` w JS); w CSS wyłącznie jednostki względne (`rem`, `%`, `vh`, `vw` — zero `px`, także w `@media`); wspieraj motyw ciemny i `[data-theme="light"]`; zero stylów inline i inline `<script>` (poza skryptem anty-FOUC motywu w `<head>` w `layout.html.php`).

## Bezpieczeństwo i zasady dla agentów AI

- Nie odczytuj ani nie commituj sekretów z `.env`. Nie edytuj plików w `vendor/`.
- Nie wykonuj destrukcyjnych poleceń (np. `docker compose down -v`) bez zgody użytkownika.
- Wszystkie dane z bazy lub od użytkownika escapuj w HTML: `htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8')`.
- Nie loguj haseł, tokenów ani 6-cyfrowych kodów weryfikacyjnych (ani w `$_SESSION`, ani w `error_log()`).
- Przed edycją sprawdź `git status`; nie cofaj zmian użytkownika. Wprowadzaj najmniejszą spójną zmianę, bez refaktoryzacji i nowych zależności bez zgody.
- Trzymaj ścisły rozdział MVC (cienki kontroler, brak SQL w kontrolerach/widokach, brak HTML w repozytoriach/modelach). Na końcu pokaż `git diff` i wykonaną weryfikację.

## Weryfikacja zmian i uruchamianie (Docker)

- Start po zmianach `Dockerfile` / `nginx.conf`: `docker compose up --build -d`; codziennie: `docker compose up -d` / `docker compose stop`.
- Porty lokalne (`.env`): aplikacja `http://localhost:8080` (`APP_PORT`), Mailpit `http://localhost:8025` (`MAILPIT_PORT`), pgAdmin `http://localhost:5050` (`PGADMIN_PORT`), PostgreSQL `5433` (`POSTGRES_PORT`).
- Brak obecnie skonfigurowanych testów automatycznych — po każdej zmianie wykonaj:
  - `docker compose exec -T php php -l ścieżka/do/pliku.php` dla każdego zmienionego pliku PHP,
  - `node --check public/js/<plik>.js` dla każdego zmienionego pliku JS,
  - `docker compose exec -T php composer dump-autoload` przy dodaniu/przeniesieniu klas,
  - test CRON: `docker compose exec -T php php bin/cleanup-expired-tokens.php`,
  - sprawdzenie poprawnej trasy, błędnych danych, odpowiedzi `404` / logów (`docker compose logs`) oraz braku jednostek `px` w CSS.
- Instalacja brakującego `vendor/`: `docker compose run --rm php composer install`.

## Konwencje implementacji

- `declare(strict_types=1)` oraz ścisłe typy parametrów, zwrotów i właściwości we wszystkich plikach PHP.
- `PascalCase` dla klas, `camelCase` dla metod i zmiennych; nazwy techniczne po angielsku.
- Jeden kontroler = jeden spójny obszar; dane do widoku przekazuj jawnie w drugim argumencie `render()`.
- Nie używaj globalnego stanu ani `$_GET`/`$_POST`/`$_SERVER` poza warstwą wejścia/kontrolera.
- Repository (`src/Repository/*`): wyłącznie SQL/PDO (`prepare()` + typowane `bindValue()`, `ATTR_EMULATE_PREPARES => false`) i mapowanie na `src/Model/*`. Model (`src/Model/*`): wyłącznie dane domenowe i logika biznesowa (bez etykiet UI).
- CSS: korzystaj ze zmiennych `:root` w `style.css` (`--color-brand`, `--color-surface`, `--color-background`, `--space-1`, `--radius`, `--font1`); komunikaty błędów formularzy przez `.form-errors` / `.form-error-item`, ostrzeżenia przez `.form-warning`, flashe przez `.form-flash`.
- Nie umieszczaj logiki ani sekretów w `public/` (document root Nginx).

## Architektura MVC, DI, Sesje, CSRF i RBAC

Przepływ: `przeglądarka -> Nginx -> public/index.php -> Routing -> Controller -> Repository/Model/Service -> View (layout.html.php + szablon)`.

- **Front Controller (`public/index.php`):** autoloader Composera, globalny `set_exception_handler` (loguje wyjątek + stack trace przez `error_log()`, zwraca JSON `500` dla AJAX lub `DefaultController::serverError()`, szczegóły tylko przy `APP_DEBUG=true`), leniwe fabryki DI (`registerControllerFactory()`) ze współdzielonym `PDO` z `Database::getInstance()`, rejestracja tras (`get`, `post`, `patch`, `delete`) oraz fallback `404` (`DefaultController::notFound()`).
- **Router (`src/Routing.php`):** dopasowuje metodę HTTP (`GET`/`POST`/`PATCH`/`DELETE`) i ścieżkę; parametry `{id}` rzutuje na `int` (`(?P<id>\d+)`). Zero logiki biznesowej w routerze.
- **Controller (`src/controllers/*`, `App\Controller`):** dziedziczy po `AppController`; zależności wstrzykiwane przez konstruktor (`UserRepository`, `GuestSessionRepository`, `LoginRateLimiter`, `PendingRegistrationRepository`, `PasswordResetTokenRepository`, `VerificationCodeService`, `MailService`, `CampaignRepository`, `CharacterRepository`, `DiceRollRepository`, `DmNoteRepository`, `AvatarUploader`). Formularze rozdzielone na `GET` i `POST` (PRG z `303 See Other`).
- **Sesje i role (`AppController`):** `ensureSession()` (`session.use_strict_mode=1`, `lifetime=0`, `httponly=true`, `samesite='Lax'`, dynamiczne `secure` z `isHttpsRequest()`; `applySessionCookieLifetime()` wydłuża cookie na 7 dni przy `Remember this device`, `session.gc_maxlifetime=604800`). Role w `$_SESSION['user']`: `dm`, `admin` (pełny podgląd kampanii + `/admin/users`), `guest` (kod pokoju, `campaign_id`, `character_id`). `render()` przekazuje globalnie `$isLoggedIn`, `$userRole`, `$userName`, `$guestCampaignId`, `$csrfToken`, `$isAdmin`, `$assetUrl` (`?v=<filemtime>`), `$currentLang` (`en`/`pl`), `$currentUri`, `$t`, `$tc`, `$jsI18n`.
- **Helpery bezpieczeństwa w `AppController`:**
  - `csrfToken()` / `isCsrfTokenValid()` / `verifyCsrfOrFail(bool $asJson)` — `hash_equals()` z `$_POST['csrf_token']` lub `HTTP_X_CSRF_TOKEN` (`<meta name="csrf-token">`, ukryte pola formularzy, `X-CSRF-Token` w JS), błąd → `403`.
  - `getCurrentUserId()`, `isDmOrAdmin()`, `isAdmin()`, `canManageCampaign()`, `getClientIp()`, `formatPlayerSubtitle()`, `assetUrl()`.
  - `sendNoStoreHeaders()` / `requireAuthenticated(bool $asJson)` — `401` (JSON/POST) lub `/login` (GET) + `Cache-Control: no-store`; dla `dm`/`admin` weryfikuje `users.is_blocked` (`resetSessionForLoginRedirect()`, JSON `403` + `session_revoked: true, redirect_url: '/login'`); dla `guest` weryfikuje `guest_sessions` (SHA-256 `guest_token`, throttling `last_seen_at`, kick → `403` + `/campaigns/join` z `join_warning`).
  - `requireDm(bool $asJson)` (`dm`/`admin`), `requireAdmin(bool $asJson)` (`403` dla `dm`/`guest`), `destroyCurrentSession()`, `resetSessionWithFlash()`, `resetSessionForLoginRedirect()`.
  - `redirectIfAuthenticated()` — blokuje `/login`, `/register`, `/verify-email`, `/verify-email/resend`, `/forgot-password`, `/reset-password`, `/campaigns/join` przy aktywnej sesji (weryfikując `is_blocked` oraz aktywność `guest_sessions`).
  - `getGuestCharacterId()` / `setGuestCharacterId()` / `resolveGuestCharacterId()`, `setFlash()` / `pullFlash()`, `jsonResponse()`, `noContent()` (`204`), `rememberLastDmCampaignId()` / `getLastDmCampaignId()`.
- **RBAC:** `dm` widzi i zarządza wyłącznie własnymi kampaniami (`403` dla cudzych); `admin` ma dostęp do wszystkich oraz panelu `/admin/users` i `/api/users` (`422` dla samoblokady/samousunięcia, `409` przy `ON DELETE RESTRICT`); `guest` wchodzi tylko do swojego pokoju i edytuje tylko własną kartę (`quickShow()` i `/state` filtrują prywatne pola).
- **View (`public/views/*.html.php`):** `render()` buforuje widok do `$content` i dołącza `layout.html.php`; obsługuje opcjonalne `$stylesheets`, `$scripts` (`defer` w `<head>`), `$navbarContent`.

## Aktualny stan funkcji i stack

- **Stack:** PHP 8.3, Composer PSR-4 (`App\` -> `src/`, `App\Controller\` -> `src/controllers/`), `phpmailer/phpmailer` (`^7.5`), Nginx, PHP-FPM, PostgreSQL 16 (PDO), Mailpit, pgAdmin, Docker Compose, HTML/CSS/Vanilla JS (Font Awesome CDN).
- **Trasy i funkcje:**
  - `GET /` (`DefaultController::index`), `POST /locale` (`Translator`: domyślny `en`, `pl`, sesja + cookie `hextavern_lang`, bez open-redirect), błędy `403`, `404`, `500`.
  - `GET`/`POST /login` (`LoginRateLimiter` → `429` + `Retry-After`, audytowy `error_log` bez hasła, `401`, zablokowane konto → `403` po `password_verify()`, `Remember this device`), `POST /logout`.
  - `GET`/`POST /register` (konto tymczasowe w `pending_registrations`, 6-cyfrowy kod mailem, `503` przy awarii SMTP), `GET`/`POST /verify-email` (TTL 15 min, limit 5 prób, transakcja `activateAccount`, welcome mail z łagodnym `auth_warning` przy awarii Mailpit), `POST /verify-email/resend` (cooldown 60 s, `429` + `Retry-After`).
  - `GET`/`POST /forgot-password` (neutralny komunikat anty-enumeracja, cooldown 60 s) i `GET`/`POST /reset-password` (6-cyfrowy kod z `password_reset_tokens`, hasło 8–128, transakcyjna zmiana hasła + `LoginRateLimiter::clear()`).
  - `GET /campaigns`, `GET`/`POST /campaigns/create` (kod `HEX-XXXXXX`), `GET`/`POST /campaigns/join`, `GET /campaigns/{id}` (`Last Played` jako data `d M Y`).
  - Stół gry API (`GameTableController`): `GET /campaigns/{id}/state` (live sync co `5s` + `visibilitychange`: gracze/HP/DEF, rzuty, `is_locked` i `guests` dla MG/admina), `PATCH /campaigns/{id}/lock` (`campaigns.is_locked`, blokuje nowe wejścia w `/campaigns/join`), `POST /campaigns/{id}/guests/{guestSessionId}/kick` (unieważnia `guest_sessions`, karta zostaje, brak bana), `GET`/`POST`/`DELETE /campaigns/{id}/rolls` (serwerowe `DiceRoll::roll()`, `201`, trigger `trg_dice_rolls_update_last_played`, `204`), `GET`/`PATCH /campaigns/{id}/notes` (4 zakładki w PostgreSQL, autosave bez `localStorage`).
  - `GET /campaigns/{id}/characters`, `POST /campaigns/{campaignId}/characters`, `GET /campaigns/{campaignId}/my-character`, `GET`/`POST /campaigns/{campaignId}/characters/{characterId}` (5-zakładkowa karta, `AvatarUploader`), `GET`/`POST .../quick` (JSON Fetch API), `POST .../delete` (usuwa kartę i portret).
  - Panel admina (`AdminUserController`): `GET /admin/users`, `GET /api/users` (bez `password_hash`, z `campaign_count`), `PATCH /api/users/{id}/block` (`422` samoblokada), `DELETE /api/users/{id}` (`422` samousunięcie, `409` aktywne kampanie, `204` usunięte).
  - CLI CRON: `bin/cleanup-expired-tokens.php` (idempotentne czyszczenie `pending_registrations`, `password_reset_tokens` i `guest_sessions`, log w `var/log/cleanup-expired-tokens.log`).

## Struktura katalogów (referencja)

```text
bin/cleanup-expired-tokens.php      # skrypt CRON (CLI)
docker/
  db/init/001..010_*.sql            # users, campaigns(+is_locked), seed_demo, characters, seed_characters, auth_verification, session_data, users_is_blocked, guest_sessions
  nginx/                            # konfiguracja Nginx
  php/Dockerfile                    # PHP 8.3-FPM + hextavern.ini (display_errors=Off, log_errors=On, limity, session.gc_maxlifetime=604800)
public/
  index.php                         # Front Controller, handler 500, fabryki DI, trasy
  css/                              # style, home, login, campaigns, game_room, characters, character, admin_users
  js/                               # theme, layout (#sound-toggle, #lang-switch), auth, campaigns, game_room, characters, character, admin-users
  uploads/avatars/                  # portrety postaci (ignorowane poza .gitkeep)
  views/                            # layout, home, login, register, verify-email, forgot-password, reset-password, campaigns, campaign-create, game_room, characters, character, join, admin-users, forbidden, not-found, server-error
src/
  Database.php, Routing.php
  controllers/                      # App, Default, Security, Campaign, GameTable, Character, AdminUser
  Model/                            # User, Campaign, GuestSession, Character(+Weapon/Feature/Spell), DiceRoll, DmNote, PendingRegistration, PasswordResetToken
  Repository/                       # Repository, User, Campaign, GuestSession, Character, DiceRoll, DmNote, PendingRegistration, PasswordResetToken
  Service/                          # AvatarUploader, LoginRateLimiter, MailService, Translator, VerificationCodeService
translations/                       # en.php, pl.php (bez HTML, parity kluczy)
.env.example                        # APP_PORT, APP_DEBUG, APP_URL, POSTGRES_*, MAILPIT_PORT, MAIL_*, PGADMIN_*
composer.json, docker-compose.yaml
```

**Dodawanie nowej funkcji:** 1) trasa w `public/index.php` -> 2) kontroler w `src/controllers/` -> 3) model/repozytorium/serwis -> 4) widok w `public/views/` -> 5) CSS bez `px` w `public/css/` -> 6) test trasy, błędów, `htmlspecialchars` i `404`.

## Kontekst produktu i styl pracy

- **Cel projektu:** HexTavern to aplikacja webowa do sesji TTRPG online (lobby z kodem `HEX-XXXXXX`, rzuty kośćmi, 5-zakładkowe karty postaci *CWD*, notatki DM-a), pisana w czystym PHP 8.3 i Vanilla JS bez frameworków PHP/JS.
- **Praca etapami:** większe etapy dziel na małe, niezależne pod-części realizowane po kolei (np. `3.1`, `3.2`) + sugestia 1 dedykowanego brancha na etap `feature/<nazwa>`.
- **Niejednoznaczności:** jeśli wymaganie jest niejednoznaczne, wybierz rozwiązanie zgodne z istniejącymi wzorcami w projekcie; pytaj tylko wtedy, gdy wybór istotnie zmieni zachowanie aplikacji.
