# Lead Platform

A Laravel 13 REST API for managing sales leads and client bookings, with automatic scoring, AI-powered project analysis, and conflict-free scheduling.

---

## Requirements

- PHP 8.3+
- Composer
- SQLite (default for local dev) **or** MySQL / PostgreSQL

---

## Quick Start

```bash
# 1. Install dependencies
composer install

# 2. Set up environment
cp .env.example .env
php artisan key:generate

# 3. Create the SQLite database and run migrations
touch database/database.sqlite
php artisan migrate

# 4. Start the development server
php artisan serve
```

The API will be available at `http://localhost:8000/api/v1`.

### All-in-one (server + queue + logs + Vite)

```bash
composer dev
```

---

## Running Tests

```bash
# Run the full suite
php artisan test

# Run with coverage report
php artisan test --coverage

# Run only unit tests
php artisan test --testsuite=Unit

# Run only feature tests
php artisan test --testsuite=Feature

# Run a specific test class
php artisan test --filter=LeadApiTest
php artisan test --filter=BookingApiTest
php artisan test --filter=LeadScoringServiceTest

# Run a specific test method
php artisan test --filter="test_prevents_overlapping_bookings"
```

> Tests use an **in-memory SQLite** database — no setup required.

---

## API Endpoints

### Leads

| Method | URI | Description |
|--------|-----|-------------|
| `GET`  | `/api/v1/leads` | List leads (paginated) |
| `POST` | `/api/v1/leads` | Create a lead |

#### `GET /api/v1/leads` — Query Parameters

| Param | Type | Description |
|-------|------|-------------|
| `status` | string | Filter by status (`new`, `contacted`, `qualified`, `proposal`, `negotiation`, `won`, `lost`) |
| `score` | string | Filter by score (`cold`, `warm`, `hot`) |
| `project_type` | string | Exact match on project type |
| `active` | boolean | Exclude `won` and `lost` leads |
| `search` | string | Search name, email, or description |
| `budget_min` | number | Minimum budget |
| `budget_max` | number | Maximum budget |
| `deadline_before` | date | Deadline on or before date |
| `deadline_after` | date | Deadline on or after date |
| `per_page` | int | Results per page (default: 15) |

#### `POST /api/v1/leads` — Payload

```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "project_type": "ecommerce",
  "budget": 15000,
  "deadline": "2026-08-01",
  "description": "An ecommerce platform with payment integration and realtime notifications.",
  "status": "new",
  "score": "cold"
}
```

The response includes:
- `data` — the created lead formatted via `LeadResource`
- `analysis` — tech stack suggestion, complexity, and estimated cost (when description is provided)

---

### Bookings

| Method | URI | Description |
|--------|-----|-------------|
| `GET`    | `/api/v1/bookings` | List bookings (paginated) |
| `POST`   | `/api/v1/bookings` | Create a booking |
| `GET`    | `/api/v1/bookings/{id}` | Show a booking |
| `PATCH`  | `/api/v1/bookings/{id}/cancel` | Cancel a booking |

#### `GET /api/v1/bookings` — Query Parameters

| Param | Type | Description |
|-------|------|-------------|
| `status` | string | Filter by status (`pending`, `confirmed`, `cancelled`) |
| `upcoming` | boolean | Only future bookings, ordered by `start_at` |
| `date` | date | Filter by exact date of `start_at` |
| `per_page` | int | Results per page (default: 15) |

#### `POST /api/v1/bookings` — Payload

```json
{
  "title": "Project Kickoff",
  "description": "Initial requirements meeting.",
  "client_name": "Alice Smith",
  "client_email": "alice@example.com",
  "start_at": "2026-05-10 10:00:00",
  "end_at": "2026-05-10 11:00:00"
}
```

> Overlapping bookings are rejected with a `422` validation error. Cancelled slots can be re-booked.

---

## Architecture

```
app/
├── Filters/
│   ├── QueryFilter.php          # Abstract pipeline filter (reusable)
│   └── Lead/
│       └── LeadFilter.php       # Lead-specific query filters
├── Http/
│   ├── Controllers/
│   │   ├── LeadController.php
│   │   └── BookingController.php
│   ├── Requests/
│   │   ├── StoreLeadRequest.php
│   │   └── StoreBookingRequest.php
│   └── Resources/
│       ├── LeadResource.php
│       └── BookingResource.php
├── Models/
│   ├── Lead.php                 # Scopes: filter, byStatus, byScore, active
│   └── Booking.php              # Scopes: overlapping, upcoming, byStatus
├── Rules/
│   └── NoOverlappingBooking.php # DataAwareRule preventing time slot conflicts
└── Services/
    ├── LeadScoringService.php   # Scores leads by budget + deadline urgency
    └── ProjectAnalysisService.php # Suggests tech stack, complexity, and cost estimate

tests/
├── Unit/
│   ├── LeadScoringServiceTest.php
│   └── ProjectAnalysisServiceTest.php
└── Feature/
    ├── LeadApiTest.php
    └── BookingApiTest.php
```

---

## Debugging

### Real-time logs (Laravel Pail)

```bash
php artisan pail
```

### Interactive REPL (Tinker)

```bash
php artisan tinker

# Examples:
>>> App\Models\Lead::factory()->hot()->create()
>>> app(App\Services\LeadScoringService::class)->calculate(App\Models\Lead::first())
>>> App\Models\Booking::overlapping('2026-05-10 10:00', '2026-05-10 12:00')->get()
```

### Inspect routes

```bash
php artisan route:list --path=api
```

### Reset and re-seed the database

```bash
php artisan migrate:fresh
```

### Check application config

```bash
php artisan about
php artisan config:show database
```

---

## Key Design Decisions

| Decision | Rationale |
|----------|-----------|
| Pipeline query filters | Adding new filters requires only a new method — zero controller changes |
| `DataAwareRule` for overlaps | The rule reads `start_at` and `end_at` together, avoiding complex multi-field custom validators |
| `calculate()` vs `score()` | Separation allows dry-run scoring in tests and previews without side effects |
| `LeadResource` / `BookingResource` | Decouples API shape from DB shape; formatting logic lives in one place |
| In-memory SQLite for tests | Fast, zero-config, isolated per test via `RefreshDatabase` |

