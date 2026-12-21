<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 2000 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Usage aggregation

Dispatch aggregation for a date (defaults to yesterday):

```powershell
php artisan usage:aggregate-daily
php artisan usage:aggregate-daily 2026-09-10
```

The scheduler dispatches yesterday's aggregation daily at 01:00. Run the scheduler:

```powershell
php artisan schedule:work
```

Queue worker commands:

```powershell
# Local exercise/development with QUEUE_CONNECTION=sync
php artisan usage:aggregate-daily 2026-09-10

# When a persistent queue connection is configured
php artisan queue:work
php artisan queue:work redis --queue=default
php artisan queue:listen redis --queue=default
php artisan queue:failed
```

Redis is not required for the current local fallback (`QUEUE_CONNECTION=sync`). For Redis, configure a reachable Redis server and PHP Redis client, set `QUEUE_CONNECTION=redis`, then use the Redis worker commands above.

## Billing rules

- Billing periods use exclusive end boundaries: `[billing_period_start, billing_period_end)`.
- Subscription and plan periods use the same exclusive-end convention.
- Proration uses actual active calendar dates: `base_price × active_cycle_days / actual_cycle_days`.
- Plan changes create plan segments. Usage is assigned to the segment whose period contains the usage date.
- Each plan segment receives its full configured included allowance; allowances are not pooled across segments. Segment usage is compared independently to that segment allowance.
- Overage is `max(0, segment_usage - segment_included_units) × segment_overage_rate`.
- Monetary calculations use PHP `bcmath` and round invoice money to two decimal places with decimal half-up rounding.
- Monthly and yearly cycles are supported through configured absolute period start/end dates; the engine does not assume a fixed number of days.
- Due invoice dispatch:

```powershell
php artisan billing:generate-due
php artisan queue:work
php artisan schedule:work
```

## Mid-cycle plan changes

- Plan changes are performed in the subscription plan-change API.
- Effective timestamps must fall inside the active billing cycle and after the current open period start.
- The service locks the subscription and periods, closes the current period at the effective timestamp, creates a snapshot period for the new plan, and records an audit row.
- Period intervals are `[starts_at, ends_at)`.
- Usage is assigned to periods during ingestion and stored in `period_usage_summaries` for period-aware billing.
- Historical period snapshots and invoices are not overwritten.

## Plan caching and usage rate limiting

- Plan and pricing lookups use `billing:merchant:{merchant_id}:plans` and `billing:merchant:{merchant_id}:plan:{plan_id}`.
- TTL is configurable through `PLAN_CACHE_TTL` (default 3600 seconds).
- Redis is used when `CACHE_DRIVER=redis` and a reachable Redis server/PHP client are configured.
- Plan create/save/delete operations invalidate the merchant plan list and affected plan key.
- Historical invoice generation reads persisted `subscription_periods` snapshots, not the plan cache.

```powershell
# Local fallback
CACHE_DRIVER=file
PLAN_CACHE_TTL=3600
USAGE_RATE_LIMIT_PER_MINUTE=120

# Redis example when Redis is available
CACHE_DRIVER=redis
USAGE_RATE_LIMIT_PER_MINUTE=120
```

- `POST /api/usage` is limited to `USAGE_RATE_LIMIT_PER_MINUTE` requests per minute.
- Send `X-API-Key: <key>` to apply API-key-based limiting. Requests without a key are limited by IP.
- The wireframe default is 120 requests/minute.
- Exceeding the limit returns HTTP 429 through Laravel throttle middleware.

## Merchant dashboard

`GET /api/merchants/{id}/dashboard` returns merchant-isolated usage and billing projections.

- Top-5 and churn calculations use calendar-month summaries.
- Current-cycle usage uses the first active subscription's configured billing period.
- Projected revenue uses average daily usage and the active plan/rate for each active subscription.
- A previous-month usage of zero is not used for a churn-risk percentage; only positive previous usage can trigger >50% drop detection.
- Dashboard responses are cached for 60 seconds.

Example:

```json
{
  "success": true,
  "data": {
    "merchant_id": 1,
    "current_cycle_usage": 184320,
    "total_included_usage_allowance": 250000,
    "projected_overage_revenue": "42600.00",
    "active_plan": {
      "id": 2,
      "name": "Pro",
      "billing_cycle": "monthly",
      "included_units": 250000,
      "overage_rate": "0.170000"
    },
    "top_customers_this_month": [],
    "churn_risk": [],
    "daily_usage_trend": [],
    "system_status": {
      "pricing_cache": {"status": "available", "store": "file"},
      "aggregation_queue": {"status": "synchronous", "connection": "sync"},
      "usage_api_rate_limiting": {"status": "configured", "limit_per_minute": 120}
    }
  }
}
```
