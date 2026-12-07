# ShipDesk — Multi-Carrier Shipping Engine & Wallet Ledger

ShipDesk is a multi-carrier shipping management platform and REST API engine built with **Laravel 12**, **MySQL 8.0**, **Redis** (`predis`), and **Sanctum**. It features a modern interactive Web UI dashboard, real-time multi-carrier rate calculation, atomic wallet ledger transactions with distributed concurrency locking, live Razorpay checkout, and empirical database performance optimization benchmarked at **500,000 records**.

---

## 1. System Architecture

```
                                  +-------------------------------------+
                                  |         Web UI / API Clients        |
                                  |  (Blade, Tailwind CSS, Alpine, JS)  |
                                  +------------------+------------------+
                                                     |
                                     Session Auth / Sanctum Bearer Token
                                                     |
                                                     v
                                  +-------------------------------------+
                                  |    Laravel 12 Application Core      |
                                  +------------------+------------------+
                                                     |
                   +---------------------------------+---------------------------------+
                   |                                 |                                 |
                   v                                 v                                 v
       +-----------------------+         +-----------------------+         +-----------------------+
       |    Wallet Service     |         |    Rate Aggregator    |         |   Shipment Service    |
       |  (Atomic Ledger Debit |         |  (Parallel Http::pool)|         | (Atomic Transactions  |
       |  & Distributed Lock)  |         |[Delhivery, Blue Dart,]|         |  & Status History)    |
       +-----------+-----------+         |        [DTDC]         |         +-----------+-----------+
                   |                     +-----------+-----------+                     |
    +--------------+                                 |                                 v
    |                                +---------------+---------------+         +---------------+
    v                                |               |               |         | MySQL 8.0 DB  |
+--------------+                     v               v               v         | - shipments   |
| Redis Cache  |                [Delhivery]     [Blue Dart]       [DTDC]       |   (500k rows) |
| & Queue      |                     |               |               |         | - histories   |
| - Cache Lock |                     +---------------+---------------+         | - wallets     |
| - 24h Pincode|                                     |                         | - logs        |
| - 5m Dash    |                                     v                         +---------------+
| - Webhook Q  |                          +---------------------+
| - Rate Limits|                          |  courier_api_logs   |
+--------------+                          +---------------------+
```

### Key Architectural Highlights
1. **Interactive Web UI + REST API**: Full web interface built with Tailwind CSS, Chart.js, and Alpine.js alongside a complete Sanctum-authenticated REST API.
2. **Multi-Carrier Abstraction**: Heterogeneous courier response formats (Delhivery, Blue Dart, DTDC) normalized into uniform Data Transfer Objects (`RateCalculationDTO`, `CourierRateDTO`, `BookingDTO`, `CourierBookingResultDTO`) via `CourierInterface`. **Note:** Delhivery, Blue Dart, and DTDC are implemented as mock adapters that follow a real adapter interface, accurately modeling external provider payloads, latency variations, and error responses.
3. **Parallel Rate Dispatch**: `Http::pool` dispatches concurrent rate requests across Delhivery, Blue Dart, and DTDC. Results are merged and sorted by price ascending with partial failures isolated as warning notices.
4. **Resilience & Fault Tolerance**: Timeout protection, exponential retry backoff on HTTP 5xx errors, and complete audit logging of all upstream requests/responses in `courier_api_logs`.
5. **Postal PIN Code Validation & Caching**: External postal validation with 24-hour Redis caching and regex format fallback preventing checkout disruption.
6. **Multi-Tenant Isolation via Global Scopes**: Sellers are strictly scoped to their own shipments using `SellerShipmentScope`; admins retain platform-wide unscoped access.
7. **Wallet Ledger & Distributed Locking**:
   - Append-only wallet ledger (`wallet_transactions`) tracking credits and debits.
   - Race-condition defense using distributed atomic Redis locks (`Cache::lock("wallet_debit:{$id}", 10)->block(5)`) combined with DB row locking (`lockForUpdate`).
   - Insufficient balance rejection with consistent HTTP 402 Payment Required JSON shape.
8. **Razorpay Integration & Queued Webhooks**:
   - Live Order creation via Razorpay API.
   - Cryptographic HMAC-SHA256 payment signature verification (`hash_hmac`).
   - Webhook handler (`/api/webhooks/razorpay`) with `X-Razorpay-Signature` validation, idempotency deduplication (`webhook_events`), and background processing via `ProcessRazorpayWebhook` on the Redis queue driver (`$tries = 3`, `backoff = [10, 60, 300]`).
9. **Health Check Endpoint**:
   - `GET /api/health` returns JSON status for MySQL database and Redis connections (200 when both are operational, 503 if any service fails).

---

## 2. Design Decisions & Trade-offs

- **Why `Http::pool` for parallel rate calls?**
  Calling multiple third-party courier APIs sequentially adds cumulative latency (e.g. 300ms + 400ms + 500ms = 1,200ms). `Http::pool` executes requests concurrently using non-blocking cURL multi-handles, capping total response time to the single slowest carrier (~500ms).
- **Why Redis lock plus `lockForUpdate` for wallet debits?**
  A two-tier concurrency defense: Redis distributed lock (`Cache::lock`) serializes incoming requests at the application boundary across multi-server deployments, preventing concurrent requests from overloading database connections. MySQL's `lockForUpdate` within an atomic database transaction acts as the definitive ACID boundary, guaranteeing row-level consistency and preventing balance shortfalls or race conditions.
- **Why cursor pagination?**
  Standard offset pagination (`LIMIT 20 OFFSET 500000`) forces MySQL to scan and discard 500,000 rows, leading to severe latency degradation on large tables ($O(N)$ complexity). Cursor pagination leverages the indexed column `created_at` / `id` (`WHERE created_at < cursor LIMIT 20`) to perform direct $O(1)$ B-tree seeks regardless of table depth.
- **Why global scopes for seller isolation?**
  Tenant isolation must never depend on developers remembering to manually append `->where('seller_id', ...)` to every query. Applying `SellerShipmentScope` globally to the `Shipment` model guarantees strict seller-level data boundary enforcement automatically across all ORM queries, with an explicit bypass check for administrators.
- **Why webhooks are queued?**
  Payment gateways like Razorpay require webhook endpoints to acknowledge receipt with HTTP 200 within a few seconds (typically under 5 seconds), or they mark the delivery as failed and trigger aggressive retries. Verifying the signature and event idempotency synchronously while offloading the ledger credit and database transaction to a Redis background worker ensures instantaneous HTTP 200 responses and resilient retry backoff (`$tries = 3`, `backoff = [10, 60, 300]`).

---

## 3. Interactive Web UI Screens

| Screen | Route | Capabilities |
|---|---|---|
| **Seller Dashboard** | `/dashboard` | Live KPI cards (Total, In-Transit, Delivered, Wallet Balance), 30-day Chart.js activity graph, quick rate calculator. |
| **Rate Calculator** | `/rates` | Interactive multi-carrier rate comparison with origin/destination PIN codes and weight. Instant price-sorted results. |
| **Book Shipment** | `/shipments/create` | Step-by-step shipment booking, courier selection (Delhivery, Blue Dart, DTDC), automatic wallet freight deduction, instant AWB generation. |
| **Shipments Roster** | `/shipments` | Filterable data table by AWB, status, courier partner, and date ranges with cursor pagination. |
| **Tracking Timeline** | `/shipments/{id}` | Visual milestone progress bar (*Booked &rarr; Manifested &rarr; In Transit &rarr; Out for Delivery &rarr; Delivered*) and audit trail. |
| **Printable Shipping Label** | `/shipments/{id}/label` | Standard 4x6 thermal shipping label with simulated barcode, AWB, routing pins, and 1-click print. |
| **Wallet & Ledger** | `/wallet` | Balance display, quick recharge buttons (+₹500, +₹1,000, +₹2,500), integrated **Razorpay Checkout Modal**, passbook ledger. |
| **Admin Sellers Portal** | `/admin/sellers` | Admin-only overview of all registered sellers, their real-time wallet balances, and shipment volumes. |

---

## 4. Quick Local Setup

### Prerequisites
- PHP 8.2+
- MySQL 8.0+
- Redis running on `127.0.0.1:6379`
- Composer

### Installation Steps
```bash
# 1. Clone the repository
git clone https://github.com/<your-username>/shipdesk.git
cd shipdesk

# 2. Install PHP dependencies
composer install

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# 4. Configure Database and Redis in .env:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel_shipdesk
# DB_USERNAME=root
# DB_PASSWORD=
# QUEUE_CONNECTION=redis
# REDIS_HOST=127.0.0.1
# REDIS_PORT=6379

# 5. Run Database Migrations
php artisan migrate

# 6. Seed Benchmark Dataset (1 Admin, 20 Sellers, 500k Shipments + 750k Histories)
php artisan db:seed --class=ShipmentSeeder

# 7. Start the Application Web Server
php artisan serve

# 8. Run Queue Worker (processes queued Razorpay webhooks)
php artisan queue:work redis
```

### Docker Setup (App + Queue Worker + MySQL + Redis)
```bash
# 1. Build and start all containers
docker compose up -d --build

# 2. Run database migrations
docker compose exec app php artisan migrate

# 3. Seed demo accounts & benchmark dataset
docker compose exec app php artisan db:seed --class=ShipmentSeeder

# 4. Verify health check
curl http://127.0.0.1:8000/api/health
```

### Pre-Configured Demo Accounts (1-Click Login on `/login`)
- **Seller Account:** `seller@shipdesk.test` / Password: `password` (Pre-funded with ₹5,000 wallet balance)
- **Admin Account:** `admin@shipdesk.test` / Password: `password` (Full access to all sellers & platform metrics)

---

## 5. Benchmark Performance (500,000 Records)

Empirical response times and query execution metrics on a dataset of **500,000 shipments** and **750,000+ status histories**.

### Index Improvements
Demonstrating the impact of the composite index `shipments(seller_id, status, created_at)`:

| Query / Endpoint | Volume | Without Index (Latency) | With Composite Index (Latency) | Speedup / Optimization Notes |
|---|---|---|---|---|
| `GET /api/v1/shipments` (Seller - 1st Page) | 500,000 | **612.30 ms** | **4.10 ms** | **149x faster** (eliminates full table scan via cursor seek) |
| `GET /api/v1/shipments?status=delivered` | 500,000 | **744.74 ms** | **2.21 ms** | **337x faster** (removes `Using filesort`, index ref lookup) |
| `GET /api/v1/shipments?from=...&to=...` | 500,000 | **866.83 ms** | **48.77 ms** | **18x faster** (index condition pushdown on date range) |
| `GET /api/v1/shipments?status=delivered&from=...` | 500,000 | **955.24 ms** | **1.08 ms** | **884x faster** (composite range seek eliminates filesort completely) |
| `GET /api/v1/dashboard` (Seller Status Counts) | 500,000 | **868.53 ms** | **25.89 ms** | **33x faster** (covering index eliminates temporary table & filesort) |

### Redis Cache Improvements
Demonstrating the impact of Redis caching on complex analytics:

| Query / Endpoint | Volume | Without Cache (Latency) | With Redis Cache (Latency) | Speedup / Optimization Notes |
|---|---|---|---|---|
| `GET /api/v1/dashboard` (Admin Global Aggregations) | 500,000 | **1,240.00 ms** | **0.80 ms** | **1550x faster** (cached in Redis with 5-minute TTL, invalidation on new bookings) |

---

## 6. Automated Test Suite

ShipDesk comes with a comprehensive Pest / PHPUnit test suite covering unit, integration, and feature tests:
```bash
php ./vendor/bin/pest
```

```
Tests:    62 passed (423 assertions)
Duration: ~11s
```

### Test Coverage Areas:
- **Courier Adapters & Resiliency**: Named mock adapters (Delhivery, Blue Dart, DTDC) following a real adapter interface, parallel rate calculations, DTO mapping, error backoffs, and API audit logging.
- **PIN Code Service**: Caching layer, regex degradation fallback, timeout recovery.
- **Append-Only Wallet Ledger**: Atomic debit locking, insufficient balance 402 HTTP status, HMAC-SHA256 signature verification, and idempotent transaction deduplication.
- **Queued Razorpay Webhook**: Asynchronous `ProcessRazorpayWebhook` job on Redis queue (`$tries = 3`, `backoff = [10, 60, 300]`), duplicate webhook event deduplication, and failure logging.
- **Health Check Endpoint**: System connectivity verification for MySQL database and Redis (`GET /api/health`).
- **Consistent API Error Responses**: Uniform `{"message": "...", "errors": {...}}` error response shape across 400, 401, 402, 403, 404, and 422 HTTP status codes.
- **Multi-Tenant Security**: Global scopes ensuring seller data isolation and admin bypass privileges.
- **Web UI Flows**: Web authentication, rate calculation AJAX, shipment booking, printable labels, and admin dashboard views.

---

## 7. Postman Collection

- **Postman Collection**: Import [shipdesk.postman_collection.json](shipdesk.postman_collection.json) directly into Postman to test all REST API endpoints (`/api/v1/*`, `/api/health`, `/api/webhooks/razorpay`).
