# Moji termini — navodila za delo s kodo

Rezervacijska platforma za **več podjetij na enem mestu** (domena `moji-termini.si`). Sestrski projekt
`rezervacije-app`, ki je ena instanca na stranko — tukaj je ena aplikacija za vsa podjetja.
Pregled je v `README.md`.

## Sklad

Laravel 13 + Inertia 3 + React 19 + TypeScript + Tailwind 4 + shadcn/ui (Laravelov React starter kit),
Fortify (prijava, dvostopenjska prijava, passkeys), Wayfinder (tipizirane route/akcije v TS — mape
`resources/js/actions|routes|wayfinder` se generirajo, niso v gitu). shadcn komponente so v
`resources/js/components/ui` (dodajanje: `npx shadcn@latest add <ime>`).

## Model več podjetij

- Vse teče na enem naslovu. Uporabnik je lahko član več podjetij in aktivno podjetje izbira s seznama.
- Administrator določa pravila in delovanje vsakega podjetja posebej (nastavitve na ravni podjetja).
- Predstavitvena stran podjetja je na poddomeni (`firma.moji-termini.si`) ali poti (`/firma`) —
  odvisno od nastavitev in mesečnega paketa podjetja.
- Paketi so v tabeli `plans` (model `Plan`, ključ `key` je stalen): cena v centih, ugodnosti, moduli
  (`modules`) in omejitve (`max_members`, `max_offers`; null = neomejeno). Ureja jih superadmin v
  Platformi → Paketi; javni aktivni paketi so v ceniku na domači strani.
- Prijava z enotnim računom (Google, Facebook) teče prek Socialite (`SocialLoginController`, `App\Services\SocialLogin`,
  tabela `social_accounts`). Ponudnik je na voljo, ko ima v .env `*_CLIENT_ID` in `*_CLIENT_SECRET`
  (`App\Support\SocialProviders`). Obstoječ uporabnik z istim e-naslovom se samodejno poveže; 2FA velja tudi tu.
- Mobilna aplikacija (Expo, Android in iOS) je ločen projekt in repozitorij `moji-termini-expo` v
  `D:\expo-project\moji-termini-expo` (svoj `AGENTS.md` in README).
  Podatke dobiva prek API-ja `/api/v1` (`routes/api.php`, kontrolerji `App\Http\Controllers\Api\V1`, prijava z
  žetonom Sanctum, 2FA velja tudi tu). API uporablja iste storitve kot splet (`BookingService`, `BookingPresenter`);
  poti osebja so v skupini `company` z `->can()` kot na spletu. Poti API-ja imajo vsaj tri dele (`api/v1/…`),
  da jih ne prekrije stran podjetja `/{podjetje}/{ponudba}`.
- Podatki podjetij so ločeni: vsaka poizvedba po podatkih podjetja mora biti omejena na aktivno podjetje
  (modeli podjetja uporabljajo trait `BelongsToCompany`).
- Vloge in pravice: zasnova je v `docs/zasnova/vloge-in-pravice.md`. Moduli in pravice (`modul.akcija`)
  so v `config/modules.php`; po spremembi poženi `php artisan permissions:types`. Poti podjetja so v
  skupini `company` v `routes/web.php` in vsaka ima `->can('modul.akcija')`. Superadmin je
  `users.is_superadmin`. Testni uporabniki so v `DatabaseSeeder` (geslo `password`);
  superadmin je iz `.env` (`SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD` – geslo ali bcrypt hash).
  Obsežni lokalni testni podatki: `php artisan db:seed --class=DemoSeeder` (24 podjetij, 320 uporabnikov
  `@demo.test` z geslom `password`, superadmin `admin@demo.test`, ~1500 rezervacij prek `BookingService`
  in zgodovina v dnevniku sprememb; ponovni zagon najprej pobriše
  svoje prejšnje podatke, ostalih ne). V produkciji jih naloži `php artisan demo:seed --password=…`
  (geslo vseh demo računov je obvezno, `admin@demo.test` tam ni superadmin), odstrani `php artisan
  demo:purge`. Pošta na naslove `.test` se v produkciji ne pošilja (`AppServiceProvider::configureMail`).
  Faker je zato v `require`, ne v `require-dev`.

## Okolje

- Lokalno teče na Laravel Herd (PHP 8.5): http://moji-termini.test. `php`, `composer`, `psql`
  so Herdovi (v PowerShellu; v Git Bashu niso na PATH). Baza je Herdov PostgreSQL
  (127.0.0.1:5432, `root`, brez gesla, baza `moji_termini`); testi tečejo na SQLite v pomnilniku.
- Lokalni `.env` ima `QUEUE_CONNECTION=sync` (Herd nima queue workerja); v produkciji je `database`
  z workerjem in razporejevalnikom v supervisord. Pošta gre v Herdov lovilnik (SMTP 2525).
- Produkcija: https://moji-termini.si na Dokployu (VPS, SSH `dokploy-vps`), projekt `moji-termini`:
  aplikacija `web-app` iz slike `iztokvozlic/moji-termini:latest` (Docker Hub) in baza `moji-termini-db`
  (PostgreSQL 17). Sliko zgradiš lokalno (`docker build --platform linux/amd64 -t
  iztokvozlic/moji-termini:latest .`), pushneš in v Dokployu sprožiš Deploy. Spremenljivke so v Dokployu
  (predloga `.env.dokploy.example`), domeno in HTTPS ureja Dokployev Traefik. Superadmina ustvariš z
  `php artisan db:seed --class=SuperadminSeeder --force` v vsebniku (ne `db:seed` — ta doda testne podatke).
- Ne poganjaj artisan v Dockerju z bind mountom projekta — `storage:link` v vsebniku pokvari
  `public/storage`. Docker je lokalno samo za preizkus produkcijske slike.
- Node je lokalen: `npm run types:check`, `npm run build`, `npm run check` (lint + format).
- Po spremembah PHP poženi `vendor/bin/pint` in teste (`php artisan test`).

## Pravila

- Komentarji v kodi so slovenski, identifikatorji angleški.
- Večjezičnost (sl, en, de, it, hr; seznam v `config/app.php` → `locales`): ključ prevoda je slovensko
  besedilo, prevodi so v `lang/{en,de,it,hr}.json` (skupni za PHP `__()` in React). V Reactu `t('…',
  { ime })` iz `@/lib/i18n`, za konstante na ravni modula `lt('…')` in prevod ob izrisu s `t()`,
  množina `plural(n, 'ena|dve|tri|pet')` (prevodi imajo oblike CLDR: en/de/it 2, hr 3). V PHP namesto
  sestavljanja nizov `__('… :ime', [...])`. Jezik izbere `SetLocale` (uporabnik → seja → brskalnik → sl).
  Po dodajanju besedil poženi `npm run i18n:check` in dopolni manjkajoče prevode. `lang/sl.json` ima samo
  angleške ključe ogrodja (e-pošta, strani z napakami). Barvna tema je v piškotku `color_theme`.
- Časi so lokalni čas podjetja (`APP_TIMEZONE`), datumi v Inertia props so `Y-m-d` / `Y-m-d\TH:i` brez pasu.
