# What to do at home

Your home PC already has the project, its own `.env` and its own database. You only need to bring
over the new code and recreate the desktop icon.

## Step 1 — At work, before you leave: send the changes to GitHub

Open a terminal in `C:\Projects\buhletech-pc-guardian`:

```bash
# package-lock.json only changed because the work PC has a different npm version — throw that away
git checkout -- package-lock.json

git add .gitattributes guardian.bat docs
git commit -m "Open PC Guardian in its own app window and add docs"
git push
```

> If `git push` asks you to log in or says "Permission denied (publickey)", the work PC has no SSH key
> for GitHub yet. Either add one (`ssh-keygen`, then paste `~/.ssh/id_ed25519.pub` into GitHub →
> Settings → SSH keys) or switch to HTTPS:
> `git remote set-url origin https://github.com/Buhles/buhletech-pc-guardian.git`

## Step 2 — At home: stop the app if it is running

Close the minimised window called **"BuhleTech PC Guardian - close this window to stop"** on the taskbar.

## Step 3 — At home: get the new code

Open a terminal in the project folder on your home PC:

```bash
git status        # should say "nothing to commit". If not, commit or stash your home changes first
git pull
```

## Step 4 — At home: update dependencies and the database

```bash
composer install
npm install
npm run build
php artisan migrate
php artisan optimize:clear
```

These are safe to run even when nothing changed.

**Do not** copy the `.env` file from work, and do not run `php artisan key:generate` at home.
Your home `.env` is already correct, and a new key would log you out and break anything encrypted.

## Step 5 — At home: recreate the desktop icon

```bash
php artisan guardian:install-shortcut
```

It replaces the old **BuhleTech PC Guardian** icon on the desktop. To also start the server in the
background when you sign in to Windows:

```bash
php artisan guardian:install-shortcut --startup
```

## Step 6 — Test it

Double-click **BuhleTech PC Guardian** on the desktop. Within a few seconds the dashboard should open in
its own window (no tabs or address bar).

If it doesn't, see the troubleshooting section in [desktop-app.md](desktop-app.md).

## Good to know

- The home PC and the work PC each have **their own database**. Activity history, settings and reports
  do not move between them through git.
- If the project folder at home is **not** `C:\Projects\buhletech-pc-guardian`, that's fine. The shortcut
  command always points at the `guardian.bat` in the folder you run it from.
