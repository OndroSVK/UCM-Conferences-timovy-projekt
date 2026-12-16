# UCM Conferences

Funkčná aplikácia používa **Laravel v `backend/` a serverové Blade rozhranie**. Údaje registrácií, používateľov, príspevkov, platieb a exportov poskytuje backend. HTML stránky v koreni sú oddelený starší dizajnový prototyp; ich Live Server ani GitHub Pages nespúšťajú funkčnú aplikáciu.

## Živá inštalácia

[Verejný úvod](https://ucm.noronetwork.cloud/) · [Prihlásenie](https://ucm.noronetwork.cloud/login) · [Konferencia ANS 2027](https://ans2027.ucm.noronetwork.cloud/) · [Registrácia na ANS 2027](https://ans2027.ucm.noronetwork.cloud/register)

### Testovacie účty ANS 2027

| Účet | Rola |
| --- | --- |
| `jana.novakova@example.com` | Superadministrátor |
| `martin.kovac@example.com` | Organizátor ANS 2027 |
| `petra.horvathova@example.com` | Člen programového výboru ANS 2027 |
| `eva.polakova@example.com` | Účastník ANS 2027 |

Účty pochádzajú z ukážkového importu ANS. Prihlasovacie údaje poskytuje správca inštalácie. Po prihlásení sa otvorí rozhranie podľa roly.

Administrácia umožňuje pracovať s existujúcimi konferenciami. Nový ročník zakladá správca cez Artisan. Obsah a vzhľad verejných stránok sa upravujú v Blade a CSS. Formulár na zakladanie ročníkov a serverový editor webu sú ďalší rozsah. [Postup pre správcu](backend/README.md#skutočná-inštalácia-bez-seedu)

## Spustenie funkčnej aplikácie lokálne

V `backend/` nainštaluj závislosti cez `composer install`, priprav lokálny `.env` podľa `.env.example`, nastav databázu a `APP_URL`, vygeneruj chýbajúci `APP_KEY` a spusti `php artisan migrate`. Podrobný postup je v [backend README](backend/README.md) a [manuáli MariaDB](docs/prepojenie-databazy.md).

```sh
cd backend
php artisan serve
```

Login je na `http://localhost:8000/login`, registrácia konkrétnej konferencie napr. na `http://ans2027.localhost:8000/register`. Konferencia musí existovať v DB s príslušnou subdoménou. Pri databázovej fronte spusti `php artisan queue:work` v samostatnom termináli. Ukážkový seed je určený pre vývojovú databázu. Testy spustíš v `backend/` príkazom `vendor/bin/pest`.

Implementované prepojenie a hranice sú v [analýze a stave integrácie](docs/prepojenie-frontendu-backendu.md). Funkčné UI neobsahuje recenzentský proces, editor programu, hromadné správy ani serverový editor webu; tieto časti makety čakajú na rozšírenie backendu.

## Statický dizajnový prototyp (oddelená ukážka)

Nasledujúci opis a príkaz Python/Live Server sa vzťahujú iba na pôvodné HTML makety. Nepoužívaj ich na skutočné registrácie a platby.

Preklikateľný dizajnový prototyp konferenčného systému pre ANS 2027. Čisté HTML, CSS a JavaScript moduly, bez build kroku a bez aplikačných závislostí.

https://ondrosvk.github.io/UCM-Conferences-timovy-projekt/

## Dokumentácia v Gite

- [Projektová dokumentácia](docs/projektova-dokumentacia.md) – rozsah, architektúra, dáta, prevádzka a ďalší rozvoj.
- [Používateľská príručka](docs/pouzivatelska-prirucka.md) – používanie funkčnej aplikácie a postupy v statickom prototype.
- [AI príručka](docs/ai-prirucka.md) – mapa kódu, kontrakty, pravidlá úprav a overovanie.

[Index a doplnkové podklady](docs/README.md), [databázový model](docs/databaza.md), [report databázy](docs/report-databaza.md) a [zápisnice](docs/zapisnice.md). AI začína cez [AGENTS.md](AGENTS.md).
Dokumentáciu aktualizujeme spolu s funkčnými zmenami v rovnakom commite.

## Spustenie statického prototypu

V priečinku aplikácie (po klonovaní v koreni repozitára) spusti:

```sh
python3 -m http.server 8766 --bind 127.0.0.1
```

Otvor **http://localhost:8766/**. Funguje aj Live Server z VS Code. Použi HTTP server; priamy `file://` náhľad nenačíta JavaScript moduly.

Priame vstupy:

- [Verejná konferencia](http://localhost:8766/index.html)
- [Účastnícky účet](http://localhost:8766/participant/account.html)
- [Organizátor](http://localhost:8766/organizer/organizer.html)
- [Recenzent](http://localhost:8766/reviewer/reviews.html)
- [Programový výbor](http://localhost:8766/committee/committee-submissions.html)
- [Ekonomické oddelenie](http://localhost:8766/finance/payments.html)
- [Správa systému](http://localhost:8766/superadmin/conferences.html)

Horný prepínač mení rozhranie. **Mapa obrazoviek** otvorí 33 pôvodných obrazoviek, dva pomocné zoznamy a správu webu konferencie. Každá obrazovka je samostatný HTML dokument s vlastnou adresou. Funguje späť/vpred aj priame otvorenie bez serverových rewrite pravidiel. Pôvodné odkazy `#/…` sa presmerujú na nové HTML adresy.

## Obsah a interakcie

- Verejný úvod, trojdňový program, praktické informácie a textová maketa ochrany údajov.
- Prihlásenie, tri registračné kroky a obrazovky obnovy hesla.
- Účastnícky prehľad, profil, účasť a platba, príspevky, editor a detail so záložkami.
- Organizátorský prehľad, účastníci a detaily, príspevky a kontrola, recenzie, editor programu, komunikácia a exporty.
- Recenzentský formulár, rozhodnutie výboru, schvaľovanie programu.
- Platby a detail úhrady; konferencie/ročníky, nastavenia, pracovníci a záznam operácií.
- Vyhľadávanie a filtre tabuliek, prepínanie dní, dialógy, pridanie spoluautora, výber lokálneho súboru, náhľad správy a stiahnutie ukážkového CSV.

Všetky mená, počty, ceny, termíny a program ročníka 2027 sú vzorové. Prototyp nie je potvrdením finálneho rozsahu ani pravidiel konferencie. Nie je zapojený backend, autentifikácia, serverová databáza, e-mail, bankové služby ani serverový upload. Roly sú navigácia, nie zabezpečenie. Niektoré akcie iba zobrazia dialóg alebo potvrdenie; netvoria úplný stavový proces. Vybrané formuláre si pamätajú vzorové údaje počas práce v jednej karte cez `sessionStorage`, aj medzi stránkami a po obnovení. Zavretím karty sa relácia skončí. Heslá a súbory príspevkov sa neukladajú. Editor webu má samostatné lokálne úložisko obrázkov a konceptov, opísané nižšie. Pri vypnutom úložisku fungujú obrazovky aj interakcie na aktuálnej stránke, údaje sa medzi stránkami neprenesú.

CSV je iba lokálna ukážka; finálny Excel export zatiaľ nie je implementovaný. PDF náhľad zobrazuje ilustračný text, nie skutočný dokument.

## Editor webu v statickom prototype

Otvor [Web konferencie](superadmin/website.html), dostupný aj cez bočnú navigáciu administrácie. Obsahuje úpravu obsahu, HTML a CSS, nahratie obrázkov, priebežný náhľad pre desktop/tablet/mobil, uloženie konceptu, lokálne publikovanie a obnovu verzií.

Dáta a obrázky sa ukladajú do IndexedDB v tomto prehliadači; publikovanie prepína iba lokálny náhľad. Zmeny sa neposielajú na server ani nezapisujú do zdrojového webu. [Podrobný návod a technické členenie](docs/editor-webu.md).

## Štruktúra a úprava obrazoviek

- `index.html` – verejný úvod konferencie.
- `public/` – program, praktické informácie a ochrana údajov.
- `auth/` – prihlásenie, registrácia a obnova hesla.
- `participant/` – účastnícky účet, profil, účasť a príspevky.
- `organizer/` – organizátorský prehľad, registrácie, príspevky, recenzie, program, správy a exporty.
- `reviewer/`, `committee/`, `finance/`, `superadmin/` – obrazovky príslušných rolí.
- `styles.css` – spoločný vizuál a responzívne pravidlá.
- `app.js` – udalosti, formuláre, dialógy a uchovanie vzorového stavu.
- `routes.js` – katalóg obrazoviek a cesty pre prepínač rolí a mapu.
- `ui.js` – malé pomocné prvky dialógov, ikony a vzorové dáta.
- `docs/` – analýza a dokumentácia prototypu.

Texty, polia a rozloženie obrazovky upravuj priamo v jej HTML. Obsah je v `#screen-content` a zobrazí sa aj bez JavaScriptu. Spoločná navigácia je súčasťou každého dokumentu; pri zmene spoločnej položky ju uprav na dotknutých stránkach.

Dynamické časti sú obyčajné HTML `<template>` v tom istom súbore:

- `auth/register.html`: `register-step-0` až `register-step-2` – tri kroky registrácie;
- `participant/submission-detail.html` a `superadmin/settings.html`: `tab-0` až `tab-3`;
- stránky programu: `schedule-0` až `schedule-2` – tri dni;
- detailové stránky: `record-0`, `record-1`, … – varianty vzorových záznamov podľa `?id=`.

Prvá zobrazená verzia je v `#screen-content`, interaktívne varianty v pomenovaných šablónach pod obsahom stránky. Pri zmene predvoleného variantu uprav aj jeho šablónu. JavaScript iba prepína varianty a dopĺňa používateľom zadané údaje. HTML sa negeneruje build skriptom a nie je potrebný balíčkovací nástroj.

Príklad: účastnícky profil uprav v `participant/profile.html`, editor programu v `organizer/admin-program.html`. Pri pridaní novej obrazovky doplň aj katalóg v `routes.js` a príslušné odkazy navigácie. Relatívne odkazy fungujú aj na GitHub Pages pod cestou repozitára.

Aplikácia je samostatná: písmo a jeho licencia sú v `assets/`, favicon v `favicon.ico`. Repozitár obsahuje aplikáciu, jej dokumentáciu a vybrané zdrojové podklady v `docs/podklady/`. Zdrojový prezentačný web a konfigurácia školského hostingu nie sú jeho súčasťou.

## Backend a ďalší rozvoj

Backend je od 11. 11. 2026 v priečinku [`backend/`](backend/README.md): Laravel 13 na PHP 8.5+ a MariaDB (LXC, GNU/Debian 13). Rozhodnutia a stav sú v [backend.md](docs/backend.md). Tento statický prototyp a jeho GitHub Pages sa backendom nemenia. [Analýza obrazoviek](docs/frontend-analyza.md) zostáva podkladom pre ďalšiu revíziu.
