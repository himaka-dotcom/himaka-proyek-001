# Sidebar Rapi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Buat sidebar admin lebih rapi di kode dan lebih enak dilihat tanpa mengubah route, menu, logout, layout halaman, atau styling global.

**Architecture:** Gunakan **Pendekatan A**. Satu production file yang diubah: `resources/views/partials/dashboard-admin/sidebar.blade.php`. Markup dipisah per baris, class dasar dan state aktif konsisten, layout internal scroll/footer dipertahankan. Tidak membuat komponen Blade baru, nav array, CSS file, dependency, atau perubahan `layouts.dashboard` / `portal.css`.

**Tech Stack:** Laravel 13, PHP ^8.3, Blade, Tailwind CSS v4 token dari `resources/css/portal.css`, Material Symbols, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-30-sidebar-rapi-design.md`

## Global Constraints

- Production scope hanya `resources/views/partials/dashboard-admin/sidebar.blade.php`; test scope `tests/Feature/SidebarTest.php`.
- Pertahankan empat menu existing: `Dashboard`, `Pesanan`, `Stok & Jenis Kertas`, `Keuangan`.
- Pertahankan named route `dashboard`, `pesanan`, `stok`, `keuangan` dan ikon existing `grid_view`, `receipt_long`, `layers`, `account_balance_wallet`.
- Jangan mengubah route definitions, controllers, `layouts.dashboard`, `portal.css`, atau `portal.js`.
- Jangan menambah dependency, komponen baru, CSS file, nav array, mobile navigation, dark mode, atau auth behavior.
- State aktif tetap `aria-current="page"` plus class visual; pakai `request()->routeIs(...)`.
- Logout tetap `Keluar Portal`, `href="#"`, tidak diarahkan ke route baru.
- Hapus `data-path` dari sidebar karena tidak ada JS project yang membacanya.
- Brand ditulis `HIMAKA`; hapus `HIMACHA`, `&gt;&lt;`, dan `&nbsp;` pada brand.
- Pakai token existing (`surface`, `text-primary`, `text-secondary`, `text-tertiary`, `surface-container-low`, `border-subtle`, `status-danger`, `error-container`, `on-error-container`, spacing `space-*`), bukan warna hardcoded.
- Pertahankan `w-72`, fixed sidebar, `z-50`, icon Material Symbols, footer profile `AP`, `Admin Piket`, `Lab HIMAKA`.
- Tidak memakai `pint` sebagai formatter untuk Blade; `vendor/bin/pint --test` hanya menjaga PHP test dan project PHP tetap valid.

## Review Focus

1. `/dashboard` menampilkan `Dashboard` aktif dan tidak membuat menu lain aktif; test `test_each_navigation_item_is_marked_current_on_its_own_route` dengan `/dashboard` + `dashboard`.
2. `/pesanan` menampilkan `Pesanan` aktif dan route `pesanan` tidak berubah; test sama + `/pesanan` + `pesanan`.
3. `/stok` menampilkan `Stok & Jenis Kertas` aktif, `aria-current="page"`, route `stok`, dan tidak lagi memakai `data-path="stok-dan-jenis-kertas"`; test `test_stok_uses_the_real_route_for_active_state_and_cleanup`.
4. `/keuangan` menampilkan `Keuangan` aktif dan route `keuangan` tidak berubah; test sama + `/keuangan` + `keuangan`.
5. Keyboard/focus, scroll, footer, dan long text: `focus-visible:*`, `overflow-y-auto`, `shrink-0`, `truncate`, `min-w-0`; verifikasi rendered page keyboard + viewport pendek, logout tidak tertimpa nav; tidak mengubah `href="#"`.

## File Structure

- Modify `resources/views/partials/dashboard-admin/sidebar.blade.php`: satu responsibility rendering sidebar; tidak menambah state server-side baru.
- Create `tests/Feature/SidebarTest.php`: render contract + regression aktif route + cleanup yang bisa diverifikasi tanpa visual snapshot.
- No other production/test files; this plan and its spec are documentation only.

---

### Task 1: Lock sidebar render contract before changing markup

**Files:**
- Create: `tests/Feature/SidebarTest.php`
- Modify: `resources/views/partials/dashboard-admin/sidebar.blade.php` (not yet; only in Task 2)

**Interfaces:**
- Consumes: Laravel named routes `dashboard`, `pesanan`, `stok`, `keuangan`; existing partial `partials.dashboard-admin.sidebar`.
- Produces: no production interface changes; tests pin rendered HTML contract for Task 2.

- [ ] **Step 1: Create `tests/Feature/SidebarTest.php` with `SidebarTest extends Tests\TestCase`.**

Add `test_stok_uses_the_real_route_for_active_state_and_cleanup`:
`$response = $this->get('/stok'); $response->assertOk();`
Assert see `href="'.route('stok').'"`, `aria-current="page"`, `Stok &amp; Jenis Kertas`, `HIMAKA`, and assert `substr_count($response->getContent(), 'aria-current="page"') === 1`.
Assert not see `data-path`, `HIMACHA`, `HIMACHA &gt;&lt;`, `data-path="stok-dan-jenis-kertas"`.
Assert `Keluar Portal` + `href="#"` remain.

Add `test_each_navigation_item_is_marked_current_on_its_own_route` data provider `navigationProvider` returning `/dashboard`+`dashboard`, `/pesanan`+`pesanan`, `/stok`+`stok`, `/keuangan`+`keuangan`.
For each `$this->get($path)->assertOk()`, assert `href="'.route($routeName).'"`, `aria-current="page"`, `substr_count(..., 'aria-current="page"') === 1`.
Add `test_sidebar_keeps_existing_navigation_and_footer_contract` on `/stok`, assert all four names, route hrefs, `HIMAKA`, `Admin Piket`, `Lab HIMAKA`, `AP`, `Keluar Portal`, `logout`, and `href="#"`; assert no `data-path`, no `HIMACHA`.

- [ ] **Step 2: Run test to verify current markup fails where expected.**

Run `php artisan test tests/Feature/SidebarTest.php`.
Expected: FAIL at least `data-path`, `HIMACHA`, or `data-path="stok-dan-jenis-kertas"`; do not change routes/tests to force green.

- [ ] **Step 3: Keep Task 1 test-only diff.**

Run `git diff -- tests/Feature/SidebarTest.php`.
Expected: only new test file; no production Blade changes yet.

### Task 2: Clean one Blade partial with minimal visual polish

**Files:**
- Modify: `resources/views/partials/dashboard-admin/sidebar.blade.php`
- Test: `tests/Feature/SidebarTest.php`

**Interfaces:**
- Consumes: tests from Task 1; existing route names; existing `portal.css` tokens.
- Produces: same rendered routes/labels/icons/footer; cleaner markup; no new Blade variables consumed elsewhere.

- [ ] **Step 1: Format markup without changing output contract.**

Format `<aside>`, brand, `<nav>`, each `<a>`, icon `<span>`, label `<span>`, footer, profile, logout across readable lines. Use double quotes for HTML attributes, single quotes for Blade PHP string args (`route('dashboard')`, `request()->routeIs('dashboard')`). Keep comments short; remove noisy generated comments only if not needed. Keep one production file.

- [ ] **Step 2: Extract shared nav classes inside the partial only.**

Use `@php` once before `<nav>` for `$navLinkBase`, `$navLinkActive`, `$navLinkInactive`, `$navIcon`. Do not create `$navItems` (not Pendekatan A), do not create component. Keep four explicit `<a>` entries. Use Blade `@class` or string concatenation consistently; output must still include base + active/inactive classes.

Suggested values:
`$navLinkBase = 'flex items-center gap-space-md px-space-lg py-space-md rounded-full font-label-md text-label-md transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-surface';`
`$navLinkActive = 'bg-text-primary text-surface shadow-sm';`
`$navLinkInactive = 'text-text-secondary hover:bg-surface-container-low hover:text-text-primary';`
`$navIcon = 'material-symbols-outlined text-[20px] shrink-0';`

- [ ] **Step 3: Use `request()->routeIs(...)` for all four menu items.**

`dashboard`, `pesanan`, `stok`, `keuangan`. Keep `@if(...) aria-current="page" @endif`. Remove `data-path` from nav and logout. Remove `data-active-classes` because `portal.js` does not read it.

- [ ] **Step 4: Apply small visual/layout polish in same file.**

On `<aside>`: keep `fixed left-0 top-0 bottom-0 w-72 z-50 bg-surface`, add `h-dvh border-r border-border-subtle`, `py-space-lg px-space-md`, keep focus not clipped by avoiding `overflow-hidden` on aside. Keep shadow optional existing `shadow-[0_1px_8px_rgba(0,0,0,0.04)]` or simplify to `border-r`; no hardcoded color if token exists.
Wrap brand/nav in `min-h-0 flex flex-1 flex-col`; `<nav>` gets `min-h-0 flex-1 overflow-y-auto pr-space-xs`; footer gets `shrink-0`. Keep brand `px-space-xs`, brand icon `shrink-0`, `HIMAKA`, `Admin Portal`. Use `rounded-xl`/existing `rounded-2xl`, no new dependency.
Keep `gap-space-xs`, `gap-space-md`, `px-space-lg`, `py-space-md`, `rounded-full`, `transition-colors`; add `min-h-11` only if needed for target size, no visual break. Add `aria-label="Navigasi admin"` to `<nav>`. Add `focus-visible` ring to logout matching nav. Keep logout `px-space-lg py-space-sm`, danger colors. Keep footer `pt-space-lg`, `p-space-md`, `rounded-2xl`, `truncate`, `min-w-0 flex-1`.
Do not add hardcoded font sizes except existing `text-[20px]` icon size; can use existing pattern.

- [ ] **Step 5: Run focused test.**

Run `php artisan test tests/Feature/SidebarTest.php`.
Expected PASS.

- [ ] **Step 6: Inspect diff.**

Run `git diff -- resources/views/partials/dashboard-admin/sidebar.blade.php tests/Feature/SidebarTest.php`.
Expected: one production Blade file + one new test; no other production changes.

### Task 3: Full verification and rendered visual check

**Files:**
- No additional changes expected; revert any unrelated edits.

**Interfaces:**
- Consumes Task 2 output; no new interface.

- [ ] **Step 1: Run PHP style check.**

Run `vendor/bin/pint --test`.
Expected PASS; if only new PHP test is flagged, run `vendor/bin/pint tests/Feature/SidebarTest.php`, then rerun `vendor/bin/pint --test`. Do not reformat unrelated Blade.

- [ ] **Step 2: Build frontend assets.**

Run `npm run build`.
Expected Vite build success; generated `public/build` changes are build artifacts, do not commit unless project already tracks rebuilt assets. No new dependency.

- [ ] **Step 3: Run full test suite.**

Run `composer test`.
Expected PASS (`config:clear` + phpunit).

- [ ] **Step 4: Check whitespace/diff.**

Run `git diff --check`.
Expected no whitespace errors. Run `git status --short`; review no unrelated files. Do not commit unless user asks.

- [ ] **Step 5: Rendered visual verification without changing code.**

Serve app with `php artisan serve`, open `/dashboard`, `/pesanan`, `/stok`, `/keuangan`. If browser tool available, screenshot desktop + short viewport. Check active state, `HIMAKA`, no `HIMACHA <>`, no overlap, nav scroll, footer visible, keyboard Tab shows focus ring, logout remains `href="#"`. This check does not add tests or require mobile implementation.

## Self-Review

- **Spec coverage:** Pendekatan A, one production file, no new nav array/component/CSS/dependency, route/menu/logout preserved, brand typo, unused `data-path`, visual polish, focus/scroll/footer, no mobile scope. All mapped to Tasks 1-3.
- **Step scan:** each step has one action and checkable output; no `TBD`; no full replacement Blade transcript; tests named and assertions specified.
- **Type consistency:** `$navLinkBase`, `$navLinkActive`, `$navLinkInactive`, `$navIcon` defined once and used only inside same partial; named routes unchanged; test names match.
- **Review Focus:** five risks listed; first four pinned to `test_each_navigation_item_is_marked_current_on_its_own_route`; Stok cleanup pinned to `test_stok_uses_the_real_route_for_active_state_and_cleanup`; fifth covered by generated classes + rendered keyboard/viewport check.
- **Proportion:** small single-partial change; plan includes one focused test and verification, not a redesign.
