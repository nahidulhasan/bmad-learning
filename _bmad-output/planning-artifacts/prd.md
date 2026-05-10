---
stepsCompleted: ['step-01-init', 'step-02-discovery', 'step-02b-vision', 'step-02c-executive-summary', 'step-03-success', 'step-04-journeys', 'step-05-domain', 'step-06-innovation', 'step-07-project-type', 'step-08-scoping', 'step-09-functional', 'step-10-nonfunctional', 'step-11-polish', 'step-12-complete']
releaseMode: phased
inputDocuments: []
workflowType: 'prd'
classification:
  projectType: web_app
  domain: general
  complexity: low
  projectContext: greenfield
---

# Product Requirements Document — Mini Leave Management System

**Author:** Nahidul
**Date:** 2026-05-10

## Executive Summary

A lightweight web-based leave management system for small teams replacing ad-hoc manual processes — WhatsApp messages, email chains, spreadsheets — with a structured, transparent workflow. The system eliminates approval delays, visibility gaps, and inaccurate balance tracking.

**Target Users:** Employees, managers, and HR administrators in small organizations (< 100 people) who need structured leave management without enterprise HRMS complexity.

**Core Problem:** Manual leave management produces three recurring failures: (1) requests get lost or delayed in informal channels, (2) neither employees nor managers have real-time visibility into who is off and when, (3) leave balances are tracked inconsistently or not at all.

**Solution:** A role-aware SPA where employees apply for leave and view their balance in real time, managers act on approval requests through a clean queue, and all parties receive automated email notifications at each workflow stage.

### What Makes This Special

This product occupies the gap between over-engineered enterprise HR suites and unstructured manual processes. Its differentiator is **simplicity with structure** — a clean, fast approval workflow requiring no training, no admin overhead, and no configuration complexity. Employees get instant balance visibility and status tracking. Managers get a single place to review and act on requests. The system imposes just enough process to eliminate coordination failures, nothing more.

**Core Insight:** Small teams need the smallest possible system that removes leave-tracking friction — not a scaled-down HRMS.

## Project Classification

| Attribute | Value |
|---|---|
| Project Type | Web Application (SPA) |
| Domain | HR / Workforce Management |
| Complexity | Low |
| Project Context | Greenfield |
| Purpose | Learning / Portfolio — BMAD structured development practice |

## Success Criteria

### User Success

- **Employee:** Can log in, apply for leave, and receive email confirmation within 60 seconds of submission
- **Employee:** Can view current leave balance and request status at any time without contacting HR or a manager
- **Manager:** Can view all pending leave requests in a single dashboard and approve or reject each with one click
- **Manager:** Dashboard is fully functional on mobile

### Business Success

- All 5 core features (login, apply leave, manager approval, leave balance, email notifications) are functional end-to-end
- At least 2 leave types (Casual, Sick) with independent balance tracking
- Leave request status trackable at each stage (Pending → Approved / Rejected)
- Project is a demonstrable portfolio artifact with clean, reviewable code

### Technical Success

- Clean, layered architecture with clear separation of concerns (API, business logic, data layer)
- Well-structured REST API with consistent request/response patterns
- Normalized relational database schema
- Dockerized setup — full stack starts with a single command
- Basic documentation covering setup, API endpoints, and data model
- Input validation and meaningful error handling at all system boundaries
- No data loss under normal operating conditions

### Measurable Outcomes

| Outcome | Target |
|---|---|
| Leave application to confirmation | ≤ 60 seconds |
| Manager approval action | 1 click from dashboard |
| Email delivery | Sent on every status change |
| Leave types at MVP | ≥ 2 (Casual, Sick) |
| Mobile usability | Manager dashboard functional on mobile |
| Deployment | Dockerized, single-command startup |

## Product Scope & Phased Development

### MVP Strategy

**Approach:** Problem-solving MVP — delivers the minimum complete workflow that replaces manual leave management for a small team. Every feature ships end-to-end or not at all.

**Resource:** Solo developer. Scope is deliberately lean — no admin panel, no complex configuration, no real-time features.

### Phase 1 — MVP Feature Set

**User Journeys Supported:** Employee happy path, employee edge case (balance validation / rejection), manager approval workflow.

**Must-Have Capabilities:**

| Capability | Notes |
|---|---|
| Employee authentication (login/logout) | Laravel Sanctum; no self-registration |
| Leave application form | Type selection (Casual/Sick), date range, optional reason |
| Leave balance display | Per leave type; shown on employee dashboard |
| Balance validation | Blocks submission if balance insufficient |
| Leave request status tracking | Pending → Approved / Rejected |
| Manager approval dashboard | Pending request queue; one-click approve/reject |
| Rejection reason field | Optional — manager may add a note |
| Email notifications | On submit, approve, reject; Mailtrap/log driver for dev |
| At least 2 leave types | Casual and Sick with independent balance tracking |
| Docker Compose setup | Laravel + Nginx + MySQL + optional Redis |

**Explicitly Out of Scope for MVP:**
- Admin panel / user management (database seeders used instead)
- Team leave calendar / visibility
- Multi-level approvals
- Real-time dashboard updates
- Cloud deployment

### Phase 2 — Growth Features

| Feature | Dependency |
|---|---|
| Leave calendar view (team visibility) | MVP complete |
| Team leave context on manager dashboard | MVP complete |
| Admin dashboard (user/balance management) | MVP complete |
| Leave reports (by employee, period, type) | Admin dashboard |
| Multi-level approval workflows | Admin dashboard |

### Phase 3 — Vision

- Slack / Microsoft Teams notification integration
- Mobile application (iOS and Android)
- Single Sign-On (SSO) integration
- Analytics dashboard with leave trends and insights
- Cloud deployment (DigitalOcean / AWS)

### Risk Mitigation

**Technical:**
- *Email delivery:* Mailtrap (dev) + Laravel log driver as fallback; no production SMTP dependency for portfolio.
- *Queue complexity:* Laravel sync queue driver acceptable for MVP; Redis/async deferred to Phase 2.
- *Auth:* Laravel Sanctum is well-documented for Vue SPA + Laravel — low risk.

**Resource:**
- *Scope creep:* MVP boundary is hard. Admin panel explicitly deferred; users and balances seeded.
- *Complexity:* Rejection reason is optional, keeping validation logic simple.

**Market:** Not applicable — learning/portfolio project.

**Deployment:** Docker Compose locally (MVP). Optional cloud deployment to DigitalOcean / AWS as portfolio enhancement post-MVP.

## User Journeys

### Journey 1: Employee — Applying for Leave (Happy Path)

**Persona:** Rahim, a mid-level developer at a 40-person software company. Leave requests currently go via WhatsApp to his manager, who sometimes misses them. Rahim never knows his remaining balance without asking HR.

**Opening Scene:** Monday morning. Rahim's daughter has a school event Friday. He needs the day off but dreads the usual back-and-forth — a message, a wait, a follow-up, and an ambiguous "ok."

**Rising Action:** Rahim logs in and sees his dashboard immediately: 8 casual days remaining, 10 sick days. He clicks "Apply Leave," selects "Casual," picks Friday, adds a brief note, and submits — under a minute total.

**Climax:** An email arrives: "Your leave request for May 15 (Casual) has been submitted and is pending approval." His dashboard shows "Pending." No follow-up needed.

**Resolution:** Tuesday afternoon: "Your leave request has been approved by Sarah (Engineering Manager)." Balance updates to 7 casual days. He attends the event with zero workplace anxiety.

**Capabilities Revealed:** Authentication, leave application form, leave type selection, date picking, balance display, status tracking, email on submit and approve.

---

### Journey 2: Employee — Insufficient Balance / Rejection (Edge Case)

**Persona:** Nadia, an accounts executive who has nearly exhausted her casual leave. She attempts to apply for 3 days with only 1 remaining.

**Opening Scene:** Nadia opens the system to apply for 3 casual days for a personal trip. She hasn't checked her balance recently.

**Rising Action:** She selects "Casual" and picks her 3-day range. The system shows immediately: "Insufficient casual leave balance. You have 1 day remaining." Submission is blocked.

**Climax:** Nadia adjusts — applies for 1 casual day and speaks to her manager about the remaining days separately.

**Resolution:** The 1-day request is submitted with a confirmation email. A separate request is rejected with a manager note: "Please discuss with HR for leave without pay options." The rejection email includes the note — Nadia knows exactly what to do next.

**Capabilities Revealed:** Balance validation before submission, inline error display, rejection with optional reason, email on rejection including manager's note.

---

### Journey 3: Manager — Reviewing and Approving Requests

**Persona:** Sarah, an engineering manager overseeing 12 developers. Leave requests currently arrive via WhatsApp; she tracks who's off in a spreadsheet that's almost always stale.

**Opening Scene:** Morning coffee. Sarah opens the system on her phone and sees 2 pending leave requests.

**Rising Action:** The manager dashboard shows two request cards — Rahim's Friday casual leave and a 3-day request for next week. Each card shows: employee name, leave type, dates, reason.

**Climax:** She taps "Approve" on Rahim's request. One tap, done. For the second request, she adds a note and taps "Reject."

**Resolution:** Both employees receive email notifications immediately. The dashboard clears the actioned requests. Zero WhatsApp messages sent.

**Capabilities Revealed:** Manager dashboard with pending queue, request detail view, one-click approve/reject, optional rejection reason, email triggered on action.

---

### Journey 4: Admin/HR — Managing the System (Phase 2)

**Persona:** Farhan, the HR manager. He needs to onboard new employees, configure leave balances, and review leave history.

**Opening Scene:** A new developer joins. Farhan needs to create her account, assign her manager, and set her annual leave entitlements before day one.

**Rising Action:** Farhan uses the admin panel to create a user, assign the "Employee" role, set her manager, and configure 12 casual / 14 sick days.

**Resolution:** The employee receives a welcome email with login credentials and sees her balance correctly set on day one. Farhan later pulls a quarterly leave report for workforce planning.

**Note:** Admin panel is a **Phase 2 feature**. For MVP, users and balances are created via database seeders.

**Capabilities Revealed (Phase 2):** User management, role assignment, leave balance configuration, leave history and reporting, welcome email on account creation.

---

### Journey Requirements Traceability

| Capability | Journey | Phase |
|---|---|---|
| Employee login/logout | 1, 2, 3, 4 | MVP |
| Leave application form (type, dates, reason) | 1, 2 | MVP |
| Leave balance display per type | 1, 2 | MVP |
| Balance validation before submission | 2 | MVP |
| Leave request status tracking | 1, 2 | MVP |
| Email notification on submit | 1 | MVP |
| Email notification on approval/rejection | 1, 2, 3 | MVP |
| Rejection reason (manager note) | 2, 3 | MVP |
| Manager dashboard with pending queue | 3 | MVP |
| One-click approve/reject | 3 | MVP |
| Team leave context per period | 3 | Phase 2 |
| Admin user management | 4 | Phase 2 |
| Leave balance configuration | 4 | Phase 2 |
| Leave reports | 4 | Phase 2 |

## Web Application Requirements

### Technical Stack

| Layer | Technology | Notes |
|---|---|---|
| Frontend | Vue.js 3 (SPA) | Client-side routing, Pinia state management |
| Backend API | Laravel | RESTful JSON API, Laravel Sanctum auth |
| Database | MySQL | Relational schema for users, leave types, requests, balances |
| Infrastructure | Docker Compose | Single-command startup |
| Email | Laravel Mail | SMTP; Mailtrap for dev, log driver as fallback |
| Caching / Queue | Redis (optional) | Queue driver for async email; sync driver acceptable for MVP |

### Browser Support

| Browser | Support |
|---|---|
| Chrome (latest 2) | Full |
| Firefox (latest 2) | Full |
| Edge (latest 2) | Full |
| Safari (latest 2) | Full |
| IE / Legacy | Not supported |

### Responsive Design

- All views: responsive, mobile-compatible (minimum 375px viewport)
- **Manager dashboard: mobile-first priority** — approve/reject fully functional on small screens
- CSS: Tailwind CSS or equivalent utility-first framework recommended

### Performance Targets

| Metric | Target |
|---|---|
| Initial SPA bundle load | ≤ 3 seconds (standard broadband) |
| API response time | ≤ 500ms (typical endpoints) |
| Leave application → confirmation email | ≤ 60 seconds end-to-end |
| Email delivery | Best-effort; async queued |

### Accessibility

- Semantic HTML5 (`<form>`, `<button>`, `<nav>`, `<main>`, `<label>`) throughout
- All form inputs have associated `<label>` elements
- Keyboard navigation supported (tab order, visible focus states)
- No icon-only interactive elements without `aria-label`
- Colour contrast sufficient for text and interactive elements
- WCAG 2.1 Level A minimum; Level AA where practical

### Implementation Notes

- **API:** RESTful conventions; consistent response envelope (`data`, `message`, `errors`)
- **Auth:** Laravel Sanctum — optimised for Vue SPA + Laravel
- **State:** Pinia (Vue 3 standard) for auth state and leave data
- **Docker services:** `app` (Laravel), `web` (Nginx), `db` (MySQL), `redis` (optional)
- **Config:** `.env`-driven; no hardcoded credentials or connection strings
- **SEO:** Not applicable — entire application is behind authentication

## Functional Requirements

### Authentication & Access Control

- **FR1:** A user can log in using their credentials
- **FR2:** An authenticated user can log out
- **FR3:** The system enforces role-based access — employees see employee views, managers see manager views
- **FR4:** Unauthenticated requests to protected routes redirect to the login page
- **FR5:** The system supports at least two roles: Employee and Manager

### Leave Application

- **FR6:** An employee can submit a leave request specifying leave type, date range, and an optional reason
- **FR7:** The system blocks submission when the employee's balance for the selected type is insufficient for the requested dates
- **FR8:** The system displays a specific message when submission is blocked due to insufficient balance
- **FR9:** All newly submitted leave requests receive a status of "Pending"
- **FR10:** An employee can view all their submitted leave requests with current status
- **FR11:** An employee can view the rejection reason when a request is rejected

### Leave Balance Management

- **FR12:** The system maintains independent leave balances per leave type for each employee
- **FR13:** An employee can view their current balance for each leave type
- **FR14:** The system supports at least two leave types: Casual and Sick
- **FR15:** The system deducts the correct number of days from the employee's balance upon approval
- **FR16:** The leave application form displays days requested alongside available balance before submission

### Manager Approval Workflow

- **FR17:** A manager can view a queue of all pending leave requests from their assigned employees
- **FR18:** A manager can view full request details: employee name, leave type, date range, reason
- **FR19:** A manager can approve a pending leave request
- **FR20:** A manager can reject a pending leave request
- **FR21:** A manager can optionally provide a written reason when rejecting a request
- **FR22:** The system updates request status to "Approved" or "Rejected" upon manager action
- **FR23:** A manager can only view and action requests from employees assigned to them

### Notifications

- **FR24:** The system sends an email to the employee when their leave request is submitted
- **FR25:** The system sends an email to the employee when their request is approved
- **FR26:** The system sends an email to the employee when their request is rejected, including the manager's reason if provided
- **FR27:** The system sends an email to the manager when a new request is submitted by one of their employees
- **FR28:** All email notifications include: employee name, leave type, requested dates, and current status

### System Setup & Data Management

- **FR29:** The system provides database seeders for initial users, roles, leave types, and leave balances
- **FR30:** The full application stack starts with a single `docker compose up` command
- **FR31:** All environment-specific configuration is managed via `.env` with no hardcoded values

## Non-Functional Requirements

### Performance

- **NFR1:** API endpoints respond within 500ms under normal load
- **NFR2:** Initial SPA bundle loads and renders within 3 seconds on a standard broadband connection
- **NFR3:** The end-to-end leave application flow (submit to confirmation email) completes within 60 seconds
- **NFR4:** The system handles up to 50 concurrent users without degraded response times

### Security

- **NFR5:** All API routes except `/login` require a valid authentication token; unauthenticated requests return HTTP 401
- **NFR6:** Role-based access control is enforced server-side — employees cannot access manager routes
- **NFR7:** Passwords are stored using bcrypt hashing
- **NFR8:** All client-server data transmission uses HTTPS in production
- **NFR9:** API responses never expose internal error details (stack traces, SQL errors)

### Reliability

- **NFR10:** Leave balance deductions and status updates are atomic — no partial updates that cause data inconsistency
- **NFR11:** Server-side validation returns structured, field-level error responses for invalid requests
- **NFR12:** Email notification failures do not cause leave request submission to fail — notifications are decoupled from core workflow

### Accessibility

- **NFR13:** All interactive elements are keyboard-navigable with visible focus states
- **NFR14:** All form inputs have programmatically associated labels
- **NFR15:** The application meets WCAG 2.1 Level A minimum; Level AA where practical
- **NFR16:** Leave request status is conveyed by text labels, not colour alone

### Integration

- **NFR17:** Email notifications use a configurable SMTP driver (Mailtrap for dev; production SMTP via `.env`)
- **NFR18:** Switching between email drivers (log, Mailtrap, SMTP) requires only `.env` changes — no code changes
