# Design: Story 1.2 — Database Schema & Seed Data

**Date:** 2026-05-18
**Story:** 1.2 — Database Schema & Seed Data
**Status:** Approved

## Overview

Implement the complete database schema for the Mini Leave Management System and populate it with realistic seed data. All subsequent stories depend on this schema being stable and the seed data being present.

Running `php artisan migrate --seed` must produce four tables and a working dataset of three users, two leave types, and four leave balance records.

## Migrations

Four migrations total. One modified in place, three new.

### 1. Modify existing `users` migration

**File:** `database/migrations/0001_01_01_000000_create_users_table.php`

Add two columns to the existing `Schema::create('users', ...)` block:

- `role` — enum(`employee`, `manager`), default `employee`, not nullable
- `manager_id` — unsigned bigint, nullable, foreign key → `users.id` with `nullOnDelete()`

The `role` default ensures the existing Laravel scaffold (User factory, etc.) does not break. `manager_id` is nullable so the manager record can be inserted before employees reference it.

Note: `manager_id` is a self-referential FK on the same table. Define it with `$table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete()` after the `id()` column — Laravel wraps the entire `Schema::create` block in deferred FK checking, so forward-references on the same table resolve correctly.

### 2. New: `create_leave_types_table`

**Columns:** `id`, `name` (string, unique), `timestamps`

Simple lookup table. The unique constraint on `name` prevents duplicate leave type entries.

### 3. New: `create_leave_balances_table`

**Columns:** `id`, `user_id` (FK → users, cascadeOnDelete), `leave_type_id` (FK → leave_types, cascadeOnDelete), `balance` (unsignedInteger), `timestamps`

**Constraint:** unique on `(user_id, leave_type_id)` — one balance record per employee per leave type.

### 4. New: `create_leave_requests_table`

**Columns:** `id`, `user_id` (FK → users, cascadeOnDelete), `leave_type_id` (FK → leave_types, cascadeOnDelete), `start_date` (date), `end_date` (date), `days_requested` (unsignedInteger), `status` (enum: `pending`/`approved`/`rejected`, default `pending`), `reason` (text, nullable), `rejection_reason` (text, nullable), `timestamps`

Migration run order is guaranteed by file timestamps — all new files are dated after the existing scaffold migrations.

## Seeders

Three seeder classes plus an updated `DatabaseSeeder`. Call order in `DatabaseSeeder`:

```
LeaveTypeSeeder → UserSeeder → LeaveBalanceSeeder
```

This order is mandatory: `leave_types` must exist before `leave_balances` references them, and `users` must exist before `leave_balances` references them.

### LeaveTypeSeeder

Inserts two records using `firstOrCreate` (idempotent — safe to re-run):

| name    |
|---------|
| Casual  |
| Sick    |

### UserSeeder

Creates three users with `Hash::make('password')` for all passwords:

| name  | email              | role     | manager_id  |
|-------|--------------------|----------|-------------|
| Alice | alice@example.com  | manager  | null        |
| Bob   | bob@example.com    | employee | alice's id  |
| Carol | carol@example.com  | employee | alice's id  |

### LeaveBalanceSeeder

Resolves Alice's employees (Bob, Carol) and both leave types by name, then inserts four records:

| user  | leave type | balance |
|-------|------------|---------|
| Bob   | Casual     | 12      |
| Bob   | Sick       | 10      |
| Carol | Casual     | 12      |
| Carol | Sick       | 10      |

### DatabaseSeeder

Replaces the current stub. Calls all three seeders in dependency order via `$this->call([...])`.

## Models

Four Eloquent models — kept thin for this story. No relationships or scopes added here; those are introduced in later stories as features require them.

| Model        | File                         | `$fillable`                                                                                  |
|--------------|------------------------------|----------------------------------------------------------------------------------------------|
| `User`       | `app/Models/User.php`        | Add `role`, `manager_id` to existing fillable array                                          |
| `LeaveType`  | `app/Models/LeaveType.php`   | `['name']`                                                                                   |
| `LeaveBalance` | `app/Models/LeaveBalance.php` | `['user_id', 'leave_type_id', 'balance']`                                                 |
| `LeaveRequest` | `app/Models/LeaveRequest.php` | `['user_id', 'leave_type_id', 'start_date', 'end_date', 'days_requested', 'status', 'reason', 'rejection_reason']` |

All models live in `app/Models/`. No factories are created for this story.

## Acceptance Criteria Mapping

| AC | Design element |
|----|----------------|
| `migrate --seed` creates four tables in order | Migration timestamps guarantee run order |
| `users` has `role` enum + nullable `manager_id` FK | Modified in existing users migration |
| `leave_balances` has unique constraint on `(user_id, leave_type_id)` | Explicit `unique(['user_id', 'leave_type_id'])` in migration |
| ≥1 manager, ≥2 employees with `manager_id` set | UserSeeder: Alice (manager), Bob + Carol (employees) |
| Two leave types: Casual and Sick | LeaveTypeSeeder |
| Each employee has one balance record per leave type, non-zero | LeaveBalanceSeeder: 12 Casual / 10 Sick per employee |
| All seeded passwords are bcrypt hashes | `Hash::make('password')` in UserSeeder |

## Out of Scope

- Model relationships (belongsTo, hasMany) — added in later stories as features require them
- Model factories — not needed for a fixed seed dataset
- `leave_requests` seed data — table is created but not seeded; Story 2.2 covers request submission
- Any API endpoints — Story 1.3+
