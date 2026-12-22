# Postman Demo Reference

Base URL: `http://localhost`

The configured `APP_URL` is `http://localhost`. If the application is served with `php artisan serve`, use the origin shown by Artisan (commonly `http://127.0.0.1:8000`) instead.

## APIs

### Health

- **API Name:** Health
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/health`
- **Headers:** `Accept: application/json`
- **Request Body:** None
- **Sample Response:**

```json
{
  "success": true,
  "data": {
    "status": "ok"
  }
}
```

### Create Merchant

- **API Name:** Create merchant
- **HTTP Method:** `POST`
- **Complete URL:** `http://localhost/api/merchants`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Sample Request Body:**

```json
{
  "name": "Demo Merchant"
}
```

- **Sample Response Structure:**

```json
{
  "data": {
    "id": 1,
    "name": "Demo Merchant",
    "created_at": "2026-12-22T12:00:00.000000Z",
    "updated_at": "2026-12-22T12:00:00.000000Z"
  },
  "success": true
}
```

Expected status: `201`.

### Get Merchant

- **API Name:** Get merchant
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/merchants/{merchant}`
- **Headers:** `Accept: application/json`
- **Request Body:** None
- **Sample Response Structure:** The merchant resource above, with `"success": true`.

### List Merchant Plans

- **API Name:** List merchant plans
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/plans`
- **Headers:** `Accept: application/json`
- **Request Body:** None
- **Sample Response Structure:**

```json
{
  "data": [
    {
      "id": 1,
      "merchant_id": 1,
      "name": "Monthly Plan",
      "base_price": "1000.00",
      "billing_cycle": "monthly",
      "included_units": 10000,
      "overage_rate": "0.100000",
      "created_at": "2026-12-22T12:00:00.000000Z",
      "updated_at": "2026-12-22T12:00:00.000000Z"
    }
  ],
  "success": true
}
```

### Create Plan

- **API Name:** Create plan
- **HTTP Method:** `POST`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/plans`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Sample Request Body:**

```json
{
  "name": "Monthly Plan",
  "base_price": 1000,
  "billing_cycle": "monthly",
  "included_units": 10000,
  "overage_rate": 0.1
}
```

- **Sample Response Structure:** A plan resource as shown in List Merchant Plans, wrapped by `data`, with `"success": true`. Expected status: `201`.

### Get Plan

- **API Name:** Get plan
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/plans/{plan}`
- **Headers:** `Accept: application/json`
- **Request Body:** None
- **Sample Response Structure:** A single plan resource wrapped by `data`, with `"success": true`.

### List Merchant Customers

- **API Name:** List merchant customers
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/customers`
- **Headers:** `Accept: application/json`
- **Request Body:** None
- **Sample Response Structure:**

```json
{
  "data": [
    {
      "id": 1,
      "merchant_id": 1,
      "name": "Demo Customer",
      "email": "demo-customer@example.test",
      "created_at": "2026-12-22T12:00:00.000000Z",
      "updated_at": "2026-12-22T12:00:00.000000Z"
    }
  ],
  "success": true
}
```

### Create Customer

- **API Name:** Create customer
- **HTTP Method:** `POST`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/customers`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Sample Request Body:**

```json
{
  "name": "Demo Customer",
  "email": "demo-customer@example.test"
}
```

- **Sample Response Structure:** A customer resource as shown in List Merchant Customers, wrapped by `data`, with `"success": true`. Expected status: `201`.

### Create Subscription

- **API Name:** Create subscription
- **HTTP Method:** `POST`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/customers/{customer}/subscriptions`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Sample Request Body:**

```json
{
  "plan_id": 1,
  "starts_at": "2026-12-22",
  "billing_period_start": "2026-12-22",
  "billing_period_end": "2027-01-22"
}
```

- **Sample Response Structure:**

```json
{
  "data": {
    "id": 1,
    "merchant_id": 1,
    "customer_id": 1,
    "plan_id": 1,
    "starts_at": "2026-12-22T00:00:00.000000Z",
    "ends_at": null,
    "status": "active",
    "billing_period_start": "2026-12-22",
    "billing_period_end": "2027-01-22",
    "periods": [
      {
        "id": 1,
        "plan_id": 1,
        "starts_at": "2026-12-22T00:00:00.000000Z",
        "ends_at": null,
        "base_price": "1000.00",
        "included_units": 10000,
        "overage_rate": "0.100000"
      }
    ],
    "created_at": "2026-12-22T12:00:00.000000Z",
    "updated_at": "2026-12-22T12:00:00.000000Z"
  },
  "success": true
}
```

The `periods` array contains loaded period objects. Expected status: `201`.

### Get Subscription

- **API Name:** Get subscription
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/customers/{customer}/subscriptions/{subscription}`
- **Headers:** `Accept: application/json`
- **Request Body:** None
- **Sample Response Structure:** A subscription resource as shown above, with `"periods"` loaded and `"success": true`.

### Change Subscription Plan

- **API Name:** Change subscription plan
- **HTTP Method:** `PATCH`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/customers/{customer}/subscriptions/{subscription}/plan`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Sample Request Body:**

```json
{
  "plan_id": 2,
  "effective_at": "2026-12-23"
}
```

`effective_at` is optional. Omit it to use the server's current time.

- **Sample Response Structure:** A subscription resource wrapped by `data`, with `"success": true` and loaded `periods`.

### Record Usage

- **API Name:** Record usage
- **HTTP Method:** `POST`
- **Complete URL:** `http://localhost/api/usage`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`, `X-API-Key: demo-key`
- **Request Body:**

```json
{
  "merchant_id": 1,
  "customer_id": 1,
  "idempotency_key": "demo-usage-001",
  "quantity": 250,
  "occurred_at": "2026-12-22 12:00:00"
}
```

`X-API-Key` is used for usage rate-limit bucketing; this route has no API-key validation middleware and no bearer authentication.

- **Sample Response Structure:**

```json
{
  "data": {
    "id": 1,
    "merchant_id": 1,
    "customer_id": 1,
    "subscription_id": 1,
    "subscription_period_id": 1,
    "idempotency_key": "demo-usage-001",
    "quantity": 250,
    "occurred_at": "2026-12-22T12:00:00.000000Z",
    "usage_date": "2026-12-22"
  },
  "success": true,
  "duplicate": false
}
```

New usage: `201`. An identical retry: `200` with `"duplicate": true`.

### Merchant Dashboard

- **API Name:** Merchant dashboard
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/merchants/{merchant}/dashboard`
- **Headers:** `Accept: application/json`, `Authorization: Bearer {Sanctum token}`
- **Request Body:** None
- **Sample Response Structure:**

```json
{
  "success": true,
  "data": {
    "merchant_id": 1,
    "current_cycle_usage": 12500,
    "total_included_usage_allowance": 50000,
    "projected_overage_revenue": "0.00",
    "active_plan": {
      "id": 1,
      "name": "Demo Plan",
      "base_price": "1000.00",
      "billing_cycle": "monthly",
      "included_units": 50000,
      "overage_rate": "0.100000"
    },
    "top_customers_this_month": [
      {
        "customer_id": 1,
        "customer_name": "Demo Customer",
        "usage": 12500
      }
    ],
    "churn_risk": [],
    "daily_usage_trend": [
      {
        "date": "2026-11-23",
        "usage": 0
      }
    ],
    "system_status": {
      "pricing_cache": {
        "status": "available",
        "store": "file"
      },
      "aggregation_queue": {
        "status": "configured",
        "connection": "sync"
      },
      "usage_api_rate_limiting": {
        "status": "configured",
        "limit_per_minute": 120
      }
    }
  }
}
```

The actual dashboard includes 30 `daily_usage_trend` entries. The response above is shortened for readability.

### Authenticated User

- **API Name:** Authenticated user
- **HTTP Method:** `GET`
- **Complete URL:** `http://localhost/api/user`
- **Headers:** `Accept: application/json`, `Authorization: Bearer {Sanctum token}`
- **Request Body:** None
- **Sample Response Structure:** The authenticated user model, for example:

```json
{
  "id": 1,
  "name": "Demo User",
  "email": "demo@example.test",
  "email_verified_at": null,
  "created_at": "2026-12-22T12:00:00.000000Z",
  "updated_at": "2026-12-22T12:00:00.000000Z"
}
```

## Browser URLs

| Page | URL | Availability |
|---|---|---|
| Welcome/home page | `http://localhost/` | Implemented |
| Merchant dashboard | `http://localhost/dashboard/{merchant}` | Implemented; requires an authenticated web session and merchant ownership |
| Local dashboard preview | `http://localhost/_preview/dashboard/{merchant}` | Implemented only in local environment; logs in the merchant owner and redirects to the dashboard |

No login route is registered in the application routes. Route listing has no login or register route, so a separate login-page URL should not be used as though it were implemented.
