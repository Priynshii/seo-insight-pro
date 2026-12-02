# SEO Insight Pro

A multi-client SEO analytics platform. Administrators manage clients and websites; each client sees only their own websites. Real data comes only from the Google Search Console API. Demo websites use clearly labelled simulated data.

**Stack:** PHP 8.x, Laravel 13, PostgreSQL, Blade, Bootstrap 5, JavaScript, Chart.js, Google Search Console API, Git. No React and no Node backend.

## Features

- **Roles:** Admin and Client login, sign-up (creates client accounts only), account settings, login rate limiting.
- **Authorization:** Laravel policies and server-side checks. A client can never open another client's website, export or AI request.
- **Clients and websites:** admins create clients and add several websites per client. Each website has a fixed data source: `gsc` (real) or `demo` (simulated).
- **Dashboard:** clicks, impressions, CTR, average position, trend chart, previous-period comparison, top queries and pages (live filter and sort), website selector, date presets and custom ranges, source badge, light/dark theme, Ctrl+K quick search, responsive layout.
- **Google Search Console:** service-account connection (read-only scope), property verification test, initial import, daily scheduled sync, re-fetch of the latest 7 days, pagination, retries, upserts and sync logs.
- **CSV export:** daily totals, queries and pages, with the data source in every row and protection against spreadsheet formula injection.
- **Insights:** rule-based findings (click changes, low-CTR queries, queries ranking 8 to 20), plus optional AI-written suggestions from a local Ollama model.

## Data integrity rules

- Real data is stored only from the Search Console API. Missing data is shown as empty states or zero, never invented.
- Demo data is produced in memory by `DemoDataProvider`, only for websites with `data_source = demo`. It is never written to the database.
- Daily totals, query-level data and page-level data are separate tables and are never mixed.
- Both providers implement one `DataProvider` interface, so insights always know whether data is real or simulated.

## Database tables

`users`, `websites`, `google_connections`, `daily_metrics`, `query_metrics`, `page_metrics`, `sync_logs`.

## Requirements

- PHP with `pdo_pgsql`, `openssl`, `mbstring` (developed on PHP 8.5; see `composer.json` for the minimum version)
- Composer
- PostgreSQL
- Optional: [Ollama](https://ollama.com) with a local model (default `llama3.2:3b`) for AI suggestions

## Local setup

```bash
git clone <your-repository-url> seo-insight-pro
cd seo-insight-pro
composer install
cp .env.example .env
php artisan key:generate
```

Create two PostgreSQL databases (one for the app, one for tests), set `DB_*` in `.env`, then:

```bash
php artisan migrate
php artisan app:create-user --admin      # creates your administrator
php artisan serve
```

For tests, use a separate database (the feature tests check that they run on this database) and migrate it first:

```bash
DB_DATABASE=seo_insight_pro_test php artisan migrate
php artisan test
```

## Demo websites

Create a client account (Clients page or sign-up), then:

```bash
php artisan app:create-demo-sites client@example.com
```

This adds four demo websites (shoe store, cafe, learning site, SEO tool). Only website records are created. No metrics are saved.

## Connecting a real website to Google Search Console

1. In Search Console, add and verify the website (URL-prefix property, for example `https://example.com/`).
2. In Google Cloud, create a project, enable the **Google Search Console API**, create a **service account** and download a JSON key.
3. Save the key at `storage/app/private/google/service-account.json` (ignored by Git) or point `GOOGLE_SERVICE_ACCOUNT_JSON` to it. Never commit this file.
4. In Search Console, open Settings, Users and permissions, and add the service account email as a **Restricted** user.
5. In the app: Websites, Add website (data source: Google Search Console), then the **Google** button. Save the property and press **Test connection**. A website is shown as connected only after this real test passes.
6. Press **Sync now**.

The service account only has read access. A domain property uses `sc-domain:example.com`. A URL-prefix property must match the website URL, including the trailing slash.

## Sync (queue and scheduler)

```bash
php artisan queue:work       # processes sync jobs
php artisan schedule:work    # runs the daily sync at 06:00 (Asia/Kolkata)
php artisan app:sync-websites --days=7
```

Search Console usually has no data for a brand new website for several days. In that case the dashboard correctly shows "No data".

## AI suggestions (optional)

Set in `.env` if you want to change the defaults:

```
OLLAMA_URL=http://127.0.0.1:11434
OLLAMA_MODEL=llama3.2:3b
```

The app only accepts a local address and a local model. The AI receives topics and query names, never performance numbers. It writes suggestions only, and any answer with digits, links or performance claims is discarded. Performance figures and changes are always calculated by the application. If Ollama is not running, the dashboard and rule-based insights keep working.

## Configuration

| Variable | Purpose |
|---|---|
| `DB_*` | PostgreSQL connection |
| `GOOGLE_SERVICE_ACCOUNT_JSON` | Path to the service account key (outside Git) |
| `REGISTRATION_ENABLED` | `false` disables public sign-up |
| `OLLAMA_URL`, `OLLAMA_MODEL`, `OLLAMA_TIMEOUT` | Local AI settings |
| `APP_DEBUG` | Must be `false` for anything public |

## Security notes

- Google access is read-only (`webmasters.readonly`). Credentials are never shown in the UI or logged.
- `role` is not mass-assignable. New sign-ups are always clients.
- Throttling on login, sign-up, account changes, exports, Search Console tests and AI requests.
- Do not use the same password across systems, and keep `APP_DEBUG=false` on any public address.

## Known limitations

- Google OAuth (per-client Google sign-in) is not implemented. Connections use a service account that you add to each property.
- No email verification or password reset (no mail server is configured). An administrator resets passwords.
- AI suggestions need Ollama on the same machine as the app.
- The Search Console connection and sync are covered by automated tests with mocked Google responses. Live data depends on Google having data for the property.

## Project layout

```
app/Services/Analytics   DataProvider, StoredDataProvider, DemoDataProvider, Summary, Csv
app/Services/Google      Service account auth, Search Console client, property rules
app/Services/Sync        Importer and dispatcher
app/Services/Insights    Rule-based insights and the AI writer
app/Http/Controllers     Auth, Admin, Analytics, Export, AI, Account
resources/views          Blade views (layouts, analytics, admin, auth, account, landing)
tests/Feature            Feature tests
```
