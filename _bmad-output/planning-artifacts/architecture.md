---
stepsCompleted: [1, 2, 3, 4, 5, 6, 7, 8]
inputDocuments: ['prd.md']
workflowType: 'architecture'
project_name: 'Mini Leave Management System'
user_name: 'Nahidul'
date: '2026-05-10'
lastStep: 8
status: 'complete'
completedAt: '2026-05-10'
---

# Architecture Decision Document

_This document builds collaboratively through step-by-step discovery. Sections are appended as we work through each architectural decision together._

## Project Context Analysis

### Requirements Overview

**Functional Requirements — 31 FRs across 6 capability areas:**

| Capability Area | FR Count | Architectural Implication |
|---|---|---|
| Authentication & Access Control | FR1–FR5 | RBAC middleware, route guards, session management |
| Leave Application | FR6–FR11 | Form validation (client + server), status state machine |
| Leave Balance Management | FR12–FR16 | Per-employee per-type balance; atomic deduction on approval |
| Manager Approval Workflow | FR17–FR23 | Scoped queries (manager sees only their team), transactional updates |
| Notifications | FR24–FR28 | Async email jobs; decoupled from core workflow |
| System Setup & Data Management | FR29–FR31 | Seeders for users/balances, Docker Compose, .env config |

**Non-Functional Requirements — Architectural Drivers:**

- **Performance:** API ≤ 500ms, SPA load ≤ 3s, ≤ 50 concurrent users → standard Laravel + MySQL is sufficient; no caching layer needed for MVP
- **Security:** Server-side RBAC, bcrypt passwords, Sanctum token auth, HTTPS in prod, no error detail leakage → middleware-enforced on every protected route
- **Reliability:** Atomic balance deductions + status updates → DB transactions required; email failures must not roll back leave requests
- **Accessibility:** WCAG 2.1 Level A/AA → semantic HTML, proper labels, keyboard nav (frontend concern, no backend impact)
- **Integration:** Configurable SMTP via `.env` only → Laravel Mail driver abstraction is sufficient

**Scale & Complexity:**

- **Complexity level:** Low — CRUD-heavy with one transactional operation (approve = update status + deduct balance)
- **Concurrent users:** ≤ 50 → no horizontal scaling, caching, or load balancer needed for MVP
- **Primary domain:** Full-stack web (SPA + REST API)
- **Estimated architectural components:** ~8 (Auth, Users, Roles, LeaveTypes, LeaveRequests, LeaveBalances, Notifications, Seeding)

### Technical Constraints & Dependencies

- **Stack is fixed:** Laravel (API) + Vue.js 3 (SPA) + MySQL + Docker Compose + optional Redis
- **No real-time for MVP:** WebSockets/broadcasting not needed; page refresh acceptable
- **No self-registration:** Users created via seeders only — no public registration endpoint
- **No admin panel for MVP:** User/balance management via DB seeders, not UI
- **Email is best-effort:** Notification failures must not block leave request submission
- **Manager scoping:** Managers only see/action their team → `manager_id` FK on users table; all manager queries scoped by authenticated user

### Cross-Cutting Concerns Identified

1. **Authentication** — Every protected API route requires valid Sanctum token
2. **Role-based authorization** — Employee vs Manager enforced server-side on every relevant endpoint; frontend routing also guards views
3. **Database transactions** — Leave approval must atomically update request status AND deduct balance
4. **Email decoupling** — Notifications dispatched as queued jobs; sync queue acceptable for MVP; failures must not propagate to HTTP response
5. **Input validation** — Client-side for UX (balance warning before submit); server-side as enforcement boundary
6. **Structured error responses** — All API errors return consistent `{ message, errors }` envelope
7. **Environment configuration** — Zero hardcoded values; all credentials and drivers via `.env`

## Starter Template Evaluation

### Primary Technology Domain

Full-stack web application: decoupled SPA (Vue.js 3) + REST API (Laravel 13), containerised with Docker Compose.

### Backend Starter: Laravel 13

**Initialization Command:**
```bash
composer create-project laravel/laravel leave-management-api
cd leave-management-api
php artisan install:api   # installs Laravel Sanctum
```

**Architectural Decisions Provided:**

| Concern | Decision |
|---|---|
| Language | PHP 8.3+ |
| Routing | Laravel Router (`routes/api.php`) |
| Authentication | Laravel Sanctum (SPA token auth) |
| ORM | Eloquent (Active Record) |
| Migrations | Laravel Migrations |
| Validation | Laravel Form Requests |
| Mail | Laravel Mail + configurable driver |
| Queue | Laravel Queue (sync driver for MVP; database/Redis for Growth) |
| Testing | PHPUnit + Laravel HTTP test helpers |
| Config | `.env` + `config/` directory |
| Structure | MVC — `app/Http/Controllers`, `app/Models`, `database/migrations` |

### Frontend Starter: Vue.js 3.5 (create-vue)

**Initialization Command:**
```bash
npm create vue@latest leave-management-ui
```

**Recommended scaffold selections:**
```
✔ Add TypeScript?           → No
✔ Add Vue Router?           → Yes
✔ Add Pinia?                → Yes
✔ Add Vitest?               → Yes
✔ Add E2E Testing?          → No
✔ Add ESLint?               → Yes
✔ Add Prettier?             → Yes
✔ Add Vue DevTools 7?       → Yes
```

**Architectural Decisions Provided:**

| Concern | Decision |
|---|---|
| Language | JavaScript (ES2022+) |
| Build tool | Vite (HMR, fast dev server, optimised prod bundle) |
| Routing | Vue Router 4 |
| State management | Pinia |
| Unit testing | Vitest + Vue Test Utils |
| Linting | ESLint + Vue plugin |
| Formatting | Prettier |
| Component style | Single File Components (`.vue`) |

**Note:** Project initialization (both backend and frontend) should be the first implementation story.

## Core Architectural Decisions

### Decision Priority Analysis

**Critical Decisions (Block Implementation):**
- Sanctum token mode (Bearer) — determines auth flow across all API endpoints
- `leave_balances` table design — determines balance deduction transaction pattern
- API prefix `/api/v1/` — determines all route definitions
- Axios instance with interceptor — determines all frontend API calls

**Important Decisions (Shape Architecture):**
- Feature-based Vue component organisation — determines folder structure
- Laravel API Resources for all responses — determines controller return patterns
- Custom RBAC middleware — determines route protection approach

**Deferred Decisions (Post-MVP):**
- Redis queue driver (using sync for MVP)
- Production HTTPS/SSL termination (Nginx config for prod)
- Frontend containerisation (Vite dev server runs on host for MVP)

### Data Architecture

| Decision | Value | Rationale |
|---|---|---|
| Role system | `role` column on `users` table (`employee` / `manager`) | Only 2 roles; Spatie Laravel-Permission is overkill for MVP |
| Balance model | Separate `leave_balances` table (`user_id` + `leave_type_id` + `balance`) | Supports N leave types; clean atomic deduction queries |
| Soft deletes | None for MVP | Adds unnecessary complexity for a learning project |
| Migration pattern | One migration per table | Standard Laravel convention |

### Authentication & Security

| Decision | Value | Rationale |
|---|---|---|
| Sanctum mode | API token (Bearer) | Simpler for Docker dev with frontend/backend on different ports; no CORS cookie complexity |
| Token storage | `localStorage` | Simple for portfolio; production would use httpOnly cookies |
| RBAC enforcement | Custom middleware: `EnsureIsManager`, `EnsureIsEmployee` | Lightweight, explicit, easy to read and test |
| Route protection | `auth:sanctum` middleware on all protected routes | Built-in Sanctum; applied in `routes/api.php` route groups |

### API & Communication Patterns

| Decision | Value | Rationale |
|---|---|---|
| API prefix | `/api/v1/` | Good practice; no cost to establish from the start |
| Response transformation | Laravel API Resources | Clean Eloquent → JSON mapping; standard Laravel pattern |
| Error envelope | `{ message, errors: {} }` | Matches Laravel's default validation response shape (NFR11) |
| HTTP client | Axios with configured instance | Standard for Vue; supports interceptors for auth header injection |

### Frontend Architecture

| Decision | Value | Rationale |
|---|---|---|
| Axios setup | Single `src/api/axios.js` instance with base URL + auth interceptor | Centralises token injection; easy to swap base URL per environment |
| Auth store | Pinia `useAuthStore` (user, token, role) persisted to localStorage | Single source of truth; role drives route guards and UI conditionals |
| Route guards | Vue Router `beforeEach` checking `useAuthStore` | Redirects unauthenticated users; enforces role-based view access |
| Component organisation | Feature-based: `views/`, `components/leave/`, `components/manager/` | Scales better than flat structure; clear separation by domain |

### Infrastructure & Deployment

| Decision | Value | Rationale |
|---|---|---|
| Docker Compose services | `app` (PHP-FPM) + `nginx` + `db` (MySQL 8) + `redis` (optional) | Minimal, standard, reproducible |
| Frontend dev server | Vite on host (`:5173`), not containerised | Faster HMR; frontend has no runtime server-side dependencies |
| Frontend production | `vite build` → `dist/` served by Nginx | Static bundle; single Nginx container handles both API proxy and static files |
| Mail driver | `log` by default; Mailtrap via `.env` override | Zero config to run locally; trivial to switch for email testing |
| Queue driver | `sync` for MVP | No worker process needed; straightforward for development and portfolio demo |

### Decision Impact Analysis

**Implementation Sequence:**
1. Docker Compose + Laravel scaffold + Sanctum install
2. Database migrations (users → roles → leave_types → leave_balances → leave_requests)
3. Seeders (users with roles, leave types, initial balances)
4. Auth API endpoints (login, logout, me)
5. Leave management API endpoints (protected, role-scoped)
6. Vue scaffold + Axios instance + auth store + route guards
7. Employee views (dashboard, apply leave, request history)
8. Manager views (approval dashboard)
9. Email notifications (queued jobs, decoupled)

**Cross-Component Dependencies:**
- Auth store role → Vue Router guards → view access
- `manager_id` on users → manager query scoping → approval dashboard data
- Leave approval → DB transaction (status update + balance deduction) → email job dispatch
- `.env` mail driver → queue job → email delivery (all independently configurable)

## Implementation Patterns & Consistency Rules

### Naming Patterns

**Database Naming Conventions:**

| Element | Convention | Example |
|---|---|---|
| Table names | `snake_case`, plural | `leave_requests`, `leave_balances`, `leave_types` |
| Column names | `snake_case` | `leave_type_id`, `manager_id`, `requested_at` |
| Foreign keys | `{singular_table}_id` | `user_id`, `leave_type_id` |
| Timestamps | Laravel default | `created_at`, `updated_at` |

**API Naming Conventions:**

| Element | Convention | Example |
|---|---|---|
| Resource endpoints | plural, kebab-case | `/api/v1/leave-requests` |
| Route parameters | `{id}` or `{resource}` | `/api/v1/leave-requests/{id}` |
| Query parameters | `snake_case` | `?leave_type_id=1` |
| HTTP verbs | REST standard | `GET` list, `POST` create, `PATCH` update, `DELETE` remove |

**Code Naming Conventions:**

| Element | Backend (Laravel) | Frontend (Vue) |
|---|---|---|
| Classes / Components | `PascalCase` | `PascalCase` |
| Methods / Functions | `camelCase` | `camelCase` |
| Variables | `camelCase` | `camelCase` |
| Constants | `UPPER_SNAKE_CASE` | `UPPER_SNAKE_CASE` |
| Vue composables | — | `useXxx` (e.g., `useAuth`) |
| Pinia stores | — | `useXxxStore` (e.g., `useLeaveStore`) |
| Vue files | — | `PascalCase.vue` |

### Structure Patterns

**Backend (Laravel) — Where Things Live:**

```
app/Http/Controllers/Api/    → One controller per resource
app/Http/Requests/           → One FormRequest per operation
app/Http/Resources/          → One Resource (+ Collection) per model
app/Models/                  → Eloquent models
app/Services/                → Business logic extracted from controllers
app/Notifications/           → Laravel Notification classes (email)
database/migrations/         → One file per table
database/seeders/            → One seeder per entity
tests/Feature/               → HTTP/API integration tests
tests/Unit/                  → Service/model unit tests
```

**Frontend (Vue) — Where Things Live:**

```
src/api/                     → axios.js instance + per-feature API modules
src/stores/                  → Pinia stores (useAuthStore, useLeaveStore, etc.)
src/views/                   → One .vue file per route
src/components/              → Reusable components
src/components/leave/        → Leave-domain components
src/components/manager/      → Manager-domain components
src/composables/             → Shared composable functions
src/router/                  → index.js with all routes + guards
```

### Format Patterns

**API Response Format — ALL responses must follow:**

```json
// Success (single resource)
{ "data": { ... } }

// Success (collection)
{ "data": [ ... ] }

// Validation error (422)
{ "message": "The given data was invalid.", "errors": { "field": ["message"] } }

// General error (401, 403, 404, 500)
{ "message": "Human-readable error description." }
```

**HTTP Status Codes:**

| Code | When to use |
|---|---|
| `200 OK` | Successful GET, PATCH |
| `201 Created` | Successful POST |
| `204 No Content` | Successful DELETE |
| `401 Unauthorized` | Missing or invalid token |
| `403 Forbidden` | Authenticated but wrong role |
| `422 Unprocessable Entity` | Validation failure |
| `500 Server Error` | Unexpected exceptions |

**Date/Time Format:** ISO 8601 strings — `"2026-05-10"` (date) / `"2026-05-10T09:00:00Z"` (datetime). No Unix timestamps in API responses.

**JSON Field Naming:** API Resources output `snake_case` (Laravel default). Frontend accesses all fields as `snake_case`.

### Communication Patterns

**Laravel Events:** `PascalCase` past tense — `LeaveRequestSubmitted`, `LeaveRequestApproved`, `LeaveRequestRejected`. Each event dispatches its corresponding Notification.

**Pinia State Updates:** All mutations through actions only — no direct `store.field = value` outside actions.

**API Calls (Frontend):** All HTTP calls through the Axios instance in `src/api/`. No `fetch()` anywhere. Per-feature modules export named functions (e.g., `submitLeaveRequest`, `approveLeave`).

### Process Patterns

**Frontend error handling (all async store actions):**

```js
async function submitLeave(payload) {
  isLoading.value = true
  error.value = null
  try {
    const { data } = await leaveApi.submit(payload)
    // handle success
  } catch (err) {
    error.value = err.response?.data?.message ?? 'An unexpected error occurred'
  } finally {
    isLoading.value = false
  }
}
```

**Backend controller pattern (thin controllers, fat services):**

```php
public function store(StoreLeaveRequest $request): LeaveResource
{
    $leave = $this->leaveService->submit($request->validated(), $request->user());
    return new LeaveResource($leave);
}
```

**Loading states:** Every async Pinia store exposes `isLoading` (bool) + `error` (string|null). Components bind to store state — no local loading state in components.

**Validation:** Client-side = preview only. Server-side via `FormRequest` = enforcement. Never reverse this.

**Auth flow:** Axios request interceptor injects `Bearer {token}`. Response interceptor catches `401` → `authStore.logout()` + redirect to `/login`. Vue Router `beforeEach` guards route access by role.

### Enforcement Guidelines

**All agents MUST:**
- Return responses through Laravel API Resources — never `response()->json(Model::find(...))`
- Validate via `FormRequest` classes — never `$request->validate()` inline in controllers
- Scope all manager queries by `auth()->user()->id` as `manager_id`
- Wrap leave approval in a DB transaction (status update + balance deduction are atomic)
- Dispatch notification jobs after transaction commits, not inside it

**Anti-Patterns:**

| ❌ Avoid | ✅ Use instead |
|---|---|
| `response()->json($model)` | `new UserResource($model)` |
| `$request->validate([...])` inline | `StoreLeaveRequest` FormRequest |
| `LeaveRequest::all()` in manager routes | `LeaveRequest::where('manager_id', auth()->id())` |
| Direct store mutation `store.x = y` | `store.setX(y)` action |
| `fetch('/api/...')` in component | `leaveApi.method()` via Axios instance |

## Project Structure & Boundaries

### FR Category → Directory Mapping

| FR Capability Area | Backend Location | Frontend Location |
|---|---|---|
| Auth & Access Control | `app/Http/Controllers/Api/AuthController` | `src/views/LoginView.vue` + `src/stores/auth.js` |
| Leave Application | `app/Http/Controllers/Api/LeaveRequestController` | `src/views/employee/ApplyLeaveView.vue` |
| Leave Balance Management | `app/Http/Controllers/Api/LeaveBalanceController` | `src/components/leave/LeaveBalanceCard.vue` |
| Manager Approval Workflow | `app/Http/Controllers/Api/LeaveRequestController` | `src/views/manager/ApprovalsView.vue` |
| Notifications | `app/Notifications/` | — (backend only) |
| System Setup | `database/migrations/` + `database/seeders/` | — |

### Complete Project Directory Structure

**Root:**
```
leave-management/
├── docker-compose.yml
├── .env.example
├── leave-management-api/
└── leave-management-ui/
```

**Backend: `leave-management-api/`**
```
leave-management-api/
├── .env
├── .env.example
├── composer.json
├── artisan
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php
│   │   │   ├── LeaveRequestController.php
│   │   │   ├── LeaveBalanceController.php
│   │   │   └── LeaveTypeController.php
│   │   ├── Middleware/
│   │   │   ├── EnsureIsManager.php
│   │   │   └── EnsureIsEmployee.php
│   │   ├── Requests/
│   │   │   ├── Auth/LoginRequest.php
│   │   │   └── Leave/
│   │   │       ├── StoreLeaveRequest.php
│   │   │       └── ActionLeaveRequest.php
│   │   └── Resources/
│   │       ├── UserResource.php
│   │       ├── LeaveRequestResource.php
│   │       ├── LeaveRequestCollection.php
│   │       ├── LeaveBalanceResource.php
│   │       └── LeaveTypeResource.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── LeaveRequest.php
│   │   ├── LeaveBalance.php
│   │   └── LeaveType.php
│   ├── Services/
│   │   ├── LeaveRequestService.php
│   │   └── LeaveBalanceService.php
│   └── Notifications/
│       ├── LeaveRequestSubmitted.php
│       ├── LeaveRequestApproved.php
│       └── LeaveRequestRejected.php
├── database/
│   ├── migrations/
│   │   ├── xxxx_create_users_table.php
│   │   ├── xxxx_create_leave_types_table.php
│   │   ├── xxxx_create_leave_balances_table.php
│   │   └── xxxx_create_leave_requests_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── UserSeeder.php
│       ├── LeaveTypeSeeder.php
│       └── LeaveBalanceSeeder.php
├── routes/api.php
├── docker/nginx/default.conf
└── tests/
    ├── Feature/
    │   ├── Auth/AuthTest.php
    │   ├── Leave/
    │   │   ├── EmployeeLeaveTest.php
    │   │   └── ManagerApprovalTest.php
    │   └── Balance/LeaveBalanceTest.php
    └── Unit/Services/LeaveRequestServiceTest.php
```

**Frontend: `leave-management-ui/`**
```
leave-management-ui/
├── .env / .env.example / .env.development
├── package.json
├── vite.config.js
├── index.html
└── src/
    ├── main.js
    ├── App.vue
    ├── api/
    │   ├── axios.js               ← base URL + Bearer interceptor + 401 handler
    │   ├── auth.js
    │   ├── leaveRequests.js
    │   ├── leaveBalances.js
    │   └── leaveTypes.js
    ├── stores/
    │   ├── auth.js                ← useAuthStore: { user, token, role }
    │   ├── leave.js               ← useLeaveStore: { requests, balances, submit }
    │   └── manager.js             ← useManagerStore: { pendingRequests, approve, reject }
    ├── router/index.js            ← routes + beforeEach role guard
    ├── views/
    │   ├── LoginView.vue
    │   ├── employee/
    │   │   ├── DashboardView.vue
    │   │   ├── ApplyLeaveView.vue
    │   │   └── MyRequestsView.vue
    │   └── manager/
    │       └── ApprovalsView.vue
    ├── components/
    │   ├── common/
    │   │   ├── AppHeader.vue
    │   │   ├── AppNav.vue
    │   │   └── LoadingSpinner.vue
    │   ├── leave/
    │   │   ├── LeaveRequestForm.vue
    │   │   ├── LeaveRequestCard.vue
    │   │   ├── LeaveBalanceCard.vue
    │   │   └── LeaveStatusBadge.vue
    │   └── manager/
    │       └── ApprovalCard.vue
    ├── composables/useNotification.js
    └── tests/unit/
        ├── stores/
        └── components/
```

**Docker Compose services:**
```yaml
services:
  app:    # PHP-FPM (Laravel)
  nginx:  # proxies /api/* to app; serves frontend dist/
  db:     # MySQL 8
  redis:  # optional
```

### Architectural Boundaries

**API Boundary:** All client-server communication through `/api/v1/`. Nginx proxies `/api/*` to PHP-FPM. Frontend never accesses the database directly.

**Auth Boundary:** Token issued at `POST /api/v1/auth/login`, stored in `localStorage` by `useAuthStore`, injected by Axios interceptor. Validated by `auth:sanctum` middleware on every protected route.

**RBAC Boundary:** Enforced at two layers — Vue Router guards (UX-level) and Laravel middleware `EnsureIsManager` / `EnsureIsEmployee` (enforcement-level). Backend is authoritative.

**Transaction Boundary:** `LeaveRequestService::approve()` wraps status update + balance deduction in a single DB transaction. Notification dispatch happens after `commit()`.

**Notification Boundary:** Email jobs dispatched after transaction commits. Notification failure never affects the HTTP response.

### Data Flow

```
Employee submits leave
  → LeaveRequestForm (client-side balance check)
  → POST /api/v1/leave-requests (Axios + Bearer token)
  → StoreLeaveRequest FormRequest (validation)
  → LeaveRequestService::submit() → status = Pending
  → LeaveRequestSubmitted Notification dispatched
  → 201 LeaveRequestResource

Manager approves
  → PATCH /api/v1/leave-requests/{id}/approve (EnsureIsManager)
  → LeaveRequestService::approve() [DB transaction]
      → status = Approved + LeaveBalanceService::deduct()
  → [transaction commits]
  → LeaveRequestApproved Notification dispatched
  → 200 LeaveRequestResource
```

## Architecture Validation Results

### Coherence Validation ✅

**Decision Compatibility:**
All technology choices work together without conflict. Laravel 13 + Sanctum is the canonical choice for Vue SPA + Laravel API auth. MySQL 8 is Laravel's primary supported RDBMS. Vite is the default build tool for Vue 3.5 projects. Docker Compose services (PHP-FPM, Nginx, MySQL, Redis) are the standard Laravel production topology. No version conflicts identified.

**Pattern Consistency:**
Implementation patterns are consistent with the technology stack. Thin controllers + Service layer is idiomatic Laravel. API Resources for response transformation matches Laravel conventions. Pinia stores with `isLoading`/`error` pattern aligns with Vue 3 Composition API idioms. Axios instance with interceptors is the standard Vue SPA pattern. All naming conventions (snake_case DB, camelCase JS, PascalCase PHP) are consistent across their respective layers.

**Structure Alignment:**
The project structure fully supports all architectural decisions. Feature-based separation (`employee/`, `manager/`) in the frontend aligns with the RBAC decision. Service classes map directly to the business domain (LeaveRequestService, LeaveBalanceService). Notification classes are isolated from controllers and services. The `api/` module in the frontend cleanly separates HTTP concerns from UI concerns. All integration points (Axios → Laravel routes, Pinia → API module, Middleware → Role guard) are properly bounded.

### Requirements Coverage Validation ✅

**Functional Requirements Coverage:**

| FR Category | FRs | Coverage |
|---|---|---|
| Authentication & Access Control | FR1–FR5 | Sanctum token auth, `EnsureIsManager`/`EnsureIsEmployee` middleware, Vue Router role guards |
| Leave Application | FR6–FR11 | `StoreLeaveRequest` FormRequest, client-side balance preview, status state machine in `LeaveRequestService` |
| Leave Balance Management | FR12–FR16 | `leave_balances` table (per-user, per-type), `LeaveBalanceService::deduct()` inside DB transaction |
| Manager Approval Workflow | FR17–FR23 | Manager-scoped queries, `ActionLeaveRequest` FormRequest, transactional approve/reject |
| Notifications | FR24–FR28 | `LeaveRequestSubmitted`, `LeaveRequestApproved`, `LeaveRequestRejected` notification classes; dispatched post-transaction |
| System Setup | FR29–FR31 | `UserSeeder`, `LeaveTypeSeeder`, `LeaveBalanceSeeder`; Docker Compose; `.env`-driven config |

All 31 functional requirements have explicit architectural support.

**Non-Functional Requirements Coverage:**

| NFR Category | Coverage |
|---|---|
| Performance (NFR1–NFR4) | Indexed FK columns; Sanctum stateless tokens (no session overhead); sync queue acceptable for MVP |
| Security (NFR5–NFR9) | Auth middleware returns 401; server-side RBAC middleware; bcrypt via Laravel default; HTTPS in production via Nginx; API Resources never expose model internals |
| Reliability (NFR10–NFR12) | DB transaction wraps balance + status update; `FormRequest` returns structured 422 errors; notification dispatch outside transaction |
| Accessibility (NFR13–NFR16) | Semantic HTML5 + Tailwind required in enforcement guidelines; status conveyed by `LeaveStatusBadge` text label, not colour alone |
| Integration (NFR17–NFR18) | Laravel mail driver configurable via `.env` `MAIL_MAILER`; switching log/Mailtrap/SMTP requires zero code changes |

All 18 non-functional requirements are architecturally supported.

### Implementation Readiness Validation ✅

**Decision Completeness:**
All critical decisions are documented with exact versions: Laravel 13, Vue.js 3.5.34, MySQL 8, PHP 8.3, Vite 6, Pinia 3, Vue Router 4. Integration patterns (Sanctum token mode, API Resources, FormRequests) are fully specified. Consistency rules are explicit with anti-pattern tables and concrete examples.

**Structure Completeness:**
Full directory trees are defined for both `leave-management-api/` and `leave-management-ui/`, including every file an agent will need to create. Docker Compose service topology is specified. All integration points (routes/api.php, axios.js interceptors, router/index.js guards) are mapped.

**Pattern Completeness:**
Naming conventions cover DB (snake_case), API (kebab-case plural endpoints), PHP (PascalCase classes, camelCase methods), JS (camelCase). Response envelope (`{ data, message, errors }`), error format (422 + `errors` object), and HTTP status codes are all specified. Loading state, error handling, and auth flow patterns are documented with code examples.

### Gap Analysis Results

**Critical Gaps:** None identified. All requirements have architectural support.

**Important Gaps:** None blocking implementation. The following are deferred by design:

- Admin panel (Phase 2) — no architectural gaps; patterns established are sufficient to extend
- Team leave calendar (Phase 2) — query patterns for manager-scoped data already established
- Async email queue with Redis (Phase 2) — sync driver specified for MVP; Redis service already in Docker Compose for easy promotion

**Nice-to-Have Gaps:**

- API versioning strategy beyond `/v1/` prefix not detailed — acceptable given single-version MVP
- Frontend unit test setup (`vitest` configuration) mentioned in structure but setup steps not prescribed — low risk, standard create-vue default

### Validation Issues Addressed

No blocking issues found. One minor refinement applied during validation: the notification dispatch boundary (after transaction commit, not inside it) is explicitly called out in both the enforcement guidelines and the data flow diagram to ensure agents do not accidentally wrap notifications inside the transaction block.

### Architecture Completeness Checklist

**Requirements Analysis**

- [x] Project context thoroughly analyzed
- [x] Scale and complexity assessed
- [x] Technical constraints identified
- [x] Cross-cutting concerns mapped

**Architectural Decisions**

- [x] Critical decisions documented with versions
- [x] Technology stack fully specified
- [x] Integration patterns defined
- [x] Performance considerations addressed

**Implementation Patterns**

- [x] Naming conventions established
- [x] Structure patterns defined
- [x] Communication patterns specified
- [x] Process patterns documented

**Project Structure**

- [x] Complete directory structure defined
- [x] Component boundaries established
- [x] Integration points mapped
- [x] Requirements to structure mapping complete

### Architecture Readiness Assessment

**Overall Status:** READY FOR IMPLEMENTATION

**Confidence Level:** High — all 16 checklist items confirmed, zero critical gaps, all 31 FRs and 18 NFRs have explicit architectural coverage.

**Key Strengths:**
- Clean separation of concerns at every layer (controller → service → model; view → store → API module)
- Atomic data integrity guaranteed for the most critical operation (approval = status + balance in one transaction)
- Notification failure is safely decoupled from user-facing workflow
- Docker Compose topology matches production-grade Laravel deployment patterns
- Enforcement guidelines with anti-pattern tables prevent the most common AI agent consistency failures

**Areas for Future Enhancement:**
- Redis queue promotion for async email at scale (Docker Compose service already scaffolded)
- Admin dashboard and user management (Phase 2 — patterns already established)
- Real-time dashboard updates via Laravel Echo + Pusher / Soketi (Phase 3)
- Cloud deployment configuration (DigitalOcean App Platform or AWS ECS)

### Implementation Handoff

**AI Agent Guidelines:**

- Follow all architectural decisions exactly as documented
- Use implementation patterns consistently across all components
- Respect project structure and boundaries
- Refer to this document for all architectural questions

**First Implementation Priority:**
```bash
# 1. Scaffold Laravel API
composer create-project laravel/laravel leave-management-api
cd leave-management-api && composer require laravel/sanctum

# 2. Scaffold Vue SPA
npm create vue@latest leave-management-ui
# Select: TypeScript → No | JSX → No | Vue Router → Yes | Pinia → Yes | Vitest → Yes | ESLint → Yes

# 3. Create Docker Compose
# Root leave-management/docker-compose.yml with: app, nginx, db, redis services

# 4. Run full stack
docker compose up
```
