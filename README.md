# Interloper Interns Course

A Laravel learning app with 25 lessons and live labs for catalog, tenants, CSV import, pricing rules, listing sync, and Laravel Volt.

## Version guide

The curriculum teaches Laravel 12. The current application dependencies target Laravel 13, so treat the lesson examples as Laravel 12 examples and check the installed application when an API or generated file differs. The project is a companion demo, not a Laravel 12 starter app.

## What you get

- Course home with 7 modules and 25 lessons
- Lesson pages with explanations and code
- Live labs: catalog search, tenant switcher, validation, CSV import, price calculator, listing board, and Volt pages
- Tests: `php artisan test`

## Local setup

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

The app uses SQLite. No separate MySQL or PostgreSQL server is required.

Lesson 5 uses PostgreSQL in its database-specific examples. The app still runs on SQLite; use that lesson to compare schema concepts, and do not copy its PostgreSQL connection settings into this app unless you have configured a PostgreSQL database.

The sample seeder is intended for a fresh local database. Running `php artisan migrate --seed` again after the sample data already exists may fail because the seed records have unique tenant slugs and product SKUs.

## Course flow

1. Start at lesson 1.
2. Read the lesson.
3. Use the lab on the same page.
4. Mark the lesson complete and continue.
