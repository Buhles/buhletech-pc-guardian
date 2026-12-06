# CLAUDE.md

**Project:** BuhleTech PC Guardian — Laravel 12 (PHP 8.2), Pest, Pint, Debugbar, Laravel Boost; front end on Vite 7 + Tailwind CSS 4.
See `AGENTS.md` for the Laravel Boost guidelines.

- Traceable: route → Controller@method → Service (only for real shared logic) → named view. He must be able
  to find anything from Debugbar. No enterprise layers (repositories, single-use interfaces, action/DTO
  pipelines, event-driven side effects).
- Blade components only for markup that genuinely repeats.
- Front end: moving from Laravel Mix to **Vite**, **jQuery 4** from npm, **ES modules**, Tailwind with the
  brand tokens. New layout loads only the Vite bundle; old pages keep the Mix bundle until rebuilt.
- Fix code and view together per area; don't restyle a view on code whose fate isn't decided.
- Windows work goes only through the predefined scripts in `resources/powershell` via `App\Services\PowerShell`
  (`run` / `runAsAdministrator`). Never build a command from request input. Scripts print one JSON document or
  fail with a message on stderr (see `_bootstrap.ps1`).
- Log user-triggered Windows actions with `ActivityLog::record()`; sensitive actions require `confirmed` (`x-action-form confirm=`).
- Tests fake every process (`Process::preventStrayProcesses()` in `tests/Pest.php`); captured script output lives in `tests/Fixtures/powershell`.
