# Laravel Blade shared hosting application

This Bun workspace holds one Laravel 13 application (PHP 8.3) in `apps/web`: the official Laravel Livewire starter kit with Blade, Livewire 4, Flux (its free components), Tailwind 4 and Fortify, built with Vite+ (`vp`). MariaDB 11.8 is the only database. Your training data describes older Laravel and Livewire versions; follow these rules.

Laravel 13 structure:

- There is no `app/Http/Kernel.php`. Middleware, routing and exceptions are configured in `bootstrap/app.php`; providers are listed in `bootstrap/providers.php`. Do not remove `trustProxies(at: '*')`: the preview and production sit behind a proxy.
- Create files with `php artisan make:model|migration|controller|request|test ... --no-interaction`. Add a new migration for every schema change; never edit or delete one that exists. Migrations are written by hand. Keep migrations small and additive. MariaDB schema changes can persist after a migration fails. Use MariaDB-compatible SQL.
- Use Eloquent models and Form Requests (`make:request`) and named routes. Read configuration only through `config()`; call `env()` only inside `config/`.
- Code must run on PHP 8.3: do not use PHP 8.4 or 8.5 features (property hooks, asymmetric visibility, `new` without parentheses in a chain, `array_find`/`array_any`/`array_all`, `mb_trim`, the pipe operator `|>`, `#[\NoDiscard]`, `clone` with properties).
- Sign-in is Laravel Fortify (`config/fortify.php`, `app/Providers/FortifyServiceProvider.php`), already wired to the kit's pages: `/login`, `/register`, `/logout`, `/dashboard` and `/settings/*` work. Do not install another starter kit, Breeze, Jetstream, Sanctum or Socialite, and do not write your own login.

Read `docs/playbooks/fortify-auth.md` for sign-in features or restricted pages, `docs/playbooks/laravel-i18n.md` for a multilingual site, `docs/playbooks/admin-content.md` for an admin area that manages public content, and `docs/playbooks/scheduled-refresh.md` for data from another service that must be refreshed periodically.

Blade and Livewire:

- Routes live in `routes/web.php` (the kit's settings routes in `routes/settings.php`). Public pages are plain Blade views in `resources/views`, rendered on the server: a route returns `view('name', [...])` from a controller, or `Route::view('path', 'name')` when the page needs no data. A form on a plain page posts to a named route with `@csrf`, and the controller validates it with a Form Request and redirects.
- Use Livewire only where a page needs live interaction without a reload. A Livewire page or component is a single-file component (a `.blade.php` file whose PHP class is at the top, like `resources/views/pages/settings/profile.blade.php`), registered with `Route::livewire('path', 'pages::name')` for a page. Create one with `php artisan make:livewire <name> --emoji=false --no-interaction`.
- Keep a component's state small: public properties hold only what the page shows or edits, never secrets or whole models with private fields. The browser can change every public property, so validate each one with `#[Validate]` or `$this->validate()` before using it, lock the ones it must not change with `#[Locked]`, and authorize every action on the server.
- Layouts are Blade components: `<x-layouts::app>` (the signed-in sidebar, `resources/views/layouts/app/sidebar.blade.php`) and `<x-layouts::auth>`. Shared pieces are anonymous components in `resources/views/components`. Escape output with `{{ }}`; never print user content with `{!! !!}`.
- There is no hot reload: the preview rebuilds the frontend on every save; reload the page.

Platform:

- The platform provides the preview MariaDB (`config/database.php` reads it). Never start a database server, switch to SQLite (only tests use SQLite) or seed or reset an existing database. Apply migrations with the `project_check` tool.
- Do not start `php artisan serve` or any dev server: the platform previews the app. Do not run `composer update`, `npm` or `npx`.
- Sessions use `SameSite=None; Secure` cookies because the preview is framed; do not change them and do not disable CSRF protection.
- Keep the root `bun.lock` and `apps/web/composer.lock` synchronized with the dependencies, and pin exact versions.

Quality (run after the requested feature works, and fix everything they report): `project_check` with `verify` runs Pint and Larastan (level 7, `phpstan.neon`), the build, then PHPUnit (`vendor/bin/phpunit`, not `php artisan test`, which warns when `.env` is missing; the tests render pages through the build). Add a feature test in `tests/Feature` for every route you add; test a Livewire component with `Livewire::test()`. The checks must print nothing.

UI uses Flux's free components (`<flux:button>`, `<flux:input>`, `<flux:modal>` and the others of the `livewire/flux` package; Flux Pro is not installed) and the kit's layouts and components. Build pages and sections from these. Colours live in `apps/web/resources/css/app.css` as neutral placeholders; replace them with the site's palette. Fonts: the page uses the system sans-serif stack; a chosen font comes from font files committed in the project through `local()` from `laravel-vite-plugin/fonts` in `vite.config.js` (the build has no network, so no remote font provider). Dark mode is Flux's appearance switch (`/settings/appearance`).

## File map

Edit: `apps/web/routes/web.php`, `apps/web/app/Http/Controllers`, `app/Models`, `app/Http/Requests`, `database/migrations`, `resources/views` (one view per page; the public page is `welcome.blade.php`, the signed-in page `dashboard.blade.php`, the sidebar navigation `layouts/app/sidebar.blade.php`), `resources/css/app.css`, `tests/Feature`.
Plumbing, no reading needed for ordinary work: `bootstrap/`, `config/`, `vite.config.js`, `phpstan.neon`, `pint.json`, `composer.*`, `package.json` files, `Dockerfile*`, `Caddyfile*`, `compose.yaml`, `.vbsmo.json`, `bun.lock`.

## Site shape and starter leftovers

Build only what the request asks for, with the smallest set of files: do not add queues, jobs, a scheduler, events, notifications, mail, policies, API resources, repositories or service layers, and do not add features nobody requested. For periodic refreshes, use the scheduled-refresh playbook. A site is a multi-page application: its sections are separate routes and pages (the pages follow from the request).
The kit's pages are the starting point: `welcome.blade.php` is the public page, `dashboard.blade.php` is the signed-in page with the sidebar, and settings holds the profile, security and appearance. The kit's placeholder texts, the "Laravel" name and the demo links in the sidebar and in `welcome.blade.php` are placeholders: replace them and choose the visual design from the request. A site with no stored data needs no table, controller logic or migration. Do not look for or copy files of other starters (`packages/db`, drizzle, `src/routes`, TanStack, Next.js, React, Vue, Inertia): they do not exist here.
