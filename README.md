# Truck Accounting & Analyzing

Load-centric accounting **and market analytics** for an independent MC-authority truck dispatcher.

> Every day, the app answers three questions: **Am I making money on this load? Will I get paid? Who owes me what?** — plus **what is the market paying on every lane and every state?**

Everything hangs on ONE entity: the **LOAD**. A load is entered once; invoices, driver settlements, expenses, profit, and market data are all derived from it. You never type the same data twice.

---

## What this is

A production-quality Laravel 11 application for a dispatcher who:

- Books loads with brokers and assigns them to company drivers and owner operators
- Supports two revenue models per driver:
  - **Owner operator**: driver keeps a percentage (e.g. 88–92%), dispatcher keeps a dispatch fee (percent of gross or flat per load)
  - **Company driver**: dispatcher keeps the gross, driver is paid percent / per mile / flat
- Invoices brokers (or a factoring company), pays drivers weekly, and tracks profit by week, truck, driver, broker
- Builds market intelligence from their own load history + manually entered load-board rates + EIA diesel prices

## Stack

- **PHP 8.3, Laravel 12, MySQL 8 (InnoDB, utf8mb4)**
- Blade + Tailwind CSS 3 + Alpine.js for an SPA-like feel without heavy JS
- Chart.js for charts, Leaflet for maps
- Laravel Queues + Scheduler for background jobs (aging, settlements, EIA fetch, document alerts)
- **Pest** tests for all money calculations
- **Money is stored as integer cents — never floats.** A `Money` value object enforces this everywhere.

> **Note on Laravel 12:** every Laravel 11 release now carries published
> security advisories, and current Composer versions refuse to install them
> by default. This project targets Laravel 12 (same structure, same API for
> everything used here, still PHP 8.3) so `composer install` works cleanly.
> The full suite (93 tests) has been executed and passes against PHP 8.3 +
> Laravel 12.77.

> **Authentication** is self-contained (login, register, forgot/reset
> password) — no Breeze/Fortify package needed. First registered account
> becomes the Owner. Remove the register routes in `routes/web.php` after
> creating your account if you don't want public sign-ups.

## Design

Ultra-modern SaaS look in the spirit of Linear / Stripe / Vercel:

- Inter typography, 8px grid, soft shadows, `rounded-xl` cards, subtle motion
- Light + dark mode with automatic toggle (no FOUC — theme applied before paint)
- Collapsible sidebar, **Cmd/Ctrl+K command palette**, sticky top bar
- Color-coded status chips: green / amber / red (broker rating, invoice status, document expiry)
- Sortable, filterable data tables with sticky headers, CSV export
- Mobile-first load form with **instant calculations while typing** (rate/mile, driver pay, dispatch fee, fuel cost, net margin, warnings)
- Empty states, skeleton loaders, toasts, keyboard shortcuts (`N` = new load, `G then D/L/I/B` = nav, `T` = theme, `?` = help)
- WCAG AA contrast, visible focus states, labelled inputs

---

## Setup

### Requirements

- PHP 8.3+, Composer, MySQL 8, Node.js 18+, npm
- Optional: an EIA API key for automatic weekly diesel prices (free — register at <https://www.eia.gov/opendata/register.php>). **Not needed offline** — upload diesel prices by file on the Control Data page instead.

### Install

```bash
# 1. PHP dependencies
composer install

# 2. JS dependencies + build assets
npm install
npm run build

# 3. Environment
cp .env.example .env
php artisan key:generate

# Edit .env:
#   DB_DATABASE=truck_accounting
#   DB_USERNAME=...
#   DB_PASSWORD=...
#   EIA_API_KEY=your-key

# 4. Database + seed
php artisan migrate --seed

# 5. Storage link (for rate_con / BOL / POD / receipts)
php artisan storage:link

# 6. Run the scheduler in dev (in production use a system cron — see below)
php artisan schedule:work

# 7. Serve
php artisan serve
```

Visit <http://localhost:8000>. Log in with:

| Email                  | Password   | Role        |
|------------------------|------------|-------------|
| owner@example.com      | password   | Owner       |
| dispatch@example.com   | password   | Dispatcher  |
| accounting@example.com | password   | Accountant  |

The seeder creates the **demo dataset**: 10 brokers, 6 drivers (3 company + 3 owner operators), 6 trucks + 6 trailers, **30 loads** across the last 60 days with a realistic mix of statuses, accessorials, and fuel expenses — plus **554 market rates** across 30 origin states, **16 weeks of diesel prices** and **~530 lane prices** for the Market page and US map.

### Fully offline — nothing to load from the internet

The tool is built to run locally with **no internet connection**:

- **US map shapes are embedded in the app itself** (`resources/data/us-states.json`, bundled into the JS at build time) — no map tiles, no CDN.
- **Fonts (Inter, JetBrains Mono) are self-hosted** in `public/fonts/` — no Google Fonts requests.
- Diesel prices and market rates come in via **file upload** on the Control Data page (no EIA API call needed).
- **Front-end assets ship prebuilt** in `public/build/` — the app works right after `composer install && php artisan migrate --seed` even if you never run npm. Re-run `npm run dev` / `npm run build` only when you change CSS/JS.

### Keeping market data real — the weekly / monthly routine

The Market page's map has two data-driven modes — **Rate / mile** and **Volume** — and both are fed by the snapshots you import; the app never calls a load board itself. The routine:

1. **Get the week's (or month's) lane report** from your load board (DAT One / Power lanes, Truckstop tools) as CSV/Excel — or type in broker quotes you actually see. Export: origin, destination, equipment, average rate, miles or $/mile, and **postings / load count**.
2. **Match the template** (Control Data → *Lane / market rates* → CSV template). Header naming is lenient — `from/to`, `avg rpm`, `postings`, `loads` all resolve. Set `seen_on` to the week's date; give any two of *rate / miles / rate-per-mile* and the third is derived.
3. **Upload it** on Control Data with the **real** dataset active. Lanes rebuild instantly; the Market page shows a **"Data as of …"** chip (green ≤ 10 days, amber ≤ 5 weeks, red beyond — your cue to refresh).

How the numbers work:

- `load_count` (postings per lane) is what the **Volume** map mode shows, and it **weights the Rate / mile averages** — a 500-posting lane counts 500x a single quote.
- **Re-uploading the same snapshot can't double-count** (identical rows are skipped and reported as duplicates).
- Data **older than 6 months drops off** lanes automatically on rebuild, so stale rates never masquerade as current.
- Diesel works the same way: weekly `week_of, price` rows (EIA publishes the on-highway average every Monday — save it where you have internet, import it here).

Free sources that fit this workflow: EIA weekly diesel, FHWA Freight Analysis Framework / BTS state freight flows (volume context), and your own broker quotes. Paid: DAT, Truckstop — both export lane rates with postings.

### Upgrading an existing install

If you installed an earlier build: replace the project folder (keep your `.env` and database), then run:

```bash
php artisan migrate --force
```

The migration tags your existing seeded rows as the **demo dataset** and leaves the app in **demo mode**, so everything looks exactly as before. Open **Control Data** to switch to your real (zero) dataset, and optionally update `APP_NAME` in `.env` to `"Truck Accounting & Analyzing"` (older `.env` files keep the new name automatically).

### Production cron

Add to your server crontab:

```
* * * * * cd /path/to/truck-accounting && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler runs these jobs automatically:

| Job                          | Schedule          | What it does                                              |
|------------------------------|-------------------|-----------------------------------------------------------|
| `invoices:mark-overdue`      | hourly            | Flips Sent/Partial invoices past due_date → Overdue       |
| `documents:alert-expiring`   | daily 08:00       | Emails owners about documents expiring in 60/30/7 days    |
| `diesel:fetch`               | weekly Mon 06:00  | Fetches EIA diesel price, caches + stores history        |
| `lanes:rebuild`              | weekly Mon 07:00  | Rebuilds lane_prices from loads + market rates           |
| `settlements:generate-weekly`| weekly Sun 20:00  | Builds weekly driver settlements for the current week    |
| `reports:generate-1099`      | yearly Jan 15     | Generates year-end 1099-NEC summary for owner operators   |

---

## Architecture

### The load is everything

```
Load (entered once)
 ├── accessorials ────────────► invoice subtotal, driver pass-through
 ├── files (rate_con/BOL/POD)─► invoice generation trigger (POD + delivered)
 ├── driver ──────────────────► driver pay, weekly settlement
 ├── truck ───────────────────► expenses, profit-per-truck
 ├── broker ──────────────────► invoice, aging, scorecard
 ├── pickup/delivery states ──► lane prices, IFTA miles
 └── rate + miles ────────────► rate/mile, fuel cost, net margin
```

### Money is integer cents. Always.

Every money field in the database is `INT` cents. The `App\Services\Money\Money` value object refuses to do float arithmetic. The `money()` helper formats cents as USD for display. The `LoadCalculator` is the single source of truth for per-load math — used by the form (instant client-side preview via Alpine mirrors the same formulas), on save (persists derived fields), and in reports (recomputes from raw data, never trusts stale snapshots).

### Tests

```bash
vendor/bin/pest
```

93 Pest tests cover (money-math + page-render smoke tests + the Control Data suite): Money value object, rate-per-mile math, driver pay (all 3 pay types), dispatch fee (owner operator), accessorials (broker-paid / pass-through / dispatcher-absorbed), invoice generation, aging buckets, factoring reserve (advance + reserve + fee always = total), profit totals by truck / driver / broker, demo/real dataset switching, CSV imports (rates + diesel, lenient headers, bad-row skipping), **bulk loads + invoices imports** (auto-created brokers/drivers/trucks, duplicate skipping, payment + status logic, dataset tagging), **JSON backup export + replace/merge restore** (exact round-trip, id preservation, FK remapping, rollback on corrupt files), exports, clears/wipes, and dual-dataset lane rebuilds.

---

## Screens

1. **Dashboard** — week's revenue, profit, loads in progress, unpaid + overdue invoices, cash owed, expiring documents, top lanes, diesel price
2. **Loads** — sortable/filterable table + kanban by status; load form as a full-page form with live calculation sidebar
3. **Drivers / Brokers / Trucks** — table + detail pages with history, stats, and (for brokers) a scorecard
4. **Invoices & Aging** — 30/60/90 buckets, factoring workflow, payment recording, PDF + email, CSV export
5. **Expenses** — per truck, by category, with state + fuel gallons for IFTA
6. **Reports** — profit (by truck/driver/broker), IFTA quarterly, 1099-NEC, weekly settlement PDFs
7. **Market** — lane prices auto-built from your loads + manual rates, best-lanes ranking by profit per day, in/out ratios by state, diesel price, US map (Leaflet, fully offline)
8. **Control Data** *(Owner only)* — the data cockpit: switch the whole app between **demo data** (realistic showcase) and **real data** (your own records, starting at zero); **upload CSV/JSON files** to update the market/analytical data (lane rates + diesel history, with lenient headers and downloadable templates); **bulk-import loads and invoices** (brokers/drivers/trucks matched by name/unit and auto-created, duplicates skipped, payments + statuses handled); **download / restore full JSON backups** (replace or merge); export market data; clear market data, one dataset, or everything (brand-new start)
9. **Settings** — company identity, MC/DOT, invoice numbering, defaults, factoring toggle, zone mapping

## Roles

- **Owner** — full access including settings, factoring, deleting records
- **Dispatcher** — create/edit loads, drivers, brokers, trucks; no money reports
- **Accountant** — invoices, expenses, settlements, reports; no load editing

Every model has a policy. Money-affecting actions require Owner or Accountant.

## Audit + Security

- Every money-affecting change writes to `audit_logs` (via the `Auditable` trait)
- Sensitive fields (bank/ACH info) encrypted at rest via `Crypt`
- File storage is private — rate con / BOL / POD served via signed URLs (10-minute expiry)
- CSRF on all forms, validation on all inputs, eager loading to avoid N+1
- Soft deletes on loads, drivers, brokers, trucks, invoices, expenses

## Key files to know

| File | Purpose |
|------|---------|
| `app/Services/Money/LoadCalculator.php` | The single source of truth for per-load math |
| `app/Services/Money/InvoiceGenerator.php` | Auto-creates invoices when POD uploaded + load delivered |
| `app/Services/Money/FactoringService.php` | Advance / reserve / fee tracking |
| `app/Services/Money/SettlementCalculator.php` | Weekly driver settlement math |
| `app/Services/Money/AgingService.php` | 30/60/90 buckets + overdue job |
| `app/Services/Market/LaneService.php` | Rebuilds lane_prices + best-lanes ranking |
| `app/Services/Market/MarketDataImportService.php` | CSV/JSON imports for market rates + diesel (Control Data uploads) |
| `app/Services/Backup/BackupService.php` | Full JSON backup export + replace/merge restore (Control Data) |
| `app/Services/Import/BulkImportService.php` | Bulk loads + invoices imports with auto-created entities (Control Data) |
| `app/Support/ImportFileParser.php` | The lenient CSV/TSV/JSON grammar shared by every Control Data upload |
| `app/Services/Market/DieselPriceService.php` | EIA fetch + cache (mode-aware; offline installs use Control Data uploads instead) |
| `app/Services/DataWipeService.php` | Dataset counts, market clears, full wipes (Control Data) |
| `app/Support/DataMode.php` | Demo vs Real dataset switching (active mode, forcing, caches) |
| `app/Services/Tax/IftaService.php` | Quarterly miles + fuel per state |
| `app/Services/Tax/Ten99Service.php` | Year-end 1099-NEC for owner operators |
| `resources/views/loads/form.blade.php` | The mobile-first load form with instant calculations |
| `resources/css/app.css` | Design tokens (light + dark) — the whole theme |

## Notes

- The IFTA miles-per-state is an approximation (half miles to pickup state, half to delivery state). A production deployment would integrate ELD/GPS trip data for accurate state-by-state miles. The fuel gallons per state come from expense entries where `category=fuel` and `state` is set.
- **Two datasets live side by side.** Every business row carries an `is_demo` flag, and `DataModeScope` (a global Eloquent scope) makes every page show only the ACTIVE dataset: **demo** (seeded showcase) or **real** (your records). New rows are tagged automatically with the active dataset. The active mode is stored on `company_settings.data_mode` and surfaced everywhere via `App\Support\DataMode`.
- **Control Data** (Owner only, under Intelligence in the sidebar) owns the dataset: switch demo/real, import market rates + diesel history from CSV/TSV/JSON files (lenient header matching — DAT/Truckstop/spreadsheet exports work as-is; templates are downloadable on the page), **bulk-import loads and invoices** (same lenient grammar; brokers, drivers and trucks are matched case-insensitively by name / unit number and auto-created when missing — with a warning to finish their setup; duplicate broker references and invoice numbers are skipped, so re-running a file is safe), **download and restore full JSON backups**, export the active dataset's market data, and clear data (market-only, demo, real, or a full wipe — users, settings and zones always survive).
- **Backups are one JSON file with everything inside** (`BackupService`): both datasets (ids and demo/real tags preserved), company profile, invoice numbering and the zone mapping. Restoring with **Replace** wipes business data and puts the backup back exactly — ids, sequences and even the active demo/real mode come back as they were; **Merge** keeps current data and adds the backup alongside it, matching existing brokers/drivers/trucks by name/unit and loads/invoices by number, remapping every foreign key so nothing duplicates. Both run inside a DB transaction — a corrupt or incompatible file rolls back completely and reports why. Users/passwords and uploaded binary files (rate cons, BOLs, PODs) are never inside the file; their counts are recorded in the backup's meta so nothing is silently lost.
- The US choropleth on the Market page is fully offline: `resources/js/components/us-map.js` imports `resources/data/us-states.json` directly, so the shapes are compiled INTO the JS bundle — no tile servers, no runtime downloads. (A reference copy also sits at `public/data/us-states.json`.) The map renders in three modes — rate/mile, load volume, and your five operating zones — from `GET /market/map-data` (`MarketController::mapData` → `MapDataService`), which respects the page's `?equipment=` filter. If the market call fails, the map still renders with all states grey.
- Zone defaults come from `ZoneSeeder` (Northeast / Southeast / Midwest / Southwest / West, all 50 states + DC + PR). Re-map states under Settings → Zones. Alaska, Hawaii and Puerto Rico stay at their true positions on the map; the initial view frames the lower 48.
- Map JS has unit tests runnable without a browser: `node --test tests/js/us-map-helpers.test.mjs`.
- The command palette fetches a JSON index from `/api/command-palette` (loads, brokers, drivers, trucks + a Control Data shortcut for owners). Add more sources by extending `CommandPaletteController`.
