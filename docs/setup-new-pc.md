# Setting up on a new PC (fresh clone)

Use this when you clone the project onto a computer for the first time.

## What you need installed

| Tool                 | Check with          | Notes                                                                 |
|----------------------|---------------------|-----------------------------------------------------------------------|
| PHP 8.2+             | `php -v`            | XAMPP's PHP is fine. Make sure `php` works in a terminal (add it to PATH). |
| Composer             | `composer -V`       |                                                                       |
| Node.js + npm        | `node -v`, `npm -v` | Only needed to build the CSS/JS.                                      |
| Git                  | `git --version`     |                                                                       |
| Microsoft Edge       | —                   | Comes with Windows. Used for the app window; without it the app opens in your normal browser. |

## Steps

```bash
git clone git@github.com:Buhles/buhletech-pc-guardian.git C:\Projects\buhletech-pc-guardian
cd C:\Projects\buhletech-pc-guardian

composer install                 # PHP packages (vendor/)
npm install                      # JS packages (node_modules/)
npm run build                    # builds CSS/JS into public/build

copy .env.example .env           # Git Bash / PowerShell: cp .env.example .env
php artisan key:generate         # sets APP_KEY in .env
php artisan migrate              # creates database/database.sqlite and its tables (answer "yes")

php artisan guardian:install-shortcut   # desktop icon
```

Then double-click **BuhleTech PC Guardian** on the desktop.

## Why these steps are needed

These files are deliberately **not in git**, so every PC has to create its own:

| Missing file/folder        | Created by                                  | What happens without it                      |
|----------------------------|---------------------------------------------|----------------------------------------------|
| `.env`                     | `copy .env.example .env`                    | App runs as "production" with no key → **500 error** |
| `APP_KEY` (inside `.env`)  | `php artisan key:generate`                  | "No application encryption key" → **500 error** |
| `database/database.sqlite` | `php artisan migrate`                       | "Database file does not exist" → **500 error** |
| `vendor/`                  | `composer install`                          | App doesn't start at all                     |
| `public/build/`            | `npm run build`                             | "Vite manifest not found" error              |

## A 500 error after cloning?

Look at the last lines of `storage/logs/laravel.log`. The message there tells you which step was skipped
(see the table above). After fixing it, run `php artisan optimize:clear`.
