# HIMS - Hardware Inventory Management System

A PHP/MySQL asset register for tracking hardware, assignments, maintenance and the
people who hold equipment.

## Stack

- PHP 8 with PDO (MySQL/MariaDB, `utf8mb4`, Asia/Manila session time zone)
- MariaDB 10.4 (views, triggers and the `sp_hardware_summary` procedure)
- Vanilla HTML, CSS and JavaScript (no framework)

## Layout

| Path | Purpose |
| --- | --- |
| `frontend/` | Pages, shared includes and assets (CSS/JS) |
| `backend/` | Controllers, middleware, services, helpers and DB config |
| `database/` | `schema.sql`, migrations, seeds, setup SQL and local backups |
| `scripts/` | Email queue worker |
| `docs/` | Product, design and content-map notes |
| `storage/` | Runtime logs and uploads (ignored by git) |

## Setup (fresh install)

Run the SQL in this order:

1. `database/schema.sql` - tables, views, triggers and the `sp_hardware_summary` procedure
2. `database/seeds/roles.sql` - the four roles
3. `database/seeds/permissions.sql` - permission catalogue and default role grants
4. `database/setup/create_app_user.sql` - creates the `hims_app` database account (replace its placeholder password first)
5. Copy `backend/config/local.example.php` to `backend/config/local.php` and set the same database password (or use `HIMS_DB_*` environment variables)
6. Optional demo content: `database/seeds/demo_data.sql`
7. Create the first administrator at `frontend/create_admin.php`

Then serve the project from your web root (for example XAMPP `htdocs`) and open
`frontend/index.php`.

`database/migrations/` is only for upgrading an older database - never run it on
a fresh install.

The email worker runs with `php scripts/process_email_queue.php`.

## Documentation

- `docs/PRODUCT.md` - product scope and users
- `docs/DESIGN.md` - visual design system
- `docs/FILE_CONTENT_MAP.md` - generated file index
