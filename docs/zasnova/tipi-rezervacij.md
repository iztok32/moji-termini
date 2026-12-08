# Zasnova: tipi rezervacij

Status: **1.–3. faza izvedene** (8. 12. 2026). Prenos rešitve iz `rezervacije-app` v model več podjetij.

## 1. Pojmi

- **Ponudba (tip rezervacije)** – `resource_types`: kaj podjetje ponuja (npr. »Frizerski salon«, »Jahanje«,
  »Sobe«). Določa **način rezervacije** in pravila. Podjetje ima poljubno ponudb; slug je edinstven znotraj
  podjetja.
- **Vir** – `resources`: kar se rezervira (frizer, konj, avto, soba, igrišče). Kapaciteta pove, koliko
  rezervacij vir sprejme hkrati. Vir je lahko povezan z zaposlenim (član podjetja).
- **Storitev** – `services`: pri načinu »storitve« (trajanje, čas za pripravo, cena, izvajalci).
- **Termin** – `timeslots`: pri načinu »termini« (dnevi v tednu, ura, obdobje veljavnosti, število mest,
  viri in vodje termina).
- **Delovni čas** – `working_hours`: privzeti za ponudbo, vir ima lahko svojega.
- **Zaprtje** – `closures`: celo podjetje, ponudba ali vir (prazniki, dopust, servis).
- **Rezervacija** – `bookings` (+ zgodovina v `booking_events`). Podatki stranke so vedno shranjeni na
  rezervaciji; `user_id` je izpolnjen, če ima stranka račun.

Vse tabele imajo `company_id`. Zapisi, vezani na ponudbo, ga vedno dobijo od ponudbe
(`InheritsCompanyFromType`).

## 2. Načini rezervacije

| Način      | Primer                    | Stranka izbere                     | Zaseda vir                      |
| ---------- | ------------------------- | ---------------------------------- | ------------------------------- |
| `timeslot` | jahanje, vadba, delavnica | termin na dan (+ vir, npr. konja)  | čas termina; mesta šteje termin |
| `service`  | frizer, masaža, posvet    | storitev, izvajalca, prost začetek | trajanje + čas za pripravo      |
| `nightly`  | sobe, hiške, najem avta   | vir in obdobje od–do               | od prihoda/prevzema do odhoda   |
| `hourly`   | igrišča, dvorane          | vir, dan, začetek in konec         | izbrani interval                |

Kdo izbere vir: stranka, samodejno (prvi prost) ali osebje kasneje.

Skupna pravila (`BookingService`):

- okno za rezervacije (najmanj X minut, največ Y dni vnaprej);
- gostje brez računa;
- potrjevanje;
- rok za odpoved;
- prepoved podvojene prijave;
- dovoljeni prehodi statusov;
- zaklepanje po ponudbi proti dvojnim rezervacijam.

**Osebje** je član podjetja s pravico `bookings.create`. Rezervira za stranko, ni omejeno z oknom za
rezervacije, njegove rezervacije pa so takoj potrjene.

Izračun razpoložljivosti (`App\Services\Booking`) ne uporablja scope-a aktivnega podjetja, ker rezervira
tudi stranka, ki ni član podjetja. Zato je vsaka poizvedba izrecno omejena na ponudbo ali njene vire.

## 3. Pravice

| Pravica             | Kaj omogoča                                                |
| ------------------- | ---------------------------------------------------------- |
| `services.view`     | ogled ponudbe (modul se v meniju imenuje »Ponudba«)        |
| `services.create`   | nova ponudba (iz predloge ali prazna)                      |
| `services.edit`     | nastavitve, viri, storitve, termini                        |
| `services.delete`   | izbris ponudbe                                             |
| `schedule.view`     | ogled urnika (zaprtja)                                     |
| `schedule.edit`     | delovni čas in zaprtja                                     |
| `bookings.view`     | seznam, podrobnosti in koledar svojih rezervacij           |
| `bookings.view_all` | vse rezervacije podjetja                                   |
| `bookings.create`   | rezervacija v imenu stranke (osebje)                       |
| `bookings.edit`     | status, dodelitev vira, interne opombe, odpoved ob zaprtju |

Ponudbe, vira ali termina s prihodnjimi rezervacijami ni mogoče izbrisati, prav tako ni mogoče
spremeniti načina rezervacije ali začetka termina.

## 4. Faze

1. **Izvedeno:**
    - podatkovni model;
    - vsi štirje načini in skupna pravila;
    - administracija ponudbe z zavihki: nastavitve, viri, storitve, termini, delovni čas;
    - predloge (jahanje, vadba, frizer, posveti, najem avtov, glamping, sobe, igrišča);
    - testi.
2. **Izvedeno — rezervacije za osebje:**
    - seznam z iskanjem in filtri ter koledar (teden in časovnica po virih);
    - nova rezervacija z izbirniki za vse štiri načine (osebje do 365 dni vnaprej, brez okna za stranke);
    - podrobnosti: sprememba statusa, dodelitev vira, interne opombe, zgodovina;
    - zaprtja (stran »Urnik«) s predogledom in po želji odpovedjo prizadetih rezervacij.

    Vidnost: z `bookings.view_all` vse rezervacije podjetja; samo z `bookings.view` le tiste na
    svojem viru, v terminih, ki jih vodi, ali ki jih je vnesel sam (`Booking::visibleTo`).

3. **Izvedeno — javna rezervacija:**
    - stran podjetja `/{slug}` z aktivno ponudbo in stran ponudbe `/{slug}/{ponudba}` z izbirnikom;
    - gostje (ime, e-pošta, telefon), če ponudba to dovoli; sicer prijava in vrnitev na rezervacijo;
    - prijavljen uporabnik rezervira na svoje ime – tudi član osebja na javni strani rezervira zase
      in upošteva pravila za stranke (okno, potrjevanje);
    - stran rezervacije `/booking/{oznaka}?token=…` za ogled in odpoved v roku (gost z žetonom,
      prijavljen lastnik brez njega; sicer 404); osebje kopira povezavo na strani rezervacije;
    - »Moje rezervacije« (`/my-bookings`, v meniju) pri vseh podjetjih.

    Javne poti so v `routes/web.php` zadnje, da ne prekrijejo poti aplikacije (slug podjetja ne sme
    sovpadati s prvim delom nobene poti – `CompanySlug`). Na javnih straneh globalni scope aktivnega
    podjetja ne sme veljati (stranka je lahko prijavljena kot član drugega podjetja): poizvedbe so
    izrecno omejene na podjetje iz naslova, relacije med zapisi iste ponudbe scope izklopijo.
    Poddomena (`slug.moji-termini.si`) in prilagoditev strani sodita v modul »Predstavitvena stran«.

4. **Obvestila:** e-pošta ob rezervaciji, potrditvi in odpovedi, opomniki.

Iz `rezervacije-app` še ni prenesenega:

- slike virov;
- omejitev na skupine strank;
- opomniki;
- razvrščanje ponudbe s potegom.
