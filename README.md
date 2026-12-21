# Website base

A starting point for client websites. A single Laravel application serves two parts:

- **Management portal** (`/management`, English only) for staff.
- **Public website** (site root, multilingual with right-to-left support) for visitors.

**Included:** staff accounts, roles and permissions, two-factor login, audit log, business settings, languages, currencies and tax codes, CMS pages and articles, media library, visual website builder, customer accounts, segments, campaigns and marketing messages, notifications, email templates, and installable apps with push.

## Starting a new project

```bash
gh repo create <client-site> --template jumaid/website-base --private --clone
```

1. Follow [Local setup](#local-setup), choosing a new `APP_NAME` and `DB_DATABASE` in `.env`.
2. Replace the app icons, favicon and default logo in `public/` and `resources/`.
3. Fill in **Business Settings** in the portal: name, contact details, time zone, currency and tax.
4. Adjust the storefront styles in `resources/css/website.css`, then build the pages in the website builder.
5. Rewrite the introductions of `README.md` and `CLAUDE.md` for the client's project.
6. Before going live, follow [docs/Operations.md](docs/Operations.md), including new web push keys for each environment.

Projects created from this template don't receive later changes. Make generic fixes here first, then cherry-pick them into the projects that need them:

```bash
git remote add base https://github.com/jumaid/website-base.git
git fetch base && git cherry-pick <commit>
```

## Documentation

| Document                                         | What it covers                                                     |
| ------------------------------------------------ | ------------------------------------------------------------------ |
| [CLAUDE.md](CLAUDE.md)                           | Code conventions and where code lives. Read it before contributing |
| [docs/Reusable_Items.md](docs/Reusable_Items.md) | Registry of reusable components, services and requests             |
| [docs/Operations.md](docs/Operations.md)         | Environment, scheduler, queue worker, deployment, backups          |

## Tech stack

PHP 8.5, Laravel 13, Fortify, spatie/laravel-permission, Inertia v3, Vue 3 with TypeScript, Tailwind CSS 4, reka-ui / shadcn-vue, Tiptap, Wayfinder. MySQL in production; in-memory SQLite for tests. Quality: Pest, Larastan (level 7), Pint, `vp check`, `vue-tsc`.

## Local setup

You need PHP 8.5 (`pdo_mysql`, `mbstring`, `intl`, `gd`, `bcmath`), Composer 2, a current Node.js LTS and MySQL 8.

```bash
git clone <repo-url> app && cd app
cp .env.example .env       # set DB_*, APP_URL, ADMIN_EMAIL and ADMIN_PASSWORD
composer setup             # dependencies, app key, migrations, frontend build
php artisan storage:link
php artisan db:seed        # roles, reference data and the first administrator
composer dev               # server, queue worker, logs and Vite
```

Optional demo website (sample pages, blog, menus, and the customer `customer@example.com` / `password`):

```bash
php artisan db:seed --class=StorefrontDemoSeeder
```

- Website: `APP_URL/`, with customer login at `/account/login`
- Management portal: `APP_URL/management`, with staff login at `/management/login`

`APP_URL` must match the address and port you actually use, or images and links will point to the wrong place.

## Common commands

| Purpose                      | Command                                          |
| ---------------------------- | ------------------------------------------------ |
| Everything CI runs           | `composer ci:check`                              |
| Tests                        | `php artisan test` (or `--filter=SomethingTest`) |
| Format PHP / static analysis | `composer lint` / `composer types:check`         |
| Frontend lint / type check   | `npm run check` / `npm run types:check`          |
| Production build             | `npm run build`                                  |
| Regenerate route helpers     | `php artisan wayfinder:generate --with-form`     |

GitHub Actions (`.github/workflows/tests.yml`) runs `composer ci:check`.
