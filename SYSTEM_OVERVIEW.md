# IRO System — Technical Overview & Pre-Deployment Audit

## Scope and status

This document describes the Laravel 12 source as currently implemented. It is an
inspection, not a penetration test or a claim that the system is production
ready. The application stores player game entries, cash payments, and a running
player balance. Its pages and write routes currently have no authentication or
authorization.

## Architecture

### Request flow

`routes/web.php` maps all application URLs to `DashboardController`. There is
no API route file or named route configuration. Since these routes are in the
web route group, Laravel's web middleware (including session and CSRF
protection) applies to form submissions.

| Method | Path | Controller action | Purpose |
|---|---|---|---|
| GET | `/` | `index` | Current game board, summary, and entries |
| POST | `/store-entry` | `store` | Add boxes, record any cash payment, update player balance |
| GET | `/directory` | `directoryIndex` | List/search players and show aggregate debt |
| GET | `/api/players/{id}/details` | `playerDetails` | Return one player's JSON details for settlement modal |
| POST | `/settle-debt` | `settleDebt` | Record a debt settlement and update balance |
| GET | `/history` | `historyIndex` | Date/search filtered entries and payments |
| GET | `/player-profile` | `playerProfile` | One player's lifetime statement |
| GET | `/players/search` | `searchPlayers` | JSON autocomplete results (up to 10 players) |
| POST | `/players/opening-debt` | `addOpeningDebt` | Add/import a prior debt as a balance adjustment |

`bootstrap/app.php` also registers Laravel's `/up` health endpoint. Routes have
no `auth` middleware, and no login routes are registered.

### Application classes and views

- [`app/Http/Controllers/DashboardController.php`](app/Http/Controllers/DashboardController.php)
  contains all page queries, transaction/payment writes, validation, grouping,
  and game-date calculation.
- [`app/Models/Player.php`](app/Models/Player.php): `Player` has many
  `Transaction` and `Payment` records.
- [`app/Models/Transaction.php`](app/Models/Transaction.php): each transaction
  belongs to a player.
- [`app/Models/Payment.php`](app/Models/Payment.php): each payment belongs to a
  player.
- `User` is Laravel's default authenticatable model. The current routes do not
  use it.
- [`resources/views/layouts/app.blade.php`](resources/views/layouts/app.blade.php)
  is the shared navigation/layout. The `@vite` directive loads the CSS and JS
  entrypoints.
- [`resources/views/dashboard.blade.php`](resources/views/dashboard.blade.php):
  live 00–99 board, summary cards, entry form, and current-game table.
- [`resources/views/directory.blade.php`](resources/views/directory.blade.php):
  player balances, search, debt settlement and opening-debt modals.
- [`resources/views/history.blade.php`](resources/views/history.blade.php):
  date/search filter, game and payment tabs, summaries and pagination.
- [`resources/views/player-profile.blade.php`](resources/views/player-profile.blade.php):
  lifetime spend, days played, games, payments and player autocomplete.
- [`resources/views/login.blade.php`](resources/views/login.blade.php) is a
  standalone placeholder and is not connected to a route or authentication
  flow.

Controller-to-view data is passed explicitly with `compact(...)`; the inspected
views reference variables supplied by their respective actions. No undefined
view variables were found in this pass.

## Database schema

Application tables are defined by the migrations in `database/migrations`.

| Table | Columns and constraints | Relationship / role |
|---|---|---|
| `players` | `id`; unique `name`; `balance DECIMAL(10,2) DEFAULT 0`; timestamps | Player account. Negative balance means debt; positive means advance. |
| `transactions` | `id`; indexed `game_date DATE`; `player_id` FK; `box_number INT`; `quantity INT`; `total_amount DECIMAL(10,2)`; timestamps | A box number and quantity sold to a player for a game date. Player deletion cascades. |
| `payments` | `id`; `player_id` FK; `amount DECIMAL(10,2)`; free-form `type`; timestamps | Cash receipt, currently identified by values such as `Game Payment` and `Debt Settlement`. Player deletion cascades. |
| `users` | `id`, `name`, unique `email`, optional verification timestamp, password, remember token, timestamps | Laravel default user storage; not used by current application routes. |
| `password_reset_tokens` | email primary key, token, nullable creation timestamp | Laravel password-reset support table; no reset flow is registered. |
| `sessions` | session ID primary key, nullable user ID, IP/user agent, payload, last activity | Laravel database session store. |
| `cache`, `cache_locks` | key, value/owner and expiry fields | Laravel database cache tables. |
| `jobs`, `job_batches`, `failed_jobs` | queue payload/status fields | Laravel database queue tables. |

The application migrations do not impose a uniqueness constraint on
`(game_date, box_number)`, a database-level maximum quantity, checks for
positive amounts, or an index tailored to summing sales by game date and box.
`payments` has no `game_date` or reference to the transaction it settles.

## Business logic as implemented

### Game date and daily board

`DashboardController::getGameDate()` uses `Carbon::now()` and
`config/app.php`'s `Asia/Colombo` timezone. At or after 20:00 local time, the
game date is the calendar date; before 20:00, it is the previous calendar date.
The cutoff is inclusive at 8:00 PM. This is a computed date filter, not a
scheduled database reset: earlier game rows remain in the database.

The dashboard loads transactions for that game date, groups entries by player
and creation minute for display, and sums quantities by box to produce the live
board. The board displays boxes `00` through `99`.

### Price and box capacity

`store()` currently hard-codes a unit price of **Rs. 100** and sets each
transaction's `total_amount` to `quantity × 100`. It checks existing sales for
the selected game date and box and rejects a row when its requested quantity
exceeds `20 - already_sold`. Thus the business rule is a maximum of **20 sheets
per box per game date**, enforced in controller code, not by a database
constraint. Multiple box rows can be submitted in one form; each row is
processed in sequence.

The controller accepts box numbers 1–100, while the UI presents 00–99 and
submits 0–99. Consequently box `00` is rejected by server validation and
box `100` is accepted but not represented on the board.

### Player balance, debt and settlements

The controller applies these balance changes:

- New game: `balance = old balance - game cost + cash_paid`.
- Debt settlement: `balance = old balance + settlement amount`.
- Opening debt: `balance = old balance - opening_debt`.

Under this convention, a negative balance is due, zero is cleared, and a
positive balance is an advance. A new game allows payment up to the new bill
plus the absolute value of any negative prior balance; it rejects a larger
cash payment. A settlement is rejected if the player has no debt or if the
amount exceeds the current debt. The directory's total pending amount is the
absolute sum of negative player balances.

The dashboard's daily pending card is `max(0, game-date revenue - cash
collected today)`. History summaries use all transactions for the selected
game date and all payments created on that calendar date; summaries are not
filtered by the player search.

## Bug, correctness and security audit

Findings below are based on the source inspection and current route inventory.
They should be resolved and re-tested before exposing the app to a client or
network.

### Blockers before deployment

1. **No access control.** All read routes and all three financial write routes
   are publicly reachable without authentication/authorization. CSRF protection
   helps prevent cross-site form submission but is not an access-control
   mechanism. Add authentication and role/permission checks, or restrict the
   service to a trusted local-only environment with a firewall and loopback
   binding.
2. **Stored DOM-XSS risk in player autocomplete.** Player names are inserted
   into `innerHTML` in the dashboard and profile autocomplete scripts. Names
   are user-submitted and returned by `/players/search` as JSON, so HTML escaping
   in Blade does not protect these JavaScript sinks. Build the name nodes with
   `textContent`/DOM APIs instead of interpolating the name into HTML.
3. **Stock and balance updates are not safe under concurrent requests.** The
   stock check sums rows and then inserts them. `lockForUpdate()` does not
   provide reliable row locking for SQLite, and there is no database constraint
   backstop. On databases that allow concurrent transactions, submissions can
   oversell a box; SQLite may instead reject one with a busy/locked error. The
   application has no portable guarantee that resolves the race. `store()`
   also updates player balance without locking/reloading the player; concurrent
   purchases, opening-debt changes, or settlements can overwrite one another.
   Use a transaction/locking strategy appropriate to the chosen database,
   atomic conditional updates or serialized writes, and test competing
   requests.

### Financial and validation correctness

- **Mismatch between input and server validation:** UI box inputs allow 0–99,
  server validation allows 1–100. Align both to exactly 0–99.
- **Unmatched arrays:** `box_number` and `quantity` are independently validated
  as arrays, but the code indexes `quantity[$index]` without requiring matching
  counts. A crafted request with missing quantities can trigger an undefined
  offset/error; an empty box list can create a player and report success with
  no sale. Require non-empty arrays with equal lengths, and cap the number of
  rows.
- **No server-side quantity cap on an individual row:** quantity has a minimum
  but no maximum. The stock check usually rejects more than the remaining
  capacity, but a database inconsistency or race can violate the intended
  bound. Validate `max:20` as well as the available-stock rule.
- **Cash/settlement decimal inputs:** rules use `numeric`, not an integer or
  explicit currency precision rule. The UI also permits fractional values in
  some forms. Define whether fractional rupees are supported and enforce the
  same precision server-side; use integer paisa or a decimal-safe strategy for
  financial arithmetic.
- **Opening debt is an unledgered adjustment.** Repeated submissions
  accumulate debt, including for an existing player; there is no opening-debt
  record, idempotency key, or audit trail to distinguish it from other balance
  changes.
- **Payment attribution is ambiguous.** A payment made with a new game is
  recorded as `Game Payment` even if it exceeds the new bill and reduces old
  debt. Payments have no game-date or transaction reference. A settlement made
  later cannot be reliably reconciled to its game date or debt origin.
- **Calendar date versus game date:** game sales use the 8:00 PM game date, but
  dashboard cash uses `Carbon::today()` and history cash uses
  `whereDate(created_at, selectedDate)`. Before 8:00 PM, the current game date
  is yesterday while the cash query uses today. This can make daily pending
  and history cash summaries incomparable. Store an explicit game/settlement
  date on payments and calculate against the same business-day rule.
- **Pending is clamped at zero:** `max(0, revenue - cashCollected)` hides
  over-collection/advance cash rather than exposing it as a separate amount.
- **Balance status inconsistency:** directory/profile show any non-negative
  balance as cleared, while the dashboard distinguishes positive balance as
  advance. Display and statement rules should consistently show positive
  credits.
- **Historical dashboard status is current state:** every transaction row uses
  the player's current balance, not the balance at the time of that entry.
  Earlier rows can therefore show a status/due amount that was not true when
  the row was recorded.
- **Search/date/page input bounds:** date and pagination query values are not
  explicitly validated, search strings are unbounded, and directory loads every
  matching player. Validate formats/ranges and paginate large lists.
- **Exception messages are shown to users:** write handlers catch `Exception`
  and return its message in the error toast. This can disclose internal
  database details on unexpected failures. Report expected business-rule
  errors explicitly; log unexpected exceptions and show a generic message.
- **Player-name normalization and uniqueness:** names are unique in the database
  but not consistently trimmed before `store()` lookup/create. Names differing
  only by leading/trailing whitespace or case may become separate players
  depending on database collation; normalize consistently and handle unique
  constraint races.

### Performance and route/view checks

- No obvious N+1 issue was found on the main transaction/history pages:
  transaction and payment lists eager-load `player` where those relations are
  rendered. The current larger-scale risk is unbounded collection loading:
  history/profile group and paginate transactions in PHP after fetching all
  matching rows; directory also loads all players. Move grouping/pagination to
  bounded database queries or paginate before rendering as data grows.
- `/login` is not a registered route, despite a `login.blade.php` file. It is
  an unused placeholder, not a functioning login page.
- `php artisan route:list --except-vendor` showed the nine application routes
  listed above; no missing target was observed in that inventory.
- No undefined Blade variables were observed in the inspected controller/view
  contracts. A route listing is not a substitute for feature tests.
- Current tests are Laravel's example smoke test and do not cover the
  application rules, edge cases, authorization, XSS-safe rendering, or
  concurrency. Add focused feature tests for cutoff boundaries, box
  availability, array validation, balance/payment arithmetic, and access
  control.

## Production readiness: local Windows deployment

### Environment and runtime

1. Install a supported PHP runtime (the project requires PHP `^8.2`), Composer,
   and enable the required Laravel extensions, especially `pdo_sqlite` and
   `sqlite3`. Node.js/npm is needed to build assets, not to serve the built
   application.
2. Create the production `.env` from `.env.example`; do not deploy the example
   unchanged. Set:
   - `APP_NAME` to the client's product name.
   - `APP_ENV=production` and **`APP_DEBUG=false`**.
   - `APP_URL` to the real local URL/hostname (and HTTPS URL if TLS is used).
   - Generate `APP_KEY` once with `php artisan key:generate`; keep it stable
     across restarts/backups and do not publish it.
   - Set `LOG_LEVEL=warning` or the client's chosen production level; keep logs
     out of the web root and rotate/back them up.
   - Keep `DB_CONNECTION=sqlite`. Either leave `DB_DATABASE` unset to use
     Laravel's `database\database.sqlite` default, or set it to the full path
     of the database file on the target PC.
   - Set `SESSION_DRIVER=database`, `CACHE_STORE=database`, and
     `QUEUE_CONNECTION=database` only if retaining the example's database
     stores. The corresponding migrations exist. No queue worker is required
     by current features, but one is required if queued work is added.
   - `config/app.php` hard-codes `Asia/Colombo`; change it deliberately if the
     client is in another timezone. The 8:00 PM boundary follows this setting.
3. Use a production-capable Windows web host (for example IIS with PHP
   FastCGI, or a supported Apache/Nginx setup). Set its document root to the
   project's `public` directory, not the repository root. Do not use
   `php artisan serve` as the production server. For network access, use TLS,
   firewall restrictions, and authentication; otherwise bind to loopback.
4. Grant the web-server identity write access to `storage` and
   `bootstrap\cache`. The SQLite file and its containing directory must also be
   writable by the PHP process. Do not put the database under `public`.

### SQLite initialization and operations

For a fresh deployment, create an empty SQLite database file at the configured
location before migrating. With the default configuration, that is
`database\database.sqlite` under the project directory. Verify `pdo_sqlite` is
enabled in the same PHP runtime used by the web server, then run:

```powershell
php artisan migrate --force
```

The migration set creates the application tables as well as Laravel's
session/cache/queue tables. Do not run `db:seed` unchanged in production: the
default seeder creates a `Test User`, and current application routes do not
provide a login flow. Back up the SQLite file regularly using a consistent
backup method (quiesce writes or use SQLite's backup facilities); copying an
actively written file is not a dependable backup plan. SQLite is appropriate
for a single local operator/low write concurrency; it should not be treated as
a safe multi-PC concurrent ledger with the current lock strategy.

### Vite assets and final checks

The scripts are defined in `package.json`; the Laravel Vite plugin uses
`resources/css/app.css` and `resources/js/app.js`. Build production assets from
the project root with the committed lockfile:

```powershell
npm ci
npm run build
```

Deploy `public\build` (including its Vite manifest) with the application.
`node_modules` and the Vite development server are not runtime requirements.
Confirm the built CSS/JS are served and there is no `public\hot` development
marker left in the deployed copy. The layout also imports Geist from Google
Fonts, so that font requires internet access; provide a local font or accept
the fallback if the client's PC is offline.

Before handing over, review `APP_DEBUG`, verify the configured database path
and write permissions, exercise the cutoff at 19:59 and 20:00 Colombo time,
test all financial rules with a clean database, and run application-specific
feature tests. Re-run a production build after frontend changes. Current
automated coverage is insufficient for sign-off, and the access-control and
stored-XSS findings above should be treated as release blockers.
