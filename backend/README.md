# UCM Conferences — backend

Laravel 13, PHP 8.5+, MariaDB. Rozhodnutia, moduly, otvorené otázky a stav sú v [docs/backend.md](../docs/backend.md).

## Funkčný frontend

Rozhranie je serverové Blade v `resources/views`; CSS a UI skript sú v `public/`. Registrácia má tri kroky a zhrnutie, účastník vlastný dashboard a zoznam príspevkov, administrácia databázový prehľad `/admin/overview`. Na údaje ani operácie sa nepoužíva starý `app.js` alebo browser storage. Verejné HTML makety v koreni a GitHub Pages sú samostatný dizajnový podklad.

Document root servera musí byť tento priečinok **`public/`**, nie koreň repozitára alebo Laravel projektu. Všetky údaje a oprávnenia poskytujú existujúce Actions. Recenzie, program, hromadné e-maily a serverový editor webu zatiaľ nemajú funkčné rozhranie. Jazyk je EN.

Pri poslednom overení verejného úvodu prešlo 283 testov na SQLite. Na samostatnej MariaDB 11.8.10 prešli migrácie, import ANS a `conferences:db-check` vrátane kontroly zámkov. [Detail integrácie](../docs/prepojenie-frontendu-backendu.md) · [Overenie MariaDB](../docs/prepojenie-databazy.md#5-automatické-testy-na-mariadb)

## Spustenie lokálne

Pre lokálnu SQLite treba PHP 8.5 s rozšíreniami `pdo_sqlite`, `mbstring`, `intl`, `gd`, `zip`, `fileinfo` a Composer. Po skopírovaní `.env.example` nastav v lokálnom `.env` hodnotu `DB_CONNECTION=sqlite`, odstráň nastavenia pripojenia MariaDB a nastav `SEED_USER_PASSWORD` pre testovacie účty. Nasledujúci postup platí pre novú lokálnu databázu.

```sh
composer install
cp -n .env.example .env
# Uprav lokálny .env podľa postupu vyššie.
touch database/database.sqlite
php artisan key:generate        # iba ak APP_KEY chýba
php artisan migrate --seed
php artisan serve
```

Lokálne konferencie SQLite seedu sú na `http://ans2027.localhost:8000` a `http://ans2028.localhost:8000`. Login je na `http://localhost:8000/login`. SQLite seed používa napríklad `organizer@example.test` a `participant@example.test`. Import ANS na MariaDB používa [samostatný zoznam účtov](../README.md#testovacie-účty-ans-2027). Pri databázovej fronte spusti v ďalšom termináli `php artisan queue:work`.

## MariaDB

Postup pripojenia, kontroly a testov na MariaDB je v [docs/prepojenie-databazy.md](../docs/prepojenie-databazy.md). Skrátene: `database/mariadb/create-database.sql`, hodnoty `DB_*` v `.env`, `php artisan migrate`, `php artisan conferences:db-check`.

## Skutočná inštalácia (bez seedu)

```sh
php artisan conferences:create-user admin@example.test "Meno Priezvisko" --superadmin   # na heslo sa opýta
php artisan conferences:create database/conference.example.json                       # vzor; skutočné údaje mimo Gitu
```

Ďalších pracovníkov pridá superadmin v obrazovke Team.

## Nasadenie na Noronetwork

DirectAdmin Git Manager nasadzuje vetvu `deploy`, ktorá obsahuje produkčné Composer závislosti v `backend/vendor`. Po zosúladení vetvy s `main` použi **Fetch** a **Deploy**. Over verejný úvod, login a registráciu na konferenčnej subdoméne. Pre prechod na priame nasadenie z `main` treba do procesu zapojiť Composer alebo nasadzovať hotový balík so závislosťami.

## Testy

```sh
vendor/bin/pest                                   # SQLite v pamäti
DB_CONNECTION=mariadb DB_DATABASE=ucm_conferences_test DB_USERNAME=ucm DB_PASSWORD=... vendor/bin/pest   # iba testovacia DB, testy ju mažú
```

## Mapa

| Cesta | Obsah |
|---|---|
| `app/Modules/<Modul>/Actions` | Jedna feature = jeden súbor (BR2) |
| `app/Modules/<Modul>/{Models,Enums,Events,Listeners,Database/Migrations}` | Zdieľané časti modulu |
| `app/Shared` | Kontext konferencie, matica oprávnení, Money, základ Action |
| `app/Http` | Controllery a middleware; volajú iba Actions |
| `config/modules.php` | Zapnuté moduly (Invoicing sa dá vypnúť, O32) |
| `config/conferences.php` | Limit prihlásenia (BO2), limit PDF (BO5) |
| `tests/` | `Modules` (features), `CrossCutting` (izolácia, oprávnenia, architektúra, E2E), `Http` |
