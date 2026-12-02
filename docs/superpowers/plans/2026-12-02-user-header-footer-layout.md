# User Header & Footer Layout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Create a separate user-area Blade layout with header and footer based on `template.html`, without merging into landing or admin layouts.

**Architecture:** Add `layouts.user`, `user.partials.header`, and `user.partials.footer`. Reuse the existing Tailwind v4 `app.css`, Vite entries, Material Symbols font, and Blade `@yield('content')` convention; do not touch `layouts.landing`, `partials.landing.*`, `layouts.dashboard`, admin views, or route definitions.

**Tech Stack:** Laravel 13 Blade, Tailwind CSS v4, Vite, existing project design tokens. No new dependency.

**Spec:** `template.html`; user clarification: this is for `resources/views/user`, not landing/admin; output is plan only, no code yet.

## Global Constraints

- No implementation code in this step; this is a plan document only.
- Keep user area separate from landing (`layouts.landing`, `partials.landing.*`) and admin (`layouts.dashboard`, `partials.dashboard-admin.*`, `resources/views/admin`, `bendahara`, `superadmin`).
- User pages live under `resources/views/user`.
- No new routes, controllers, packages, or standalone CSS framework.
- Do not use `https://cdn.tailwindcss.com`; project uses `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
- Tailwind v3 template classes are converted to project Tailwind v4-compatible classes and existing tokens (`bg-surface-card`, `border-border-subtle`, `text-text-primary`, `text-text-secondary`, `text-text-muted`, `bg-text-primary`, `text-surface`, etc.).
- Do not change global landing/admin styling; if template colors are required exactly, scope any token additions to user layout rather than recoloring existing landing/admin.
- No invented cart backend, account route, or new navigation routes. Template `#` links remain non-navigational unless separate routes are requested.
- Branding is **HIMAKA**, not HIMAKA STORE. Subtitle from template: **LAB DIVISION**. Logo mark is `H`.
- Nav uses template labels for now: **Katalog Praktikum**, **Riwayat Pesanan**, **Panduan Format Lab**, **Helpdesk WA**. Use template `#` hrefs for now; do not create routes in this slice.
- Cart uses template markup for now: cart icon + badge `1`; no cart backend, no checkout route, no dynamic count.
- Load Plus Jakarta Sans and Material Symbols once in `layouts.user`.
- Do not rely on template inline scripts for header/footer; keep this slice static unless a later task requests interactivity.

## Review Focus

- Mobile viewport: header must not overlap content; nav is responsive and does not require hover-only access.
- Long labels/copy: footer links and location text wrap without breaking layout.
- User-area separation: no accidental `@include('partials.landing.*')`, no admin partial reuse, no `@extends('layouts.landing')`.
- Empty user pages: `user.detail-produk.index` and `user.checkout.index` must render header/footer even with minimal/empty content.
- Sticky header offset: `main` must account for header height; do not double-apply offsets inherited from landing.
- Existing user work in `resources/views/user` and unrelated dirty files must not be overwritten.

---

## File Structure

- Create `resources/views/layouts/user.blade.php`
  - Separate user shell.
  - `<html lang="id">`, head metadata, fonts, `@vite`, `@yield('title')`, `@yield('description')`.
  - Body: `@include('user.partials.header')`, `<main>@yield('content')</main>`, `@include('user.partials.footer')`, `@stack('scripts')`.
  - Keep `min-h-screen`, full-height main, safe body classes; no global changes to `layouts.landing`.
- Create `resources/views/user/partials/header.blade.php`
  - User-specific header copied structurally from `template.html`.
  - Optional announcement slot at top; if left empty, do not render an empty bar.
  - Sticky/top pill container: `max-w-5xl`, rounded full, translucent white, subtle border, shadow, backdrop blur.
  - Brand link with logo mark, uppercase title, short subtitle.
  - Responsive nav: `hidden md:flex` is not enough for accessibility; include minimal mobile disclosure only if already simple, otherwise keep mobile nav visible in a stacked layout. No new external menu library.
  - Right side actions from template: cart icon + badge `1`, and account icon if copied from template; use `#` for now; no invented cart backend/checkout route.
- Create `resources/views/user/partials/footer.blade.php`
  - White/surface background, top border, `max-w-7xl`, `py-12`, `grid-cols-2 md:grid-cols-4`, `gap-8`, bottom border, bottom bar.
  - Four columns as in `template.html`: brand/about; optional second column; operating schedule; physical pickup location.
  - Do not copy empty column in template unless intentionally reserving space; fill or omit to avoid blank cells.
  - Bottom bar: copyright + optional links.
- Modify `resources/views/user/detail-produk/index.blade.php`
  - Replace bare `<h1>Hello Word</h1>` with `@extends('layouts.user')` + `@section('content')`; preserve existing `<h1>` text inside content or keep minimal content.
- Modify `resources/views/user/checkout/index.blade.php`
  - Add `@extends('layouts.user')` + `@section('content')`; leave content empty/minimal; do not invent checkout form.
- Do not modify `routes/web.php`, `app/Http/Controllers/DetailProduk.php`, `resources/views/layouts/landing.blade.php`, `resources/views/partials/landing/*`, admin layouts/views, or `resources/css/app.css` in the minimal slice.
- Add no tests yet in plan-only step; verification commands are listed per task for when implementation starts.

---

### Task 1: Separate user layout shell

**Files:**
- Create: `resources/views/layouts/user.blade.php`
- Test: no new test file; verify with Blade rendering tests in Task 3.

**Interfaces:**
- Consumes: existing `@vite(['resources/css/app.css', 'resources/js/app.js'])`, `resources/views/user` pages.
- Produces: Blade layout name `layouts.user`; sections `title`, `description`, `content`; stack `scripts`; includes `user.partials.header` and `user.partials.footer`.

- [ ] **Step 1: Define shell contract**

Create `resources/views/layouts/user.blade.php` with separate user shell, `@yield('title', 'HIMAKA')`, `@yield('description', ...)`, `@yield('content')`, `@stack('scripts')`, `@include('user.partials.header')`, `@include('user.partials.footer')`.

- [ ] **Step 2: Keep landing/admin untouched**

Do not include `partials.landing.*`, `user.partials` only, no `layouts.dashboard`, no admin partials.

- [ ] **Step 3: Verify shell contract**

Run `php artisan test` and `npm run build`. Expected: no layout name errors, no Vite error, landing/admin tests still pass.

### Task 2: User header partial

**Files:**
- Create: `resources/views/user/partials/header.blade.php`
- Test: no new test file; verify rendering in Task 3.

**Interfaces:**
- Consumes: no invented routes; template `#` hrefs are used for now.
- Produces: `user.partials.header` Blade include.

- [ ] **Step 1: Structure header from template**

Use optional announcement slot; sticky pill header; brand; responsive nav; safe right-side actions. No inline JS from template.

- [ ] **Step 2: Map classes/tokens**

Convert `dark` -> project text/surface tokens; `borderSubtle` -> `border-border-subtle`; `muted` -> `text-text-muted`/`text-text-secondary`; white -> `bg-surface-card`; rounded pill -> `rounded-full`; `max-w-5xl`; `backdrop-blur-md`. No `tailwind.config` in Blade.

- [ ] **Step 3: Use template nav + cart for now**

Nav labels: Katalog Praktikum, Riwayat Pesanan, Panduan Format Lab, Helpdesk WA. Use `#` hrefs; no new routes. Cart icon + badge `1`; no backend/dynamic count.

- [ ] **Step 4: Verify header renders**

Render `user.detail-produk.index` via `/detail-produk`; expected HIMAKA header present once, template nav + cart visible, no landing header, no admin header, no 500.

### Task 3: User footer partial

**Files:**
- Create: `resources/views/user/partials/footer.blade.php`
- Test: no new test file; verify rendering in Task 4.

**Interfaces:**
- Consumes: static copy from `template.html` adapted to HIMAKA/HIMATIF; existing contact values only if already in project; no new contact endpoint.
- Produces: `user.partials.footer` Blade include.

- [ ] **Step 1: Structure footer from template**

White/surface, top border, `max-w-7xl`, `py-12`, responsive grid `grid-cols-2 md:grid-cols-4`, `gap-8`, `pb-10`, bottom `pt-6` bar.

- [ ] **Step 2: Fill columns**

Brand + about; optional links; operating schedule; physical pickup location. Do not copy empty template column; use `md:grid-cols-3` if only 3 columns or keep `md:grid-cols-4` with meaningful content.

- [ ] **Step 3: Keep safe links**

No `href="#"` invented navigation unless explicitly matching template placeholders; no new route names. Bottom links only if real routes exist.

- [ ] **Step 4: Verify footer renders**

Expected footer present once, no landing footer, no admin footer, no broken route.

### Task 4: Apply to existing user pages

**Files:**
- Modify: `resources/views/user/detail-produk/index.blade.php`
- Modify: `resources/views/user/checkout/index.blade.php`
- Test: no new test file; add a feature test only if behavior changes beyond layout.

**Interfaces:**
- Consumes: `layouts.user`.
- Produces: `user.detail-produk.index` and `user.checkout.index` extend `layouts.user`, not `layouts.landing`.

- [ ] **Step 1: Convert detail-produk**

`@extends('layouts.user')`, `@section('content')`, keep current harmless `<h1>Hello Word</h1>` inside content or replace copy later separately. Do not fix typo in this layout-only task unless requested.

- [ ] **Step 2: Convert checkout**

`@extends('layouts.user')`, `@section('content')`, no invented checkout fields. Empty content is acceptable for layout verification.

- [ ] **Step 3: Verify no merge**

Expected: `/detail-produk` has user header/footer only; landing `/beranda`, `/`, `/alur-pemesanan`, `/ketentuan-cod`, `/cek-status-tiket` still use `layouts.landing`; admin routes still use admin layouts.

### Task 5: Verification and scope check

**Files:**
- Test: existing `tests/Feature/ExampleTest.php`; no new test required for pure Blade static layout unless rendering behavior changes.

**Interfaces:**
- Consumes: Tasks 1-4.
- Produces: verified build/test/lint and no scope creep.

- [ ] **Step 1: Run tests**

Run `composer test`. Expected: existing tests pass; no landing/admin regressions.

- [ ] **Step 2: Build frontend**

Run `npm run build`. Expected: Tailwind v4 scans new Blade files; no CDN; no missing Vite entries.

- [ ] **Step 3: Lint PHP/Blade-adjacent PHP**

Run `vendor/bin/pint --test`. Expected: no formatting errors. Do not reformat unrelated dirty files.

- [ ] **Step 4: Verify rendered pages**

Manually or with `php artisan test` render `/detail-produk`, `/beranda`, `/alur-pemesanan`, `/ketentuan-cod`, `/cek-status-tiket`, `/login`, and one admin route. Expected: user pages use `layouts.user`; landing uses `layouts.landing`; admin uses admin layouts.

- [ ] **Step 5: Review diff**

`git diff -- resources/views/user resources/views/layouts`. Expected only new user layout/partials + two user page changes; no `routes`, no `partials/landing`, no admin, no global CSS changes.

---

## Self-Review

- **Spec coverage:** template header structure, footer structure, user-only area, no landing/admin merge, no code yet. Covered.
- **Step scan:** each step has one checkable result; no code blocks required for this plan-only request.
- **Type/name consistency:** `layouts.user`, `user.partials.header`, `user.partials.footer`, `@yield('content')`, `@section('content')`, `@stack('scripts')`.
- **Review Focus:** mobile, long copy, separation, empty pages, sticky offset, existing dirty files. Covered.
- **Proportion:** small change; minimal files; no abstraction beyond required separate user layout/partials.

## Open Confirmation

No implementation code is written. Branding is HIMAKA; nav labels and cart markup use `template.html` for now with `#` hrefs. No new routes or cart backend in this slice.
