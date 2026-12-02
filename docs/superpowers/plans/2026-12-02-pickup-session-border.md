# Pickup Session Border Implementation Plan

**Goal:** Fix `Pilih Sesi Pengambilan *` so the active border moves between `Sesi Pagi` and `Sesi Siang`.

**Architecture:** Root cause is a static active border on `Sesi Pagi` plus no state synchronization. `name="pickup_session"` already makes the radio inputs mutually exclusive; only the visual border is not tied to `:checked`. No layout, route, backend, or component restructuring is needed.

**Tech Stack:** Laravel 13 Blade + Tailwind CSS v4. No new dependency.

**Spec:** `template.html` lines 261–285 + lines 486–498; current `resources/views/user/detail-produk/index.blade.php`; user report: border cannot move in `Pilih Sesi Pengambilan *`.

## Global Constraints

- Plan only in this step; no code is written.
- Do not merge with `layouts.landing` or admin; keep using `layouts.user`.
- No new route, controller, package, global CSS restructure, or form backend.
- Use project tokens: `border-text-primary`, `border-border-subtle`, `border-2`, `border`, not template `dark`/`borderSubtle`.
- Keep radio `name="pickup_session"`; `Sesi Pagi` remains `checked` initially.
- Keep `session-label` class if used.
- Do not change quantity, pickup location, product content, header, or footer.

## Review Focus

- Clicking `Sesi Siang` moves active border to `Sesi Siang` and removes it from `Sesi Pagi`.
- Clicking back to `Sesi Pagi` moves active border back.
- Initial state has active border on `Sesi Pagi`.
- Exactly one radio remains checked; no duplicate active borders.
- Keyboard radio navigation updates border the same as mouse click.
- Mobile `sm:grid-cols-2` layout is unaffected.

---

## Root Cause

`Sesi Pagi` has static `border-2 border-text-primary`, `Sesi Siang` has static `border border-border-subtle`, and neither `resources/js/app.js` nor `resources/css/app.css` updates those classes on radio `change`. The original `template.html` works because its inline script listens for `.session-label input[type="radio"]` `change`, clears active classes from all session labels, then adds active border to the selected label. Our converted Blade page omitted that script and left the active border hardcoded.

## Approaches

1. **CSS-only `:has(:checked)` (recommended).** Keep both labels neutral and style `label.session-label:has(input[type="radio"]:checked)`. No JS. Trade-off: relies on modern `:has` support.
2. **Minimal page JS matching `template.html`.** Keep `session-label`, listen to radio `change`, toggle `border`/`border-2` and `border-text-primary`/`border-border-subtle`. Trade-off: a few lines of JS, but no `:has` dependency.
3. **Global app JS.** Add handler in `resources/js/app.js`. Trade-off: shared landing/admin impact; not recommended.

---

### Task 1: Add failing reproduction

**Files:**
- No production code in this plan-only step.
- Verification path: `/detail-produk`, section `Pilih Sesi Pengambilan *`.

- [ ] **Step 1: Reproduce before fixing**

Open `/detail-produk`; confirm `Sesi Pagi` starts active. Click `Sesi Siang`; current result is `Sesi Siang` checked but border remains on `Sesi Pagi`. Click `Sesi Pagi`; border still does not move. This is the failing check to run before implementation.

### Task 2: Minimal state sync

**Files:**
- Modify: `resources/views/user/detail-produk/index.blade.php`
- Optional CSS target only if choosing approach 1: `resources/css/app.css`; no global token changes.

- [ ] **Step 1: Normalize session markup**

Keep `session-label`; keep `Sesi Pagi` `checked`; keep `name="pickup_session"`. If using CSS-only, both labels start `border border-border-subtle`. If using JS, active styling is managed by class toggling.

- [ ] **Step 2: Add one minimal synchronization**

**Approach 1 (recommended):** add `has-[:checked]:border-2 has-[:checked]:border-text-primary` equivalent or `label.session-label:has(input[type="radio"]:checked)` rule; no JS.

**Approach 2 (template parity):** `@push('scripts')` on this page; `querySelectorAll('.session-label')`; on each radio `change`, remove `border-2`, `border-text-primary` and add `border`, `border-border-subtle` from all, then remove `border`, `border-border-subtle` and add `border-2`, `border-text-primary` on selected label. No global app JS change.

- [ ] **Step 3: Keep scope small**

One change only. Do not alter other template content or user layout.

### Task 3: Verification

- [ ] **Step 1: Re-run failing reproduction**

Same `/detail-produk` checks as Task 1. Expected: checked radio and active border always match; exactly one active border.

- [ ] **Step 2: Run existing tests**

`composer test`. Expected: all existing tests pass.

- [ ] **Step 3: Build frontend**

`npm run build`. Expected: success; no new dependency.

- [ ] **Step 4: Lint changed PHP test/file scope**

`vendor/bin/pint --test` on changed PHP files. Expected: no new formatting errors; do not reformat unrelated dirty files.

---

## Self-Review

- Root cause identified before proposing fix.
- Working reference `template.html` lines 486–498 read.
- Minimal change recommended; global app JS rejected.
- No landing/admin merge.
- No TBD; unverified interaction is explicitly listed for reproduction before fixing.
