# Operations Guide

**Audience:** whoever installs, deploys and runs the platform on a server. Each client has its own installation.

---

## 1. What a running install needs

| Component      | Requirement                                                                             |
| -------------- | --------------------------------------------------------------------------------------- |
| Web server     | Nginx or Apache with PHP-FPM 8.5, document root `public/`                               |
| PHP extensions | `pdo_mysql`, `mbstring`, `intl`, `gd`, `bcmath`, `openssl`, `fileinfo`, `zip`           |
| Database       | MySQL 8 (or MariaDB). Money columns are `DECIMAL(15,4)`                                 |
| HTTPS          | Required for Web Push and for installing the PWA                                        |
| Scheduler      | One cron entry (see §3)                                                                 |
| Queue worker   | A long-running `queue:work` process (see §4)                                            |
| Mail           | SMTP credentials for transactional email                                                |
| Optional       | Redis for cache and queue (the database drivers work without it); S3-compatible storage |

---

## 2. Environment (`.env`)

Start from `.env.example`. The settings that matter in production:

| Key                                                                                                              | Notes                                                                                                                                        |
| ---------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| `APP_NAME`, `APP_URL`                                                                                            | `APP_URL` must be the public HTTPS URL. Storefront links, emails and the sitemap use it                                                      |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`                                                                    | First administrator, created by `db:seed`. An existing account with that email is left unchanged. Clear the password once the account exists |
| `APP_ENV=production`, `APP_DEBUG=false`                                                                          | Production also enforces strict password rules and blocks destructive database commands                                                      |
| `DB_*`                                                                                                           | MySQL connection                                                                                                                             |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`                                                              | `database` by default; switch to `redis` if available                                                                                        |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Transactional email. `MAIL_MAILER=log` (the default) sends nothing                                                                           |
| `VAPID_SUBJECT`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`                                                         | Web Push. Generate once with `php artisan webpush:vapid`. **Never change them afterwards**, or every saved device subscription stops working |
| `FILESYSTEM_DISK`, `AWS_*`                                                                                       | File storage. The local disk needs `php artisan storage:link`                                                                                |

Not in `.env`: the **Google Translate API key** and its on/off switch live in the portal under **Business Settings → Website auto-translate**.

Keep `.env` out of version control and back it up somewhere safe. The `APP_KEY` and VAPID keys can't be regenerated without side effects.

---

## 3. Scheduler

Add one cron entry for the web user:

```cron
* * * * * cd /var/www/app && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled tasks (`routes/console.php`):

| Command                 | When         | What it does                                                                            |
| ----------------------- | ------------ | --------------------------------------------------------------------------------------- |
| `cms:publish-scheduled` | Every minute | Publishes CMS pages, articles and website-builder layouts whose publish time has passed |

Without the cron, scheduled content never goes live.

---

## 4. Queue worker

All email, push notifications and marketing messages are queued. Run a worker under a supervisor (systemd or Supervisor):

```ini
[program:app-queue]
command=php /var/www/app/artisan queue:work --tries=3 --sleep=3
directory=/var/www/app
user=www-data
autostart=true
autorestart=true
stopwaitsecs=60
```

- Restart the worker after each deploy (`php artisan queue:restart`) so it loads the new code.
- Failed jobs appear in the portal under **Monitoring → Failed Jobs** (retry or delete), and admins get a "Background job failed" alert.

---

## 5. First deployment

```bash
git clone <repo-url> /var/www/app && cd /var/www/app
composer install --no-dev --optimize-autoloader
cp .env.example .env            # then edit it (see §2)
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force     # roles, permissions, languages, currencies, tax codes, payment methods, first administrator
php artisan webpush:vapid       # once per environment; keep the keys
php artisan storage:link
npm ci && npm run build
php artisan optimize
```

Then:

1. Sign in at `/management/login` with the `ADMIN_EMAIL` account and **change its password straight away**.
2. Set up the cron (§3) and the queue worker (§4).
3. Fill in **Business Settings**, check the tax rates and currencies, and set up staff accounts and roles.
4. Send yourself a test from **Website → Email Templates** to confirm mail works.

Don't run `StorefrontDemoSeeder` in production. It creates demo data.

---

## 6. Routine deployment

There is no deployment pipeline yet. A manual deploy:

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build          # or upload assets built elsewhere
php artisan optimize
php artisan queue:restart
php artisan up
```

---

## 7. Backups

Automated backups are **not set up yet**. Until they are:

- Dump the database daily (`mysqldump --single-transaction`) and keep copies off the server.
- Back up `storage/app` (uploaded media) and `.env`.
- Test a restore at least once.

A backup is the only way to recover from a lost server.

---

## 8. Monitoring and troubleshooting

| Symptom                                  | Check                                                                                                                         |
| ---------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| No emails arriving                       | Is the queue worker running? Is `MAIL_MAILER` still `log`? Look in **Monitoring → Failed Jobs**                               |
| No push notifications                    | HTTPS? VAPID keys set and unchanged? Has the user allowed notifications in their browser and in **Settings → Notifications**? |
| Scheduled post not live                  | Is the cron running? Run `php artisan schedule:list`                                                                          |
| "Unable to locate file in Vite manifest" | The frontend wasn't built: `npm run build`                                                                                    |
| Errors                                   | `storage/logs/laravel.log`. Error monitoring (e.g. Sentry) is not set up yet                                                  |
| Who changed a record                     | **Monitoring → Audit Logs**                                                                                                   |

---

## 9. Useful commands

| Command                                        | Purpose                                             |
| ---------------------------------------------- | --------------------------------------------------- |
| `php artisan schedule:list`                    | Show scheduled tasks and their next run             |
| `php artisan queue:failed` / `queue:retry all` | Inspect or retry failed jobs from the CLI           |
| `php artisan wayfinder:generate`               | Regenerate the frontend route helpers (development) |
| `php artisan optimize:clear`                   | Clear cached config, routes and views               |
