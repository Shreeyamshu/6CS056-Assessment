# CineMatch

A 6CS056 Laravel project for finding films by mood, genre and available time.

The initial setup includes Laravel 13, Blade, MySQL, Tailwind CSS 4 and Vite. Planned features include member and administrator accounts, TMDB search, trailers, country-specific streaming availability, watchlists and reviews.

## Set up a fresh checkout

Use PHP 8.4 with PDO MySQL, Composer 2, MySQL 8 and Node 24 with npm. Run these commands in the project root.

```bash
composer install
cp .env.example .env
php artisan key:generate
npm ci
```

Create a dedicated MySQL database and a user with permissions on that database. Configure the local `.env` with the database name, username, password and host. For a socket-only MySQL instance, set `DB_SOCKET` to the absolute socket path. Keep credentials out of Git. Never overwrite an existing configured `.env`.

```bash
php artisan migrate
npm run build
php artisan serve
```

Visit [the local application](http://127.0.0.1:8000). For live frontend changes, run `npm run dev` in another terminal.

## Verify a change

```bash
php artisan test
npm run build
git status --short
git diff --check
```

The default PHPUnit configuration uses in-memory SQLite. To run tests on MySQL, create a **separate disposable** database called `cinematch_test` and grant the development user access. Test migrations may erase data in the selected database.

```bash
DB_CONNECTION=mysql DB_DATABASE=cinematch_test php artisan test
```

## Development history

Use a GitHub issue to describe the change and its acceptance check. Assign a milestone and label, review the staged files, commit each coherent change and push the branch. Keep the tested work on `main` for submission.

```bash
git log --oneline --decorate --graph --all
```
