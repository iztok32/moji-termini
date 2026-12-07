# Moji termini

Rezervacijska platforma za več podjetij na enem mestu (moji-termini.si).
Laravel 13 + Inertia 3 + React 19 + TypeScript + Tailwind 4 + shadcn/ui.

## Lokalni razvoj (Laravel Herd)

```sh
composer install
npm install
cp .env.example .env && php artisan key:generate
psql -h 127.0.0.1 -U root -d postgres -c "CREATE DATABASE moji_termini;"
php artisan migrate
npm run dev            # ali npm run build
```

Aplikacija: http://moji-termini.test (mapa `D:\web-project` je v Herdu parkirana).

## Produkcija (Dokploy)

1. V Dokployu ustvarite storitev **Docker Compose**, vir je repozitorij `iztok32/moji-termini` (veja `main`), datoteka `docker-compose.yml`.
2. V zavihku **Environment** nastavite spremenljivke po predlogi `.env.dokploy.example`
   (`APP_KEY` dobite s `php artisan key:generate --show`).
3. V zavihku **Domains** dodajte domeno: storitev `app`, vrata `80`, HTTPS.
4. Deploy. Migracije se izvedejo ob zagonu vsebnika.

V vsebniku tečejo nginx, PHP-FPM, queue worker in razporejevalnik (supervisord).
Baza in naložene datoteke so v Docker volumnih `postgres_data` in `storage_uploads`.

Lokalni preizkus produkcijske slike:

```sh
docker compose -f docker-compose.yml -f docker-compose.local.yml up --build   # http://localhost:8080
```
