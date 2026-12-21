# CLAUDE.md: website base

A reusable base for client websites, **installed once per client**. It has a staff portal and a multilingual public website.

**What it includes:** access control, audit log, settings, CMS, website builder, customers, marketing and notifications. Client-specific features belong in the projects created from this template, not here.

Stack: **PHP 8.5 · Laravel 13 · Inertia v3 · Vue 3 (`<script setup>` + TS) · Tailwind 4 · reka-ui/shadcn-vue · Pest · Larastan · Wayfinder · spatie/laravel-permission**. Base currency **MVR**, secondary **USD**.

## Key documents (read before working in an area)

- `docs/Operations.md`: installing and running it on a server.
- `docs/Reusable_Items.md`: **registry of reusable components/services/requests. Check it before writing new code**, and update it in the same change when you add, replace or remove a reusable item.

## Where code actually lives

- Models: `app/Models/*` (flat). Shared trait: `app/Models/Concerns/Auditable.php`.
- Management controllers: `app/Http/Controllers/Management/*` · Storefront: `app/Http/Controllers/Website/*`.
- Form Requests: `app/Http/Requests/Management/*` (validation **and** `authorize()` via `$user->can('<module>.<action>')`).
- Domain services: `app/Services/*` (`NotificationService`, `WebsiteBuilderService`, `ContentPublishingService`, `CustomerAccountService`, …). Business logic goes here, not in controllers.
- Enums / state machines: `app/Enums/*` (`nextAllowed()`, `canTransitionTo()`); invalid transitions throw `App\Support\InvalidStatusTransitionException`.
- Support helpers: `app/Support/*` (`SlugGenerator`, `DecimalMath`, `Casts/DecimalCast`, `Pagination`, `StorageHelper`, `AuditLogger`, …).
- Authorization: Spatie permissions named `<module>.<view|create|update|delete|approve|manage|…>` (modules: `identity`, `settings`, `customers`, `marketing`, `cms`, `reporting`), defined in `RolesAndPermissionsSeeder`; policies in `app/Policies/*` extend `ModulePolicy`. Management routes sit behind `['auth','active','backend']` plus `permission:` middleware.
- Routes: `routes/web.php` (the storefront: default language (English) at the site root as `website.*`, other languages under `/{locale}` as `website.localized.*`) and `routes/management.php` (all admin routes). Build storefront URLs with `App\Support\StorefrontUrl::route()` (backend) and `localizeUrl()` from `useStorefront` (frontend), never bare `route('website.…')`.
- Auth is split: Fortify's routes (staff login, logout, password reset, 2FA, confirm-password) sit under `/management` (`config/fortify.php` prefix) and only admit backend users; customers use the storefront's own `website.account.*` routes (`/account/login`, `/account/register`, `/account/forgot-password`, …), which reuse Fortify's controllers. Self-registration is storefront-only. Reset emails link to the side matching `is_backend_user`.
- Styles: the storefront has its own root view and stylesheet (`resources/views/website.blade.php`, `resources/css/website.css`); the admin uses `app.blade.php` / `app.css`. Don't put storefront styles in `app.css` or the reverse.
- Frontend: entry `resources/js/app.ts`; pages `resources/js/pages/{management,website,auth}/**`; shared components `resources/js/components/**` (domain modals in `components/management/**`); helpers `resources/js/lib/**`; composables `resources/js/composables/**`.
- Layout is chosen centrally in `app.ts` by page name: `auth/*` → AuthLayout, `management/profile/*` → [AppLayout, ProfileLayout], `website/*` → WebsiteLayout, `management/WebsiteBuilder/Editor` → none (full-screen builder), otherwise AppLayout.
- Shared Inertia props: `app/Http/Middleware/HandleInertiaRequests.php` (`auth.user`, roles, permissions, `name`, `sidebarOpen`).

**Generated, never hand-edit:** `resources/js/routes/**`, `resources/js/actions/**`, `resources/js/wayfinder/**` (Wayfinder). Change the PHP routes/controllers and let the Vite plugin regenerate them (or run `php artisan wayfinder:generate`).

## Commands

| Purpose                                                                                                                   | Command                                                                             |
| ------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| Dev server                                                                                                                | `composer dev` (frontend only: `npm run dev`)                                       |
| Format PHP (Pint)                                                                                                         | `composer lint`                                                                     |
| Static analysis (Larastan lvl 7)                                                                                          | `composer types:check`                                                              |
| Frontend lint/format                                                                                                      | `npm run check` (`npm run check:fix`)                                               |
| Vue type check                                                                                                            | `npm run types:check`                                                               |
| Tests only                                                                                                                | `php artisan test --filter=SomethingTest` (or `tests/Feature/Management/XTest.php`) |
| Full CI equivalent                                                                                                        | `composer ci:check` (what GitHub Actions runs)                                      |
| Scheduler (production cron, required for scheduled CMS content and builder layouts) | `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`           |
| Queue worker (production, required to send transactional emails)                                                          | `php artisan queue:work --tries=3` (keep running under a supervisor)                |
| Web Push keys (once per environment, PWA push; needs HTTPS)                                                               | `php artisan webpush:vapid` (then keep the keys)                                    |

Tests use Pest with `RefreshDatabase` on in-memory SQLite (`phpunit.xml`). Inertia testing has `ensure_pages_exist = true`, so a `render('x/y')` must have a matching `.vue` file. Production DB is MySQL. Money columns are `DECIMAL(15,4)`; use `DecimalCast`/`DecimalMath`, never floats, for money maths.

## Non-negotiable conventions

### Backend

- Keep controllers thin: validation and authorization go in Form Requests, business logic in Services.
- **Auditing:** every writable model uses `App\Models\Concerns\Auditable`, added when the model is created (or when it first becomes writable). Never on `AuditLog` itself.
- Success feedback uses `Inertia::flash('toast', …)` (consumed by `resources/js/lib/flashToast.ts`).
- **Notifications:** register new types in `App\Support\NotificationTypeRegistry` and send them only through `App\Services\NotificationService` (staff: in-app + the user's push/email choices; customers: push and email gated by their choices). Never `Mail::to()` a staff alert directly.
- Password rules come from `app/Concerns/PasswordValidationRules.php`; profile rules from `ProfileValidationRules`.
- **Slugs:** derived from the English/default name, lowercase kebab-case, unique with `-1`, `-2` suffixes. Generate them with `App\Support\SlugGenerator::unique()` on the backend (always enforced server-side) and `resources/js/lib/slug.ts` on the frontend. In forms the slug field is read-only with a **Generate** button; editing the name alone must not change the slug.
- **Translations:** admin UI is English-only. Any model shown on the public site needs translatable fields from day one, with the `en` translation always persisted and used for the primary/base display fields.
- **Website metadata:** public-facing models (pages, articles, and any added later) use the shared polymorphic `WebsiteData` / `WebsiteDataTranslation` + `WebsiteDataController` + `pages/management/WebsiteData/Edit.vue`, never ad-hoc SEO columns. Their index/show action menus include **"Edit website data"**.
- **Money records are append-only.** If a project adds charges, payments, refunds or adjustments, each is its own row with currency, exchange rate, net amount, tax breakdown and source record. Correct one with a reversing row, never by editing or deleting it.
- **Client names are data.** Read the business name from settings or `config('app.name')`; never hard-code one.
- `AppServiceProvider` enforces immutable dates, protection against destructive DB commands, and strict production passwords. Respect these.

### Frontend

- Use the `@/` alias, Wayfinder route helpers (never hardcoded URLs), and `cn()` from `@/lib/utils`.
- UI priority: existing starter-kit components in `resources/js/components/ui/**` and current patterns first, then a `shadcn-vue` primitive, and custom components only as a last resort. Match existing spacing, tokens and styles.
- Database-backed selects use `components/forms/LiveSearchSelect.vue`, not a plain `<select>`.
- Format dates and money with `resources/js/lib/display.ts` (`formatDate`, `formatDateTime`, `formatNumber`, `formatCurrency`).
- Sidebar (`components/AppSidebar.vue`): put items in the correct existing group (`Platform`, `Configurations`, `Monitoring`, …) or create a new group. `Configurations` is only for rarely changed setup.

### CRUD / management page UX

- **Create/edit = in-page modals** built on `components/modals/ModalForm.vue` (it has an unsaved-changes guard). After a create, redirect to the new record's show page if one exists. After an edit, stay on the current page.
- One shared form modal per entity under `components/management/**`, used by **both** index and show pages. Never duplicate form markup. Main forms handle core fields only; sub-items and media (`MediaImageGallery`, `FileUploadField`) are managed on the show page.
- Destructive actions use `components/modals/ConfirmationModal.vue`, never `window.confirm`.
- **Index pages:** search/filter bar that auto-applies (`useAutoApplyFilters`, no Apply button); create button on the right of the header; compact responsive table (fewer columns on mobile); icon row actions via `RowActionsDropdown`; the primary identifier links to the show page and related-model columns link to their show pages; `TablePagination`; delete action wherever it's safe (every model is deletable unless it's intentionally read-only, like audit logs).
- **Show pages:** always `components/ShowPageHeader.vue` (back arrow left, title + description centre, actions dropdown right). Define the actions as a `computed` in `<script setup>`, not inline arrays. Use compact bordered summary cards and related-record tables with contextual "add" buttons, cross-linked to every related entity that has a route.

### "Complete module" requests

When asked to build a module or feature, deliver every layer together: migration + model (relations, fillable, casts, `Auditable`), Form Requests, thin controller, routes in `routes/management.php` with permission middleware, index + show Inertia pages, shared modal form(s), row/show actions, cross-links and a sidebar entry. Users must never be blocked by a missing prerequisite (e.g. an article can't be saved because there's no UI to create a category). Add Pest feature tests for the happy path, prerequisites, show-page access and cross-module persistence. List anything deliberately deferred as an explicit follow-up.

## Working rules

- **Reuse first:** search `docs/Reusable_Items.md` and the code before creating anything. If logic or UI appears in two places, extract it. Register new reusable items in that file.
- Keep changes minimal and aligned with the existing structure; no speculative refactors or module restructures unless asked.
- **Quality gate before saying "done":** run targeted tests for the touched area plus `composer lint`; for Vue changes also `npm run types:check`. For broad multi-file changes, run `composer lint` and `composer ci:check`. Fix failures, and report anything that still fails.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
