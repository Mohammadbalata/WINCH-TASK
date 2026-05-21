# WINCH — Order Assignment System

A Laravel 12 + Vue.js implementation of the WINCH order-assignment task.
This is a small, focused codebase built around two ideas: **bounded
contexts with contract-gated boundaries**, and **safe concurrent
assignment** at the database layer.

---

## Quick start

Prerequisites: PHP 8.2+, Composer, Node 20+, PostgreSQL 14+ with
PostGIS 3.x available.

```bash
# 1. Create the DB role + database (one-off, requires sudo)
sudo -u postgres psql <<'SQL'
CREATE USER winch WITH PASSWORD 'winch';
CREATE DATABASE winch_task OWNER winch;
\c winch_task
CREATE EXTENSION IF NOT EXISTS postgis;
GRANT ALL ON SCHEMA public TO winch;
SQL

# 2. Install deps
composer install
npm install

# 3. .env: copy and set the DB credentials matching the role above
cp .env.example .env
php artisan key:generate
# Edit .env so DB_CONNECTION=pgsql, DB_DATABASE=winch_task,
# DB_USERNAME=winch, DB_PASSWORD=winch

# 4. Migrate + seed (60 drivers + 200 pending orders around Riyadh)
php artisan migrate --seed

# 5. Build the frontend
npm run build

# 6. Run
php artisan serve            # backend on http://127.0.0.1:8000
# or, for hot reload:
npm run dev
```

Open <http://127.0.0.1:8000/> for the dispatcher dashboard.

---

## API

| Method | Path | Notes |
| --- | --- | --- |
| `GET`  | `/api/orders?status=pending&per_page=25` | Active orders list, paginated. `status` defaults to `pending`. |
| `POST` | `/api/orders/{id}/assign` | Assigns the nearest available driver. Idempotent: re-calling on an assigned order returns **409**. |
| `GET`  | `/api/drivers/{id}/orders?status=assigned&per_page=15` | Paginated orders for a driver, optional status filter. |

Status codes returned by the assign endpoint:

| Code | Meaning |
| --- | --- |
| 200 | Assigned — body has `driver_id`, `driver_name`, `distance_meters`, `assigned_at` |
| 404 | Order does not exist |
| 409 | Order is no longer `pending` (already assigned, delivered, cancelled, etc.) |
| 422 | No available driver (none free / all locked by concurrent assigns) |

---

## Why these architectural choices

### 1. PostgreSQL + PostGIS

The brief asks us to choose and defend. PostgreSQL with PostGIS wins
on three counts that matter for this exact problem:

- **Real geo, not Haversine math sprinkled across the app.**
  `geography(Point, 4326)` is a first-class column type with a GiST
  index. The "nearest available driver" query uses the KNN operator
  `<->` and walks the index — fast and correct on a spheroid.
- **`SELECT ... FOR UPDATE SKIP LOCKED`** is available in Postgres
  and is the right primitive for "many workers, each grabbing one
  free row." Two dispatchers clicking Assign at the same instant get
  different drivers; no advisory-lock bookkeeping needed.
- **Partial indexes.** The DB-level invariant *"a driver can have at
  most one active order"* is expressed as a partial unique index —
  enforced by Postgres, not just by application code. MySQL 8 has
  spatial indexes and SKIP LOCKED too, but no partial indexes, so
  this invariant would have to live entirely in PHP.

### 2. DDD layout

`src/Domain/{Context}/...` and `src/Presentation/{Panel}/...` are
non-negotiable per the brief. The implementation has two domains:

- `Domain/Ordering` — owns the Order lifecycle. Exposes
  `OrderRepository` as its sole contract.
- `Domain/Dispatching` — owns drivers and the assignment use case.
  Exposes `AssignmentService` (and internally `DriverLocator`).
  Reads/mutates orders *only* through `OrderRepository`.

There is no `use Domain\Ordering\Models\Entities\Order;` line anywhere
inside `Domain/Dispatching`. Crossing the boundary requires the
contract — that's what makes them bounded contexts and not folders.

The single Presentation panel, `Presentation/Dispatcher`, contains the
three controllers, the form requests, the resources, the routes file,
and the Blade view. Controllers do exactly two things: translate
input/output, and surface domain exceptions as HTTP status codes.

### 3. Concurrency strategy for `POST /assign`

The hot path. Two requests racing to assign the same order, or to
grab the same driver, must not produce a double-assignment. The
chain of defenses, weakest to strongest:

1. **Transactional `SELECT ... FOR UPDATE` on the order row** — only
   one transaction at a time sees the order as `pending`; the others
   wait, then re-read and throw `OrderAlreadyAssignedException`.
2. **`FOR UPDATE SKIP LOCKED` on the chosen driver** — two assigns
   that would pick the same driver each grab a different row.
   `SKIP LOCKED` returns nothing if every candidate is busy locking,
   in which case we surface `NoAvailableDriverException` and the
   client can retry.
3. **Partial unique index `one_active_order_per_driver`** — even if
   the application logic had a bug, the database itself refuses an
   `INSERT`/`UPDATE` that would give a driver a second active order.
   Defense in depth.

Why a two-stage query (inner KNN search, outer single-row lock)
instead of a single `FOR UPDATE OF d ... LIMIT 1`: combining
`FOR UPDATE` with `LIMIT` + `<->` + `NOT EXISTS` trips Postgres's
"attempted to lock invisible tuple" guard under concurrent updates.
Locking only the outer chosen row sidesteps that. The trade-off is
that if the candidate driver is being locked by a parallel assigner,
we surface "no available driver" without falling back to the
next-nearest; clients retry. See
`src/Domain/Dispatching/Services/PostgisDriverLocator.php` for the
inline note.

### 4. Polling, not WebSockets

The brief says "simple Vue component." The dashboard polls
`/api/orders?status=pending` every 5 s. In production this would be
Pusher/Reverb pushing assignment events; for the assessment, polling
keeps the surface area honest.

### 5. What is deliberately not included

- **Auth / Sanctum.** Out of scope. The dispatcher panel is open.
- **Driver-location ingestion endpoint.** Driver coordinates are
  assumed already on the row; the seed places them.
- **Automated tests.** Skipped on the user's call so I could spend
  the time on the architecture and the Part-2 write-up. The hot paths
  are smoke-tested via `curl` and the DB invariant is verified by
  raw SQL — both documented below under "Verification."
- **Outbox pattern / event sourcing for cross-domain events.**
  Overkill at two domains; would be the next move if a third domain
  (Billing, Notifications) needed to react to assignments.

---

## Verification

```bash
# 1. Assign returns 200 with driver + distance
curl -X POST http://127.0.0.1:8000/api/orders/1/assign

# 2. Re-assign is idempotent and returns 409
curl -X POST http://127.0.0.1:8000/api/orders/1/assign

# 3. Unknown order returns 404
curl -X POST http://127.0.0.1:8000/api/orders/9999/assign

# 4. Driver-orders listing returns a paginated payload
curl 'http://127.0.0.1:8000/api/drivers/1/orders?status=assigned&per_page=5'

# 5. DB-level invariant: trying to give a driver a second active order
#    is rejected by the partial unique index, not just by PHP:
PGPASSWORD=winch psql -h localhost -U winch -d winch_task -c "
  INSERT INTO orders (customer_name, status, driver_id,
                      pickup_point, dropoff_point,
                      assigned_at, created_at, updated_at)
  VALUES ('test', 'assigned', 35,
          ST_SetSRID(ST_MakePoint(46.6753, 24.7136),4326)::geography,
          ST_SetSRID(ST_MakePoint(46.6753, 24.7136),4326)::geography,
          NOW(), NOW(), NOW());
"
# -> ERROR: duplicate key value violates unique constraint
#          "one_active_order_per_driver"
```

---

## Difficulties / notes worth flagging

- **PostgreSQL 16 "invisible tuple"**: my initial single-query
  `FOR UPDATE OF d ... LIMIT 1 SKIP LOCKED` on a KNN search blew up
  on the first run. Rewrote it as
  `SELECT ... WHERE id = (SELECT id FROM ... LIMIT 1) FOR UPDATE`.
  The Locator class header documents the why.
- **PostGIS `ST_X`/`ST_Y` on geography**: must cast to `geometry`
  first; pure-geography `ST_X` is unsupported.
- **Laravel 12 routing**: the api middleware group is only registered
  when `withRouting(api: ...)` is set. I keep `routes/api.php` as an
  empty stub so the framework lights up the group, and each panel
  attaches its own routes via its route service provider.

---

## Part 2 — Architectural decision write-up

See [`ARCHITECTURE_DECISION.md`](./ARCHITECTURE_DECISION.md).
