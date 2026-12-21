# Subscription Billing & Usage-Metering System

Backend Laravel application for merchant-scoped plans, customers, subscriptions, usage metering, daily aggregation, invoice calculations, and a merchant dashboard.

## Technology stack

- Laravel 9.52.24
- PHP 8.0.19
- MySQL 8.0.31
- Laravel queues/scheduler
- Redis is supported by Laravel configuration but Redis was unavailable in the validated local environment
- PHPUnit
- `bcmath` for decimal billing calculations

Composer 2.7.1 was used locally.

## Implemented scope

- Merchant, plan, customer, and subscription REST APIs
- Idempotent usage-event recording
- Daily usage summaries and queued aggregation
- Subscription period snapshots and plan-change audit history
- Invoice generation and billing calculations
- Plan/pricing caching
- Usage API throttling
- Merchant dashboard API

## Merchant dashboard screenshots

### Desktop

![Merchant dashboard desktop](docs/screenshots/merchant-dashboard-desktop.png)

### Mobile

![Merchant dashboard mobile](docs/screenshots/merchant-dashboard-mobile.png)

### Local dashboard preview

With the local Laravel and Vite servers running, open:

```text
http://127.0.0.1:8000/_preview/dashboard/{merchantId}
```

The local preview route is enabled only when `APP_ENV=local`. It authenticates the merchant's configured local owner and redirects to the normal protected dashboard route. It is unavailable outside the local environment.

For example:

```text
http://127.0.0.1:8000/_preview/dashboard/449
```

Dashboard API and web routes use authentication and merchant-owner authorization. Other business APIs may not have the same authenticated tenant boundary; review route middleware before exposing those APIs.

## Architecture

```text
REST API
  -> Form Requests
  -> Controllers
  -> Services
  -> Eloquent models
  -> MySQL

POST /api/usage
  -> validate
  -> resolve merchant/customer/active subscription/period
  -> insert usage_events
  -> update period usage summary

Scheduler
  -> usage:aggregate-daily
  -> AggregateDailyUsageJob
  -> daily_usage_summaries
  -> period_usage_summaries

Scheduler
  -> billing:generate-due
  -> GenerateInvoiceJob
  -> invoices / invoice_items
```

The implemented billing command and jobs exist, although Redis-backed queue execution was not live-tested in the validated environment.

## Database schema

Core tables:

| Table | Purpose |
|---|---|
| `merchants` | Tenant records |
| `plans` | Current merchant plan definitions |
| `customers` | Customers belonging to a merchant |
| `subscriptions` | Customer subscriptions and current billing period |
| `subscription_periods` | Immutable plan/pricing snapshots for plan segments |
| `subscription_plan_changes` | Plan-change audit records |
| `usage_events` | Append-oriented raw usage source |
| `daily_usage_summaries` | Merchant/customer/date usage read model |
| `period_usage_summaries` | Subscription-period/date usage read model |
| `invoices` | Invoice headers |
| `invoice_items` | Invoice base/overage line items |

Important relationships:

- Merchant has many plans, customers, subscriptions, usage summaries, and invoices.
- Customer belongs to a merchant and has many subscriptions.
- Subscription belongs to a merchant, customer, and current plan.
- Subscription has many `subscription_periods`.
- Usage event belongs to merchant, customer, subscription, and subscription period.
- Invoice belongs to merchant, customer, and subscription and has many invoice items.
- Invoice items may reference a subscription period.

Key uniqueness constraints:

- `usage_events`: unique `(merchant_id, event_key)`
- `daily_usage_summaries`: unique `(merchant_id, customer_id, usage_date)`
- `period_usage_summaries`: unique `(subscription_period_id, usage_date)`
- `invoices`: unique `(subscription_id, billing_period_start, billing_period_end)`
- Customers: unique `(merchant_id, email)`
- Plan-change audit: unique `(subscription_id, effective_at)`

## API endpoints

Unless noted otherwise, routes are under `/api`.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/health` | Health check |
| POST | `/merchants` | Create merchant |
| GET | `/merchants/{merchant}` | Retrieve merchant |
| GET | `/merchants/{merchant}/plans` | List merchant plans |
| POST | `/merchants/{merchant}/plans` | Create plan |
| GET | `/merchants/{merchant}/plans/{plan}` | Retrieve merchant plan |
| GET | `/merchants/{merchant}/customers` | List merchant customers |
| POST | `/merchants/{merchant}/customers` | Create merchant customer |
| POST | `/merchants/{merchant}/customers/{customer}/subscriptions` | Create subscription |
| GET | `/merchants/{merchant}/customers/{customer}/subscriptions/{subscription}` | Retrieve subscription |
| PATCH | `/merchants/{merchant}/customers/{customer}/subscriptions/{subscription}/plan` | Change plan |
| POST | `/usage` | Record usage |
| GET | `/merchants/{merchant}/dashboard` | Merchant dashboard |

JSON responses use, where implemented:

```json
{"success": true, "data": {}}
```

Validation failures use:

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {}
}
```

Not-found responses use a JSON `success: false` response.

### Create merchant

Request:

```http
POST /api/merchants
Content-Type: application/json

{"name":"Acme Billing"}
```

Response:

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Acme Billing",
    "created_at": "2026-09-01T00:00:00.000000Z",
    "updated_at": "2026-09-01T00:00:00.000000Z"
  }
}
```

### Create plan

Request:

```http
POST /api/merchants/1/plans
Content-Type: application/json

{
  "name": "Pro",
  "base_price": "3000.00",
  "billing_cycle": "monthly",
  "included_units": 50000,
  "overage_rate": "0.080000"
}
```

### Create customer

Request:

```http
POST /api/merchants/1/customers
Content-Type: application/json

{
  "name": "Example Customer",
  "email": "customer@example.com"
}
```

### Create subscription

Request:

```http
POST /api/merchants/1/customers/10/subscriptions
Content-Type: application/json

{
  "plan_id": 2,
  "starts_at": "2026-09-01 00:00:00",
  "billing_period_start": "2026-09-01",
  "billing_period_end": "2026-10-01"
}
```

### Change plan

Request:

```http
PATCH /api/merchants/1/customers/10/subscriptions/20/plan
Content-Type: application/json

{
  "plan_id": 3,
  "effective_at": "2026-09-16 12:00:00"
}
```

### Record usage

Request:

```http
POST /api/usage
X-API-Key: example-api-key
Content-Type: application/json

{
  "merchant_id": 1,
  "customer_id": 10,
  "idempotency_key": "evt-20260910-001",
  "quantity": 250,
  "occurred_at": "2026-09-10 12:00:00"
}
```

Created response: HTTP 201.

```json
{
  "success": true,
  "duplicate": false,
  "data": {
    "id": 100,
    "merchant_id": 1,
    "customer_id": 10,
    "subscription_id": 20,
    "subscription_period_id": 30,
    "idempotency_key": "evt-20260910-001",
    "quantity": 250,
    "occurred_at": "2026-09-10T12:00:00.000000Z",
    "usage_date": "2026-09-10T00:00:00.000000Z"
  }
}
```

An identical retry returns HTTP 200 and `"duplicate": true`. Reusing an idempotency key with conflicting usage data is rejected.

## Usage metering workflow

1. Validate the request.
2. Load the merchant-scoped customer.
3. Resolve the customer's active subscription.
4. Resolve the subscription period containing `occurred_at`.
5. Insert `usage_events`.
6. Transactionally increment/create `period_usage_summaries`.
7. Leave invoice calculation outside the usage request.

The usage table's database unique constraint `(merchant_id, event_key)` is the final duplicate protection. Application pre-checking improves existing retries, but the database constraint is the concurrency control.

## Daily usage aggregation

Dispatch for yesterday or a specific date:

```powershell
php artisan usage:aggregate-daily
php artisan usage:aggregate-daily 2026-09-10
```

The scheduler dispatches `usage:aggregate-daily` daily at 01:00. The command dispatches `AggregateDailyUsageJob` for relevant merchant/customer/date combinations.

The job/service reconciles raw events using `chunkById(1000)` and upserts:

- `daily_usage_summaries`
- `period_usage_summaries`

Reprocessing is intended to be safe because totals are recomputed/upserted rather than blindly incremented.

## Billing

Formula:

```text
overage_units = max(0, total_usage - included_units)
overage_charge = overage_units × overage_rate
invoice = base_price + overage_charge
```

The implemented calculation is segment-based for plan changes:

- Each segment uses its period snapshot.
- Segment usage is compared to that segment's full allowance.
- Segment allowances are not pooled.
- Base and overage line items are stored for each segment.

Proration:

- Billing/plan periods use `[start, end)`.
- `base_price × active_cycle_seconds / actual_cycle_seconds` is used for elapsed-second proration in the proration service.
- Billing calculation normalizes some values to calendar dates/overlap in the current code; exact intraday same-day usage precision is a known limitation.
- Monthly/yearly cycles are represented by configured absolute billing-period dates rather than one fixed implementation assumption.

Mid-cycle plan changes:

- A change locks the subscription and periods.
- The current open period is closed at `effective_at`.
- A new period starts with a snapshot of the target plan.
- An audit row is added.
- Historical periods and invoices are not overwritten.
- Exact intraday period and usage precision should be considered incomplete for same-day allocation in the current implementation.

Due invoices:

```powershell
php artisan billing:generate-due
```

This dispatches `GenerateInvoiceJob` for due active subscriptions. The scheduler dispatches it daily at 02:00.

## Caching

Plan cache keys:

```text
billing:merchant:{merchant_id}:plans
billing:merchant:{merchant_id}:plan:{plan_id}
```

Default TTL: 3600 seconds, configurable with `PLAN_CACHE_TTL`.

Plan create/save/delete operations invalidate the affected plan and merchant plan-list keys. Dashboard cache entries use a 60-second TTL.

Historical invoice generation uses persisted `subscription_periods`, not mutable current-plan cache entries.

Redis is used when `CACHE_DRIVER=redis` and Redis/PHP Redis support is available. Redis was not live-validated in the local environment.

Example Redis-oriented environment:

```dotenv
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
PLAN_CACHE_TTL=3600
```

Do not enable Redis-backed cache/queue until the Redis service and PHP client are available.

## Rate limiting

`POST /api/usage` uses the `usage` throttle limiter.

- Default/API-key limit: 120 requests per minute.
- Configure with `USAGE_RATE_LIMIT_PER_MINUTE`.
- `X-API-Key` is used as the API-key dimension.
- Requests without `X-API-Key` are limited by IP.
- Exceeding the limit returns HTTP 429.

Redis-backed throttling is available through Laravel when Redis-backed limiter/cache infrastructure is configured, but was not live-tested locally.

## Dashboard

`GET /api/merchants/{merchant}/dashboard`.

Implemented metrics:

- Current-cycle usage: first active subscription's configured billing period, from `daily_usage_summaries`
- Included allowance: first active subscription's active plan
- Projected overage: active customer average daily usage extrapolated to the configured cycle, less plan allowance, multiplied by overage rate
- Active plan: first active subscription's plan
- Top 5 customers: calendar-month usage, descending
- Churn risk: positive previous-month usage with current usage below 50% of previous usage
- Daily trend: last 30 calendar days, including zero-usage dates
- System status: informational cache/queue/rate-limit status

For merchants with multiple active subscriptions and differing cycles, active-plan/current-cycle values describe the first active subscription, not a merchant-wide normalized cycle.

Dashboard responses are cached for 60 seconds.

## 5 million+ usage-event considerations

The current schema includes append-oriented raw events and denormalized summaries.

Indexes include:

- `usage_events`: `(merchant_id,event_key)` unique
- `(customer_id,usage_date)`
- `(subscription_period_id,usage_date)`
- `(merchant_id,usage_date,customer_id)`
- `(merchant_id,customer_id,usage_date)` aggregation index

At larger scale:

- Partition `usage_events` and summaries by usage date/range if MySQL, workload, and retention requirements support it.
- Archive/purge old raw events according to an explicit retention policy.
- Keep targeted indexes only after `EXPLAIN`/slow-query evidence.
- Schedule aggregation and avoid dashboard/billing raw-event scans.
- Consider range partitioning and a period-aware/reconciled aggregate once intraday/billing precision requirements are finalized.

Denormalized summaries are intentional read models, not raw-event replacement.

## Installation

Requirements:

- PHP 8.0+
- Composer
- MySQL
- PHP `pdo_mysql`
- PHP `bcmath`
- Optional Redis server and PHP Redis/Predis client

```powershell
cd C:\Learn-Study-Projects\subscription-billing-system
composer install
copy .env.example .env
php artisan key:generate
```

Configure MySQL and optional Redis values in `.env`. Do not commit credentials.

Example MySQL variables:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_billing_system
DB_USERNAME=root
DB_PASSWORD=
```

Current local fallbacks:

```dotenv
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

## Migrations

```powershell
php artisan migrate
php artisan migrate:status
php artisan migrate:fresh
```

Use `migrate:fresh` only for disposable/local environments.

## Queue and scheduler

With a synchronous local queue:

```powershell
php artisan usage:aggregate-daily
php artisan billing:generate-due
```

Persistent queue:

```powershell
php artisan queue:work
php artisan queue:work redis --queue=default
php artisan queue:listen redis --queue=default
php artisan queue:failed
```

Scheduler:

```powershell
php artisan schedule:list
php artisan schedule:work
```

Redis queue commands require a reachable Redis service and configured PHP client.

## Running and testing

```powershell
php artisan serve
php artisan test
.\vendor\bin\pint --test
```

Last executed project suite in the development session: 32 passed, 0 failed. Redis live cache/queue/rate-limiter behavior was not verified in that environment.

## Known limitations and assumptions

- Business APIs do not implement authentication/authorization.
- Redis availability and live Redis-backed cache/queue/rate-limit behavior are unverified.
- Local `.env` used file cache and synchronous queue fallbacks.
- Period-aware intraday usage/billing precision is not fully complete; period summaries are date keyed and billing has known normalization limitations.
- Historical plan-period snapshots and invoices are not overwritten by later plan changes.
- Dashboard is cached for 60 seconds and may briefly show stale usage.
- The dashboard's active-plan/current-cycle fields use the first active subscription for merchants with multiple active subscriptions.
- Previous-month usage zero is excluded from churn percentage calculation.
- Forecasted overage is a linear average forecast, not a guaranteed invoice.
- API keys are request-header dimensions for limiting and are not an implemented API-key management/authentication system.
- No 5M-row benchmark or partition implementation is included.
- The invoice scheduler dispatches due active subscriptions based on configured billing-period end dates.
