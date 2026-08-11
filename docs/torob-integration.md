# Torob Integration Guide

This document describes how to enable and test the **Torob Product Sync (v3)** and **Torob Order Tracking (v1)** integration.

---

## 1. Overview

| Endpoint | Method | Purpose |
|---|---|---|
| `/torob_api/v3/products` | `POST` | Torob polls shop for the product catalog |
| `/torob/v1/orders` | `GET` | Torob fetches paid orders for conversion tracking |

Both endpoints are protected by an **EdDSA (Ed25519) JWT** passed in the `X-Torob-Token` header (plus `X-Torob-Token-Version: 1`).

---

## 2. Setup

```bash
# 1. Publish config + set your Ed25519 secret/public keys
cp .env.example .env
#   TOROB_PUBLIC_KEY=base64:... (public key in PKCS8 PEM, base64 encoded, "base64:" prefix)
#   TOROB_SECRET_KEY=base64:... (development-only seeder key, "base64:" prefix)
#   TOROB_INTEGRATION_ENABLED=true

# 2. Run migrations + seed default Torob settings
php artisan migrate
php artisan db:seed --class=TorobSeeder
```

### Key requirements

- **Algorithm:** `EdDSA` (Ed25519)
- **Header:** `X-Torob-Token: <jwt>`, `X-Torob-Token-Version: 1`
- **`aud` claim:** must equal the request `Host` header (e.g. `localhost:8000`)
- **`kid` claim:** must match the shop setting `token_version` (default `1`)
- **`iat`/`exp`:** expiry (default 1 hour)

Secrets live in the `JwtPaseto` instance configured in `config/torob.php`. The
Middleware (`TorobJwtAuth`) validates signature, claims, and host before the
request reaches the controller.

---

## 3. Product Sync v3 (`POST /torob_api/v3/products`)

Torob sends a product sync request; the shop returns the full catalog.

**Request payload (example):**

```json
{
  "page": 1,
  "page_size": 100,
  "sort": "date_added_desc"
}
```

Pagination defaults come from the shop settings (`page_size`, `product_sort`).

**Response:**

```json
{
  "data": [ ... ],
  "page_info": {
    "page": 1,
    "page_size": 100,
    "total": 1245,
    "has_more": true
  },
  "metadata": {
    "sync_time": "2026-08-08T10:00:00Z",
    "shop_name": "My Shop",
    "settings": {
      "webhook_token": "optional-registered-webhook-token"
    }
  }
}
```

Each item in `data` follows the **Torob Product Sync v3** format, built by
`App\Services\Torob\TorobProductService`.

---

## 4. Order Tracking v1 (`GET /torob/v1/orders`)

Returns paid orders that originated from a Torob referral click.

- Attribution: storefront routes (`shop`, `shop/{slug}`, `checkout`,
  `checkout/thank-you/{order}`) apply the `torob.capture` middleware
  (`CaptureTorobClid`) which persists `?torob_clid=...` from the referral URL.
- On checkout, the captured `torob_clid` is copied to the order's `torob_clid` column.

**Response:**

```json
{
  "data": [
    {
      "order_id": 42,
      "order_number": "ORD-2026-0001",
      "external_order_id": "torob-ref-abc",
      "status": "paid",
      "torob_clid": "abc123",
      "created_at": "2026-08-08T09:12:00Z",
      "total": 550000,
      "currency": "IRR",
      "customer": {
        "name": "John Customer",
        "email": "john@example.com",
        "phone": "09120000000"
      },
      "items": [
        {
          "product_id": 5,
          "name": "Wireless Headphones",
          "quantity": 1,
          "price": 550000
        }
      ]
    }
  ]
}
```

---

## 5. Admin settings (`/torob`)

- **Enable Torob integration** — on/off global switch
- **Orders sync enabled** — controls whether `GET /torob/v1/orders` responds
- **Page size** — default pagination for product sync (1–100)
- **Default sort** — `date_added_desc` or `date_updated_desc`
- **Webhook token** — for outbound product updated notifications

The settings page also shows a **Test Token** generator and recent **sync logs**
(from the `torob_sync_logs` table).

---

## 6. Local testing with a dev JWT

The keypair configured via `TOROB_SECRET_KEY`/`TOROB_PUBLIC_KEY` is trusted by
the middleware, so you can issue a valid JWT locally:

```bash
# Generate a token bound to your current host (localhost:8000)
php artisan torob:token

# With a custom host (e.g. when the API is reached via a tunnel)
php artisan torob:token --host my-tunnel.example --ttl 7200
```

Then use it with curl:

```bash
TOKEN="$(php artisan torob:token --host localhost:8000 --ttl 3600 | tail -n1)"

curl -X POST http://localhost:8000/torob_api/v3/products \
  -H "X-Torob-Token: $TOKEN" \
  -H "X-Torob-Token-Version: 1" \
  -H "Content-Type: application/json" \
  -d '{"page":1}'

curl http://localhost:8000/torob/v1/orders \
  -H "X-Torob-Token: $TOKEN" \
  -H "X-Torob-Token-Version: 1"
```

> **Important:** torob:token signs with the value in `config('torob.secret_key')`.
> In production this command should NOT be available — remove the command or
> disable it via `config/torob.php` when shipping to production.

---

## 7. OpenAPI (Nimbus)

Import `docs/openapi/torob.yaml` into **Nimbus** to get an interactive spec of
both endpoints, request/response schemas and the JWT security scheme.

---

## 8. Synchronization & Webhooks

- `App\Observers\ProductObserver` fires the outbound Torob product-updated
  webhook (`NotifyTorobProductUpdated` job) when products are created/updated.
- The job POSTs to the configured webhook URL with the `webhook_token` from the
  shop settings.
- All inbound/outbound activity is recorded in `torob_sync_logs`
  (direction, endpoint, status, records) and visible in the admin UI.