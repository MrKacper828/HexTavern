# AGENTS.md

Ten plik jest przewodnikiem dla agentów AI pracujących w tym repozytorium. Przed wprowadzeniem zmian przeczytaj go razem z `README.md` i sprawdź aktualny stan kodu. Nie zakładaj, że opisana funkcja istnieje, dopóki nie potwierdzisz tego w plikach projektu.

## Cel projektu

HexTavern — aplikacja webowa w czystym PHP 8.3 do obsługi sesji gier TTRPG online (tworzenie lobby, rzuty kośćmi, wgląd w karty postaci oraz notatki Mistrza Gry). Korzysta z lekkiej, autorskiej architektury MVC bez zewnętrznego frameworka PHP. Aplikacja działa w kontenerach Docker (Nginx, PHP-FPM, PostgreSQL 16, Mailpit, pgAdmin).

Aktualnie aplikacja obsługuje:

- stronę główną pod `GET /` (`DefaultController::index`),
- logowanie DM-a / Admina oparte na PostgreSQL (`UserRepository`, `password_verify()`) pod `GET` / `POST /login` (`SecurityController::login`, `loginPost`) z limitem prób (`LoginRateLimiter`, `429` + `Retry-After`), logowaniem audytowym nieudanych prób (`error_log`), limitami długości danych wejściowych, kodem `401` oraz opcją `Remember this device` (7-dniowe ciasteczko sesyjne),
- wylogowanie DM-a / Admina lub opuszczenie sesji gościa pod `POST /logout` (`SecurityController::logoutPost`),
- rejestrację konta DM-a w PostgreSQL (`password_hash()`) pod `GET` / `POST /register` (`SecurityController::register`, `registerPost`, status `422` przy błędach walidacji),
- odzyskiwanie hasła pod `GET` / `POST /forgot-password` (`SecurityController::forgotPassword`, `forgotPasswordPost`),
- ustawienie nowego hasła pod `GET` / `POST /reset-password` (`SecurityController::resetPassword`, `resetPasswordPost`),
- listę kampanii DM-a (lub wszystkich kampanii dla `admin`) pod `GET /campaigns` (`CampaignController::index`),
- formularz tworzenia nowej kampanii z generowaniem unikalnego kodu `HEX-XXXXXX` pod `GET` / `POST /campaigns/create` (`CampaignController::create`, `store`),
- prawdziwe dołączanie gracza do kampanii przez kod pokoju z bazy pod `GET` / `POST /campaigns/join` (`CampaignController::join`, `joinPost`),
- pokój rozgrywki danej kampanii pod `GET /campaigns/{id}` (`CampaignController::show`),
- podgląd listy kart postaci kampanii (dla DM-a / Admina) pod `GET /campaigns/{id}/characters` (`CharacterController::index`) oraz tworzenie nowej karty pod `POST /campaigns/{campaignId}/characters` (`CharacterController::store`),
- przekierowanie gościa do własnej karty postaci pod `GET /campaigns/{campaignId}/my-character` (`CharacterController::myCharacter`),
- pełną 5-zakładkową kartę postaci (widok, edycja, upload/usuwanie portretu) pod `GET` / `POST /campaigns/{campaignId}/characters/{characterId}` (`CharacterController::show`, `updatePost`),
- skróconą pływającą kartę postaci nad stołem gry (JSON `Fetch API`: `View Only` dla sojuszników bez prywatnych pól / `Quick Edit` dla właściciela i DM-a) pod `GET` / `POST /campaigns/{campaignId}/characters/{characterId}/quick` (`CharacterController::quickShow`, `quickUpdate`),
- trwałe usuwanie karty postaci wraz ze sprzątaniem pliku portretu pod `POST /campaigns/{campaignId}/characters/{characterId}/delete` (`CharacterController::deletePost`),
- stronę błędu `403 Access Denied` (`AppController::renderForbidden`, `forbidden.html.php`), stronę błędu `404` (`DefaultController::notFound`, `not-found.html.php`) oraz globalną obsługę błędów `500 Internal Server Error` (`set_exception_handler`, `DefaultController::serverError`, `server-error.html.php`, zależne od `APP_DEBUG`).

## Stack technologiczny

- PHP 8.3 z `declare(strict_types=1)`
- Composer i autoloading PSR-4 (`App\` -> `src/`, `App\Controller\` -> `src/controllers/`)
- Nginx jako serwer HTTP
- PHP-FPM do wykonywania kodu PHP
- PostgreSQL 16 jako baza danych
- Mailpit (serwer testowy SMTP i interfejs webowy poczty)
- pgAdmin (panel zarządzania bazą danych)
- Docker oraz Docker Compose
- Czysty HTML, CSS oraz Vanilla JS bez zewnętrznych frameworków frontendowych (ikony Font Awesome z CDN)

## Struktura katalogów

```text
.
├── docker/
│   ├── db/                         # obraz i inicjalizacja PostgreSQL
│   │   ├── Dockerfile
│   │   └── init/                   # skrypty startowe wykonywane przy pustym wolumenie pg-data
│   │       ├── 001_create_users.sql
│   │       ├── 002_create_campaigns.sql
│   │       ├── 003_seed_demo.sql
│   │       ├── 004_create_characters.sql
│   │       └── 005_seed_characters.sql
│   ├── nginx/                      # obraz i konfiguracja Nginx
│   └── php/                        # obraz PHP-FPM, rozszerzenia PHP i konfiguracja hextavern.ini (display_errors=Off, log_errors=On, limity, session.gc_maxlifetime=604800)
├── public/                         # jedyny publicznie dostępny katalog (document root)
│   ├── css/
│   │   ├── style.css               # globalne style, zmienne motywów (dark/light), navbar, dropdown, .sr-only
│   │   ├── home.css                # style strony głównej
│   │   ├── login.css               # dedykowane style widoków auth/join i kart
│   │   ├── campaigns.css           # style menedżera kampanii (dark/light, RWD)
│   │   ├── game_room.css           # style stołu gry, pływających notatek DM-a i skróconej karty postaci
│   │   ├── characters.css          # style listy kart postaci DM-a i modala usuwania (dark/light, RWD)
│   │   └── character.css           # style pełnej 5-zakładkowej karty postaci i modala niezapisanych zmian
│   ├── js/
│   │   ├── theme.js                # przełącznik motywu jasny/ciemny (localStorage)
│   │   ├── layout.js               # menu użytkownika, przełącznik języka oraz obsługa #sound-toggle (localStorage, aria-pressed, zdarzenie hextavern:soundchange)
│   │   ├── auth.js                 # wspólny podgląd hasła i walidacja zgodności haseł w widokach auth
│   │   ├── campaigns.js            # kopiowanie kodu pokoju do schowka
│   │   ├── game_room.js            # logika stołu, rzutów kośćmi, notatek DM-a i nakładki karty postaci
│   │   ├── characters.js           # potwierdzenie i usuwanie karty postaci przez Fetch API
│   │   └── character.js            # zakładki karty postaci, modyfikatory CWD, wiersze dynamiczne, podgląd portretu i strażnik wyjścia
│   ├── uploads/
│   │   └── avatars/                # wgrywane portrety postaci (ignorowane przez Git poza .gitkeep)
│   │       └── .gitkeep
│   ├── index.php                   # Front Controller, globalny handler wyjątków (500), fabryki DI i rejestracja tras
│   └── views/                      # szablony widoków renderowane przez kontrolery
│       ├── layout.html.php         # bazowy układ ($content, $stylesheets, $scripts z defer, $navbarContent, navbar i menu użytkownika)
│       ├── home.html.php           # strona główna
│       ├── login.html.php          # widok logowania DM-a
│       ├── register.html.php       # widok rejestracji konta DM-a
│       ├── forgot-password.html.php# widok odzyskiwania hasła
│       ├── reset-password.html.php # widok ustawienia nowego hasła
│       ├── campaigns.html.php      # lista kampanii
│       ├── campaign-create.html.php# formularz tworzenia nowej kampanii
│       ├── game_room.html.php      # stół / pokój rozgrywki + pływające okno skróconej karty postaci
│       ├── characters.html.php     # lista kart postaci DM-a
│       ├── character.html.php      # pełna 5-zakładkowa karta postaci (edycja + upload portretu)
│       ├── join.html.php           # dołączanie gracza do lobby przez kod
│       ├── forbidden.html.php      # strona błędu 403 (Access Denied / CSRF)
│       ├── not-found.html.php      # strona błędu 404
│       └── server-error.html.php   # strona błędu 500 (szczegóły wyjątku wyłącznie przy APP_DEBUG=true)
├── src/
│   ├── controllers/                # kontrolery aplikacji (namespace App\Controller)
│   │   ├── AppController.php       # kontroler bazowy (render(), redirect(), jsonResponse(), noContent(), flash, bezpieczna sesja, applySessionCookieLifetime(), sendNoStoreHeaders(), getClientIp(), canManageCampaign(), CSRF, guardy RBAC i DI CharacterRepository)
│   │   ├── DefaultController.php
│   │   ├── SecurityController.php
│   │   ├── CampaignController.php
│   │   └── CharacterController.php
│   ├── Model/                      # czyste obiekty domenowe DAO (namespace App\Model)
│   │   ├── User.php                # model użytkownika (dm / admin)
│   │   ├── Campaign.php            # model kampanii wraz z własnością DM-a
│   │   ├── Character.php           # model karty postaci z metodami domenowymi
│   │   ├── CharacterWeapon.php     # podmodel broni postaci
│   │   ├── CharacterFeature.php    # podmodel zdolności z licznikami użyć
│   │   └── CharacterSpell.php      # podmodel zaklęcia postaci
│   ├── Repository/                 # repozytoria dostępu do bazy (namespace App\Repository)
│   │   ├── Repository.php          # abstrakcyjna klasa bazowa z wstrzykiwanym PDO
│   │   ├── UserRepository.php      # wyszukiwanie i tworzenie kont użytkowników (case-insensitive)
│   │   ├── CampaignRepository.php  # CRUD/zapytania kampanii z mapowaniem na App\Model\Campaign
│   │   └── CharacterRepository.php # pełny CRUD kart postaci i kolekcji dzieci z mapowaniem na App\Model\Character
│   ├── Service/                    # serwisy aplikacyjne (namespace App\Service)
│   │   ├── AvatarUploader.php      # walidacja MIME/rozmiaru i bezpieczne zarządzanie plikami portretów
│   │   └── LoginRateLimiter.php    # plikowy rate limiter nieudanych prób logowania z oknem czasowym i blokadą
│   ├── Database.php                # singleton połączenia PDO z PostgreSQL (App\Database)
│   └── Routing.php                 # autorski router aplikacji
├── .env.example                    # bezpieczny szablon zmiennych środowiskowych (m.in. APP_PORT, APP_DEBUG, POSTGRES_*)
├── composer.json                   # konfiguracja autoloadingu PSR-4
└── docker-compose.yaml             # definicje usług kontenerowych
```

Nie umieszczaj logiki aplikacji ani danych wrażliwych w `public/`. Ten katalog jest document rootem Nginx i służy tylko jako punkt wejścia oraz miejsce na widoki i zasoby publiczne.

## Architektura MVC

Projekt stosuje autorski, lekki przepływ MVC:

```text
przeglądarka
    -> Nginx
    -> public/index.php (Front Controller)
    -> Routing
    -> Controller (App\Controller\*)
    -> Model / Repository / Service (gdy funkcja wymaga danych)
    -> View (public/views/layout.html.php + szablon dedykowany)
    -> odpowiedź HTML
```

### Front Controller

`public/index.php` jest jedynym punktem wejścia aplikacji. Ładuje autoloader Composera, rejestruje globalny `set_exception_handler` (zapisuje pełny wyjątek wraz ze stack trace przez `error_log()`, a klientowi zwraca bezpieczną odpowiedź JSON `500` dla żądań AJAX/JSON albo widok `DefaultController::serverError()` z ewentualnymi szczegółami wyłącznie przy `APP_DEBUG=true`), konfiguruje leniwe fabryki DI kontrolerów przez `registerControllerFactory()` ze współdzielonym połączeniem `PDO`, rejestruje trasy (`get`, `post`, `patch`, `delete`), przekazuje metodę HTTP i URI do routera (`$routing->dispatch(...)`) oraz uruchamia widok 404 (`DefaultController::notFound()`), gdy żadna trasa nie pasuje.

Nowe trasy dodawaj w tym pliku w postaci:

```php
$routing->get('/example', ExampleController::class, 'index');
$routing->post('/example', ExampleController::class, 'store');
$routing->patch('/example/{id}', ExampleController::class, 'update');
$routing->delete('/example/{id}', ExampleController::class, 'destroy');
```

### Router

`src/Routing.php` łączy metodę HTTP i ścieżkę URL z publiczną akcją kontrolera dziedziczącego po `AppController`. Parametry zapisane w klamrach (np. `{id}`) są automatycznie przekształcane w nazwane grupy regex dopasowujące cyfry (`(?P<id>\d+)`), rzutowane na `int` i przekazywane do akcji kontrolera jako argumenty pozycyjne/nazwane.

Przykład: `/campaigns/{id}` wywołuje `CampaignController::show(int $id)`.

Router obsługuje metody `GET`, `POST`, `PATCH` oraz `DELETE` i wspiera wstrzykiwanie zależności przez fabryki rejestrowane metodą `registerControllerFactory()`. Nie dodawaj logiki biznesowej do routera.

### Controller

Kontrolery znajdują się w `src/controllers/`, używają przestrzeni nazw `App\Controller` i dziedziczą po `AppController`. Repozytoria i serwisy (`UserRepository`, `LoginRateLimiter`, `CampaignRepository`, `CharacterRepository`, `AvatarUploader`) są wstrzykiwane przez konstruktory (spinane w `public/index.php`). Zadaniem kontrolera jest:

- odebranie i walidacja danych wejściowych,
- wywołanie modelu, repozytorium lub serwisu,
- przygotowanie danych dla widoku,
- wybranie szablonu przez `$this->render(string $template, array $variables = [])` albo przekierowanie po sukcesie żądania `POST` metodą `$this->redirect(string $path): never` (kod `303 See Other`, wzorzec PRG).

Trasy formularzy są rozdzielane na akcję `GET` (wyświetlenie) oraz `POST` (walidacja i przekierowanie `303`, często z sufiksem `*Post()` lub `store()`). Logowanie, rejestracja, tworzenie kampanii, dołączanie kodem pokoju oraz obsługa kart postaci korzystają z repozytoriów PostgreSQL (`UserRepository`, `CampaignRepository`, `CharacterRepository`) i modeli DAO `src/Model/*`, zwracając `404` (`not-found` lub JSON `404`) dla nieistniejących rekordów, `403` przy naruszeniu własności lub CSRF oraz `401`/`422`/`429` i audytowe wpisy `error_log()` w `SecurityController` (z ochroną `LoginRateLimiter`); tymczasowy charakter mają już wyłącznie formularze resetu hasła (`/forgot-password`, `/reset-password`) do czasu podpięcia PHPMailera. `CharacterController` wykorzystuje także serwis `AvatarUploader` do obsługi portretów oraz udostępnia endpointy JSON (`Fetch API`) do usuwania kart i pływającego podglądu/szybkiej edycji na stole gry. Kontroler powinien być cienki — nie umieszczaj w nim rozbudowanych zapytań SQL, kodu HTML ani reguł CSS.

### Sesje, CSRF, role i ochrona tras (RBAC)

`AppController` zarządza sesją PHP (`ensureSession()` ustawia `session.use_strict_mode=1` oraz ciasteczko sesyjne z `lifetime=0`, `path='/'`, `httponly=true`, `samesite='Lax'` i `secure` wykrywanym przez `isHttpsRequest()` z `HTTPS`/`HTTP_X_FORWARDED_PROTO`, `applySessionCookieLifetime()` pozwala wydłużyć czas życia cookie na 7 dni przy zaznaczonym `Remember this device`, a `logoutPost()` kasuje ciasteczko spójnymi opcjami) i w `$_SESSION['user']` rozróżnia trzy role aktywnej sesji:

- `'dm'` — zalogowany Mistrz Gry (`id`, `name`, `email`, `role`, `remember`, `logged_in_at`),
- `'admin'` — administrator systemu (`id`, `name`, `email`, `role`, `remember`, `logged_in_at`) z pełnym podglądem kampanii wszystkich DM-ów,
- `'guest'` — gracz dołączony kodem pokoju (`name`, `role`, `room_code`, `campaign_id`, `character_id`).

Metoda `AppController::render()` automatycznie przekazuje do wszystkich widoków zmienne globalne `$isLoggedIn`, `$userRole`, `$userName`, `$guestCampaignId`, `$csrfToken` oraz `$isAdmin` (wykorzystywane m.in. w pasku górnym, formularzach i rozwijanym menu w `layout.html.php`).

Ochrona CSRF, autoryzacja tras, komunikaty flash, odpowiedzi JSON i nawigacja sesyjna opierają się na metodach pomocniczych w `AppController`:

- `csrfToken()` / `isCsrfTokenValid()` / `verifyCsrfOrFail(bool $asJson = false)` — generują token CSRF w sesji (`bin2hex(random_bytes(32))`), weryfikują go przez `hash_equals()` z `$_POST['csrf_token']` lub nagłówka `HTTP_X_CSRF_TOKEN` (`<meta name="csrf-token">` w `layout.html.php`, ukryte pola `csrf_token` we wszystkich formularzach `POST`, nagłówek `X-CSRF-Token` w `characters.js` i `game_room.js`), a przy błędzie zwracają `403` (JSON lub `renderForbidden()`),
- `getCurrentUserId()` / `isDmOrAdmin()` / `isAdmin()` / `canManageCampaign()` — odczytują tożsamość, rolę oraz własność kampanii (`admin` lub właściciel `dm`),
- `getClientIp()` — odczytuje adres IP klienta (`REMOTE_ADDR`) m.in. na potrzeby rate limitera i logów audytowych,
- `sendNoStoreHeaders()` / `requireAuthenticated(bool $asJson = false)` — wymuszają aktywną sesję (`401` JSON dla AJAX, `401` dla nieautoryzowanego `POST`, przekierowanie na `/login` dla zwykłego `GET`) i wysyłają nagłówki `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, `Expires: 0` (ochrona przed przyciskiem „Wstecz” po wylogowaniu),
- `requireDm(bool $asJson = false)` — wymusza rolę `'dm'` lub `'admin'` (gość zostaje przekierowany do swojego pokoju przy `GET`, a przy `POST`/JSON otrzymuje `403`),
- `redirectIfAuthenticated()` — blokuje dostęp do tras auth (`/login`, `/register`, `/forgot-password`, `/reset-password`) oraz `/campaigns/join` dla użytkowników z aktywną sesją (`dm` / `admin` → `/campaigns`, `guest` → `/campaigns/{campaign_id}`),
- `getGuestCharacterId()` / `setGuestCharacterId()` / `resolveGuestCharacterId()` — przypisują lub tworzą kartę postaci gościa w PostgreSQL (przez wstrzyknięte `CharacterRepository`) i utrzymują jej ID w sesji,
- `setFlash()` / `pullFlash()`, `jsonResponse()` (z `JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR`) oraz `noContent()` (`204 No Content`) — obsługują jednorazowe komunikaty flash (PRG) oraz ustandaryzowane odpowiedzi API dla zapytań `Fetch API`,
- `rememberLastDmCampaignId()` / `getLastDmCampaignId()` — zapamiętują ostatnio odwiedzoną kampanię DM-a/Admina w sesji na potrzeby zakładek `Game / Table` i `Characters / Scrolls`,
- **Kontrola własności zasobów (RBAC):** `dm` widzi na `/campaigns` tylko własne kampanie (`findAllByDmId`) i otrzymuje `403` (`renderForbidden` lub `403` JSON) przy próbie wejścia/edycji/usunięcia cudzej kampanii lub jej kart postaci; `admin` może przeglądać i zarządzać wszystkimi kampaniami; `guest` może wejść wyłącznie do pokoju `getGuestCampaignId()` i edytować wyłącznie własną kartę postaci (`GET` cudzej karty przekierowuje na stół, `POST` zwraca `403`, a `quickShow()` filtruje prywatne pola towarzyszy po stronie serwera).

### Model

Gdy funkcja wymaga trwałego przechowywania danych (PostgreSQL), wydziel czyste klasy modeli DAO w `src/Model/` oraz repozytoria w `src/Repository/` zamiast dodawać bezpośrednie zapytania SQL do kontrolera. Współdzielone połączenie `PDO` zapewnia singleton `src/Database.php` (`App\Database`, z `ATTR_EMULATE_PREPARES => false`), a wszystkie repozytoria dziedziczą po `src/Repository/Repository.php` (`App\Repository\Repository`).

Obowiązuje ścisły podział odpowiedzialności DAO:
- **Repository (`src/Repository/*`):** zna wyłącznie SQL/PDO (wyłącznie `prepare()` + typowane `bindValue()`), wykonuje zapytania i mapuje wiersze na obiekty `src/Model/*` (zero HTML, zero `$_POST`/`$_GET`, zero `redirect()`).
- **Model (`src/Model/*`):** przechowuje wyłącznie dane domenowe i logikę biznesową (bez zaszytych na sztywno etykiet UI — formatowanie tekstów prezentacji pozostaje w kontrolerach/widokach na potrzeby przyszłych tłumaczeń PL/EN).

Dla nowych klas zgodnych z mapowaniem `App\` w Composerze preferuj katalogi i nazwy klas o zgodnej wielkości liter, np.:

```text
src/Model/Campaign.php                -> App\Model\Campaign
src/Repository/CampaignRepository.php -> App\Repository\CampaignRepository
```

Po dodaniu lub przeniesieniu klas odśwież autoloader poleceniem `composer dump-autoload` (w kontenerze: `docker compose exec php composer dump-autoload`).

### View

Widoki znajdują się w `public/views/` i mają rozszerzenie `*.html.php`. Metoda `AppController::render()` buforuje wskazany szablon widoku do zmiennej `$content`, rozpakowuje przekazane zmienne przez `extract($variables, EXTR_SKIP)` i dołącza bazowy `public/views/layout.html.php`. W widokach można opcjonalnie przekazać tablice `$stylesheets` (dodatkowe arkusze CSS) i `$scripts` (skrypty JS ładowane z atrybutem `defer` w `<head>`) oraz `$navbarContent` (zakładki nawigacji w środku górnego paska). Szablony widoków nie zawierają stylów inline (`style="..."`) ani bloków inline `<script>` (poza krótkim skryptem anty-FOUC motywu w `<head>` w `layout.html.php`). Błędy walidacji formularzy renderowane są wspólnymi klasami `.form-errors` / `.form-error-item`.

Widoki odpowiadają wyłącznie za prezentację. Dozwolone są w nich proste instrukcje warunkowe i pętle, ale nie logika biznesowa, operacje na bazie danych ani obsługa routingu.

Każda wartość pochodząca od użytkownika lub z bazy danych musi być escapowana w kontekście HTML:

```php
<?= htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8') ?>
```

## Konwencje implementacji

- Zachowuj `declare(strict_types=1)` we wszystkich nowych i modyfikowanych plikach PHP.
- Używaj ścisłych deklaracji typów parametrów, zwracanych wartości oraz właściwości klas.
- Nazwy klas zapisuj w `PascalCase`, a metod i zmiennych w `camelCase`.
- Nazwy techniczne w kodzie zapisuj po angielsku; warstwa tekstowa interfejsu może być po polsku.
- Jeden kontroler powinien obsługiwać jeden spójny obszar aplikacji.
- Kontroler przygotowuje dane, a widok odpowiada za prezentację (renderowanie przez `AppController::render()`).
- Dane przekazuj do widoku jawnie w tablicy drugiego argumentu `render()`.
- Nie twórz globalnego stanu i nie używaj `$_GET`, `$_POST` ani `$_SERVER` poza warstwą wejścia/kontrolera, jeżeli dane można przekazać jako argument.
- **Style CSS i responsywność**:
  - W stylach CSS stosuj responsywne jednostki względne, takie jak `rem` (do typografii, paddingów, marginesów, promieni zaokrągleń `border-radius`, obramowań, cieni) oraz `vh` / `vw` / `%` (do wymiarów widoku i kontenerów).
  - Unikaj sztywnych jednostek `px` (również w regułach `@media` – stosuj np. `30rem` zamiast `480px`).
  - Korzystaj ze zmiennych motywu zdefiniowanych w `:root` (`style.css`), takich jak `--color-brand`, `--color-surface`, `--color-background`, `--space-1`, `--radius`, `--font1` itp.
- Nie dodawaj frameworków ani zewnętrznych zależności bez wyraźnej zgody użytkownika.
- Wprowadzaj małe, przemyślane zmiany i nie modyfikuj plików niezwiązanych z zadaniem.
- Nie edytuj ręcznie plików w katalogu `vendor/`.

## Dodawanie nowej funkcji

Typowy porządek prac:

1. Dodaj trasę w `public/index.php`.
2. Dodaj albo rozszerz kontroler w `src/controllers/`.
3. Dodaj model, repozytorium lub serwis, jeśli funkcja zawiera logikę biznesową albo dostęp do danych.
4. Dodaj widok w `public/views/` i przekaż do niego tylko potrzebne dane (opcjonalnie wskazując arkusze w `$stylesheets`).
5. Dodaj lub zmień style w `public/css/` z zachowaniem jednostek względnych (`rem`, `%`, `vh`, `vw`).
6. Sprawdź poprawną trasę, dane wejściowe, zabezpieczenie HTML (`htmlspecialchars`) oraz zachowanie dla błędów i 404.

## Uruchamianie projektu

Pierwsze uruchomienie lub po zmianach w `Dockerfile` / `docker/nginx/nginx.conf`:

```bash
docker compose up --build -d
```

Codzienne uruchamianie i zatrzymywanie bez przebudowy obrazów:

```bash
docker compose up -d
docker compose stop
```

Aplikacja jest domyślnie dostępna pod `http://localhost:8080`. Port można zmienić lokalnie przez zmienną `APP_PORT` w ignorowanym przez Git pliku `.env`.

Usługi pomocnicze:
- Mailpit: `http://localhost:8025` (`MAILPIT_PORT`)
- pgAdmin: `http://localhost:5050` (`PGADMIN_PORT`)
- PostgreSQL: port `5433` (`POSTGRES_PORT`)

Przydatne polecenia:

```bash
docker compose ps
docker compose logs -f
docker compose exec php php -l ścieżka/do/pliku.php
docker compose exec php composer dump-autoload
docker compose down
```

Jeśli katalog `vendor/` nie istnieje lub uległ zmianie:

```bash
docker compose run --rm php composer install
```

## Weryfikacja zmian

W projekcie nie ma obecnie skonfigurowanego zestawu testów automatycznych. Po każdej zmianie:

- uruchom sprawdzenie składni: `docker compose exec -T php php -l ścieżka/do/pliku.php` dla każdego zmienionego pliku PHP,
- sprawdź `composer dump-autoload`, jeżeli zmieniałeś klasy, repozytoria lub przestrzenie nazw,
- po zmianie tras sprawdź poprawny adres URL oraz odpowiedź 404 dla nieistniejących tras,
- sprawdź przypadek poprawny, błędne dane wejściowe oraz logi w `docker compose logs`,
- upewnij się, że w plikach CSS nie wprowadzono sztywnych jednostek `px`,
- przed zakończeniem pokaż `git diff` i podsumuj zmienione pliki.

## Bezpieczeństwo

- Nie odczytuj ani nie commituj sekretów z `.env`.
- Nie wykonuj destrukcyjnych poleceń bez potwierdzenia.
- Nie zmieniaj wygenerowanych plików w `vendor/`.
- Wszystkie dane wyjściowe renderowane w szablonach HTML zabezpieczaj za pomocą `htmlspecialchars()`.

## Workflow współpracy i Git

- **Plan przed kodem:** przy każdym nowym zadaniu najpierw przedstaw dokładny plan zmian (baza danych, kontrolery, widoki, CSS/JS) oraz proponowany podział na małe, nienakładające się commity — nie modyfikuj plików przed zatwierdzeniem planu przez użytkownika.
- **Git po stronie użytkownika:** agent nie wykonuje `git add`, `git commit`, `git branch` ani `git checkout`. Po zakończeniu prac podsumowuje zmodyfikowane pliki, wypisuje gotowe komendy `git add` + `git commit` oraz instrukcję lokalnego testowania.
- **Konwencja nazw commitów:** używaj wyłącznie prefiksów `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:` — **bez** scopów w nawiasach (np. bez `feat(campaigns):`) i **bez** prefiksu `style:`.
- **Ustalenia UI i implementacji:**
  - nie modyfikuj stopki w `public/views/layout.html.php`,
  - środkową nawigację przekazuj z widoków przez `$navbarContent`,
  - etykiety interfejsu na obecnym etapie pisz po angielsku (pełne tłumaczenia PL/EN powstaną w osobnym etapie),
  - w CSS używaj wyłącznie jednostek względnych (zero `px`), wspieraj oba motywy (ciemny oraz `[data-theme="light"]`) i nie dodawaj stylów inline w HTML.
- **Weryfikacja i Docker:** sprawdzaj składnię przez `php -l` na zmienionych plikach PHP, `node --check` na zmodyfikowanych plikach JS oraz `composer dump-autoload` przy zmianach klas; nie uruchamiaj destrukcyjnych poleceń Dockera (np. `docker compose down -v`) bez zgody użytkownika.

## Zasady dla agentów AI

- Najpierw przeczytaj pliki bezpośrednio związane z zadaniem i potwierdź aktualną implementację.
- Przed edycją sprawdź `git status`; zachowaj zmiany użytkownika i nie cofaj ich.
- Wprowadzaj najmniejszą spójną zmianę realizującą wymaganie.
- Utrzymuj ścisły rozdział odpowiedzialności MVC.
- Nie rozszerzaj zakresu zadania o refaktoryzacje, migracje lub nowe zależności bez uzasadnienia.
- Jeśli wymaganie jest niejednoznaczne, wybierz rozwiązanie zgodne z istniejącymi wzorcami w projekcie; pytaj tylko wtedy, gdy wybór istotnie zmieni zachowanie aplikacji.
- Po zakończeniu pokaż `git diff`, opisz zmienione pliki oraz wykonaną weryfikację.
