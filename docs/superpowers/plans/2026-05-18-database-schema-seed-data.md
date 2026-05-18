# Database Schema & Seed Data Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Create four database migrations, three thin Eloquent models, three seeders, and a DatabaseSeederTest that verifies the complete seeded dataset.

**Architecture:** Modify the existing `users` migration in place (project is greenfield — `migrate:fresh` resets cleanly). Add three new migrations in dependency order: `leave_types` → `leave_balances` → `leave_requests`. Three seeder classes are called in dependency order from `DatabaseSeeder`. Tests use Laravel's SQLite in-memory driver (configured in `phpunit.xml`) — no Docker required for the test suite.

**Tech Stack:** Laravel 13, PHP 8.3, MySQL 8 (prod), SQLite in-memory (tests), PHPUnit, Eloquent ORM

---

## File Map

| Action | File |
|--------|------|
| Modify | `database/migrations/0001_01_01_000000_create_users_table.php` |
| Modify | `app/Models/User.php` |
| Create | `database/migrations/2026_05_18_000001_create_leave_types_table.php` |
| Create | `app/Models/LeaveType.php` |
| Create | `database/migrations/2026_05_18_000002_create_leave_balances_table.php` |
| Create | `app/Models/LeaveBalance.php` |
| Create | `database/migrations/2026_05_18_000003_create_leave_requests_table.php` |
| Create | `app/Models/LeaveRequest.php` |
| Create | `database/seeders/LeaveTypeSeeder.php` |
| Create | `database/seeders/UserSeeder.php` |
| Create | `database/seeders/LeaveBalanceSeeder.php` |
| Modify | `database/seeders/DatabaseSeeder.php` |
| Create | `tests/Feature/DatabaseSeederTest.php` |

All paths are relative to `leave-management/leave-management-api/`.
All commands run inside the Docker `app` container: `docker compose exec app <command>` from `leave-management/`.

---

## Task 1: Write the Failing Test (TDD)

**Files:**
- Create: `tests/Feature/DatabaseSeederTest.php`

- [ ] **Step 1.1: Create the test file**

```php
<?php

namespace Tests\Feature;

use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_seeds_three_users(): void
    {
        $this->assertDatabaseCount('users', 3);
    }

    public function test_seeds_one_manager_and_two_employees(): void
    {
        $this->assertEquals(1, User::where('role', 'manager')->count());
        $this->assertEquals(2, User::where('role', 'employee')->count());
    }

    public function test_employees_are_assigned_to_manager(): void
    {
        $manager = User::where('role', 'manager')->first();
        $employees = User::where('role', 'employee')->get();

        foreach ($employees as $employee) {
            $this->assertEquals($manager->id, $employee->manager_id);
        }
    }

    public function test_seeds_two_leave_types(): void
    {
        $this->assertDatabaseCount('leave_types', 2);
        $this->assertDatabaseHas('leave_types', ['name' => 'Casual']);
        $this->assertDatabaseHas('leave_types', ['name' => 'Sick']);
    }

    public function test_seeds_four_leave_balance_records(): void
    {
        $this->assertDatabaseCount('leave_balances', 4);
    }

    public function test_each_employee_has_12_casual_days(): void
    {
        $casual = LeaveType::where('name', 'Casual')->first();
        $employees = User::where('role', 'employee')->get();

        foreach ($employees as $employee) {
            $balance = LeaveBalance::where('user_id', $employee->id)
                ->where('leave_type_id', $casual->id)
                ->firstOrFail();

            $this->assertEquals(12, $balance->balance);
        }
    }

    public function test_each_employee_has_10_sick_days(): void
    {
        $sick = LeaveType::where('name', 'Sick')->first();
        $employees = User::where('role', 'employee')->get();

        foreach ($employees as $employee) {
            $balance = LeaveBalance::where('user_id', $employee->id)
                ->where('leave_type_id', $sick->id)
                ->firstOrFail();

            $this->assertEquals(10, $balance->balance);
        }
    }

    public function test_passwords_are_bcrypt_hashed(): void
    {
        foreach (User::all() as $user) {
            $this->assertStringStartsWith('$2y$', $user->password);
            $this->assertNotEquals('password', $user->password);
        }
    }
}
```

- [ ] **Step 1.2: Run test — expect failure (models and tables don't exist yet)**

```bash
docker compose exec app php artisan test --filter=DatabaseSeederTest
```

Expected: Fatal error — `App\Models\LeaveType`, `App\Models\LeaveBalance` not found. This is the correct red state.

---

## Task 2: Update Users Migration & User Model

**Files:**
- Modify: `database/migrations/0001_01_01_000000_create_users_table.php`
- Modify: `app/Models/User.php`

- [ ] **Step 2.1: Replace the users migration**

Replace the entire contents of `database/migrations/0001_01_01_000000_create_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['employee', 'manager'])->default('employee');
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
```

Note: `manager_id` is a self-referential FK. MySQL and SQLite both handle this within `Schema::create` — Laravel defers FK resolution until after the table is created.

- [ ] **Step 2.2: Update the User model to allow mass-assigning role and manager_id**

Replace the `#[Fillable]` line in `app/Models/User.php`:

```php
#[Fillable(['name', 'email', 'password', 'role', 'manager_id'])]
```

Full file for reference:

```php
<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'manager_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
```

- [ ] **Step 2.3: Commit**

```bash
git add database/migrations/0001_01_01_000000_create_users_table.php app/Models/User.php
git commit -m "feat: add role and manager_id to users migration and model"
```

---

## Task 3: Create leave_types Migration & Model

**Files:**
- Create: `database/migrations/2026_05_18_000001_create_leave_types_table.php`
- Create: `app/Models/LeaveType.php`

- [ ] **Step 3.1: Create the leave_types migration**

Create `database/migrations/2026_05_18_000001_create_leave_types_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
```

- [ ] **Step 3.2: Create the LeaveType model**

Create `app/Models/LeaveType.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $fillable = ['name'];
}
```

- [ ] **Step 3.3: Commit**

```bash
git add database/migrations/2026_05_18_000001_create_leave_types_table.php app/Models/LeaveType.php
git commit -m "feat: add leave_types migration and model"
```

---

## Task 4: Create leave_balances Migration & Model

**Files:**
- Create: `database/migrations/2026_05_18_000002_create_leave_balances_table.php`
- Create: `app/Models/LeaveBalance.php`

- [ ] **Step 4.1: Create the leave_balances migration**

Create `database/migrations/2026_05_18_000002_create_leave_balances_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->unsignedInteger('balance');
            $table->timestamps();

            $table->unique(['user_id', 'leave_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
```

- [ ] **Step 4.2: Create the LeaveBalance model**

Create `app/Models/LeaveBalance.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $fillable = ['user_id', 'leave_type_id', 'balance'];
}
```

- [ ] **Step 4.3: Commit**

```bash
git add database/migrations/2026_05_18_000002_create_leave_balances_table.php app/Models/LeaveBalance.php
git commit -m "feat: add leave_balances migration and model"
```

---

## Task 5: Create leave_requests Migration & Model

**Files:**
- Create: `database/migrations/2026_05_18_000003_create_leave_requests_table.php`
- Create: `app/Models/LeaveRequest.php`

- [ ] **Step 5.1: Create the leave_requests migration**

Create `database/migrations/2026_05_18_000003_create_leave_requests_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('days_requested');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('reason')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
```

- [ ] **Step 5.2: Create the LeaveRequest model**

Create `app/Models/LeaveRequest.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    protected $fillable = [
        'user_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'days_requested',
        'status',
        'reason',
        'rejection_reason',
    ];
}
```

- [ ] **Step 5.3: Commit**

```bash
git add database/migrations/2026_05_18_000003_create_leave_requests_table.php app/Models/LeaveRequest.php
git commit -m "feat: add leave_requests migration and model"
```

---

## Task 6: Create Seeders & Update DatabaseSeeder

**Files:**
- Create: `database/seeders/LeaveTypeSeeder.php`
- Create: `database/seeders/UserSeeder.php`
- Create: `database/seeders/LeaveBalanceSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`

- [ ] **Step 6.1: Create LeaveTypeSeeder**

Create `database/seeders/LeaveTypeSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        LeaveType::firstOrCreate(['name' => 'Casual']);
        LeaveType::firstOrCreate(['name' => 'Sick']);
    }
}
```

- [ ] **Step 6.2: Create UserSeeder**

Create `database/seeders/UserSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $alice = User::create([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'password',
            'role' => 'manager',
            'manager_id' => null,
        ]);

        User::create([
            'name' => 'Bob',
            'email' => 'bob@example.com',
            'password' => 'password',
            'role' => 'employee',
            'manager_id' => $alice->id,
        ]);

        User::create([
            'name' => 'Carol',
            'email' => 'carol@example.com',
            'password' => 'password',
            'role' => 'employee',
            'manager_id' => $alice->id,
        ]);
    }
}
```

Note: The `User` model has a `'password' => 'hashed'` cast which automatically bcrypt-hashes the plaintext `'password'` string on `create()`. No explicit `Hash::make()` is needed.

- [ ] **Step 6.3: Create LeaveBalanceSeeder**

Create `database/seeders/LeaveBalanceSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Database\Seeder;

class LeaveBalanceSeeder extends Seeder
{
    public function run(): void
    {
        $casual = LeaveType::where('name', 'Casual')->firstOrFail();
        $sick = LeaveType::where('name', 'Sick')->firstOrFail();
        $employees = User::where('role', 'employee')->get();

        foreach ($employees as $employee) {
            LeaveBalance::create([
                'user_id' => $employee->id,
                'leave_type_id' => $casual->id,
                'balance' => 12,
            ]);

            LeaveBalance::create([
                'user_id' => $employee->id,
                'leave_type_id' => $sick->id,
                'balance' => 10,
            ]);
        }
    }
}
```

- [ ] **Step 6.4: Replace DatabaseSeeder**

Replace the entire contents of `database/seeders/DatabaseSeeder.php`:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LeaveTypeSeeder::class,
            UserSeeder::class,
            LeaveBalanceSeeder::class,
        ]);
    }
}
```

- [ ] **Step 6.5: Commit**

```bash
git add database/seeders/
git commit -m "feat: add LeaveTypeSeeder, UserSeeder, LeaveBalanceSeeder and wire DatabaseSeeder"
```

---

## Task 7: Run Tests — Expect All Green

- [ ] **Step 7.1: Run the seeder test suite**

```bash
docker compose exec app php artisan test --filter=DatabaseSeederTest
```

Expected output:
```
PASS  Tests\Feature\DatabaseSeederTest
✓ seeds three users
✓ seeds one manager and two employees
✓ employees are assigned to manager
✓ seeds two leave types
✓ seeds four leave balance records
✓ each employee has 12 casual days
✓ each employee has 10 sick days
✓ passwords are bcrypt hashed

Tests: 8 passed
```

- [ ] **Step 7.2: Run the full test suite to confirm no regressions**

```bash
docker compose exec app php artisan test
```

Expected: all tests pass (including existing `ExampleTest`).

---

## Task 8: Verify in Docker Against Real MySQL

These steps confirm the migrations and seeders work against the actual MySQL 8 database (not just SQLite in-memory).

- [ ] **Step 8.1: Reset the database and run all migrations with seed**

```bash
docker compose exec app php artisan migrate:fresh --seed
```

Expected output ends with:
```
INFO  Seeding database.
Database\Seeders\LeaveTypeSeeder ....... RUNNING
Database\Seeders\LeaveTypeSeeder ....... DONE
Database\Seeders\UserSeeder ............ RUNNING
Database\Seeders\UserSeeder ............ DONE
Database\Seeders\LeaveBalanceSeeder .... RUNNING
Database\Seeders\LeaveBalanceSeeder .... DONE
```

- [ ] **Step 8.2: Verify seeded data via MySQL**

```bash
docker compose exec db mysql -uleave_user -pleave_password leave_management \
  -e "SELECT name, email, role, manager_id FROM users;"
```

Expected:
```
+-------+-------------------+----------+------------+
| name  | email             | role     | manager_id |
+-------+-------------------+----------+------------+
| Alice | alice@example.com | manager  |       NULL |
| Bob   | bob@example.com   | employee |          1 |
| Carol | carol@example.com | employee |          1 |
+-------+-------------------+----------+------------+
```

- [ ] **Step 8.3: Verify leave types and balances**

```bash
docker compose exec db mysql -uleave_user -pleave_password leave_management \
  -e "SELECT * FROM leave_types; SELECT u.name, lt.name AS leave_type, lb.balance FROM leave_balances lb JOIN users u ON u.id=lb.user_id JOIN leave_types lt ON lt.id=lb.leave_type_id;"
```

Expected leave_types: 2 rows (Casual, Sick).
Expected balances: 4 rows — Bob Casual 12, Bob Sick 10, Carol Casual 12, Carol Sick 10.

---

## Task 9: Final Commit

- [ ] **Step 9.1: Commit the test file**

```bash
git add tests/Feature/DatabaseSeederTest.php
git commit -m "test: add DatabaseSeederTest verifying schema and seed data"
```

- [ ] **Step 9.2: Confirm clean git status**

```bash
git status
```

Expected: `nothing to commit, working tree clean`
