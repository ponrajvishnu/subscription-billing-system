# Subscription Billing & Usage-Metering System

Laravel backend for a multi-tenant subscription billing and usage-metering scenario. It includes merchant, plan, customer and subscription APIs; usage ingestion and idempotency; usage aggregation; billing and invoice generation; plan-change period snapshots; a Sanctum-protected merchant dashboard; and a dashboard frontend.

## Assignment requirements and implementation status

The controlling source is [docs/PHP_Senior_Developer_Mini_Task_V1.1.pdf](docs/PHP_Senior_Developer_Mini_Task_V1.1.pdf). The implementation is described in [docs/task.md](docs/task.md) and the AI implementation plan is in [docs/prompt.md](docs/prompt.md); those Markdown files contain supplementary recommendations and assumptions that are not necessarily official PDF requirements.

Implemented and covered by the project:

- Normalized, indexed application tables and usage summaries.
- `POST /api/usage` with idempotency protection and usage throttling.
- Chunked daily usage aggregation and due-invoice Artisan jobs.
- Billing calculations, proration support, plan-change periods and invoice line items.
- Plan/pricing caching with invalidation support.
- Merchant dashboard API and frontend.
- Automated tests.

Known limitations:

- Redis/cache/queue live infrastructure was not verified in every environment.
- No 5-million-row benchmark or partition implementation is included.
- The business APIs other than dashboard/user routes do not consistently have authenticated authorization.
- `X-API-Key` is used for usage throttling; it is not API-key account authentication.
- Intraday plan-change/usage precision has known limitations.
- The exact real AI prompt history is not present in `prompts/prompt-log.md`.
- A repository screen recording and external sharing/access cannot be verified locally.

## Technology

- Laravel 9
- PHP 8.0+
- MySQL
- Laravel Sanctum
- Laravel queues and scheduler
- Laravel frontend/Vite assets
- PHPUnit
- Decimal/bcmath billing calculations

## Setup

Requirements:

- PHP 8.0.2 or newer
- Composer
- MySQL
- Required PHP extensions including `pdo_mysql` and `bcmath`
- Node.js/npm for dashboard assets
- Optional Redis service and PHP Redis support

```powershell
cd C:\Learn-Study-Projects\subscription-billing-system
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Configure MySQL in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_billing_system
DB_USERNAME=root
DB_PASSWORD=
APP_URL=http://localhost
```

The `.env.example` and a typical local fallback use file cache and the synchronous queue:

```dotenv
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

Run migrations:

```powershell
php artisan migrate
```

`php artisan migrate:fresh` is destructive and should only be used in a disposable local database.

Start the application and frontend:

```powershell
php artisan serve
npm run dev
```

`npm run dev` is appropriate for dashboard asset development. Production assets can be built with `npm run build`.

## Seeders

`DatabaseSeeder` is currently empty and does not call `Phase901TestDataSeeder`.

The dedicated demo seeder is disabled in production and can be run explicitly in a local disposable database:

```powershell
php artisan db:seed --class="Database\Seeders\Phase901TestDataSeeder"
```

It creates Phase 901 merchant, plan, customer, subscription and usage test data. Review the seeder and only run it against a suitable local database.

## Architecture

```text
API request
  -> Form Request / route middleware
  -> Controller
  -> Service
  -> Eloquent model/database

POST /api/usage
  -> merchant/customer/subscription/period validation
  -> usage_events
  -> period_usage_summaries

usage:aggregate-daily
  -> AggregateDailyUsageJob
  -> daily_usage_summaries
  -> period_usage_summaries

billing:generate-due
  -> GenerateInvoiceJob
  -> invoices
  -> invoice_items
```

Core application areas include `app/Http`, `app/Services`, `app/Jobs`, `app/Console/Commands`, `app/Models`, `database/migrations`, and `tests`.

## API routes

Routes are under `/api` unless noted.

| Method | Route | Purpose |
|---|---|---|
| GET | `/health` | Health check |
| POST | `/merchants` | Create merchant |
| GET | `/merchants/{merchant}` | Get merchant |
| GET | `/merchants/{merchant}/plans` | List plans |
| POST | `/merchants/{merchant}/plans` | Create plan |
| GET | `/merchants/{merchant}/plans/{plan}` | Get plan |
| GET | `/merchants/{merchant}/customers` | List customers |
| POST | `/merchants/{merchant}/customers` | Create customer |
| POST | `/merchants/{merchant}/customers/{customer}/subscriptions` | Create subscription |
| GET | `/merchants/{merchant}/customers/{customer}/subscriptions/{subscription}` | Get subscription |
| PATCH | `/merchants/{merchant}/customers/{customer}/subscriptions/{subscription}/plan` | Change plan |
| POST | `/usage` | Record usage |
| GET | `/merchants/{merchant}/dashboard` | Sanctum-protected merchant dashboard |
| GET | `/user` | Sanctum-protected authenticated user |

The usage route is throttled and is not protected by API-key authentication. `X-API-Key`, when supplied, is used to bucket usage throttling; it is not a validated API-key account. Dashboard access requires Sanctum and merchant-owner policy authorization.

There is no implemented login or token-creation HTTP API. For local Postman Sanctum testing, create a personal access token in `php artisan tinker` for the owner of the merchant:

```php
$merchant = App\Models\Merchant::where('name', 'Phase 901 Merchant A')->firstOrFail();
echo $merchant->user->createToken('postman-demo')->plainTextToken, PHP_EOL;
```

Use the returned complete plain-text token as `Authorization: Bearer <token>`.

## Usage, aggregation and billing

### Usage

Example `POST /api/usage` body:

```json
{
  "merchant_id": 449,
  "customer_id": 395,
  "idempotency_key": "demo-usage-001",
  "quantity": 250,
  "occurred_at": "2026-12-22 12:00:00"
}
```

Successful creation returns HTTP 201. An identical retry returns HTTP 200 with `duplicate: true`. The application checks existing usage data and the database unique constraint `(merchant_id, event_key)` also prevents duplicate event keys.

### Daily aggregation

```powershell
php artisan usage:aggregate-daily
php artisan usage:aggregate-daily 2026-12-22
```

The command dispatches `AggregateDailyUsageJob` for relevant merchant/customer/date pairs. With `QUEUE_CONNECTION=sync`, dispatched jobs execute immediately. For asynchronous queues:

```powershell
php artisan queue:work
```

The job reconciles raw usage events in chunks and updates `daily_usage_summaries` and `period_usage_summaries`.

### Due invoices

```powershell
php artisan billing:generate-due
```

The command dispatches `GenerateInvoiceJob` for active subscriptions whose configured billing period end is due. With `QUEUE_CONNECTION=sync`, jobs execute immediately; otherwise run `php artisan queue:work`.

Invoice calculation is:

```text
overage units = max(0, usage units - included units)
overage charge = overage units × overage rate
invoice total = base charge + overage charge
```

Plan-change periods use snapshots and generate period line items according to the implemented billing policy. Review known intraday/period precision limitations before presenting exact edge cases.

## Scheduler

`app/Console/Kernel.php` schedules:

- `usage:aggregate-daily` daily at 01:00.
- `billing:generate-due` daily at 02:00.

Local foreground scheduler:

```powershell
php artisan schedule:work
```

List scheduled tasks with:

```powershell
php artisan schedule:list
```

## Database

Core tables include:

- `merchants`, `plans`, `customers`
- `subscriptions`, `subscription_periods`, `subscription_plan_changes`
- `usage_events`
- `daily_usage_summaries`
- `period_usage_summaries`
- `invoices`, `invoice_items`

The raw usage table is append-oriented and summaries are read models. Relevant uniqueness and indexes include merchant/event-key usage idempotency, daily and period summary keys, and invoice period uniqueness. The project documents 5-million-plus-row considerations, but no benchmark or partition implementation is included.

## Dashboard

The dashboard API is:

```text
GET /api/merchants/{merchant}/dashboard
Authorization: Bearer <Sanctum-token>
Accept: application/json
```

It returns merchant cycle usage, included allowance, projected overage revenue, active plan, top customers, churn-risk customers, 30-day usage trend and informational system status.

Browser routes:

- `/` — welcome page.
- `/dashboard/{merchant}` — authenticated merchant dashboard.
- `/_preview/dashboard/{merchant}` — local-only preview route that logs in the merchant owner.

No application login/register route is currently registered.

## Caching and rate limiting

Plan cache keys and TTL behavior are implemented in the plan service. Plan changes invalidate relevant cache entries. Dashboard data is cached briefly.

Laravel cache configuration supports the `array` driver. In this project, `array` is an in-process/in-memory cache store, not a shared or durable cache:

- Entries are normally isolated per PHP process/request runtime and are not shared between separate application processes or workers.
- Entries do not persist across application restarts or process/request lifetimes in a way suitable for shared production caching.
- It can be useful for tests or single-process, short-lived development scenarios.
- It should not be presented as production-ready shared caching for Laravel workers or multiple application processes.
- File cache or Redis can provide shared/persistent behavior; Redis live behavior is not verified here.

Default usage throttling is configurable through `USAGE_RATE_LIMIT_PER_MINUTE` and defaults to 120 requests/minute in `config/billing.php`. Redis is supported by Laravel configuration, but Redis live behavior should not be claimed unless verified in the target environment.

Example optional Redis environment:

```dotenv
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
PLAN_CACHE_TTL=3600
USAGE_RATE_LIMIT_PER_MINUTE=120
```

## Postman and demo documentation

- Postman collection: [docs/Subscription Billing System.postman_collection.json](docs/Subscription%20Billing%20System.postman_collection.json)
- Short demo/reference: [docs/postman-demo-reference.md](docs/postman-demo-reference.md)
- Assignment PDF: [docs/PHP_Senior_Developer_Mini_Task_V1.1.pdf](docs/PHP_Senior_Developer_Mini_Task_V1.1.pdf)
- Supplementary task: [docs/task.md](docs/task.md)
- AI implementation plan: [docs/prompt.md](docs/prompt.md)

Collection URLs may contain local database IDs and should be adjusted to the current environment.

## Tests

Run:

```powershell
php artisan test
```

Current verified result: **40 tests passed**. The suite covers API behavior, dashboard authorization, usage idempotency, aggregation, billing calculations, plan changes and schema presence.

Optional formatting check:

```powershell
.\vendor\bin\pint --test
```

## Submission and prompt log

The PDF requires a prompt log under `/prompts`, containing exact prompts word-for-word and in chronological send order.

- [prompts/README.md](prompts/README.md) — folder instructions.
- [prompts/prompt-log-template.md](prompts/prompt-log-template.md) — entry format.
- [prompts/prompt-log.md](prompts/prompt-log.md) — 48-entry Copilot prompt-log draft recovered from three repository-linked main-session event logs.

The log should not be represented as complete across every AI tool or session. Completeness across Cursor, Claude, other Copilot sessions/tools, archived/cloud-only sessions, and unavailable attachments has not been established.

The PDF also requires a 5–10 minute walkthrough recorded in the submitter's own voice. Repository contents alone cannot verify that recording or external repository/video sharing.
