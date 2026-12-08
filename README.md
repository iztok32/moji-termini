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

Produkcija je https://moji-termini.si (projekt `moji-termini` v Dokployu): aplikacija iz slike
`iztokvozlic/moji-termini:latest` na Docker Hubu in baza PostgreSQL 17 kot ločena Dokployeva storitev.

Nova različica:

```sh
docker build --platform linux/amd64 -t iztokvozlic/moji-termini:latest .
docker push iztokvozlic/moji-termini:latest
```

nato v Dokployu za aplikacijo `web-app` sprožite **Deploy**. Migracije se izvedejo ob zagonu vsebnika.

Prva postavitev: spremenljivke po predlogi `.env.dokploy.example` (`APP_KEY` dobite s
`php artisan key:generate --show`, `DB_HOST` je interno ime Dokployeve baze), domena z vrati `80` in
HTTPS (Let's Encrypt), nosilec za `/var/www/html/storage/app/public`. Superadmina ustvarite v vsebniku s
`php artisan db:seed --class=SuperadminSeeder --force`.

V vsebniku tečejo nginx, PHP-FPM, queue worker in razporejevalnik (supervisord).

Lokalni preizkus produkcijske slike:

```sh
docker compose -f docker-compose.yml -f docker-compose.local.yml up --build   # http://localhost:8080
```
