# Working on the code

## Everyday commands

```bash
npm run dev                 # Vite dev server: CSS/JS changes appear instantly (keep it running)
npm run build               # build CSS/JS for normal use (needed after front-end changes)

php artisan test            # run all tests (Pest)
php artisan test --filter=Network   # run only matching tests
vendor/bin/pint             # fix PHP code style

php artisan route:list      # every URL and which controller handles it
php artisan optimize:clear  # clear cached config/routes/views after changing .env or config
```

While developing you can also run the server directly: `php artisan serve` → http://127.0.0.1:8000.

## Project rules (from CLAUDE.md)

- **Keep it traceable:** route → `Controller@method` → `Service` (only for logic that is really shared)
  → named view. You should be able to find anything from the Debugbar. No repositories, single-use
  interfaces, action/DTO pipelines or event listeners.
- **Blade components only for markup that really repeats** (`resources/views/components`:
  `action-form`, `card`, `status-badge`, `usage-bar`).
- **Front end:** Vite, jQuery 4 from npm, ES modules, Tailwind with the brand colours.
- **Fix code and its view together**, one area at a time.

## Adding a Windows feature

1. **Write a script** in `resources/powershell/my-thing.ps1`:
   ```powershell
   param([Parameter(Mandatory)] [ValidateSet('a', 'b')] [string] $Mode)
   . "$PSScriptRoot\_bootstrap.ps1"
   try {
       # ... do the work ...
       Write-Result ([ordered]@{ mode = $Mode; ok = $true })   # prints one JSON document, exits 0
   } catch {
       Write-Failure "Could not do the thing: $($_.Exception.Message)"   # message on stderr, exits 1
   }
   ```
   Always check parameters in the script (`ValidateSet`, `ValidatePattern`). Never build a command from
   something the user typed.
2. **Call it from a controller** through `App\Services\PowerShell`:
   - `$powerShell->run('my-thing.ps1', ['Mode' => 'a'])` runs as the current user.
   - `$powerShell->runAsAdministrator('my-thing.ps1', [...])` shows a UAC prompt (via `elevate.ps1`).
   - Both return the script's JSON as an array, or throw `PowerShellException` with the error message.
3. **Log it** if the user triggered it, by wrapping the call:
   ```php
   $result = ActivityLog::record('network', 'Do my thing', fn (): array => $powerShell->run('my-thing.ps1', ['Mode' => 'a']));
   ```
   It saves the action as succeeded or failed on the Activity page.
4. **Confirm sensitive actions** in the view: `<x-action-form ... confirm="Are you sure…?" />`.
5. **Test it**: save a real output of the script in `tests/Fixtures/powershell/my-thing.json` and fake
   the process in a Pest test. `tests/Pest.php` calls `Process::preventStrayProcesses()`, so a test fails
   if it would really run PowerShell.

## Tests

- `tests/Feature/Http` — one file per page/controller.
- `tests/Feature/Services` — the `PowerShell` service.
- `tests/Feature/Console` — the `guardian:install-shortcut` command.
- `tests/Fixtures/powershell` — captured script output used by the fakes.

All 79 tests passed on 7 December 2026.
