# Logout & User Info in Admin Sidebar — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the admin sidebar logout button functional and show the logged-in user's real name and role.

**Architecture:** Add a standard Laravel `POST /logout` route (auth group) with a `logout()` method in `LoginController`; replace the sidebar's hardcoded profile block and dead `<a href="#">` with Blade expressions from `auth()->user()` and a CSRF-protected form.

**Tech Stack:** Laravel 13, Blade, PHPUnit feature tests.

**Spec:** Design agreed in conversation (2026-12-04): approach 1 — POST `/logout` + form.

## Global Constraints

- Logout must be `POST` with `@csrf` (never GET).
- After logout: `Auth::logout()`, session invalidate, CSRF token regenerate, redirect `route('login')`.
- Sidebar profile shows: `auth()->user()->name`, `auth()->user()->role->label()`, initials = first letters of up to first two name words (uppercase).
- Sidebar only renders inside `layouts/dashboard` (behind `auth` + `role` middleware) — no null-user guard needed.
- Style: follow existing Blade/Tailwind token classes; no new dependencies.
- Pint must pass: `vendor/bin/pint --test`.

## Review Focus

- Guest hitting `POST /logout` → redirected to login, no error. Covered in Task 1 test.
- Logged-in user hitting `POST /logout` → session actually invalidated (subsequent `/dashboard` redirects to login). Covered in Task 1 test.
- Sidebar shows real name/role/initials for a logged-in admin. Covered in Task 2 test.
- CSRF missing on logout form → rejected (form uses `@csrf`; enforced by framework).
- Role label uses enum `label()` (Indonesian), not raw value. Covered in Task 2 test.

---

### Task 1: Logout route + controller + test

**Files:**
- Modify: `routes/web.php` (inside existing auth group, line ~22-31)
- Modify: `app/Http/Controllers/LoginController.php`
- Create: `tests/Feature/LogoutTest.php`

**Interfaces:**
- Produces: `POST /logout` named `logout`; `LoginController::logout()` → `RedirectResponse` to `route('login')`.

- [ ] **Step 1: Write the failing test**

`tests/Feature/LogoutTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_redirect_ke_login(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/LogoutTest.php`
Expected: FAIL (404 / route not defined)

- [ ] **Step 3: Implement route + `LoginController::logout()`**

In `routes/web.php`, inside the existing `Route::middleware(['auth', ...])` group:

```php
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
```

In `LoginController`:

```php
public function logout(Request $request)
{
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/LogoutTest.php`
Expected: PASS (2 tests)

- [ ] **Step 5: Commit**

```bash
git add routes/web.php app/Http/Controllers/LoginController.php tests/Feature/LogoutTest.php
git commit -m "feat: add logout route and controller"
```

### Task 2: Sidebar shows real user + logout form

**Files:**
- Modify: `resources/views/partials/dashboard-admin/sidebar.blade.php:25-42`
- Test: append to `tests/Feature/LogoutTest.php` (or reuse DashboardTest pattern)

**Interfaces:**
- Consumes: `logout` route name (Task 1), `auth()->user()->name`, `->role->label()`.

- [ ] **Step 1: Write the failing test**

```php
public function test_sidebar_menampilkan_nama_dan_role_user(): void
{
    $user = User::factory()->admin()->create(['name' => 'Budi Santoso']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertSee('Budi Santoso')
        ->assertSee('Admin')
        ->assertSee(route('logout'), false);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/LogoutTest.php`
Expected: FAIL on `assertSee('Budi Santoso')`

- [ ] **Step 3: Replace profile block + logout link in sidebar**

Replace lines 25–42 with:

```blade
@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->join('');
@endphp

<!-- Footer / User Profile & Logout -->
<div class="flex flex-col gap-space-md pt-space-lg bg-surface">
    <div class="p-space-md bg-surface-container-low rounded-2xl flex items-center gap-space-md">
        <div
            class="w-9 h-9 rounded-full bg-surface flex items-center justify-center text-text-primary shadow-sm font-label-sm text-label-sm font-semibold">
            {{ $initials }}</div>
        <div class="flex flex-col min-w-0 flex-1">
            <span class="font-label-md text-label-md text-text-primary truncate">{{ $user->name }}</span>
            <span class="font-label-xs text-label-xs text-text-secondary truncate">{{ $user->role->label() }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
            class="w-full flex items-center gap-space-md px-space-lg py-space-sm rounded-full font-label-md text-label-md text-status-danger hover:bg-error-container hover:text-on-error-container transition-all duration-150">
            <span class="material-symbols-outlined text-[18px]">logout</span>
            <span>Keluar Portal</span>
        </button>
    </form>
</div>
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/LogoutTest.php`
Expected: PASS (3 tests)

- [ ] **Step 5: Full suite + lint**

Run: `composer test` and `vendor/bin/pint --test`
Expected: all green, Pint clean.

- [ ] **Step 6: Commit**

```bash
git add resources/views/partials/dashboard-admin/sidebar.blade.php tests/Feature/LogoutTest.php
git commit -m "feat: show logged-in user name and role in sidebar with working logout"
```
