# Authentication setup

1. Copy `backend/.env.example` to `backend/.env` and set `APP_KEY`, the database, trusted frontend origin, session settings, and mail settings.
2. Run `composer install` in `backend`.
3. Run `php artisan migrate --seed`.
4. Create an administrator with `php artisan app:create-admin`.
5. Start Laravel with `php artisan serve --host=127.0.0.1 --port=8000`.
6. Start the frontend with `npm run dev` inside `frontend`.

Admin login is at `/admin/login`; customer login is at `/login`; registration is at `/register`.
