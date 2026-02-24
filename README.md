# karkerd

PHP 8+ MVC application for personnel and monthly work records.

## Run (XAMPP)

1) Install deps (local Composer):
   - `php composer.phar install`
   - or `.\composer.bat install`
   - نکته: اگر PHP وب شما 8.2.x باشد، پروژه با `composer.json` روی `platform.php=8.2.12` لاک می‌شود تا با PHP وب سازگار باشد.
2) Create `.env`:
   - copy `.env.example` to `.env` and set DB values if needed
3) Create DB + tables:
   - create database `karkerd` (utf8mb4)
   - import `database/schema.sql`
4) Create an initial HR user (example):
   - generate hash: `php -r "echo password_hash('0012345678', PASSWORD_DEFAULT);"`
   - insert into `users` with `role='HR_Manager'` and `username='0012345678'`
5) Open:
   - `http://localhost/karkerd/public/`
