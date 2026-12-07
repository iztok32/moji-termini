# Moji termini — navodila za delo s kodo

Rezervacijska aplikacija (Laravel 13 + Inertia/React + TypeScript + Tailwind 3), sestrski projekt
`rezervacije-app` z drugačno filozofijo. Pregled je v `README.md`.

## Okolje

- Lokalno teče na Laravel Herd (PHP 8.5): http://moji-termini.test. `php`, `composer`, `psql`
  so Herdovi (v PowerShellu; v Git Bashu niso na PATH). Baza je Herdov PostgreSQL
  (127.0.0.1:5432, `root`, brez gesla, baza `moji_termini`); testi tečejo na SQLite v pomnilniku.
- Lokalni `.env` ima `QUEUE_CONNECTION=sync` (Herd nima queue workerja); v produkciji je `database`
  z workerjem in razporejevalnikom v supervisord. Pošta gre v Herdov lovilnik (SMTP 2525).
- Produkcija: Dokploy, storitev "Docker Compose" iz `docker-compose.yml` (aplikacija + PostgreSQL).
  Spremenljivke so v Dokployu (predloga `.env.dokploy.example`), domeno in HTTPS ureja Dokployev Traefik.
- Ne poganjaj artisan v Dockerju z bind mountom projekta — `storage:link` v vsebniku pokvari
  `public/storage`. Docker je lokalno samo za preizkus produkcijske slike.
- Node je lokalen: `npx tsc --noEmit`, `npm run build`.
- Po spremembah PHP poženi `vendor/bin/pint` in teste (`php artisan test`).

## Pravila

- Komentarji v kodi so slovenski, identifikatorji angleški.
- Časi so lokalni čas podjetja (`APP_TIMEZONE`), datumi v Inertia props so `Y-m-d` / `Y-m-d\TH:i` brez pasu.
