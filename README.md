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

## Uruchomienie testów automatycznych

```bash
for t in tests/*_test.php; do docker compose exec -T web php "$t"; done
```
