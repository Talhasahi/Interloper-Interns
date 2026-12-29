# Interloper Interns Course

A Laravel learning app with 25 lessons and live labs for catalog, tenants, CSV import, pricing rules, listing sync, and Laravel Volt.

## What you get

- Course home with 7 modules and 25 lessons
- Lesson pages with explanations and code
- Live labs: catalog search, tenant switcher, validation, CSV import, price calculator, listing board, and Volt pages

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

## Course flow

1. Start at lesson 1.
2. Read the lesson.
3. Use the lab on the same page.
4. Mark the lesson complete and continue.
