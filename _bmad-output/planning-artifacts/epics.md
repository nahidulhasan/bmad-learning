---
stepsCompleted: [1, 2, 3, 4]
status: 'complete'
completedAt: '2026-05-10'
inputDocuments: ['prd.md', 'architecture.md']
---

# Mini Leave Management System - Epic Breakdown

## Overview

This document provides the complete epic and story breakdown for the Mini Leave Management System, decomposing the requirements from the PRD and Architecture into implementable stories.

## Requirements Inventory

### Functional Requirements

FR1: A user can log in using their credentials
FR2: An authenticated user can log out
FR3: The system enforces role-based access — employees see employee views, managers see manager views
FR4: Unauthenticated requests to protected routes redirect to the login page
FR5: The system supports at least two roles: Employee and Manager
FR6: An employee can submit a leave request specifying leave type, date range, and an optional reason
FR7: The system blocks submission when the employee's balance for the selected type is insufficient for the requested dates
FR8: The system displays a specific message when submission is blocked due to insufficient balance
FR9: All newly submitted leave requests receive a status of "Pending"
FR10: An employee can view all their submitted leave requests with current status
FR11: An employee can view the rejection reason when a request is rejected
FR12: The system maintains independent leave balances per leave type for each employee
FR13: An employee can view their current balance for each leave type
FR14: The system supports at least two leave types: Casual and Sick
FR15: The system deducts the correct number of days from the employee's balance upon approval
FR16: The leave application form displays days requested alongside available balance before submission
FR17: A manager can view a queue of all pending leave requests from their assigned employees
FR18: A manager can view full request details: employee name, leave type, date range, reason
FR19: A manager can approve a pending leave request
FR20: A manager can reject a pending leave request
FR21: A manager can optionally provide a written reason when rejecting a request
FR22: The system updates request status to "Approved" or "Rejected" upon manager action
FR23: A manager can only view and action requests from employees assigned to them
FR24: The system sends an email to the employee when their leave request is submitted
FR25: The system sends an email to the employee when their request is approved
FR26: The system sends an email to the employee when their request is rejected, including the manager's reason if provided
FR27: The system sends an email to the manager when a new request is submitted by one of their employees
FR28: All email notifications include: employee name, leave type, requested dates, and current status
FR29: The system provides database seeders for initial users, roles, leave types, and leave balances
FR30: The full application stack starts with a single `docker compose up` command
FR31: All environment-specific configuration is managed via `.env` with no hardcoded values

### NonFunctional Requirements

NFR1: API endpoints respond within 500ms under normal load
NFR2: Initial SPA bundle loads and renders within 3 seconds on a standard broadband connection
NFR3: The end-to-end leave application flow (submit to confirmation email) completes within 60 seconds
NFR4: The system handles up to 50 concurrent users without degraded response times
NFR5: All API routes except `/login` require a valid authentication token; unauthenticated requests return HTTP 401
NFR6: Role-based access control is enforced server-side — employees cannot access manager routes
NFR7: Passwords are stored using bcrypt hashing
NFR8: All client-server data transmission uses HTTPS in production (Nginx TLS termination)
NFR9: API responses never expose internal error details (stack traces, SQL errors)
NFR10: Leave balance deductions and status updates are atomic — no partial updates that cause data inconsistency
NFR11: Server-side validation returns structured, field-level error responses for invalid requests
NFR12: Email notification failures do not cause leave request submission to fail — notifications are decoupled from core workflow
NFR13: All interactive elements are keyboard-navigable with visible focus states
NFR14: All form inputs have programmatically associated labels
NFR15: The application meets WCAG 2.1 Level A minimum; Level AA where practical
NFR16: Leave request status is conveyed by text labels, not colour alone
NFR17: Email notifications use a configurable SMTP driver (Mailtrap for dev; production SMTP via `.env`)
NFR18: Switching between email drivers (log, Mailtrap, SMTP) requires only `.env` changes — no code changes

### Additional Requirements

- **[STARTER TEMPLATE — Epic 1, Story 1]** Scaffold Laravel 13 API project: `composer create-project laravel/laravel leave-management-api` + `php artisan install:api` (installs Sanctum)
- **[STARTER TEMPLATE — Epic 1, Story 1]** Scaffold Vue 3.5 SPA: `npm create vue@latest leave-management-ui` with Vue Router, Pinia, Vitest, ESLint, Prettier enabled
- **[STARTER TEMPLATE — Epic 1, Story 1]** Create root `docker-compose.yml` with four services: `app` (PHP-FPM Laravel), `nginx`, `db` (MySQL 8), `redis` (optional)
- Nginx must proxy `/api/*` to PHP-FPM `app` service and serve Vue `dist/` as static files for production builds
- All API routes must use the `/api/v1/` prefix
- Four database migrations required in creation order: `users` → `leave_types` → `leave_balances` → `leave_requests`
- `users` table must include `role` column (enum: `employee`/`manager`) and `manager_id` (self-referential nullable FK)
- `leave_balances` table: `user_id` + `leave_type_id` + `balance` columns with a unique constraint on `(user_id, leave_type_id)`
- `leave_requests` table: `user_id`, `leave_type_id`, `start_date`, `end_date`, `days_requested`, `status` (enum: pending/approved/rejected), optional `reason`, optional `rejection_reason`
- Three seeders required: `UserSeeder` (1 manager + ≥2 employees, employees assigned via `manager_id`), `LeaveTypeSeeder` (Casual + Sick), `LeaveBalanceSeeder` (initial balances for all employees per leave type)
- All seeded passwords must be stored as bcrypt hashes
- Laravel Sanctum must operate in API token (Bearer) mode — not cookie/session mode
- Frontend `useAuthStore` (Pinia) stores token + user + role in `localStorage`
- Axios instance in `src/api/axios.js` must inject Bearer token on every request and handle 401 responses by auto-logging out
- Vue Router `beforeEach` guard must enforce role-based route access (employee vs manager views)
- `LeaveRequestService::approve()` must wrap status update + balance deduction atomically in a DB transaction; notification dispatch happens after `commit()`
- Feature tests required: `AuthTest`, `EmployeeLeaveTest`, `ManagerApprovalTest`, `LeaveBalanceTest`
- Unit test required: `LeaveRequestServiceTest`

### UX Design Requirements

No UX Design document provided. UX requirements are implied by PRD user journeys and functional requirements.

### FR Coverage Map

```
FR1  → Epic 1 — User login
FR2  → Epic 1 — User logout
FR3  → Epic 1 — Role-based access enforcement
FR4  → Epic 1 — Unauthenticated redirect to login
FR5  → Epic 1 — Employee and Manager roles
FR6  → Epic 2 — Leave request submission
FR7  → Epic 2 — Insufficient balance blocks submission
FR8  → Epic 2 — Specific message on blocked submission
FR9  → Epic 2 — New requests receive Pending status
FR10 → Epic 2 — Employee views all their requests with status
FR11 → Epic 2 — Employee views rejection reason
FR12 → Epic 2 — Independent balances per leave type per employee
FR13 → Epic 2 — Employee views current balance per type
FR14 → Epic 2 — Casual and Sick leave types
FR15 → Epic 3 — Balance deducted on approval
FR16 → Epic 2 — Form shows days requested vs available balance
FR17 → Epic 3 — Manager views pending queue (team-scoped)
FR18 → Epic 3 — Manager views full request details
FR19 → Epic 3 — Manager approves a request
FR20 → Epic 3 — Manager rejects a request
FR21 → Epic 3 — Manager provides optional rejection reason
FR22 → Epic 3 — Status updated to Approved/Rejected
FR23 → Epic 3 — Manager only sees their own team's requests
FR24 → Epic 4 — Email to employee on submit
FR25 → Epic 4 — Email to employee on approval
FR26 → Epic 4 — Email to employee on rejection (with note)
FR27 → Epic 4 — Email to manager on new request from their team
FR28 → Epic 4 — Notification content standard (name, type, dates, status)
FR29 → Epic 1 — Database seeders
FR30 → Epic 1 — Single docker compose up command
FR31 → Epic 1 — .env-driven config, no hardcoded values
```

## Epic List

### Epic 1: Project Foundation & Secure Access
Set up the full project infrastructure (Docker Compose, Laravel API scaffold, Vue SPA scaffold, database migrations, seeders) and enable authenticated, role-based access for all users. After this epic: the stack runs with `docker compose up`, employees and managers can log in to their respective dashboards, and the entire auth + RBAC layer is enforced end-to-end.
**FRs covered:** FR1, FR2, FR3, FR4, FR5, FR29, FR30, FR31

### Epic 2: Employee Leave Application & Balance Visibility
Employees can view their leave balances per type and submit leave requests with real-time balance validation. After this epic: an employee can log in, see their Casual/Sick balance, apply for leave with an inline days-remaining preview, and track their request status — the complete employee-side workflow (minus email notifications).
**FRs covered:** FR6, FR7, FR8, FR9, FR10, FR11, FR12, FR13, FR14, FR16

### Epic 3: Manager Approval Workflow
Managers can review all pending leave requests from their assigned team and approve or reject them, with leave balance automatically deducted on approval. After this epic: the full end-to-end leave workflow (apply → approve/reject → balance updated) is functional for both roles.
**FRs covered:** FR15, FR17, FR18, FR19, FR20, FR21, FR22, FR23

### Epic 4: Email Notifications
All parties receive automated email notifications at every stage of the leave workflow. After this epic: the system is feature-complete — employees and managers receive emails on submit, approve, and reject via a configurable driver switchable through `.env` only, with notification failures never blocking the core workflow.
**FRs covered:** FR24, FR25, FR26, FR27, FR28

## Epic 1: Project Foundation & Secure Access

Set up the full project infrastructure (Docker Compose, Laravel API scaffold, Vue SPA scaffold, database migrations, seeders) and enable authenticated, role-based access for all users. After this epic: the stack runs with `docker compose up`, employees and managers can log in to their respective dashboards, and the entire auth + RBAC layer is enforced end-to-end.

### Story 1.1: Project Scaffolding & Docker Environment

As a developer,
I want the full project structure scaffolded and running in Docker,
So that the entire team can start development with a single command.

**Acceptance Criteria:**

**Given** the repository is cloned to a local machine
**When** `docker compose up` is run from the project root
**Then** all four services start successfully: `app` (PHP-FPM/Laravel), `nginx`, `db` (MySQL 8), `redis`
**And** a basic Laravel health-check route at `GET /api/v1/ping` returns HTTP 200
**And** Nginx proxies `/api/*` requests to the `app` service correctly
**And** the `leave-management-ui/` Vue project installs and runs on port 5173 with `npm run dev`

**Given** the project is freshly cloned with no `.env` files
**When** a developer copies `.env.example` to `.env` in both `leave-management-api/` and `leave-management-ui/`
**Then** the stack starts without any hardcoded credentials or connection strings in source files
**And** all environment-specific values (DB host, mail driver, app key) are read exclusively from `.env`

### Story 1.2: Database Schema & Seed Data

As a developer,
I want the complete database schema created and populated with initial test data,
So that all subsequent stories have a working, realistic dataset to build against.

**Acceptance Criteria:**

**Given** the Docker environment is running
**When** `php artisan migrate --seed` is executed
**Then** four tables are created in order: `users`, `leave_types`, `leave_balances`, `leave_requests`
**And** the `users` table includes a `role` column (enum: `employee`/`manager`) and a nullable `manager_id` FK referencing `users.id`
**And** the `leave_balances` table enforces a unique constraint on `(user_id, leave_type_id)`

**Given** the migration has run
**When** the `DatabaseSeeder` runs all seeders
**Then** at least 1 manager and 2 employee users exist, with each employee's `manager_id` pointing to the manager
**And** two leave types exist: "Casual" and "Sick"
**And** each employee has one `leave_balance` record per leave type with a non-zero starting balance
**And** all seeded user passwords are stored as bcrypt hashes (not plaintext)

### Story 1.3: Authentication API

As a user (employee or manager),
I want to log in and out via the API using my credentials,
So that I can access protected endpoints with a Bearer token.

**Acceptance Criteria:**

**Given** a user with valid credentials exists in the database
**When** `POST /api/v1/auth/login` is called with correct `email` and `password`
**Then** HTTP 200 is returned with a response containing a Bearer `token` and user data: `id`, `name`, `email`, `role`

**Given** incorrect credentials are submitted
**When** `POST /api/v1/auth/login` is called
**Then** HTTP 422 is returned with a structured `{ message, errors: { email: [...] } }` response
**And** no stack trace or internal error detail appears in the response

**Given** a valid Bearer token in the `Authorization` header
**When** `POST /api/v1/auth/logout` is called
**Then** HTTP 200 is returned and the token is revoked (subsequent requests with that token return 401)

**Given** a valid Bearer token
**When** `GET /api/v1/auth/me` is called
**Then** HTTP 200 is returned with the authenticated user's `id`, `name`, `email`, and `role`

**Given** a request with no token or an invalid/expired token
**When** any protected API route is called
**Then** HTTP 401 is returned with `{ message: "Unauthenticated." }`

### Story 1.4: Frontend Shell & Authentication UI

As a user,
I want a login page and a role-aware navigation shell,
So that I land on my role-appropriate dashboard after login and am redirected to login if unauthenticated.

**Acceptance Criteria:**

**Given** the Vue app is running and the user is not authenticated
**When** they navigate to any protected route (e.g., `/dashboard`, `/approvals`)
**Then** Vue Router redirects them to `/login`

**Given** the login page is displayed
**When** a user enters valid credentials and submits the form
**Then** `POST /api/v1/auth/login` is called and the returned token, user object, and role are stored in `useAuthStore` (persisted to `localStorage`)
**And** an employee is redirected to `/dashboard`
**And** a manager is redirected to `/approvals`

**Given** an authenticated employee is browsing
**When** they attempt to navigate to a manager-only route (e.g., `/approvals`)
**Then** Vue Router's `beforeEach` guard redirects them back to `/dashboard`

**Given** an authenticated manager is browsing
**When** they attempt to navigate to an employee-only route (e.g., `/apply-leave`)
**Then** Vue Router's `beforeEach` guard redirects them back to `/approvals`

**Given** any API call returns HTTP 401
**When** the Axios response interceptor handles the response
**Then** `useAuthStore.logout()` is called, localStorage is cleared, and the user is redirected to `/login`

**Given** an authenticated user clicks "Logout"
**When** the logout action is triggered
**Then** `POST /api/v1/auth/logout` is called, the local store and localStorage are cleared, and the user is redirected to `/login`

## Epic 2: Employee Leave Application & Balance Visibility

Employees can view their leave balances per type and submit leave requests with real-time balance validation. After this epic: an employee can log in, see their Casual/Sick balance, apply for leave with an inline days-remaining preview, and track their request status — the complete employee-side workflow (minus email notifications).

### Story 2.1: Leave Types & Balance API

As an employee,
I want my leave balances and available leave types returned from the API,
So that the frontend can display my current entitlements and populate the leave form.

**Acceptance Criteria:**

**Given** an authenticated employee makes a request
**When** `GET /api/v1/leave-types` is called
**Then** HTTP 200 is returned with a list of all leave types: `id`, `name` (e.g., "Casual", "Sick")

**Given** an authenticated employee makes a request
**When** `GET /api/v1/leave-balances` is called
**Then** HTTP 200 is returned with the employee's current balances, one entry per leave type: `leave_type_id`, `leave_type_name`, `balance` (days remaining)
**And** the response only contains balances belonging to the authenticated employee (never another employee's data)

**Given** an authenticated manager makes the same request
**When** `GET /api/v1/leave-balances` is called
**Then** HTTP 200 is returned (managers may also have balances, same scoping rule applies)

**Given** an unauthenticated request
**When** either endpoint is called
**Then** HTTP 401 is returned

### Story 2.2: Leave Request Submission API

As an employee,
I want to submit a leave request via the API with server-side balance validation,
So that invalid requests are rejected before they reach the database.

**Acceptance Criteria:**

**Given** an authenticated employee with sufficient balance
**When** `POST /api/v1/leave-requests` is called with `leave_type_id`, `start_date`, `end_date`, and optional `reason`
**Then** HTTP 201 is returned with the created leave request: `id`, `leave_type`, `start_date`, `end_date`, `days_requested`, `status: "pending"`, `reason`
**And** the new request has `status = pending`

**Given** an employee whose balance for the requested leave type is less than `days_requested`
**When** `POST /api/v1/leave-requests` is submitted
**Then** HTTP 422 is returned with `{ message: "Insufficient leave balance.", errors: { leave_type_id: ["You have X day(s) remaining for this leave type."] } }`

**Given** an invalid request (missing required fields, `end_date` before `start_date`, past dates)
**When** `POST /api/v1/leave-requests` is submitted
**Then** HTTP 422 is returned with structured field-level `errors` for each invalid field

**Given** a manager token is used
**When** `POST /api/v1/leave-requests` is called
**Then** HTTP 403 is returned (employees only)

### Story 2.3: Employee Leave Request History API

As an employee,
I want to retrieve all my leave requests with their current status via the API,
So that I can track the outcome of each request I've submitted.

**Acceptance Criteria:**

**Given** an authenticated employee
**When** `GET /api/v1/leave-requests` is called
**Then** HTTP 200 is returned with a list of the employee's own leave requests, each including: `id`, `leave_type`, `start_date`, `end_date`, `days_requested`, `status`, `reason`, `rejection_reason`
**And** the list only contains requests belonging to the authenticated employee

**Given** a request with `status = "rejected"` exists
**When** the employee calls `GET /api/v1/leave-requests`
**Then** the `rejection_reason` field is present and populated for that request

**Given** a request with `status = "pending"` or `"approved"`
**When** the employee calls `GET /api/v1/leave-requests`
**Then** `rejection_reason` is `null` for those requests

### Story 2.4: Employee Dashboard & Leave Balance UI

As an employee,
I want to see my current leave balances on my dashboard,
So that I know how many days I have remaining for each leave type before deciding to apply.

**Acceptance Criteria:**

**Given** an authenticated employee navigates to `/dashboard`
**When** the page loads
**Then** a `LeaveBalanceCard` is displayed for each leave type showing the leave type name and remaining days
**And** the balance data is fetched from `GET /api/v1/leave-balances` via `useLeaveStore`

**Given** the balance data is loading
**When** the API call is in progress
**Then** a loading indicator is shown in place of the balance cards

**Given** the API call fails
**When** an error is returned
**Then** a user-facing error message is shown (no raw API error or stack trace visible)

**Given** the employee is viewing their dashboard
**When** the page is rendered
**Then** balance values are displayed as text (e.g., "8 days remaining") — not colour-coded alone (NFR16)
**And** all interactive elements are keyboard-navigable with visible focus states (NFR13)

### Story 2.5: Apply Leave Form UI

As an employee,
I want a leave application form that shows my available balance and blocks submission if my balance is insufficient,
So that I know whether my request will be accepted before I submit it.

**Acceptance Criteria:**

**Given** an authenticated employee navigates to `/apply-leave`
**When** the form loads
**Then** a leave type dropdown is populated from `GET /api/v1/leave-types`
**And** a date range picker (start date + end date) is displayed
**And** an optional reason text field is displayed

**Given** the employee selects a leave type and a date range
**When** the number of requested days is calculated
**Then** the form displays inline: "X days requested — Y days available" for the selected leave type (FR16)

**Given** the requested days exceed the available balance for the selected leave type
**When** the employee attempts to submit
**Then** submission is blocked client-side and a specific message is displayed: "Insufficient [Leave Type] balance. You have Y day(s) remaining." (FR7, FR8)

**Given** the form has valid data and sufficient balance
**When** the employee submits the form
**Then** `POST /api/v1/leave-requests` is called via `useLeaveStore`
**And** on HTTP 201 success, the employee is redirected to `/my-requests`
**And** on HTTP 422 (server-side validation failure), field-level error messages are shown inline under each field

**Given** the form is rendered
**When** the page is inspected
**Then** all form inputs have associated `<label>` elements (NFR14)
**And** form fields are keyboard-navigable in logical tab order (NFR13)

### Story 2.6: My Leave Requests UI

As an employee,
I want to see a list of all my leave requests with their current status and any rejection reason,
So that I can track what happened with each request I've submitted.

**Acceptance Criteria:**

**Given** an authenticated employee navigates to `/my-requests`
**When** the page loads
**Then** all their leave requests are fetched from `GET /api/v1/leave-requests` and displayed as a list of `LeaveRequestCard` components
**And** each card shows: leave type, start date, end date, days requested, and a `LeaveStatusBadge` with the current status

**Given** a request has `status = "rejected"`
**When** it is displayed on the list
**Then** the rejection reason is shown on the card (if one was provided by the manager)

**Given** the status badge is rendered
**When** the page is inspected
**Then** the status is conveyed by a text label ("Pending", "Approved", "Rejected") — not by colour alone (NFR16)

**Given** the employee has no submitted requests
**When** the page loads
**Then** an empty state message is shown (e.g., "No leave requests yet")

## Epic 3: Manager Approval Workflow

Managers can review all pending leave requests from their assigned team and approve or reject them, with leave balance automatically deducted on approval. After this epic: the full end-to-end leave workflow (apply → approve/reject → balance updated) is functional for both roles.

### Story 3.1: Manager Pending Requests API

As a manager,
I want to retrieve all pending leave requests from my assigned team via the API,
So that I have a complete view of what needs my attention.

**Acceptance Criteria:**

**Given** an authenticated manager makes a request
**When** `GET /api/v1/manager/leave-requests` is called
**Then** HTTP 200 is returned with a list of all pending leave requests from employees whose `manager_id` matches the authenticated manager's `id`
**And** each request includes: `id`, `employee_name`, `leave_type`, `start_date`, `end_date`, `days_requested`, `reason`, `status`
**And** requests with `status != "pending"` are excluded from the response

**Given** a manager with no employees assigned
**When** `GET /api/v1/manager/leave-requests` is called
**Then** HTTP 200 is returned with an empty `data` array

**Given** an employee token is used
**When** `GET /api/v1/manager/leave-requests` is called
**Then** HTTP 403 is returned (`EnsureIsManager` middleware enforced)

**Given** an unauthenticated request
**When** the endpoint is called
**Then** HTTP 401 is returned

### Story 3.2: Leave Approval & Rejection API

As a manager,
I want to approve or reject a pending leave request via the API,
So that the request status is updated and the employee's balance is adjusted atomically.

**Acceptance Criteria:**

**Given** an authenticated manager and a pending request belonging to one of their employees
**When** `PATCH /api/v1/leave-requests/{id}/approve` is called
**Then** HTTP 200 is returned with the updated leave request showing `status: "approved"`
**And** within the same database transaction: the request `status` is set to `"approved"` AND the employee's `leave_balance` for that leave type is decremented by `days_requested`
**And** if either update fails, both are rolled back (no partial state)

**Given** an authenticated manager and a pending request belonging to one of their employees
**When** `PATCH /api/v1/leave-requests/{id}/reject` is called with an optional `rejection_reason` string
**Then** HTTP 200 is returned with the updated leave request showing `status: "rejected"` and the provided `rejection_reason`

**Given** `rejection_reason` is omitted from the reject request body
**When** `PATCH /api/v1/leave-requests/{id}/reject` is called
**Then** HTTP 200 is returned and `rejection_reason` is stored as `null` (the field is optional)

**Given** a manager attempts to approve or reject a request belonging to a different manager's employee
**When** either PATCH endpoint is called
**Then** HTTP 403 is returned (cross-team action blocked)

**Given** a manager attempts to action a request that is already approved or rejected
**When** either PATCH endpoint is called
**Then** HTTP 422 is returned with `{ message: "This request has already been actioned." }`

**Given** an employee token is used
**When** either PATCH endpoint is called
**Then** HTTP 403 is returned

### Story 3.3: Manager Approvals Dashboard UI

As a manager,
I want a dashboard showing all pending leave requests from my team with one-click approve and reject actions,
So that I can process every request without leaving the page.

**Acceptance Criteria:**

**Given** an authenticated manager navigates to `/approvals`
**When** the page loads
**Then** all pending leave requests are fetched from `GET /api/v1/manager/leave-requests` via `useManagerStore`
**And** each request is displayed as an `ApprovalCard` showing: employee name, leave type, start date, end date, days requested, and reason (if provided)

**Given** a pending request is displayed
**When** the manager clicks "Approve"
**Then** `PATCH /api/v1/leave-requests/{id}/approve` is called
**And** on success, the card is removed from the pending list and a confirmation message is shown

**Given** a pending request is displayed
**When** the manager clicks "Reject"
**Then** a rejection reason input field is revealed inline on the card
**And** the manager can optionally enter a reason and confirm the rejection
**And** `PATCH /api/v1/leave-requests/{id}/reject` is called with the optional `rejection_reason`
**And** on success, the card is removed from the pending list and a confirmation message is shown

**Given** there are no pending requests
**When** the page loads
**Then** an empty state message is displayed (e.g., "No pending leave requests")

**Given** the dashboard is rendered on a mobile viewport (375px wide)
**When** the approve and reject buttons are displayed
**Then** both are fully tappable and functional on a small screen (mobile-first priority per PRD)

**Given** the approve and reject buttons are rendered
**When** the page is inspected
**Then** both buttons have accessible labels (`aria-label` or visible text) — no icon-only buttons without labels (NFR13)

## Epic 4: Email Notifications

All parties receive automated email notifications at every stage of the leave workflow. After this epic: the system is feature-complete — employees and managers receive emails on submit, approve, and reject via a configurable driver switchable through `.env` only, with notification failures never blocking the core workflow.

### Story 4.1: Leave Notification Classes & Mail Configuration

As a developer,
I want three Laravel Notification classes created and the mail driver configured via `.env`,
So that email content is defined and the delivery mechanism is switchable without code changes.

**Acceptance Criteria:**

**Given** the notification classes are created
**When** `LeaveRequestSubmitted`, `LeaveRequestApproved`, and `LeaveRequestRejected` are inspected
**Then** each extends Laravel's `Notification` class and implements `toMail()`
**And** each email contains: employee name, leave type name, start date, end date, and current status (FR28)
**And** `LeaveRequestRejected` includes the manager's `rejection_reason` in the email body when it is not null (FR26)

**Given** the mail configuration is set up
**When** `MAIL_MAILER=log` is set in `.env`
**Then** all notification emails are written to `storage/logs/laravel.log` instead of being sent (zero external dependency for local dev)

**Given** `MAIL_MAILER=smtp` with valid Mailtrap credentials is set in `.env`
**When** a notification is triggered
**Then** the email is delivered to the Mailtrap inbox with the correct content (NFR17)

**Given** the mail driver is switched between `log`, `smtp`, or `mailtrap`
**When** only `.env` values are changed (no source code changes)
**Then** the correct driver is used for all subsequent notifications (NFR18)

### Story 4.2: Notification Dispatch Integration

As a user (employee or manager),
I want to receive an automated email at every stage of the leave workflow,
So that I am informed of every status change without having to check the system.

**Acceptance Criteria:**

**Given** an employee submits a leave request
**When** `LeaveRequestService::submit()` completes successfully
**Then** a `LeaveRequestSubmitted` notification is dispatched to the employee (FR24)
**And** a `LeaveRequestSubmitted` notification is dispatched to the employee's manager (FR27)
**And** both dispatches happen after the leave request is persisted — not inside a transaction

**Given** a manager approves a leave request
**When** `LeaveRequestService::approve()` commits its database transaction
**Then** a `LeaveRequestApproved` notification is dispatched to the employee (FR25)
**And** the dispatch happens after `DB::commit()` — never inside the transaction block

**Given** a manager rejects a leave request
**When** `LeaveRequestService::reject()` completes successfully
**Then** a `LeaveRequestRejected` notification is dispatched to the employee, including the rejection reason if provided (FR26)

**Given** the mail driver is misconfigured or the mail server is unreachable
**When** a notification dispatch throws an exception
**Then** the leave request submission or approval/rejection HTTP response is still returned successfully (NFR12)
**And** the notification failure does not roll back the leave request status or balance change

**Given** the queue driver is set to `sync` (MVP default)
**When** a notification is dispatched
**Then** the email is sent synchronously within the same request cycle (no separate worker process needed)
