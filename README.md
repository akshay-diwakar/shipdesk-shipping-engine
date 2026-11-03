# ShipDesk — Multi-Carrier Shipping API

ShipDesk is a high-performance multi-carrier shipping API for online sellers built with **Laravel 12**, **MySQL**, **Redis** (`predis`), and **Sanctum**.

---

## 1. System Architecture

```
                                      +-------------------------------+
                                      |         Client / Web          |
                                      +---------------+---------------+
                                                      |
                                           REST API (Sanctum Auth)
                                                      |
                                                      v
                                        +----------------------------+
                                        |   Laravel 12 API Gateway   |
                                        +--------------+-------------+
                                                       |
                       +-------------------------------+-------------------------------+
                       |                               |                               |
                       v                               v                               v
           +-----------------------+       +-----------------------+       +-----------------------+
           |    Wallet Service     |       |    Rate Aggregator    |       |   Shipment Service    |
           |   (Ledger & Debit)    |       |  (Parallel Http::pool)|       | (Atomic Transactions) |
           +-----------+-----------+       +-----------+-----------+       +-----------+-----------+
                       |                               |                               |
        +--------------+                               v                               v
        |                              +---------------+---------------+       +---------------+
        v                              |               |               |       | MySQL DB      |
 +--------------+                      v               v               v       | - shipments   |
 | Redis Cache  |                 [Courier A]     [Courier B]     [Courier C]  | - histories   |
 | - 24h Pincode|                      |               |               |       | - wallets     |
 | - 5m Dash    |                      +---------------+---------------+       | - logs        |
 | - 60s Rates  |                                      |                       +---------------+
 | - RateLimit  |                                      v
 +--------------+                           +---------------------+
                                            |  courier_api_logs   |
                                            +---------------------+
```

### Key Architectural Highlights
1. **Multi-Carrier Abstraction**: Heterogeneous courier response structures are mapped into canonical Data Transfer Objects (`RateCalculationDTO`, `CourierRateDTO`, `BookingDTO`, `CourierBookingResultDTO`) via `CourierInterface`.
2. **Parallel Rate Fetching**: `Http::pool` dispatches concurrent rate requests across Couriers A, B, and C. Results are merged and sorted by price ascending with partial failures isolated as warning notices.
3. **Resilience & Auditing**: Automatic timeout handling, exponential retry backoff on HTTP 5xx errors, and complete audit logging of all upstream requests/responses in `courier_api_logs`.
4. **Pincode Lookup with Graceful Fallback**: External postal validation with 24-hour Redis caching and regex format fallback preventing checkout disruption.
5. **Multi-Tenant Global Scoping**: Sellers are strictly scoped to their own shipments using `SellerShipmentScope`; admins retain platform-wide unscoped access.
6. **Prepaid Wallet Architecture**: Sellers have dedicated wallets with double-entry style audit ledger (`wallet_transactions`). Shipments require sufficient balance (HTTP 402 rejection on shortfall).

---

## 2. Environment Setup

### Prerequisites
- PHP 8.2+
- MySQL 8.0+ / MariaDB
- Redis / Memurai running on `127.0.0.1:6379`
- Composer

### Installation
```bash
# Install PHP dependencies
composer install

# Configure environment
cp .env.example .env
php artisan key:generate

# Run Database Migrations
php artisan migrate

# Seed Initial Data (1 Admin, 20 Sellers, 100k Shipments + Histories)
php artisan db:seed --class=ShipmentSeeder
```

---

## 3. API Endpoints

### Authentication
| Method | Endpoint | Description | Access |
|---|---|---|---|
| `POST` | `/api/v1/auth/register` | Register new seller or admin (auto-creates seller wallet) | Public |
| `POST` | `/api/v1/auth/login` | Authenticate credentials and issue Sanctum bearer token | Public |
| `GET` | `/api/v1/auth/me` | Fetch authenticated user profile | Authenticated |
| `POST` | `/api/v1/auth/logout` | Revoke current access token | Authenticated |

### Rates & Couriers
| Method | Endpoint | Description | Access |
|---|---|---|---|
| `GET` | `/api/v1/rates` | Parallel courier rates comparison sorted by price (throttled by Redis) | Public / Auth |

### Shipments
| Method | Endpoint | Description | Access |
|---|---|---|---|
| `GET` | `/api/v1/shipments` | Filtered cursor-paginated shipments (`status`, `from`, `to`, `awb`) | Authenticated (Scoped) |
| `POST` | `/api/v1/shipments` | Book shipment via courier, debit wallet, record status history | Authenticated (Seller) |
| `GET` | `/api/v1/shipments/{id}` | View single shipment and complete status transition audit trail | Authenticated (Scoped) |

### Wallet & Payments
| Method | Endpoint | Description | Access |
|---|---|---|---|
| `GET` | `/api/v1/wallet` | View current balance and paginated transaction ledger | Authenticated (Seller) |
| `POST` | `/api/v1/wallet/recharge` | Razorpay order initiation *(TODO Stub)* | Authenticated (Seller) |
| `POST` | `/api/v1/wallet/verify` | Razorpay payment signature verification *(TODO Stub)* | Authenticated (Seller) |
| `POST` | `/api/webhooks/razorpay` | Razorpay webhook event processor *(TODO Stub)* | Webhook Secret |

### Dashboard & Administration
| Method | Endpoint | Description | Access |
|---|---|---|---|
| `GET` | `/api/v1/dashboard` | 30-day status counts and daily revenue (cached in Redis for 5 min) | Authenticated |
| `GET` | `/api/v1/admin/sellers` | Paginated seller roster with wallet balances | Admin Only |

### Documentation & Postman
- **Interactive Scribe Docs**: `http://localhost/docs`
- **Postman Collection**: `shipdesk.postman_collection.json` (import directly into Postman)

---

## 4. Benchmark Performance Table

Use this table to record and compare query response times with and without the composite index `shipments(seller_id, status, created_at)`.

| Test Scenario | Volume | Without Index (Latency) | With Composite Index (Latency) | Notes |
|---|---|---|---|---|
| `GET /api/v1/shipments` (Seller - 1st Page) | 100,000 | | | Cursor pagination baseline |
| `GET /api/v1/shipments?status=delivered` | 100,000 | | | Filter by status |
| `GET /api/v1/shipments?from=...&to=...` | 100,000 | | | 30-day date range scan |
| `GET /api/v1/shipments?status=delivered&from=...` | 100,000 | | | Multi-column filter |
| `GET /api/v1/dashboard` (Seller Cache Miss) | 100,000 | | | Aggregations & Group By |
| `GET /api/v1/dashboard` (Admin Cache Miss) | 100,000 | | | Platform-wide aggregation |

---

## 5. Automated Tests

Run the Pest and PHPUnit test suite:
```bash
php ./vendor/bin/pest
```
All 42 tests covering courier simulations, error fallbacks, wallet balances, RBAC scopes, and cursor pagination pass with 100% assertions.
