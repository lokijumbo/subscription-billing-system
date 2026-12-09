# Subscription Billing & Usage-Metering System

A multi-tenant SaaS billing backend that meters customer usage against subscription plans and generates invoices with proration and overage calculation.

Built for the Mallow Technologies Senior Laravel Developer take-home assignment.

## Tech Stack

- **Laravel 13.31** (PHP 8.5)
- **MySQL** — primary datastore
- **Redis** — cache driver + queue driver
- **Sanctum** — API token authentication
- **Pest** — testing framework

## Architecture Summary

The system follows a layered architecture to keep controllers thin and business logic testable in isolation:

```
Controller  →  FormRequest (validation)  →  DTO  →  Action  →  Model
                                                        ↓
                                                  Queue Job (async work)
```

- **Controllers** only orchestrate: validate → build DTO → call action → format response.
- **DTOs** (`app/DTOs`) carry validated, typed data between layers — they never trust raw request input beyond the request boundary.
- **Actions** (`app/Actions`) contain single-purpose business logic (e.g. `RecordUsageAction`, `CalculateSegmentBillingAction`). Each is independently unit-testable without HTTP or queue overhead.
- **Jobs** (`app/Jobs`) wrap actions for async/queued execution (aggregation, invoice generation).

### Core domain flow

```
Merchant → Plan → Customer → Subscription → SubscriptionSegment → Invoice → InvoiceLineItem
                                    ↓
                              UsageEvent (high-volume writes)
                                    ↓
                          DailyUsage (pre-aggregated rollup)
```

## Database Schema & Indexing

| Table | Purpose | Key indexes |
|---|---|---|
| `merchants` | Tenant root | `user_id` (owner FK) |
| `plans` | Pricing tiers per merchant | `(merchant_id, active)` |
| `customers` | Subscribers per merchant | `merchant_id`, unique `(merchant_id, email)` |
| `subscriptions` | Plan history per customer (one row per plan period — new row on upgrade/downgrade instead of mutating in place) | `(customer_id, status)`, `(customer_id, started_at)` |
| `subscription_segments` | Snapshot of plan pricing + usage for each billing-cycle slice of a subscription | `(customer_id, segment_start, segment_end)` — custom short index name (see Trade-offs) |
| `usage_events` | Raw usage writes, high volume | unique `idempotency_key`, `(customer_id, event_date)`, `(merchant_id, event_date)` |
| `daily_usages` | Pre-aggregated daily rollup (written by queued job) | unique `(customer_id, usage_date)`, `(merchant_id, usage_date)` |
| `invoices` | One per customer per billing period | unique `(customer_id, billing_period_start, billing_period_end)` |
| `invoice_line_items` | Base/overage breakdown per invoice | `invoice_id` |

### Scaling to 50L+ (5 million+) usage-event rows

- **`usage_events` stays append-only and narrow.** No `updated_at` (events are immutable), which halves write overhead per row.
- **Reads never scan raw `usage_events` at query time.** The `AggregateDailyUsageJob` runs the `GROUP BY` inside MySQL (using the `(customer_id, event_date)` index) and only chunks over the *aggregated* result set — which is bounded by (customers × days), not by raw event count. Dashboard, billing, and proration all read from `daily_usages`, not `usage_events`.
- **Partitioning (not implemented, but the intended next step):** MySQL native `RANGE` partitioning on `usage_events.event_date` by month. This keeps each partition small for the aggregation job's daily scan and makes old-partition archival/drop trivial for data retention policies, without touching indexes on `daily_usages`.
- **Idempotency at the database level, not application level.** The `idempotency_key` unique constraint is the single source of truth — see `RecordUsageAction` below.

## Idempotent, High-Throughput Usage Endpoint

`POST /api/usage` (Sanctum-authenticated):

- Auth token is bound to a `User` → `Customer` relationship. `merchant_id`/`customer_id` are **derived from the authenticated token**, never trusted from the request body — this closes a spoofing vector where one customer could write usage against another.
- `RecordUsageAction` inserts directly and catches the unique-constraint violation on `idempotency_key`, rather than doing a `SELECT` then `INSERT` (`firstOrCreate`). Under concurrent retries, two requests can both pass a `SELECT` check before either commits an `INSERT` — the database's unique constraint is the only race-safe guarantee. On conflict, the existing row is returned with `"replayed": true` and HTTP 200; a fresh insert returns HTTP 201.
- Rate-limited at **120 requests/minute per API key** (per wireframe spec), enforced via `RateLimiter::for('usage-api', ...)` keyed on user ID (falls back to IP for unauthenticated requests, though the route requires auth).

## Queued Aggregation & Invoice Generation

**`AggregateDailyUsageJob`** (chunked, idempotent):
- Runs a `GROUP BY customer_id, merchant_id` directly in MySQL for a given date, then `chunk(1000)` over the *aggregated* rows (not raw events) into `daily_usages` via `updateOrCreate`.
- Re-running the same date is safe — `updateOrCreate` against the `(customer_id, usage_date)` unique key overwrites rather than duplicates.

**`GenerateInvoiceJob`** (proration + overage + mid-cycle plan changes):
1. `BuildSubscriptionSegmentsAction` finds every `Subscription` row overlapping the billing period and clips each to a `SubscriptionSegment` bounded by the period. Each segment **snapshots** the plan's price/allowance/overage-rate at build time, so a later plan price change never retroactively alters a already-computed segment.
2. `CalculateSegmentBillingAction` prorates the base price and allowance by `(days in segment / days in cycle)`, sums usage for that segment from `daily_usages`, and computes overage as `max(0, usage - allowed_units) * overage_rate`.
3. The job sums all segments into one `Invoice`, writing one `InvoiceLineItem` per segment (base) plus one per segment with overage > 0.
4. Wrapped in a DB transaction; re-running for the same period recomputes segments and line items idempotently as long as the invoice hasn't moved past `draft`/`finalized` status.

**Mid-cycle upgrade/downgrade** is handled by never mutating a `Subscription` in place: switching plans closes the old row (`status = superseded`, `ended_at` set) and opens a new row. The segment-builder naturally produces one segment per row, each billed at its own snapshot rate — verified with an automated test asserting the exact prorated split (e.g. 15/30 days on each of two different plans).

## Caching Strategy

- `Plan::findCached($id)` — Redis-backed, **10-minute TTL** (matches the wireframe's stated cache policy).
- **Invalidation is event-driven, not TTL-only.** `Plan::booted()` registers `updated`/`deleted` model events that call `Cache::forget("plan:{id}")` immediately. TTL alone would allow stale pricing for up to 10 minutes after a price change — for a billing system, that's not acceptable, so cache correctness is enforced on write, with TTL only as a safety net against orphaned keys.
- Verified with both manual Tinker walkthrough and automated Pest tests (`PlanCachingTest`): populate → confirm cached → update → confirm invalidated → re-fetch → confirm fresh value.

## Merchant Dashboard

`GET /api/merchants/{merchant}/dashboard` (Sanctum + `MerchantPolicy` — only the merchant's owning user or a super-admin `user_type` may view):

- **Top 5 customers by usage** this cycle, with `% of allowance`.
- **Projected overage revenue** — a linear run-rate projection: `(usage so far / days elapsed so far) × total cycle days`, extrapolated per customer against their plan's allowance and overage rate, then summed. This is a simplifying assumption (see below).
- **Churn risk** — customers whose usage dropped more than 50% month-over-month, skipping customers with no prior-month usage (a new customer with zero usage last month isn't "at risk," they're just new).

## Role Model

`users.user_type` is a lightweight role flag: `sa` (super admin, full cross-merchant access), `me` (merchant owner), `us` (regular/customer-linked user). `MerchantPolicy::view()` grants access to super admins and to the specific merchant's `user_id` owner only — a merchant cannot view another merchant's dashboard.

## Web UI (Bonus, Beyond Brief Scope)

The brief's core deliverable is the API backend. On top of that, a lightweight session-authenticated web UI was built (Blade + minimal vanilla JS for the standalone dashboard view) to make the system demoable end-to-end in a browser, without needing curl or tinker for every step.

**Auth:** Reuses Laravel's default Fortify scaffolding (`/login`, `/register`) — no new auth system was built. Session-based `auth` middleware protects these routes, separate from the Sanctum token auth used by the JSON API (`/api/usage`, `/api/merchants/{id}/dashboard`).

**Role routing** is based on the existing `users.user_type` column (`sa` / `me` / `us`):

| Route | Role | What it does |
|---|---|---|
| `/merchant/setup` | `me` | First-time merchant profile creation |
| `/merchant/dashboard` | `me` | Same data as the API dashboard, server-rendered |
| `/merchant/plans` | `me` | Create plans, list own plans |
| `/merchant/customers` | `me` | List customers, assign a plan to a customer, generate invoice |
| `/plans` | `us` | Browse all active plans across all merchants, self-service subscribe |
| `/plans/my-usage` | `us` | Submit a usage event against an active subscription |
| `/admin/plans` | `sa` | View every plan across every merchant |
| `/dashboard-ui` | any (Sanctum token) | Standalone HTML page that calls the JSON dashboard/usage API directly via `fetch()` — useful for demonstrating the API surface itself, independent of the session-auth panels above |

**Design notes:**
- Each controller method enforces its role with `abort_unless($user->isX(), 403, ...)` rather than hiding nav links — this was intentional, so that visiting a route you don't have permission for demonstrates the 403 boundary rather than silently hiding it.
- "Subscribe" is idempotent: subscribing to a plan you're already on doesn't create a duplicate `Subscription` row (verified — an earlier version of this didn't guard against repeated clicks, producing many 1-day segments on a single invoice).
- "Generate Invoice" on the merchant customer list runs `AggregateDailyUsageJob` and `GenerateInvoiceJob` **synchronously** (calling `->handle()` directly rather than `dispatch()`), purely so the UI gets an immediate result instead of a queue-processing delay. In production this would stay queued, exactly as documented in the "Queued Aggregation & Invoice Generation" section above — the queued job classes themselves are unchanged.
- Verified end-to-end through the UI: a plan with a 10-unit allowance and ₹100/unit overage rate, 325 units of usage submitted via the browser form, produced an invoice with `overage_amount` matching `(usage - allowance) × overage_rate` exactly.

## Key Assumptions & Design Decisions

The brief explicitly invites reasonable assumptions where the spec is ambiguous. Documented here rather than left implicit:

1. **Proration is day-based**, not hour/second-based. `(days in segment / days in full billing cycle) × base_price`. This is the simplest, most auditable approach and matches how most SaaS billing tools (Stripe, Chargebee) default. A finer-grained (hourly) proration would need a documented cutoff-time policy (e.g. "changes take effect at midnight UTC"), which the brief doesn't specify.
2. **Allowance is prorated the same way as base price.** A customer on Growth (250,000 units/month) who's on that plan for 15 of 30 days gets 125,000 units of allowance for that segment, not the full 250,000. This is defensible either way; the alternative (full allowance regardless of days active) would need explicit sign-off from the business since it changes revenue materially.
3. **Overage rate is charged per unit over the *segment's* prorated allowance**, not the full-cycle allowance — consistent with #2.
4. **`user_type` roles (`sa`/`me`/`us`)** were inferred from a column already present in the schema handed off mid-task, rather than specified in the original brief. The dashboard authorization policy was built around this once discovered.
5. **Merchant dashboard's "active plan" panel** shows the plan with the most active subscriptions when a merchant has multiple plans, since the wireframe shows only one plan summary per merchant but the schema allows many.
6. **Projected overage revenue uses simple linear extrapolation** (run-rate based on days elapsed). A production system would likely weight recent days more heavily or account for known seasonality (e.g. weekday/weekend usage patterns) — flagged as a "with more time" improvement below.
7. **Idempotency keys are client-supplied strings**, not server-generated — the brief requires retry-safety, which means the client must be able to regenerate the exact same key on retry (a UUID it generates once per logical event, not one the server hands back).

## What I'd Do Differently With More Time

- **Partition `usage_events` by month** in MySQL rather than relying solely on indexing — this was documented as the intended approach but not implemented under the timebox.
- **Weighted/seasonal projection** for overage revenue instead of flat linear run-rate.
- **Webhook/notification** on invoice finalization and on churn-risk detection, rather than dashboard-only visibility.
- **API resource classes** (`JsonResource`) for response shaping instead of manual arrays in controllers — would have done this with another pass given more time.
- **Soft deletes** on `Plan` and `Subscription` for audit trail, since billing history should arguably never hard-delete.
- **OpenAPI/Scribe documentation** for the API surface.

## Setup & Run Instructions

```bash
# 1. Install dependencies
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate
# Set DB_* to your MySQL instance, REDIS_* to your Redis instance
# CACHE_STORE=redis, QUEUE_CONNECTION=redis, REDIS_CLIENT=predis (or phpredis if installed)

# 3. Database
php artisan migrate
php artisan db:seed   # creates a sample merchant, plan, customer, subscription + prints an API token

# 4. Run the app
php artisan serve

# 5. Run the queue worker (separate terminal — required for aggregation/invoice jobs)
php artisan queue:work redis --tries=3

# 6. Run tests
php artisan test --filter=Billing
php artisan test --filter=PlanCaching
php artisan test tests/Feature/UsageEndpointTest.php
```

In production, the queue worker would run under **Supervisor** or **Laravel Horizon** rather than a foreground `queue:work` process.

## Verifying the System Manually

```bash
# Get a token (from db:seed output, or via tinker)
TOKEN="<paste token>"

# Record usage (idempotent — retry the same request, get replayed:true)
curl -X POST http://127.0.0.1:8000/api/usage \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"idempotency_key": "example-key-1", "units": 100}'

# View dashboard (as the merchant owner, not the customer token above)
curl http://127.0.0.1:8000/api/merchants/1/dashboard \
  -H "Authorization: Bearer $OWNER_TOKEN" -H "Accept: application/json"
```

## Test Coverage

12 automated tests (Pest), covering:

- Proration math: full-month, half-month split, zero-usage
- Overage edge cases: exactly-at-allowance (zero overage), one-unit-over, large overage
- Mid-cycle plan upgrade: two-segment invoice with correct per-segment proration
- Usage endpoint idempotency: duplicate key returns same record, distinct keys create distinct records
- Plan cache: populated on read, invalidated on write, reflects fresh data after invalidation

```bash
php artisan test
```# subscription-billing-system
