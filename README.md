# Złoty Spławik — Sklep Wędkarski (PHP 8.3 + MariaDB)

Serwis e-commerce do sprzedaży sprzętu wędkarskiego (wędki, przynęty, akcesoria, zanęty, odzież), napisany w czystym PHP 8.3 w lekkiej architekturze MVC (Front Controller, własny PSR-4 autoloader, brak wymogu Composera na produkcji).

---

## Uruchomienie lokalne (Docker)

```bash
cp .env.example .env
docker compose up -d --build
```

Usługi po starcie:
- **Sklep (PHP + Apache):** http://localhost:8080
- **phpMyAdmin:** http://localhost:8081 (`app_user` / `app_pass`, baza `app_db`)
- **Mailpit (podgląd wysłanych e-maili SMTP):** http://localhost:8025

### Konta demo (z `database/seed.sql`)
- **Sprzedawca:** `sprzedawca@zlotysplawik.pl` / `Sprzedawca123!`
- **Klient:** `klient@zlotysplawik.pl` / `Klient123!`
- **Kody rabatowe:** `RYBA10` (-10%), `SZCZUPAK15` (-15% od 200 zł)

---

## Wdrożenie na klasyczny hosting PHP + MySQL

1. Ustaw `DocumentRoot` domeny na katalog `public/`.
2. Zaimportuj w phpMyAdmin pliki `database/schema.sql`, a następnie `database/seed.sql`.
3. Skopiuj `.env.example` jako `.env` i uzupełnij dane bazy (`DB_*`), serwera SMTP (`SMTP_*`) oraz opcjonalnie `GOOGLE_CLIENT_ID` i `GOOGLE_CLIENT_SECRET`.
4. Upewnij się, że katalog `public/uploads/products/` ma prawa zapisu dla PHP.

---

## Realizacja wymagań projektu

### 1. Funkcjonalność techniczna (50 pkt)
- **Treści statyczne i dynamiczne:** strona główna, O sklepie, Kontakt, Regulamin + dynamiczny katalog z wyszukiwarką, filtrami kategorii/ceny i sortowaniem.
- **Klient:** rejestracja, logowanie, wylogowanie, edycja danych profilu i hasła, koszyk, kody rabatowe, składanie zamówień, podgląd historii zamówień, dodawanie opinii (1–5★).
- **Sprzedawca (`/panel`):** dashboard ze statystykami, monitorowanie i filtrowanie zamówień, zmiana statusu zamówienia (z automatycznym mailem do klienta), pełny CRUD produktów (dodawanie, edycja, usuwanie/archiwizacja, upload zdjęć, stany magazynowe), zarządzanie kodami rabatowymi.

### 2. Bezpieczeństwo (20 pkt)
- **SQL Injection:** wyłącznie PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) + biała lista kolumn w `ORDER BY`.
- **XSS:** escaping wszystkich danych wyjściowych funkcją `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) + nagłówki HTTP (`Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`).
- **CSRF:** globalna, obowiązkowa weryfikacja tokena CSRF (`hash_equals`) w `Router::dispatch()` dla każdego żądania `POST`.
- **Hasła i sesje:** Argon2id (`password_hash(..., PASSWORD_ARGON2ID)`), `password_verify()`, automatyczna migracja starszych hashy przy logowaniu (`password_needs_rehash`), ciasteczka sesji `HttpOnly` + `SameSite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)` przy logowaniu/rejestracji/wylogowaniu.
- **Kontrola ról i IDOR:** guardy `Auth::requireLogin()` i `Auth::requireSeller()`; klient pobiera zamówienia wyłącznie przez `WHERE id = ? AND user_id = ?`.
- **Brute-force:** `RateLimiter` blokujący logowanie po 5 nieudanych próbach na 5 minut.
- **Bezpieczny upload zdjęć:** walidacja realnego typu MIME przez `finfo_file` (JPG/PNG/WEBP, maks. 2 MB), losowe nazwy plików, blokada wykonywania PHP w `public/uploads/products/.htaccess`.
- **Transakcje magazynowe:** składanie zamówienia w transakcji PDO z `SELECT ... FOR UPDATE`, eliminujące ujemne stany magazynowe.

### 3. Dodatkowe walory (30 pkt)
1. **Integracja z Open-Meteo API („Prognoza brań” `/prognoza-bran`):** bieżąca pogoda dla 6 polskich łowisk, cache 30 min w MariaDB (`weather_cache`), indeks brań (0–100) i rekomendacje produktów ze sklepu dopasowane do warunków pogodowych.
2. **Powiadomienia e-mail (SMTP):** mail powitalny po rejestracji, potwierdzenie zamówienia oraz powiadomienie o zmianie statusu przez sprzedawcę (własny klient SMTP + Mailpit w Dockerze).
3. **Logowanie przez Google (OAuth 2.0):** implementacja cURL z weryfikacją parametru `state` przeciw CSRF.
4. **System opinii (1–5★) i kody rabatowe** (`RYBA10`, `SZCZUPAK15`).
5. **Potwierdzenie zamówienia do druku / zapisu PDF** (`/zamowienia/{id}/potwierdzenie` z `@media print`).

---

## Uruchomienie testów automatycznych

```bash
for t in tests/*_test.php; do docker compose exec -T web php "$t"; done
```
