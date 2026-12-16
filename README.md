# KopiStok — Coffee Shop Inventory System

KopiStok is a web inventory system for a café stockroom: coffee beans, milk, syrups, cups and lids.
Staff record what comes in from suppliers and what goes out to the bar; the system keeps every
item's stock level correct, flags items running low, and produces a stock report for any period.

Built for the PBKK *Final Project Web Framework* (theme: **INVENTORYKU — Sistem Informasi Inventaris**)
as a monolithic Laravel application.

## Team

| Name | NRP |
|---|---|
| Kemal Tangguh Aji Rajasa | 5025231263 |
| M Rizal Febrianto | 5025231258 |

## Features

| Area | What it does |
|---|---|
| Authentication | Login / logout, 5 attempts per minute, session regenerated on login. No self-registration. |
| Roles (IAM) | **Admin** manages everything · **Staff** records stock in/out · **Owner** views dashboard, lists and reports. Enforced on every route, not only hidden in the UI. |
| Dashboard | Low-stock count, this month's purchase spend and movement counts, a "running low" list with stock-vs-minimum bars and one-click restock, most-used items (last 7 days), recent activity. |
| Items | CRUD with search, category filter and a "low stock only" filter — the item list doubles as the stock monitor. |
| Categories, Suppliers | CRUD. |
| Stock in / Stock out | Record deliveries (qty, unit price, supplier) and usage. Admin can delete a record, which reverses its stock change. |
| Stock report | Opening / in / out / closing per item for any period (max 1 year), purchase totals, print or save as PDF. |
| User management | Admin adds users, assigns roles, resets passwords, deactivates or deletes accounts. |

### Rules that keep the data correct

- `items.stock` is never typed in. It changes only through stock in/out, as a single SQL
  `stock = stock ± qty` inside a transaction ([`StockService`](app/Services/StockService.php)).
- Stock can't go below zero. The check and the subtraction are one statement, so two people taking
  the last units at the same moment can't both succeed.
- History is never lost: an item, supplier or user that appears in stock history can't be deleted
  (checked in the app, and enforced by `ON DELETE RESTRICT` foreign keys). Users are deactivated instead.
- An item's unit can't change once it has stock history (5 kg must not silently become 5 pcs).
- An admin can't demote, deactivate or delete their own account, so there is always an active admin.

## Tech stack

- PHP 8.3+, Laravel 13 (Blade, Eloquent, Form Requests, middleware)
- MySQL (the schema uses only standard Laravel column types)
- Bootstrap 5.3 from the jsDelivr CDN with SRI hashes — no Node/npm build step
- PHPUnit feature tests on in-memory SQLite

## Installation

**Requirements:** PHP 8.3+ with the `pdo_mysql`, `mbstring`, `openssl` and `fileinfo` extensions,
Composer 2, and MySQL. XAMPP or Laragon provide PHP + MySQL on Windows.
The pages load Bootstrap from a CDN, so the browser needs internet access.

1. **Get the code and its dependencies**

   ```bash
   git clone <repository-url> kopistok
   cd kopistok
   composer install
   ```

2. **Enable the MySQL driver** (skip if `php -m` already lists `pdo_mysql`): open the file printed by
   `php --ini` ("Loaded Configuration File"), remove the `;` in front of `extension=pdo_mysql`, save.

3. **Create the database**

   ```sql
   CREATE DATABASE kopistok CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   **Or with Docker** instead of XAMPP/Laragon. This creates the database itself, so skip the SQL above.
   With Docker Desktop running:

   ```bash
   docker run -d --name kopistok-mysql --restart unless-stopped \
     -p 127.0.0.1:3306:3306 \
     -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=kopistok \
     -v kopistok-mysql-data:/var/lib/mysql \
     mysql:8.4 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
   ```

   After that, use `docker start kopistok-mysql` / `docker stop kopistok-mysql`, and
   `docker exec -it kopistok-mysql mysql -uroot kopistok` for a MySQL shell. The empty root
   password is for local development only.

4. **Configure the app**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   `.env` already points to MySQL on `127.0.0.1:3306`, database `kopistok`, user `root` with no
   password (the XAMPP default). Change `DB_USERNAME` / `DB_PASSWORD` if yours differ.
   The timezone is `APP_TIMEZONE=Asia/Jakarta`.

5. **Create the tables and demo data, then run it**

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

   Open <http://127.0.0.1:8000>.

**Trying it without MySQL:** set `DB_CONNECTION=sqlite` in `.env`, remove the other `DB_` lines,
then run step 5. `migrate` offers to create `database/database.sqlite`; answer yes.

### Demo accounts

All passwords are `password`.

| Email | Role |
|---|---|
| `admin@kopistok.test` | Admin |
| `staff@kopistok.test` | Staff |
| `owner@kopistok.test` | Owner |

The seed also adds 4 categories, 3 suppliers and 8 items with a week of stock in/out,
4 of which are below their minimum, so the dashboard and low-stock filter have something to show.
Reset everything with `php artisan migrate:fresh --seed`.

## Running the tests

```bash
php artisan test
```

78 feature tests cover authentication, role access on every route, validation, stock arithmetic
(including the can't-go-negative and delete-reversal rules), the report maths and the dashboard.
They run on in-memory SQLite, so MySQL is not needed.

## Database

Seven application tables. Every table also has `created_at` / `updated_at`.
FK notes give the `ON DELETE` rule. Laravel's own tables (`sessions`, `cache`, `jobs`,
`password_reset_tokens`, `migrations`) are not shown.

![KopiStok ERD](docs/erd.png)

<details>
<summary>Mermaid source (renders on GitHub; same as <code>docs/erd.mmd</code>)</summary>

```mermaid
erDiagram
    roles ||--o{ users : "has"
    categories ||--o{ items : "groups"
    suppliers |o--o{ items : "default supplier of"
    suppliers ||--o{ stock_ins : "delivers"
    items ||--o{ stock_ins : "received in"
    items ||--o{ stock_outs : "taken out in"
    users ||--o{ stock_ins : "records"
    users ||--o{ stock_outs : "records"

    roles {
        bigint id PK
        varchar name UK "admin, staff, owner"
    }

    users {
        bigint id PK
        bigint role_id FK "restrict"
        varchar name
        varchar email UK
        timestamp email_verified_at "nullable"
        varchar password "bcrypt hash"
        boolean is_active "default true"
        varchar remember_token "nullable"
    }

    categories {
        bigint id PK
        varchar name UK
    }

    suppliers {
        bigint id PK
        varchar name
        varchar phone "nullable"
        text address "nullable"
    }

    items {
        bigint id PK
        bigint category_id FK "restrict"
        bigint supplier_id FK "nullable, set null"
        varchar code UK
        varchar name
        varchar unit "kg, g, L, ml, pcs, pack, box"
        decimal stock "12,2 - changed only by stock in/out"
        decimal min_stock "12,2 - low-stock threshold"
    }

    stock_ins {
        bigint id PK
        bigint item_id FK "restrict"
        bigint user_id FK "restrict"
        bigint supplier_id FK "restrict"
        decimal qty "12,2"
        decimal unit_price "12,2 - purchase cost"
        date date "indexed"
        varchar note "nullable"
    }

    stock_outs {
        bigint id PK
        bigint item_id FK "restrict"
        bigint user_id FK "restrict"
        decimal qty "12,2"
        date date "indexed"
        varchar note "nullable"
    }
```

</details>

## Project structure

| Path | Contents |
|---|---|
| [`app/Http/Controllers/`](app/Http/Controllers) | One controller per page: dashboard, items, categories, suppliers, stock in/out, reports, users, login |
| [`app/Http/Requests/`](app/Http/Requests) | Validation rules for every form |
| [`app/Http/Middleware/`](app/Http/Middleware) | `role:` access check and the deactivated-account check |
| [`app/Services/`](app/Services) | `StockService` (the only code that changes stock) and `StockReport` (period maths) |
| [`app/Models/`](app/Models) | Eloquent models and relationships |
| [`database/migrations/`](database/migrations) | Schema |
| [`database/seeders/`](database/seeders) | Roles and demo data |
| [`resources/views/`](resources/views) | Blade pages; shared layout in `layouts/app.blade.php` |
| [`routes/web.php`](routes/web.php) | All routes, grouped by who may use them |
| [`tests/Feature/`](tests/Feature) | Feature tests |
| [`docs/`](docs) | ERD image and Mermaid source |

## Submission checklist

| Folder | What goes in it | How to produce it |
|---|---|---|
| `01_SOURCE_CODE/` | This repository | GitHub link |
| `02_DATABASE/` | `database.sql`, `ERD.png` | `mysqldump -u root kopistok > database.sql` after `migrate --seed` (Docker: `docker exec kopistok-mysql mysqldump -uroot --result-file=/tmp/database.sql kopistok` then `docker cp kopistok-mysql:/tmp/database.sql database.sql`; a PowerShell `>` redirect would add a BOM); copy `docs/erd.png` |
| `03_DOKUMENTASI/` | Use case, activity diagram, screenshots | — |
| `04_LAPORAN/` | Final report PDF | — |
| `05_VIDEO_DEMO/` | 5–10 minute demo video | — |
