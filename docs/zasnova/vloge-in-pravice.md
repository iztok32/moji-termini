# Zasnova: vloge, pravice, moduli in meni

Status: **sprejeto** (8. 12. 2026), izvedene faze 1–4. Odstopanja se zapišejo sem.

## 1. Izhodišča

Sistem v `caa-register` in `kk-karlo` je deloval, a pregled je pokazal težave, ki se jim tukaj izognemo:

| Težava v starih projektih                                                                                                      | Odločitev za moji-termini                                                                                                             |
| ------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------- |
| Pravice so v bazi, koda se nanje sklicuje po imenu → za vsako novo stran podatkovna migracija (`reconcile_…`, `add_missing_…`) | **Moduli in pravice so definirani v kodi** (register). V bazi je samo, katera vloga ima katero pravico.                               |
| Superadmin = vloga brez nadrejene (`created_by_role_id = null`); ob brisanju nadrejene vloge postanejo podrejene superadmin    | **Superadmin platforme je zastavica `users.is_superadmin`**, ločena od vlog v podjetjih.                                              |
| Hierarhija vlog (`created_by_role_id`, `role_visibility`), rekurzivni izračun vidnosti, N+1 poizvedbe                          | **Ni hierarhije.** Vloge so vezane na podjetje; varovalo je pravilo »ne moreš dodeliti pravice, ki je nimaš«.                         |
| Vidnost menija iz treh virov (`permission`, `allowed_roles` s slugi, `url`↔`web_root`)                                         | **Meni se izpelje iz registra modulov**; element je viden, če ima uporabnik pravico `<modul>.view` in je modul vklopljen za podjetje. |
| Lastni `CheckPermission` middleware, preusmeritev namesto 403                                                                  | **Laravelov `Gate`**: `->can()` na poteh, `$this->authorize()`, `@can`, politike za modele. Zavrnitev je 403.                         |
| Kontrole v kontrolerjih ponekod manjkajo (dodelitev pravic vlogi, ki je uporabnik ne vidi)                                     | **Vsa pravila v enem servisu** (`RoleManager`), kontrolerji ga samo kličejo; pravila pokrije matrični test.                           |
| Pivot tabele brez edinstvenih ključev, `slug unique` + soft delete                                                             | Sestavljeni primarni ključi na pivotih, brez soft delete na vlogah in pravicah (zgodovina je v revizijskem dnevniku).                 |

## 2. Pojmi

- **Platforma** – celotna aplikacija `moji-termini.si`. Upravlja jo **superadmin** (`users.is_superadmin`).
- **Podjetje** (`companies`) – najemnik. Vsi podatki podjetja so omejeni nanj.
- **Član** – uporabnik, ki pripada podjetju (`company_user`). Uporabnik je lahko član več podjetij, v vsakem z eno vlogo.
- **Aktivno podjetje** – podjetje, v katerem uporabnik trenutno dela (izbira s seznama). Vse pravice se preverjajo glede nanj.
- **Modul** – zaokrožen del aplikacije (rezervacije, storitve, zaposleni …). Definiran v kodi.
- **Pravica** – `<modul>.<akcija>`, npr. `bookings.edit`. Definirana v kodi.
- **Vloga** (`roles`) – poimenovan nabor pravic **znotraj enega podjetja**.
- **Paket** – mesečni paket podjetja; določa, kateri moduli so podjetju na voljo.

Stranke, ki rezervirajo termin, **niso člani podjetja** in nimajo vlog. Njihov dostop (svoje rezervacije) urejajo politike nad modeli, ne ta sistem.

## 3. Register modulov in pravic (koda)

En vir resnice je `config/modules.php`, bere ga `app/Authorization/ModuleRegistry.php`.
Zaposleni imajo vedno uporabniški račun, zato ločenega modula `staff` ni – zaposleni so člani
podjetja (modul `members`, v meniju »Zaposleni«).

```php
// Register modulov: vsak modul ima pravice, element menija in pogoj paketa
return [
    'bookings' => [
        'label' => 'Rezervacije',
        'actions' => ['view', 'create', 'edit', 'delete', 'view_all'],
        'nav' => ['route' => 'company.bookings.index', 'icon' => 'calendar', 'order' => 10],
        'plans' => ['basic', 'pro', 'business'],
    ],
    'services'  => [..., 'actions' => ['view', 'create', 'edit', 'delete']],
    'customers' => [..., 'actions' => ['view', 'create', 'edit', 'delete', 'export']],
    'schedule'  => [..., 'actions' => ['view', 'edit']],          // delovni čas, odsotnosti
    'website'   => [..., 'actions' => ['view', 'edit'], 'plans' => ['pro', 'business']],
    'settings'  => [..., 'actions' => ['view', 'edit']],          // nastavitve podjetja
    'members'   => [..., 'actions' => ['view', 'invite', 'edit', 'remove']],
    'roles'     => [..., 'actions' => ['view', 'manage']],
    'billing'   => [..., 'actions' => ['view', 'manage']],        // paket, računi
];
```

- Akcije niso omejene na CRUD; posebne akcije (`bookings.view_all` – vidi rezervacije vseh zaposlenih,
  ne samo svojih) se dodajo kot nov niz.
- Element menija modula, katerega pot še ne obstaja, se ne prikaže – moduli se lahko dodajajo postopoma.
- Ukaz `php artisan permissions:prune` odstrani iz `role_permission` pravice, ki jih v registru ni več
  (npr. po preimenovanju). Nove pravice ne potrebujejo migracije.
- TypeScript tip `Permission` (unija vseh nizov) ustvari `php artisan permissions:types` v
  `resources/js/types/permissions.ts`; test pade, če datoteka ni usklajena z registrom.

## 4. Podatkovni model

```
users
  is_superadmin        bool, privzeto false          (že obstaja)
  current_company_id   FK companies, null            aktivno podjetje, ohrani se med napravami

companies
  id, name, slug (unique), plan (string), is_active, …

company_modules                                     izjeme od paketa (ureja superadmin)
  id, company_id FK, module (string), enabled bool
  UNIQUE (company_id, module)

roles
  id
  company_id   FK companies, cascade
  name         string
  type         string: 'owner' | 'system' | 'custom'
  description  text, null
  sort_order   int
  timestamps
  UNIQUE (company_id, name)

role_permission
  role_id FK roles, cascade
  permission   string                 npr. 'bookings.edit'
  PK (role_id, permission)

company_user
  company_id FK companies, cascade
  user_id    FK users, cascade
  role_id    FK roles, restrict       vloge, ki jo ima kdo, ni mogoče izbrisati
  is_active  bool                     začasno onemogočen član (ostane v zgodovini)
  joined_at, timestamps
  PK (company_id, user_id)
  CHECK: roles.company_id = company_user.company_id  (v servisu + test)

company_invitations
  id, company_id, email, role_id, token (hash), invited_by, expires_at, accepted_at
```

### Vloge ob ustvarjanju podjetja

Iz predlog v kodi (`app/Authorization/RoleTemplates.php`) se podjetju ustvarijo:

| Vloga      | `type`   | Pravice                                                                                                              |
| ---------- | -------- | -------------------------------------------------------------------------------------------------------------------- |
| Lastnik    | `owner`  | **vse** pravice modulov, ki jih ima podjetje – ne shranjujejo se, izračunajo se. Ni je mogoče urejati ali izbrisati. |
| Upravitelj | `system` | vse razen `billing.*` in `roles.manage` (uredljivo)                                                                  |
| Zaposleni  | `system` | `bookings.view/create/edit`, `schedule.view`, `customers.view` (uredljivo)                                           |

- `system` vloge se lahko urejajo (pravice, ime), ne pa izbrišejo.
- `custom` vloge ustvari lastnik ali kdor ima `roles.manage`.
- Ko se v register doda nov modul, predloga določi, ali ga `system` vloge dobijo privzeto
  (ukaz `roles:apply-template-defaults` za obstoječa podjetja – zavestno, ne samodejno).

## 5. Pravilo preverjanja

`$user->can('bookings.edit')` vrne `true`, če velja:

1. uporabnik je **superadmin** → da (`Gate::before`);
2. sicer: obstaja **aktivno podjetje**, uporabnik je njegov **aktiven član** in podjetje je aktivno
   (neaktiven član nima dostopa do podjetja, tudi če je lastnik);
3. **modul je vklopljen** za podjetje (paket + `company_modules`);
4. vloga je **lastnik** → da; sicer mora biti pravica v `role_permission` njegove vloge.

Izvedba:

- `CompanyContextResolver` (scoped singleton) razreši za uporabnika `CompanyContext` (aktivno podjetje,
  članstvo, vloga, pravice) z nekaj poizvedbami in ga hrani do konca zahteve. Predpomnjenje med zahtevami
  ni potrebno. Če aktivno podjetje ni (več) dostopno, izbere prvo dostopno po imenu in ga shrani;
  superadminu podjetja ne izbere samodejno.
- `Gate::before` v `AppServiceProvider`: za sposobnosti z obliko `modul.akcija` vrne odgovor
  `CompanyContext`, za ostale `null` (da delujejo politike) – superadmin dobi `true` za vse.
- Poti: `Route::get(...)->can('bookings.view')`. Za neveljavno pravico (ni v registru) `Gate` vrže izjemo
  v razvoju/testih, v produkciji zavrne – tipkarske napake se ne smejo tiho »dovoliti«.
- **Politike nad modeli** (npr. `BookingPolicy::update`) preverijo pravico in da model pripada aktivnemu
  podjetju (ter npr. `bookings.view_all` ali »je moja«).
- **Ločitev podatkov**: trait `BelongsToCompany` z globalnim scope-om na `company_id` aktivnega podjetja in
  samodejnim polnjenjem ob ustvarjanju. Pravice niso nadomestilo za scope – oboje velja hkrati.
  Prijavljen uporabnik brez aktivnega podjetja ne vidi ničesar. Brez prijavljenega uporabnika (konzola,
  opravila v vrsti, javne strani podjetja) scope ne velja – tam se podjetje omeji izrecno.
- Poti podjetja so pod `/company/...` z imeni `company.*` in middlewarom `company` (zahteva aktivno
  podjetje). Ker bodo javne strani podjetij na `/{slug}`, morajo biti predpone poti aplikacije
  (`company`, `platform`, `dashboard`, `settings`, `login` …) rezervirane in nedovoljene kot slug podjetja.
- Zamenjava aktivnega podjetja (`POST /companies/{company}/switch`) dovoli le podjetja, kjer je uporabnik
  aktiven član (superadmin: katerokoli).

## 6. Pravila upravljanja vlog in članov

Vsa v `RoleManager` / `MemberManager`, kontrolerji jih samo kličejo:

1. Vloge in člane ureja kdor ima `roles.manage` oz. `members.*` – **samo v aktivnem podjetju**
   (vloga iz drugega podjetja → 404).
2. **Ne moreš dodeliti pravice, ki je sam nimaš** (lastnik in superadmin imata vse).
3. **Ne moreš urejati svoje vloge** in si ne moreš spremeniti svoje vloge (razen lastnik, ki ostane lastnik).
4. **Vlogo lastnika lahko dodeli ali odvzame samo lastnik**; podjetje ima vedno vsaj enega aktivnega lastnika
   (zadnjega ni mogoče odstraniti, onemogočiti ali mu spremeniti vloge). Prenos lastništva je ločena akcija.
5. Član ne more dobiti vloge, ki ima več pravic kot vloga tistega, ki ga vabi/ureja (sledi iz 2).
6. Vloge, ki jo ima kak član, ni mogoče izbrisati – najprej se člani prerazporedijo.

Izvedba (2. faza, `app/Services`):

- Pravilo 2 velja za spremembe: akter lahko pravici vloge doda ali odvzame le, če jo ima sam; ostale
  pravice vloge (tudi moduli izven paketa) ostanejo, kot so.
- Pravilo 3 velja za vse razen superadmina: nihče ne ureja svoje vloge ali svojega članstva
  (tudi lastnik ne – odhod iz podjetja in prenos lastništva sta ločeni akciji, še nista narejeni).
- Zaposlenega lahko ureja le, kdor ima vse pravice njegove vloge (lastnika torej samo lastnik).
- Izbrisati je mogoče samo lastne (`custom`) vloge; privzete se lahko le urejajo.

### Vabila

- Vabilo (`company_invitations`) je vezano na e-naslov in vlogo, velja 7 dni. V bazi je samo zgoščena
  vrednost žetona; ponovno pošiljanje ustvari nov žeton (stara povezava ne deluje več) in podaljša rok.
  Ponovno vabilo istega naslova obnovi obstoječe čakajoče vabilo.
- Stran vabila (`/invitations/{žeton}`) je javna. Gost se prijavi ali registrira in se vrne nanjo.
  Sprejme ga lahko le prijavljen uporabnik s **potrjenim istim e-naslovom**; podjetje postane njegovo
  aktivno podjetje.
- Po registraciji je treba najprej potrditi e-naslov, nato znova odpreti povezavo iz vabila.

## 7. Meni

- Meni se zgradi na strežniku iz registra: moduli z `nav`, za katere ima uporabnik `<modul>.view`,
  razvrščeni po `order`. Ni tabele `navigation_items` in ni urejanja menija v administraciji.
- Deli se kot Inertia prop `navigation` skupaj z `auth.permissions` (seznam pravic v aktivnem podjetju)
  in `auth.company` (aktivno podjetje + seznam podjetij za preklop).
- Superadmin ima dodaten razdelek **Platforma**.
- Frontend: `usePermission().can('bookings.edit')` za skrivanje gumbov. To je samo udobje –
  strežnik vedno preveri sam.

Če bo kasneje potrebno, da podjetje preimenuje ali preuredi elemente menija, se doda tabela
`company_nav_overrides` (company_id, module, label, order, hidden) – vidnost pa ostane vezana na pravice.

## 8. Administracija (zasloni)

**Platforma** (samo superadmin)

- _Podjetja_: seznam, ustvarjanje (z lastnikom), paket, vklop/izklop modulov (`company_modules`),
  aktivno/neaktivno, vstop v podjetje (preklop aktivnega podjetja), urejanje zaposlenih (vloga, dostop,
  odstranitev) in vabil brez vstopa v podjetje – superadmin deluje kot lastnik, podjetje mora obdržati
  aktivnega lastnika.
- _Uporabniki_: seznam vseh, članstva, `is_superadmin`.
- _Paketi_: cena (mesečna, letna), ugodnosti za cenik, moduli, omejitve, aktiven/v ceniku/priporočen.
- _Moduli_: pregled registra (samo branje) – kateri paketi jih vsebujejo.

Izvedba (3. faza): poti `/platform/...` (`platform.*`) z middlewarom `superadmin`; test preveri, da ga ima
vsaka pot platforme.

- Novo podjetje: če uporabnik z e-naslovom lastnika obstaja, postane lastnik; sicer se podjetje ustvari
  brez članov in lastnik dobi vabilo z vlogo Lastnik.
- Slug podjetja (`App\Rules\CompanySlug`): male črke brez šumnikov, številke in vezaji, 3–63 znakov;
  ne sme biti prvi del katerekoli poti aplikacije ali rezervirano ime (`www`, `api`, `admin` …).
- Superadmin si vloge superadmina ne more odvzeti sam – tako vedno ostane vsaj eden.
- Sprememba paketa, izjeme modulov in deaktivacija podjetja veljajo takoj (ob naslednji zahtevi).

**Podjetje** (po pravicah)

- _Člani_: seznam, povabilo po e-pošti z vlogo, sprememba vloge, onemogoči/odstrani.
- _Vloge_: seznam vlog s številom članov; urejanje kot **matrika modul × akcija** s stikali
  (moduli, ki jih paket nima, so prikazani zatemnjeni s pojasnilom), zraven predogled menija za izbrano vlogo
  (izračunan z istim graditeljem menija kot pravi meni, ne s ponovljeno logiko).

## 9. Revizija

Vsaka sprememba vlog, pravic vlog, članstev, lastništva, `is_superadmin` in `company_modules` se zapiše
v `audit_logs` (kdo, podjetje, kaj, pred/po, čas, IP). Prikaz v podjetju (_Dnevnik_) in na platformi.

Izvedba: `App\Services\Audit::record()` kličejo servisi (`RoleManager`, `MemberManager`) in krmilniki
platforme. Dogodki: `role.created|updated|deleted`, `member.role_changed|activated|deactivated|removed|joined`,
`invitation.sent|resent|cancelled`, `company.created|updated|modules_updated`,
`user.superadmin_granted|revoked`, `superadmin.entered_company`. Ime izvajalca se shrani ob zapisu
(ostane tudi po izbrisu računa). Dnevnik podjetja je modul `audit` (pravica `audit.view`), dnevnik
platforme (`/platform/audit`) vidi samo superadmin. Pravila hrambe (brisanje starih zapisov) še ni.

## 10. Testi

- **Matrični test** (`PermissionMatrixTest`): za vsako pravico iz registra, vsako predlogo vloge in vsak
  paket preveri `$user->can(...)`. Nova pot brez `->can` pade na testu `RouteAuthorizationTest`
  (»vse poti z middlewarom `company` imajo avtorizacijo«).
- Ločitev podatkov: uporabnik podjetja A ne vidi/ne spremeni ničesar iz podjetja B (tudi z ročnim ID-jem).
- Pravila iz poglavja 6, vsako s svojim testom.
- Izklop modula / sprememba paketa odvzame dostop brez spremembe vlog.

## 11. Faze izvedbe

1. `companies`, `company_user`, `roles`, `role_permission`, register, `CurrentCompany`, `Gate::before`,
   preklop podjetja, meni iz registra, matrični test.
2. Administracija podjetja: člani (vabila), vloge (matrika).
3. Administracija platforme: podjetja, paketi/moduli, uporabniki.
4. Revizijski dnevnik.

## 12. Odločitve (8. 12. 2026)

1. **Paketi** so v tabeli `plans` (od 9. 12. 2026; prej v kodi): cena, ugodnosti, moduli in omejitve
   (zaposleni, ponudbe) se urejajo v Platformi → Paketi. Izjeme za posamezno podjetje so v `company_modules`.
2. **Ena vloga na člana.** Več vlog se lahko doda kasneje brez spremembe pravila (unija pravic).
3. **Zaposleni ima vedno uporabniški račun**; neaktiven član nima dostopa do podjetja.
4. **Vstop superadmina v podjetje se beleži** v revizijski dnevnik (4. faza).
5. **Revizija je lastna tabela `audit_logs`** (servis `App\Services\Audit`), brez paketa: beležimo
   poslovne dogodke s pomenom (npr. »spremenjena vloga«), ne surovih sprememb modelov.

### Zakaj ne `spatie/laravel-permission`

Paket podpira podjetja (»teams«), a pravice hrani v bazi (spet sinhronizacija s kodo), ne pozna lastnika z
vsemi pravicami, vklopa modulov po paketu niti pravila »ne dodeliš, česar nimaš«. Vse to bi morali dograditi;
lastna izvedba z registrom je manjša (nekaj sto vrstic) in jo v celoti pokrijejo testi.
