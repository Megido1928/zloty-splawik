# Sklep Wędkarski „Złoty Spławik” — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Zbudować kompletny, bezpieczny sklep wędkarski w czystym PHP 8.3 + MariaDB 11 spełniający wszystkie wymagania (50 pkt funkcjonalność, 20 pkt bezpieczeństwo, 30 pkt walory) i gotowy do prezentacji oraz wdrożenia.

**Architecture:** Lekki wzorzec MVC z jednym punktem wejścia (`public/index.php`), własnym PSR-4 autoloaderem (`App\`), warstwą `Core/` (PDO, Router, Session, Auth, Csrf, Mailer, RateLimiter, Validator, View), `Models/`, `Services/` i `Controllers/`. Całość działa w Dockerze (PHP 8.3-apache, MariaDB 11, phpMyAdmin, Mailpit) oraz na dowolnym hostingu PHP+MySQL bez Composera.

**Tech Stack:** PHP 8.3 (PDO, cURL, fileinfo), Apache 2.4 (`mod_rewrite`), MariaDB 11, HTML5/CSS3/Vanilla JS, Open-Meteo REST API, SMTP (Mailpit lokalnie), Google OAuth 2.0.

**Spec:** `docs/superpowers/specs/2026-12-12-sklep-wedkarski-design.md`

## Global Constraints
- PHP 8.3+ z `declare(strict_types=1);`, brak wymogu Composera.
- 100% zapytań SQL przez PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`).
- 100% danych w widokach escapowane helperem `e()`.
- 100% żądań `POST` chronione tokenem CSRF (`Csrf::verify()`).
- Konfiguracja z `.env` / `getenv()`, bez twardo zaszytych sekretów w repozytorium.
- Czytelne komentarze w kodzie po polsku (ułatwiające obronę projektu).

## Review Focus
1. **IDOR na zamówieniach:** klient A próbujący otworzyć `/zamowienia/{id}` lub `/zamowienia/{id}/potwierdzenie` klienta B musi dostać `403`/`404` (test w Task 6).
2. **Wyścig / przekroczenie stanu magazynowego:** zamówienie ilości większej niż `products.stock` musi zostać odrzucone w transakcji bez ujemnego stanu (test w Task 6).
3. **Brak CSRF / zły token:** wysłanie `POST` bez tokena na dowolny endpoint mutujący zwraca `403` (test w Task 2 i 5).
4. **Upload złośliwego pliku (np. `.php` z rozszerzeniem `.jpg`):** `ImageUploadService` odrzuca plik po sprawdzeniu MIME przez `finfo` (test w Task 7).
5. **Awaria Open-Meteo API:** przy błędzie sieciowym / timeout `FishingForecastService` zwraca bezpieczny stan błędu zamiast wyjątku 500 (test w Task 8).

---

### Task 1: Infrastruktura Docker, Git i baza danych (`schema.sql`, `seed.sql`)

**Files:**
- Modify: `Dockerfile`, `docker-compose.yml`
- Create: `.gitignore`, `.env.example`, `.env`, `database/schema.sql`, `database/seed.sql`, `public/.htaccess`, `public/uploads/products/.htaccess`
- Remove: `src/index.php` (testowy Hello World zastąpiony przez `public/index.php`)

**Interfaces:**
- Produces: działające kontenery `web` (8080, DocumentRoot `/var/www/html/public`), `db` (3306, baza `app_db` z 8 tabelami i danymi seed), `phpmyadmin` (8081), `mailpit` (8025 UI / 1025 SMTP).

- [ ] **Step 1:** Zainicjalizuj repozytorium Git (`git init`), dodaj `.gitignore` (ignoruje `.env`, `public/uploads/products/*` poza `.htaccess` i `.gitkeep`) oraz `.env.example` i lokalny `.env`.
- [ ] **Step 2:** Zaktualizuj `Dockerfile` (instalacja `pdo_mysql`, `mysqli`, `libcurl` / `curl`, `fileinfo` jeśli potrzebne, zmiana Apache `DocumentRoot` na `/var/www/html/public`, `AllowOverride All`) oraz `docker-compose.yml` (montowanie `.:/var/www/html`, dodanie serwisu `mailpit` na `8025:8025`, montowanie `./database/schema.sql` i `./database/seed.sql` do `/docker-entrypoint-initdb.d/`).
- [ ] **Step 3:** Utwórz `database/schema.sql` (8 tabel: `users`, `categories`, `products`, `coupons`, `orders`, `order_items`, `reviews`, `weather_cache`) oraz `database/seed.sql` (2 konta: `sprzedawca@zlotysplawik.pl` / `Sprzedawca123!`, `klient@zlotysplawik.pl` / `Klient123!`, 5 kategorii, 15 produktów wędkarskich z `weather_tag`, 2 kupony `RYBA10` i `SZCZUPAK15`, 2 zamówienia, 4 opinie).
- [ ] **Step 4:** Dodaj `public/.htaccess` (przekierowanie na `index.php` z pominięciem istniejących plików) oraz `public/uploads/products/.htaccess` (`php_flag engine off` / blokada `.php`).
- [ ] **Step 5:** Przebuduj kontenery z czystym wolumenem DB (`docker compose down -v && docker compose up -d --build`) i zweryfikuj tabele oraz liczbę rekordów:
  - Run: `docker compose exec -T db mariadb -uapp_user -papp_pass app_db -e "SHOW TABLES; SELECT COUNT(*) AS products FROM products; SELECT COUNT(*) AS users FROM users;"`
  - Expected: 8 tabel, `products = 15`, `users = 2`.
- [ ] **Step 6:** Commit: `feat: configure docker stack with mailpit and database schema/seed`.

---

### Task 2: Rdzeń aplikacji (`src/Core/`) i Front Controller (`public/index.php`)

**Files:**
- Create: `src/Core/Autoloader.php`, `src/Core/Env.php`, `src/Core/Database.php`, `src/Core/Session.php`, `src/Core/Csrf.php`, `src/Core/Auth.php`, `src/Core/RateLimiter.php`, `src/Core/Validator.php`, `src/Core/Mailer.php`, `src/Core/Router.php`, `src/Core/View.php`, `public/index.php`, `tests/core_test.php`

**Interfaces:**
- Produces:
  - `App\Core\Database::pdo(): PDO`
  - `App\Core\Session::start(): void`, `flash(string $type, string $msg): void`, `getFlashes(): array`
  - `App\Core\Csrf::token(): string`, `field(): string`, `verify(?string $token): bool`
  - `App\Core\Auth::user(): ?array`, `check(): bool`, `isSeller(): bool`, `login(array $user): void`, `logout(): void`, `requireLogin(): void`, `requireSeller(): void`
  - `App\Core\RateLimiter::tooManyAttempts(string $key, int $max = 5, int $windowSec = 300): bool`, `hit(string $key, int $windowSec = 300): void`, `clear(string $key): void`
  - `App\Core\Mailer::send(string $to, string $subject, string $htmlBody): bool`
  - `App\Core\Router::get(string $pattern, callable|array $handler): void`, `post(...)`, `dispatch(string $method, string $uri): void`
  - `App\Core\View::render(string $template, array $data = [], ?string $layout = 'layouts/main'): void` oraz globalna funkcja `e(mixed $value): string`

- [ ] **Step 1:** Napisz skrypt testowy `tests/core_test.php` weryfikujący: autoloader, `Database::pdo()`, `Csrf::verify()` (poprawny i błędny token), `RateLimiter` (blokada po 5 próbach), `Validator` (email, długość hasła), `e()` (escaping `<script>`), `Mailer::send()` (wysyłka do Mailpit).
- [ ] **Step 2:** Zaimplementuj klasy w `src/Core/` (w tym nagłówki bezpieczeństwa HTTP w `public/index.php`: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Content-Security-Policy`) oraz wstępny `public/index.php`.
- [ ] **Step 3:** Uruchom `docker compose exec -T web php tests/core_test.php` i sprawdź, że wszystkie asercje przechodzą oraz testowy mail dotarł do Mailpit (`http://localhost:8025/api/v1/messages`).
- [ ] **Step 4:** Commit: `feat: add core MVC framework, security primitives, and SMTP mailer`.

---

### Task 3: Layout, estetyka wędkarska (CSS/JS/SVG) oraz strony statyczne i główna

**Files:**
- Create: `public/assets/css/style.css`, `public/assets/js/app.js`, `public/assets/img/*.svg` (logo + 5 ikon/ilustracji kategorii + grafiki produktów), `src/Views/layouts/main.php`, `src/Views/errors/404.php`, `src/Views/errors/403.php`, `src/Views/home/index.php`, `src/Views/home/about.php`, `src/Views/home/contact.php`, `src/Views/home/terms.php`, `src/Controllers/HomeController.php`, `src/Models/Category.php`, `src/Models/Product.php`
- Modify: `public/index.php` (rejestracja tras `/`, `/o-sklepie`, `/kontakt`, `/regulamin`)

**Interfaces:**
- Consumes: `App\Core\{Database, View, Auth, Csrf, Session}`
- Produces:
  - `App\Models\Category::all(): array`, `findBySlug(string $slug): ?array`
  - `App\Models\Product::featured(int $limit = 6): array`, `filter(array $filters): array`, `findBySlug(string $slug): ?array`, `findById(int $id): ?array`, `findByWeatherTag(string $tag, int $limit = 3): array`

- [ ] **Step 1:** Zaimplementuj `src/Models/Category.php` i `src/Models/Product.php` (wszystkie zapytania na PDO prepared statements, łącznie ze średnią oceną i liczbą opinii z `reviews`).
- [ ] **Step 2:** Stwórz spójny, responsywny `public/assets/css/style.css` (paleta wędkarska `#1b4332`, `#2d6a4f`, `#d4a373`, `#f8f6f0`, siatki kart produktów, nawigacja, formularze, badge statusów, `@media print`), `public/assets/js/app.js` oraz czytelne ilustracje SVG w `public/assets/img/`.
- [ ] **Step 3:** Utwórz `src/Views/layouts/main.php` (nawigacja zależna od roli: gość/klient/sprzedawca, licznik koszyka, flash messages, stopka), strony błędów `403`/`404` oraz widoki `home/{index,about,contact,terms}.php` i `HomeController.php`.
- [ ] **Step 4:** Zweryfikuj `curl -sS -o /dev/null -w "%{http_code}\n"` dla `/`, `/o-sklepie`, `/kontakt`, `/regulamin` (wszystkie `200`) i `/nie-istnieje` (`404`).
- [ ] **Step 5:** Commit: `feat: add fishing shop layout, styles, static pages, and homepage`.

---

### Task 4: Katalog produktów, wyszukiwarka, filtry i opinie (1–5★)

**Files:**
- Create: `src/Models/Review.php`, `src/Controllers/ProductController.php`, `src/Controllers/ReviewController.php`, `src/Views/products/index.php`, `src/Views/products/show.php`
- Modify: `public/index.php` (trasy `GET /produkty`, `GET /produkt/{slug}`, `POST /produkt/{id}/opinia`)

**Interfaces:**
- Consumes: `App\Models\{Category, Product}`, `App\Core\{Auth, Csrf, Validator, Session, View}`
- Produces: `App\Models\Review::forProduct(int $productId): array`, `createOrUpdate(int $productId, int $userId, int $rating, string $comment): void`

- [ ] **Step 1:** Zaimplementuj `src/Models/Review.php`, `ProductController.php` (filtrowanie po kategorii, wyszukiwanie po nazwie/opisie, zakres cenowy `min_price`/`max_price`, sortowanie `newest`/`price_asc`/`price_desc`/`rating`) oraz `ReviewController.php` (wymaga `Auth::requireLogin()`, weryfikuje CSRF, ocena 1–5, komentarz 3–1000 znaków).
- [ ] **Step 2:** Utwórz `src/Views/products/index.php` i `src/Views/products/show.php` (zdjęcie, parametry, stan magazynowy, formularz dodania do koszyka, lista opinii z gwiazdkami + formularz dodania opinii).
- [ ] **Step 3:** Zweryfikuj `curl` dla `/produkty`, `/produkty?kategoria=wedki&q=karpiowa&sort=price_asc`, `/produkt/{slug}` (HTTP 200, obecność produktów i opinii).
- [ ] **Step 4:** Commit: `feat: add product catalog with filtering, search, and customer reviews`.

---

### Task 5: Autoryzacja klienta, profil i Google OAuth 2.0

**Files:**
- Create: `src/Models/User.php`, `src/Services/GoogleOAuthService.php`, `src/Controllers/AuthController.php`, `src/Controllers/ProfileController.php`, `src/Views/auth/login.php`, `src/Views/auth/register.php`, `src/Views/profile/edit.php`, `tests/auth_test.php`
- Modify: `public/index.php` (trasy `/logowanie`, `/rejestracja`, `/wyloguj`, `/auth/google`, `/auth/google/callback`, `/profil`, `/profil/haslo`)

**Interfaces:**
- Consumes: `App\Core\{Database, Auth, Csrf, RateLimiter, Validator, Mailer, Session, Env}`
- Produces: `App\Models\User::findByEmail(string $email): ?array`, `findById(int $id): ?array`, `findByGoogleId(string $gid): ?array`, `create(array $data): int`, `updateProfile(int $id, array $data): void`, `updatePassword(int $id, string $hash): void`

- [ ] **Step 1:** Zaimplementuj `src/Models/User.php` i `src/Services/GoogleOAuthService.php` (czysty cURL, weryfikacja `state` CSRF w sesji, `isConfigured(): bool`).
- [ ] **Step 2:** Zaimplementuj `AuthController.php` (rejestracja z `password_hash`, mail powitalny przez `Mailer`, logowanie z `RateLimiter` i `session_regenerate_id(true)`, wylogowanie przez `POST` z CSRF, callback Google OAuth) oraz `ProfileController.php` (edycja danych adresowych/kontaktowych i zmiana hasła z weryfikacją starego hasła).
- [ ] **Step 3:** Utwórz widoki `src/Views/auth/{login,register}.php` i `src/Views/profile/edit.php`.
- [ ] **Step 4:** Napisz i uruchom `tests/auth_test.php` (test HTTP przez cURL z cookie-jar: odrzucenie POST bez CSRF -> 403, rejestracja nowego klienta + mail w Mailpit, logowanie, edycja profilu, 5 błędnych haseł -> blokada rate-limit, wylogowanie).
- [ ] **Step 5:** Commit: `feat: add user authentication, profile editing, and Google OAuth 2.0`.

---

### Task 6: Koszyk, kupony rabatowe, zamówienia (transakcja PDO) i potwierdzenie PDF/druk

**Files:**
- Create: `src/Models/Coupon.php`, `src/Models/Order.php`, `src/Controllers/CartController.php`, `src/Controllers/OrderController.php`, `src/Views/cart/index.php`, `src/Views/orders/checkout.php`, `src/Views/orders/index.php`, `src/Views/orders/show.php`, `src/Views/orders/receipt.php`, `tests/order_test.php`
- Modify: `public/index.php` (trasy `/koszyk`, `/koszyk/dodaj`, `/koszyk/aktualizuj`, `/koszyk/usun`, `/koszyk/kupon`, `/zamowienie`, `/zamowienia`, `/zamowienia/{id}`, `/zamowienia/{id}/potwierdzenie`)

**Interfaces:**
- Consumes: `App\Models\{Product, User}`, `App\Core\{Database, Auth, Csrf, Mailer, Session, Validator}`
- Produces:
  - `App\Models\Coupon::findValid(string $code, float $subtotal): ?array`, `all(): array`, `create(array $data): int`, `toggleActive(int $id): void`
  - `App\Models\Order::createFromCart(int $userId, array $cartItems, array $shipping, ?array $coupon): int` (transakcja PDO + `FOR UPDATE`), `forUser(int $userId): array`, `findForUser(int $id, int $userId): ?array`, `allWithFilters(array $filters): array`, `findWithItems(int $id): ?array`, `updateStatus(int $id, string $status): void`

- [ ] **Step 1:** Zaimplementuj `src/Models/Coupon.php` i `src/Models/Order.php` (transakcja PDO z `SELECT stock FROM products WHERE id = ? FOR UPDATE`, walidacja stanu magazynowego, zmniejszenie `stock`, zapis `order_items` ze snapshotem nazwy i ceny).
- [ ] **Step 2:** Zaimplementuj `CartController.php` i `OrderController.php` (wysyłka maila z potwierdzeniem zamówienia, ochrona przed IDOR `findForUser`, widok do druku/PDF `/zamowienia/{id}/potwierdzenie`).
- [ ] **Step 3:** Utwórz widoki koszyka, checkoutu, historii zamówień, szczegółów zamówienia i potwierdzenia do druku (`receipt.php` z `window.print()`).
- [ ] **Step 4:** Napisz i uruchom `tests/order_test.php` weryfikujący: dodanie do koszyka, użycie kuponu `RYBA10`, próbę zamówienia ponad stan magazynowy (odrzucenie, stan bez zmian), poprawne złożenie zamówienia (stan zmniejszony, mail w Mailpit), oraz próbę dostępu innego klienta do zamówienia (ochrona IDOR -> 404/403).
- [ ] **Step 5:** Commit: `feat: add cart, coupons, transactional checkout, and printable order receipt`.

---

### Task 7: Panel sprzedawcy (`/panel`) — dashboard, produkty + upload zdjęć, zamówienia, kupony

**Files:**
- Create: `src/Services/ImageUploadService.php`, `src/Controllers/Admin/DashboardController.php`, `src/Controllers/Admin/ProductController.php`, `src/Controllers/Admin/OrderController.php`, `src/Controllers/Admin/CouponController.php`, `src/Views/admin/dashboard.php`, `src/Views/admin/products/index.php`, `src/Views/admin/products/form.php`, `src/Views/admin/orders/index.php`, `src/Views/admin/orders/show.php`, `src/Views/admin/coupons/index.php`, `tests/admin_test.php`
- Modify: `public/index.php` (trasy `/panel`, `/panel/produkty`, `/panel/produkty/nowy`, `/panel/produkty/{id}/edytuj`, `/panel/produkty/{id}/usun`, `/panel/zamowienia`, `/panel/zamowienia/{id}`, `/panel/zamowienia/{id}/status`, `/panel/kupony`, `/panel/kupony/nowy`, `/panel/kupony/{id}/przelacz`)

**Interfaces:**
- Consumes: `App\Models\{Product, Category, Order, Coupon, User}`, `App\Core\{Auth, Csrf, Mailer, Validator, View}`
- Produces: `App\Services\ImageUploadService::upload(array $file): string` (rzuca `RuntimeException` przy złym MIME/rozmiarze)

- [ ] **Step 1:** Zaimplementuj `src/Services/ImageUploadService.php` (sprawdzanie `UPLOAD_ERR_OK`, limit 2 MB, weryfikacja MIME przez `finfo_file` tylko `image/jpeg`, `image/png`, `image/webp`, losowa nazwa `bin2hex(random_bytes(16)).ext`).
- [ ] **Step 2:** Zaimplementuj kontrolery w `src/Controllers/Admin/` — każdy wywołuje `Auth::requireSeller()`. Zmiana statusu zamówienia wysyła maila do klienta z nowym statusem. Usuwanie produktu sprawdza, czy był zamawiany — jeśli tak, dezaktywuje (`is_active = 0`), albo usuwa bezpiecznie zachowując `order_items.product_name_snapshot`.
- [ ] **Step 3:** Utwórz widoki panelu sprzedawcy (`dashboard.php`, lista/formularz produktów, lista/szczegóły zamówień z filtrem statusu, lista/dodawanie kuponów).
- [ ] **Step 4:** Napisz i uruchom `tests/admin_test.php`: dostęp klienta do `/panel` -> 403; sprzedawca dodaje/edytuje/usuwa produkt; próba uploadu fałszywego `.jpg` zawierającego `<?php` -> odrzucona; sprzedawca zmienia status zamówienia -> status zapisany i mail w Mailpit.
- [ ] **Step 5:** Commit: `feat: add seller admin panel with product CRUD, secure image upload, and order management`.

---

### Task 8: Integracja Open-Meteo („Prognoza brań”), końcowy audyt i `README.md`

**Files:**
- Create: `src/Services/FishingForecastService.php`, `src/Controllers/ForecastController.php`, `src/Views/forecast/index.php`, `tests/forecast_test.php`, `README.md`
- Modify: `src/Controllers/HomeController.php`, `src/Views/home/index.php`, `public/index.php` (trasa `GET /prognoza-bran`)

**Interfaces:**
- Consumes: `App\Core\Database`, `App\Models\Product`
- Produces: `App\Services\FishingForecastService::getLocations(): array`, `getForecast(string $locationKey): array` (zwraca `['ok' => bool, 'location' => ..., 'weather' => ..., 'bite_score' => int, 'bite_label' => string, 'weather_tag' => string, 'tips' => array, 'recommended_products' => array]`)

- [ ] **Step 1:** Zaimplementuj `src/Services/FishingForecastService.php` (6 polskich łowisk, zapytanie cURL do Open-Meteo z timeoutem 4s, cache 30 min w `weather_cache`, algorytm indeksu brań 0–100, dopasowanie `weather_tag` i pobranie polecanych produktów, bezpieczny fallback przy błędzie sieci).
- [ ] **Step 2:** Zaimplementuj `ForecastController.php`, widok `src/Views/forecast/index.php` oraz kompaktowy widget „Dzisiejsza prognoza brań” na stronie głównej (`home/index.php`).
- [ ] **Step 3:** Uruchom `tests/forecast_test.php` (weryfikuje realne pobranie z Open-Meteo + trafienie w cache + poprawną obsługę błędu/nieznanej lokalizacji) oraz cały pakiet testów (`core_test.php`, `auth_test.php`, `order_test.php`, `admin_test.php`, `forecast_test.php`).
- [ ] **Step 4:** Napisz `README.md` (opis projektu, wymagania, uruchomienie Dockerem i na tradycyjnym hostingu PHP+MySQL, dane kont demo, lista zabezpieczeń i dodatkowych walorów — gotowa ściągawka na prezentację).
- [ ] **Step 5:** Commit: `feat: add Open-Meteo fishing forecast integration and project README`.
