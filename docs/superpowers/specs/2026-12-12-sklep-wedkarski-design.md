# Projekt: Sklep Wędkarski „Złoty Spławik”

**Data:** 2026-12-12  
**Status:** Oczekuje na akceptację użytkownika  
**Cel:** Serwis e-commerce w PHP 8.3 + MariaDB spełniający wszystkie wymagania z `Wymagania do projektu.pdf` (50 pkt funkcjonalność, 20 pkt bezpieczeństwo, 30 pkt dodatkowe walory).

---

## 1. Cel, zakres i ograniczenia

### Cele
- Sprzedaż sprzętu wędkarskiego w 5 kategoriach: **wędki, przynęty, akcesoria, zanęty, odzież**.
- Połączenie stron statycznych (o sklepie, kontakt, regulamin/dostawa) oraz dynamicznych opartych o bazę danych (katalog, wyszukiwarka, filtry, karta produktu, koszyk, zamówienia, opinie).
- Pełna obsługa dwóch ról:
  - **Klient (`customer`):** rejestracja, logowanie (lokalne i Google OAuth 2.0), wylogowanie, edycja danych profilu i hasła, koszyk, kody rabatowe, składanie zamówień, podgląd historii zamówień i potwierdzeń do druku/PDF, dodawanie opinii (1–5★).
  - **Sprzedawca (`seller`):** panel administracyjny — lista i filtrowanie zamówień, zmiana statusu zamówienia (z automatycznym powiadomieniem e-mail), CRUD produktów (dodawanie, edycja, usuwanie/archiwizacja, upload zdjęć, zarządzanie stanem magazynowym), zarządzanie kodami rabatowymi.
- Wysoki poziom bezpieczeństwa (20/20 pkt) z wyraźnie udokumentowanymi mechanizmami w kodzie.
- Zestaw 5 dodatkowych walorów (30/30 pkt) powiązanych tematycznie z wędkarstwem.
- Przejrzysty, skomentowany kod łatwy do obrony na prezentacji projektu.

### Nie-cele
- Integracja z prawdziwą bramką płatności (wybór metody płatności: przelew tradycyjny, za pobraniem, BLIK demo).
- Konfiguracja certyfikatu HTTPS (wprost wyłączona z oceny w `Wymagania do projektu.pdf`).
- Zewnętrzny framework (Laravel/Symfony) lub frontend SPA (React/Vue).

### Anty-cele
- Jakakolwiek luka SQLi, XSS, CSRF, IDOR lub brak weryfikacji roli po stronie serwera.
- Wymóg uruchomienia `composer install` na hostingu docelowym (aplikacja ma działać po wrzuceniu plików na zwykły hosting PHP+MySQL lub przez Docker).
- Nieczytelny kod bez podziału odpowiedzialności i komentarzy.

### Ograniczenia techniczne
- PHP 8.3+ z rozszerzeniami `pdo_mysql`, `curl`, `fileinfo`.
- MariaDB 11 / MySQL 8+.
- Apache z `mod_rewrite` (`.htaccess` w `public/`).
- Konfiguracja środowiskowa przez zmienne środowiskowe / plik `.env` (niecommitowany do Gita; w repo jest `.env.example`).

---

## 2. Rozważane podejścia architektoniczne

| Podejście | Opis | Zalety | Wady |
| :--- | :--- | :--- | :--- |
| **A. Czysty PHP 8.3 — lekki MVC + Front Controller (Wybrane)** | Jeden punkt wejścia `public/index.php`, własny PSR-4 autoloader, `Core/`, `Controllers/`, `Models/`, `Services/`, `Views/`. | 100% kodu zrozumiałe do obrony na prezentacji; mechanizmy bezpieczeństwa wprost widoczne; czyste URL-e; działa w Dockerze i na darmowych hostingach PHP bez Composera. | Wymaga napisania ~250–300 linii lekkiego rdzenia (`Router`, `Csrf`, `Mailer`). |
| **B. Page Controller (wieloplikowy PHP)** | Osobny plik `.php` na każdą podstronę + wspólne `includes/`. | Zero routingu i `.htaccess`. | Trudniejsza spójność przy 15+ ekranach; łatwiej pominąć CSRF lub kontrolę roli w którymś pliku; brzydsze URL-e. |
| **C. Framework (Laravel / Symfony)** | Gotowy framework PHP z ORM i autoryzacją. | Szybkie gotowe komponenty. | „Magia” frameworka utrudnia odpowiedzi na pytania prowadzącego; cięższy deploy na prostych hostingach. |

**Decyzja użytkownika:** Wybrano **Podejście A**.

---

## 3. Struktura projektu

```text
/
├── Dockerfile                 # PHP 8.3-apache, pdo_mysql, curl, fileinfo, DocumentRoot -> /var/www/html/public
├── docker-compose.yml         # web (8080), db (MariaDB 11, 3306), phpmyadmin (8081), mailpit (8025/1025)
├── .env.example               # Szablon konfiguracji (DB, SMTP, Google OAuth, APP_URL)
├── .gitignore
├── database/
│   ├── schema.sql             # Struktura 8 tabel (UTF8MB4, klucze obce, indeksy)
│   └── seed.sql               # Konta demo, 5 kategorii, 15 produktów, 2 kupony, przykładowe zamówienia i opinie
├── public/                    # DocumentRoot Apache
│   ├── .htaccess              # Przekierowanie wszystkich żądań na index.php
│   ├── index.php              # Front Controller (bootstrap + dispatch routera)
│   ├── assets/
│   │   ├── css/style.css      # Spójny, responsywny styl wędkarski + @media print
│   │   ├── js/app.js          # Minimalny JS (podgląd ilości, filtr pogody, potwierdzenia)
│   │   └── img/               # Ilustracje SVG produktów startowych + logo
│   └── uploads/
│       └── products/          # Zdjęcia dodawane przez sprzedawcę + .htaccess blokujący PHP
└── src/
    ├── Core/
    │   ├── Autoloader.php     # Prosty PSR-4 autoloader dla przestrzeni nazw App\
    │   ├── Env.php            # Loader .env + fallback do getenv()
    │   ├── Database.php       # Singleton PDO (ATTR_EMULATE_PREPARES => false)
    │   ├── Router.php         # Routing GET/POST z parametrami {id}, {slug}
    │   ├── Session.php        # Twarda konfiguracja sesji + flash messages
    │   ├── Auth.php           # Logowanie, role (customer/seller), guardy
    │   ├── Csrf.php           # Generowanie i weryfikacja tokenów CSRF
    │   ├── Validator.php      # Walidacja pól formularzy
    │   ├── Mailer.php         # Lekki klient SMTP (STARTTLS/AUTH PLAIN + fallback bez auth dla Mailpit)
    │   ├── RateLimiter.php    # Ochrona logowania przed brute-force
    │   └── View.php           # Renderowanie szablonów + helper e() do escaping XSS
    ├── Models/
    │   ├── User.php
    │   ├── Category.php
    │   ├── Product.php
    │   ├── Order.php
    │   ├── Review.php
    │   └── Coupon.php
    ├── Services/
    │   ├── FishingForecastService.php  # Open-Meteo API + cache DB + indeks brań + dobór produktów
    │   ├── GoogleOAuthService.php      # Czysty cURL OAuth 2.0 (auth URL, wymiana kodu, profil)
    │   └── ImageUploadService.php      # Walidacja MIME (finfo), limit 2 MB, losowa nazwa
    ├── Controllers/
    │   ├── HomeController.php          # Strona główna + strony statyczne (O sklepie, Kontakt, Regulamin)
    │   ├── ProductController.php       # Katalog, filtrowanie, wyszukiwanie, karta produktu
    │   ├── AuthController.php          # Rejestracja, logowanie, wylogowanie, Google OAuth
    │   ├── ProfileController.php       # Edycja danych klienta, zmiana hasła
    │   ├── CartController.php          # Koszyk w sesji, dodaj/zmień/usuń, kod rabatowy
    │   ├── OrderController.php         # Checkout, transakcja DB, historia zamówień, potwierdzenie do druku
    │   ├── ReviewController.php        # Dodawanie opinii 1–5★
    │   ├── ForecastController.php      # Dedykowana strona „Prognoza brań”
    │   └── Admin/
    │       ├── DashboardController.php # Statystyki sprzedaży i szybki przegląd
    │       ├── ProductController.php   # CRUD produktów + upload zdjęć
    │       ├── OrderController.php     # Lista zamówień, szczegóły, zmiana statusu + mail
    │       └── CouponController.php    # Zarządzanie kodami rabatowymi
    └── Views/                          # Szablony PHP z wspólnym layouts/main.php
```

---

## 4. Schemat bazy danych (`database/schema.sql`)

1. **`users`**: `id`, `email` (UNIQUE), `password_hash` (NULL dla kont Google), `google_id` (UNIQUE NULL), `role` (`ENUM('customer','seller')`), `full_name`, `phone`, `address`, `city`, `postal_code`, `created_at`, `updated_at`.
2. **`categories`**: `id`, `name`, `slug` (UNIQUE), `description`, `sort_order`.
   - 5 kategorii: `Wędki` (`wedki`), `Przynęty` (`przynety`), `Akcesoria` (`akcesoria`), `Zanęty` (`zanety`), `Odzież` (`odziez`).
3. **`products`**: `id`, `category_id` (FK), `name`, `slug` (UNIQUE), `description`, `specs` (tekst/parametry techniczne), `price` (`DECIMAL(10,2)`), `stock` (`INT UNSIGNED`), `image_path`, `weather_tag` (`ENUM('any','wind','rain','sun','cold')`), `is_active` (`TINYINT(1)`), `created_at`, `updated_at`.
4. **`coupons`**: `id`, `code` (UNIQUE), `discount_percent` (`TINYINT UNSIGNED`), `min_order_amount` (`DECIMAL(10,2)`), `is_active` (`TINYINT(1)`), `expires_at` (`DATETIME NULL`).
5. **`orders`**: `id`, `user_id` (FK), `status` (`ENUM('nowe','oplacone','w_realizacji','wyslane','dostarczone','anulowane')`), `subtotal`, `discount_amount`, `total_amount`, `coupon_code` (NULL), `shipping_name`, `shipping_address`, `shipping_city`, `shipping_postal_code`, `shipping_phone`, `payment_method`, `notes`, `created_at`, `updated_at`.
6. **`order_items`**: `id`, `order_id` (FK ON DELETE CASCADE), `product_id` (FK ON DELETE SET NULL), `product_name_snapshot`, `unit_price`, `quantity`.
7. **`reviews`**: `id`, `product_id` (FK ON DELETE CASCADE), `user_id` (FK ON DELETE CASCADE), `rating` (`TINYINT UNSIGNED` 1–5), `comment`, `created_at`, `UNIQUE(product_id, user_id)`.
8. **`weather_cache`**: `location_key` (PK), `payload_json`, `fetched_at`.

---

## 5. Mechanizmy bezpieczeństwa (20 pkt)

- **Ochrona przed SQL Injection:** 100% zapytań przez PDO prepared statements z `PDO::ATTR_EMULATE_PREPARES => false`.
- **Ochrona przed XSS:** globalny helper `e()` (`htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) używany przy każdym wyświetlaniu danych; nagłówki HTTP: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Content-Security-Policy`.
- **Ochrona przed CSRF:** token `bin2hex(random_bytes(32))` w sesji, sprawdzany `hash_equals()` na każdym żądaniu `POST` (formularze logowania, rejestracji, profilu, koszyka, zamówienia, opinii, panelu sprzedawcy).
- **Bezpieczne hasła:** `password_hash($pass, PASSWORD_DEFAULT)` oraz `password_verify()`, wymóg min. 8 znaków przy rejestracji i zmianie hasła.
- **Twarde sesje:** `cookie_httponly = 1`, `cookie_samesite = Lax`, `use_strict_mode = 1`, `session_regenerate_id(true)` przy logowaniu, rejestracji i wylogowaniu.
- **Kontrola dostępu i ochrona przed IDOR:** guardy `Auth::requireLogin()` i `Auth::requireSeller()`; zapytania o szczegóły zamówienia klienta zawsze filtrują `WHERE id = ? AND user_id = ?`.
- **Ochrona przed Brute-Force:** `RateLimiter` blokuje logowanie po 5 nieudanych próbach z tej samej sesji/IP na 5 minut.
- **Bezpieczny upload zdjęć:** walidacja typu MIME przez `finfo_file` (tylko `image/jpeg`, `image/png`, `image/webp`), limit 2 MB, generowanie losowej nazwy pliku + `.htaccess` w `public/uploads/products/` wyłączający wykonywanie skryptów PHP.
- **Integralność stanów magazynowych:** składanie zamówienia w transakcji PDO z `SELECT ... FOR UPDATE` na tabeli `products`, zapobiegające zamówieniu większej liczby sztuk niż dostępna.

---

## 6. Dodatkowe walory (30 pkt)

1. **Integracja z Open-Meteo API — „Prognoza brań”:**
   - 6 predefiniowanych łowisk/regionów Polski (Mazury – Giżycko, Zalew Zegrzyński, Jezioro Żywieckie, Wisła – Kraków, Odra – Wrocław, Zalew Soliński).
   - Pobiera bieżącą temperaturę, ciśnienie atmosferyczne, prędkość wiatru i opady; wynik cache'owany w tabeli `weather_cache` przez 30 minut.
   - Algorytm wylicza indeks brań (0–100) oraz dopasowuje `weather_tag` (`rain`, `wind`, `sun`, `cold`) i wyświetla polecane produkty ze sklepu.
   - Fallback: w razie niedostępności API wyświetla komunikat bez psucia strony.
2. **Powiadomienia e-mail (SMTP + Mailpit):**
   - Wysyłka przy: rejestracji konta, złożeniu zamówienia, zmianie statusu zamówienia przez sprzedawcę.
   - Lokalnie w Dockerze działa **Mailpit** (`http://localhost:8025`), który przechwytuje wszystkie maile do podglądu na żywo. Na hostingu produkcyjnym wystarczy wpisać dane SMTP w `.env`.
3. **Logowanie przez Google (OAuth 2.0):**
   - Czysta implementacja OAuth 2.0 (cURL + weryfikacja parametru `state` przeciw CSRF).
   - Przycisk automatycznie aktywny po wpisaniu `GOOGLE_CLIENT_ID` i `GOOGLE_CLIENT_SECRET` w `.env`.
4. **Opinie produktów (1–5★) + kody rabatowe:**
   - Zalogowany klient może dodać 1 opinię na produkt (ocena 1–5 + komentarz), średnia ocena widoczna w katalogu i na karcie produktu.
   - Kody rabatowe w koszyku (np. `RYBA10` -10%, `SZCZUPAK15` -15% od 200 zł), zarządzalne w panelu sprzedawcy.
5. **Potwierdzenie zamówienia do druku/PDF + dopracowany UI:**
   - Dedykowany widok `/zamowienia/{id}/potwierdzenie` ze stylami `@media print` i przyciskiem „Drukuj / Zapisz jako PDF”.
   - Spójny, responsywny interfejs w estetyce wędkarskiej (ciemna zieleń `#1b4332`, piaskowe akcenty `#d4a373`, czytelna typografia, własne ilustracje SVG dla 15 produktów startowych).

---

## 7. Konta i dane startowe (`database/seed.sql`)

- **Sprzedawca:** `sprzedawca@zlotysplawik.pl` / `Sprzedawca123!`
- **Klient:** `klient@zlotysplawik.pl` / `Klient123!`
- **Produkty:** 15 produktów (po 3 w każdej z 5 kategorii) z opisami, parametrami, cenami, stanem magazynowym i tagami pogodowymi.
- **Kupony:** `RYBA10` (10%, bez minimum), `SZCZUPAK15` (15%, od 200 zł).
- **Zamówienia i opinie:** 2 przykładowe zamówienia klienta oraz kilka opinii, aby panel sprzedawcy i katalog od razu prezentowały realne dane.

---

## 8. Ustalenia pozostawione do implementacji (moje decyzje domyślne)
- Nazwa sklepu: **Złoty Spławik** (łatwa do zmiany w jednym miejscu w konfiguracji/layoucie).
- Usunięcie produktu przez sprzedawcę, który występuje w historycznych zamówieniach: miękkie usunięcie (`is_active = 0`) lub `ON DELETE SET NULL` z zachowaniem `product_name_snapshot` w `order_items` — historia zamówień nigdy się nie psuje.
- Brak wymogu logowania do przeglądania sklepu i dodawania do koszyka; logowanie wymagane przy finalizacji zamówienia i dodawaniu opinii.
