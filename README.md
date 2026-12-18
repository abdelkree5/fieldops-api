# FieldOps API

A REST API for a small field-service company (AC and appliance repair, maintenance visits).
Dispatchers manage customers and jobs; technicians see only their own work and move it along
its lifecycle.

Built with Laravel 12, PHP 8.4, MySQL, Sanctum token authentication and PHPUnit.

## What it does

- **Token authentication** - `POST /api/login` returns a Sanctum personal access token; every other
  endpoint needs `Authorization: Bearer <token>`. `POST /api/logout` revokes the token that was used.
- **Roles** - three roles on the user: `admin`, `manager`, `technician`. Managers run the work,
  admins can also delete, technicians only see and update jobs assigned to them.
- **Customers** - CRUD with search by name, phone, email or address, plus a job count per customer.
- **Jobs** - CRUD with filtering (status, priority, assigned technician, free text, open only) and
  pagination. A job belongs to a customer, is created by a user, and can be assigned to a technician.
- **Status lifecycle** - `new -> scheduled -> in_progress -> completed`, with `cancelled` reachable from
  any open state. Illegal moves are rejected with a 422 that names the allowed next states.
- **Status history** - every status change is written to `job_status_changes` with who made it, when,
  and an optional note, so a job has an audit trail from creation.
- **Dispatch summary** - counts by status, open, unassigned, overdue, completed in the last 7 days.

## Stack

| Piece | Choice |
| --- | --- |
| Framework | Laravel 12 (PHP 8.4) |
| Auth | Laravel Sanctum personal access tokens |
| Database | MySQL (SQLite for the test suite) |
| Validation | Form requests per endpoint |
| Authorisation | Policies (`JobPolicy`, `CustomerPolicy`) |
| Tests | PHPUnit feature tests, 23 tests / 73 assertions |

## Layout

```
app/
  Enums/            JobStatus (allowed transitions live here), JobPriority, UserRole
  Models/           User, Customer, Job, JobStatusChange
  Policies/         JobPolicy, CustomerPolicy
  Http/Requests/    one form request per write endpoint
  Http/Resources/   API output shape
  Http/Controllers/Api/  AuthController, CustomerController, JobController, StatsController
database/
  migrations/       users (+role), customers, jobs, job_status_changes, personal_access_tokens
  factories/        UserFactory (admin/manager/technician states), CustomerFactory, JobFactory
  seeders/          demo company: 3 roles, 12 customers, 27 jobs across every status
tests/Feature/      AuthTest, CustomerApiTest, JobApiTest, StatsTest
```

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate

# SQLite is enough to try it:
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

For MySQL, set the usual `DB_*` values in `.env` before `php artisan migrate --seed`.

Demo accounts created by the seeder (password `password`):

| Email | Role |
| --- | --- |
| admin@fieldops.test | admin |
| manager@fieldops.test | manager |
| hassan@fieldops.test | technician |

## Tests

```bash
php artisan test
```

## Endpoints

| Method | Path | Who | Notes |
| --- | --- | --- | --- |
| GET | `/api/health` | anyone | liveness check |
| POST | `/api/login` | anyone | `email`, `password`, optional `device_name`; returns token |
| GET | `/api/me` | any token | the current user |
| POST | `/api/logout` | any token | revokes the current token |
| GET | `/api/customers` | manager, admin | `q`, `page`, `per_page` |
| POST | `/api/customers` | manager, admin | name, phone, address required |
| GET | `/api/customers/{id}` | manager, admin | |
| PUT | `/api/customers/{id}` | manager, admin | partial update |
| DELETE | `/api/customers/{id}` | admin | |
| GET | `/api/jobs` | any token | technicians are scoped to their own jobs |
| POST | `/api/jobs` | manager, admin | customer_id, title required; priority, scheduled_at, assigned_to optional |
| GET | `/api/jobs/{id}` | manager, admin, the assigned technician | |
| PUT | `/api/jobs/{id}` | manager, admin | partial update |
| DELETE | `/api/jobs/{id}` | admin | |
| POST | `/api/jobs/{id}/assign` | manager, admin | `assigned_to` must be a technician |
| PATCH | `/api/jobs/{id}/status` | manager, admin, the assigned technician | `status`, optional `note` |
| GET | `/api/jobs/{id}/history` | same as show | audit trail |
| GET | `/api/stats/summary` | manager, admin | dispatch counts |

`GET /api/jobs` filters: `status`, `priority`, `assigned_to`, `customer_id`, `q`, `open_only`, `page`, `per_page`.

### Example

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"manager@fieldops.test","password":"password"}' | jq -r .token)

curl -s http://localhost:8000/api/jobs?status=scheduled \
  -H "Authorization: Bearer $TOKEN"

curl -s -X PATCH http://localhost:8000/api/jobs/1/status \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"status":"in_progress","note":"Technician on the way"}'
```

## Design decisions

1. **The status machine lives in an enum.** `JobStatus::allowedNext()` is the single place that knows
   which moves are legal, and the controller asks it instead of duplicating `if` chains. Adding a
   state means editing one method.
2. **Policies, not role checks in controllers.** `JobPolicy` answers "may this user see or change this
   job", so the technician rule (only their own jobs) is written once and used by show, update and
   status changes.
3. **Form requests per write endpoint.** Validation and authorisation for a write sit in one class,
   which keeps controllers short and makes the rules testable.
4. **Status history is a table, not a column.** A dispatcher can ask who moved a job and when, and
   creation itself is recorded, so the trail never starts mid-story.
5. **Tests cover the rules that are easy to get wrong**: role boundaries, technician scoping, illegal
   transitions, validation, and the completion timestamp.

## Deployment

The repository ships a `Dockerfile` (PHP 8.4 + Apache, document root `public/`) and
`docker/entrypoint.sh`, which caches config, runs `migrate --force`, seeds the demo data when the
database is empty, then starts Apache. Set `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false` and the
`DB_*` values in the environment.
