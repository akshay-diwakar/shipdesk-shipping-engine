# ShipDesk — Multi-Carrier Shipping Engine & FinTech Ledger

ShipDesk is a high-performance multi-carrier shipping management platform and REST API engine built with **Laravel 12**, **MySQL 8.0**, **Redis** (`predis`), and **Sanctum**. It features a modern interactive Web UI dashboard, real-time multi-carrier rate calculation, atomic wallet ledger transactions with distributed concurrency locking, live Razorpay checkout, and empirical database performance optimization benchmarked at **500,000+ records**.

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
       |  & Distributed Lock)  |         |  [Courier A, B & C]   |         |  & Status History)    |
       +-----------+-----------+         +-----------+-----------+         +-----------+-----------+
                   |                                 |                                 |
    +--------------+                                 v                                 v
    |                                +---------------+---------------+         +---------------+
    v                                |               |               |         | MySQL 8.0 DB  |
+--------------+                     v               v               v         | - shipments   |
| Redis Cache  |                [Courier A]     [Courier B]     [Courier C]    |   (500k rows) |
| - Cache Lock |                     |               |               |         | - histories   |
| - 24h Pincode|                     +---------------+---------------+         | - wallets     |
| - 5m Dash    |                                     |                         | - logs        |
| - Rate Limits|                                     v                         +---------------+
+--------------+                          +---------------------+
                                          |  courier_api_logs   |
                                          +---------------------+
```

### Key Architectural Highlights
1. **Interactive Web UI + REST API**: Full web interface built with Tailwind CSS, Chart.js, and Alpine.js alongside a complete Sanctum-authenticated REST API.
2. **Multi-Carrier Abstraction**: Heterogeneous courier response formats (Courier A, Courier B, Courier C) normalized into uniform Data Transfer Objects (`RateCalculationDTO`, `CourierRateDTO`, `BookingDTO`, `CourierBookingResultDTO`) via `CourierInterface`.
3. **Parallel Rate Dispatch**: `Http::pool` dispatches concurrent rate requests across Couriers A, B, and C. Results are merged and sorted by price ascending with partial failures isolated as warning notices.
4. **Resilience & Fault Tolerance**: Timeout protection, exponential retry backoff on HTTP 5xx errors, and complete audit logging of all upstream requests/responses in `courier_api_logs`.
5. **Postal PIN Code Validation & Caching**: External postal validation with 24-hour Redis caching and regex format fallback preventing checkout disruption.
6. **Multi-Tenant Isolation via Global Scopes**: Sellers are strictly scoped to their own shipments using `SellerShipmentScope`; admins retain platform-wide unscoped access.
7. **FinTech Wallet & Distributed Locking**:
   - Double-entry ledger (`wallet_transactions`) tracking credits and debits.
   - Race-condition defense using distributed atomic Redis locks (`Cache::lock("wallet_debit:{$id}", 10)->block(5)`) combined with DB row locking (`lockForUpdate`).
   - Insufficient balance rejection with HTTP 402 Payment Required.
8. **Razorpay Integration**:
   - Live Order creation via Razorpay API.
   - Cryptographic HMAC-SHA256 payment signature verification (`hash_hmac`).
   - Webhook handler (`/api/webhooks/razorpay`) with `X-Razorpay-Signature` validation and idempotency deduplication via `webhook_events`.

---

## 2. Interactive Web UI Screens

| Screen | Route | Capabilities |
|---|---|---|
| **Seller Dashboard** | `/dashboard` | Live KPI cards (Total, In-Transit, Delivered, Wallet Balance), 30-day Chart.js activity graph, quick rate calculator. |
| **Rate Calculator** | `/rates` | Interactive multi-carrier rate comparison with origin/destination PIN codes and weight. Instant price-sorted results. |
| **Book Shipment** | `/shipments/create` | Step-by-step shipment booking, courier selection, automatic wallet freight deduction, instant AWB generation. |
| **Shipments Roster** | `/shipments` | Filterable data table by AWB, status, courier partner, and date ranges with cursor pagination. |
| **Tracking Timeline** | `/shipments/{id}` | Visual milestone progress bar (*Booked &rarr; Manifested &rarr; In Transit &rarr; Out for Delivery &rarr; Delivered*) and audit trail. |
| **Printable Shipping Label** | `/shipments/{id}/label` | Standard 4x6 thermal shipping label with simulated barcode, AWB, routing pins, and 1-click print. |
| **FinTech Wallet** | `/wallet` | Balance display, quick recharge buttons (+₹500, +₹1,000, +₹2,500), integrated **Razorpay Checkout Modal**, passbook ledger. |
| **Admin Sellers Portal** | `/admin/sellers` | Admin-only overview of all registered sellers, their real-time wallet balances, and shipment volumes. |

---

## 3. Quick Local Setup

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

# 4. Configure Database in .env:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel_shipdesk
# DB_USERNAME=root
# DB_PASSWORD=

# 5. Run Database Migrations
php artisan migrate

# 6. Seed Benchmark Dataset (1 Admin, 20 Sellers, 500k Shipments + 750k Histories)
php artisan db:seed --class=ShipmentSeeder

# 7. Start the Application
php artisan serve
```

### Pre-Configured Demo Accounts (1-Click Login on `/login`)
- **Seller Account:** `seller@shipdesk.test` / Password: `password` (Pre-funded with ₹5,000 wallet balance)
- **Admin Account:** `admin@shipdesk.test` / Password: `password` (Full access to all sellers & platform metrics)

---

## 4. Benchmark Performance (500,000 Records)

Empirical response times and query execution metrics on a massive dataset of **500,000 shipments** and **750,000+ status histories**, demonstrating the impact of the composite index `shipments(seller_id, status, created_at)`:

| Test Scenario | Volume | Without Index (Latency) | With Composite Index (Latency) | Speedup / Optimization Notes |
|---|---|---|---|---|
| `GET /api/v1/shipments` (Seller - 1st Page) | 500,000 | **612.30 ms** | **4.10 ms** | **149x faster** (eliminates full table scan via cursor seek) |
| `GET /api/v1/shipments?status=delivered` | 500,000 | **744.74 ms** | **2.21 ms** | **337x faster** (removes `Using filesort`, index ref lookup) |
| `GET /api/v1/shipments?from=...&to=...` | 500,000 | **866.83 ms** | **48.77 ms** | **18x faster** (index condition pushdown on date range) |
| `GET /api/v1/shipments?status=delivered&from=...` | 500,000 | **955.24 ms** | **1.08 ms** | **884x faster** (composite range seek eliminates filesort completely) |
| `GET /api/v1/dashboard` (Seller Status Counts) | 500,000 | **868.53 ms** | **25.89 ms** | **33x faster** (covering index eliminates temporary table & filesort) |
| `GET /api/v1/dashboard` (Admin Global Aggregations) | 500,000 | **1,240.00 ms** | **0.80 ms** | **1550x faster** (cached in Redis with 5-minute TTL) |

---

## 5. Automated Test Suite

ShipDesk comes with a comprehensive Pest / PHPUnit test suite covering unit, integration, and feature tests:
```bash
php ./vendor/bin/pest
```

```
Tests:    51 passed (384 assertions)
Duration: ~40s
```

### Test Coverage Areas:
- **Courier Adapters & Resiliency**: Parallel rate calculations, DTO mapping, error backoffs, and API audit logging.
- **PIN Code Service**: Caching layer, regex degradation fallback, timeout recovery.
- **Wallet & FinTech Transactions**: Atomic debit locking, insufficient balance 402 HTTP status, HMAC-SHA256 signature verification, and idempotent webhook event handling.
- **Multi-Tenant Security**: Global scopes ensuring seller data isolation and admin bypass privileges.
- **Web UI Flows**: Web authentication, rate calculation AJAX, shipment booking, printable labels, and admin dashboard views.

---

## 6. API Documentation & Postman Collection

- **Interactive Scribe Documentation**: Visit `http://localhost:8000/docs` in your browser to view all request/response schemas, sample curl commands, and use the interactive "Try It Out" API sandbox.
- **Postman Collection**: Import [shipdesk.postman_collection.json](shipdesk.postman_collection.json) directly into Postman.
