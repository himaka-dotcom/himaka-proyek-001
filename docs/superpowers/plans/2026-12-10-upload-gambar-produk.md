# Upload Gambar Produk Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Admin/sekretaris dapat upload, mengganti, dan melihat satu gambar produk per `paper_types`, dengan rendering aman di admin dan halaman produk existing; tidak ada perubahan checkout multi-produk atau schema order.

**Architecture:** Tambahkan kolom `paper_types.image_path` nullable string. Simpan file di Laravel `public` disk under `products/`, simpan hanya **relative path** di DB, render `Storage::disk('public')->url($paperType->image_path)`. Form tambah produk + form ubah produk `enctype="multipart/form-data"`; server validation + generated filenames; fallback image existing / icon bila `image_path` kosong. **Tidak menyimpan binary image di database.**

**Tech Stack:** Laravel 13 / PHP 8.3, Blade, existing `StokController`, `StorePaperTypeRequest`, `UpdatePaperTypeRequest`, `PaperType`, `StockAdmin`; Laravel `Storage`, `UploadedFile`, PHPUnit `Storage::fake('public')`, `UploadedFile::fake()->image(...)`. **No new dependency.**

**Spec:** User request: add product image upload on admin stok after Plan A; first check database possibility; create plan. Scope recommendation: **inventory product image, not full checkout per product.**

## Global Constraints

- Current `paper_types` schema verified in migrations + actual MySQL + `Schema::getColumnListing('paper_types')`: `id`, `paper_category_id`, `name`, `code`, `course`, `specification`, `unit`, `sheets_per_unit`, `stock`, `min_stock`, `description`, `is_active`, `price`, `created_at`, `updated_at`. **No `image`, `image_path`, `photo`, `avatar`, `media`, or file column.** Only `user_profiles.avatar_path` exists; `order_files` stores per-order print attachments, not product images.
- Existing product image rendering is hardcoded: `resources/views/user/katalog-produk/index.blade.php` `$images['PKT-A01']`; `resources/views/user/detail-produk/index.blade.php` hardcoded `mainProductImg`; checkout hardcoded image + `PKT-A01` package in `CheckoutController`. `KatalogProdukController` already returns active `paper_types`. Existing `docs/superpowers/plans/2026-12-09-katalog-produk-integrasi-database.md` says image mapping by `code`, no media column; this plan would explicitly extend it.
- DB possible with **one migration**, no DB BLOB needed. Store file bytes in `storage/app/public/products/`; DB stores nullable relative path `products/{generated-name}.{extension}`. `string(255)` enough. MySQL + SQLite both support. `.env.example` gotcha `DB_CONNECTION=Mysql` is unrelated; actual `.env` uses `mysql`.
- `public` disk config root `storage_path('app/public')`, URL `APP_URL/storage`; `public_path('storage') → storage_path('app/public')` symlink configured. Run `php artisan storage:link`. `FILESYSTEM_DISK=local` does not matter because disk `public` is explicit. `public/storage` and generated `storage/app/public` content are not committed. No S3 requirement; if production uses cloud, choose appropriate disk but keep DB path relative.
- Field name `image` for upload, `image_path` for DB. `PaperType::$fillable` + migration `image_path`. `name`, `course`, `specification`, `unit`, `stock`, `price`, `order_items`, `orders`, `stock_movements`, `order_files` untouched. No `image` snapshot in `order_items`.
- Permissions mirror `StokController::store`, `StokController::updatePaperType`, `StokController::adjust`: `auth` + `role:super_admin,admin,secretary`; UI `canManageOperations`. `treasurer`, `student`, guest cannot upload/replace/remove. Form `@csrf`. No permission changes.
- Validation `image`: `nullable` on add; on explicit replace `required` for replace endpoint. `image` + `mimes:jpg,jpeg,png,webp` + `max:2048` (KB); rely on Laravel `image` / `mimes`, server-side. Other existing validation unchanged. Reject SVG, PDF, executable, spoofed content; max `2 MB`; no remote URLs; generated `store()` filename; no client path trust. Reject invalid extension/content + oversized + wrong MIME. Browser `accept="image/jpeg,image/png,image/webp"` is hint only.
- Do **not** delete `paper_types`; `order_items.paper_type_id` `restrictOnDelete`. Replacing image deletes only old **image file**, not product or order. Nonaktif product instead of hard delete. Delete old image only after new DB state commits; compensate on failed DB write; storage + DB cannot be one DB transaction. On replace, store new file first, update DB, then `Storage::disk('public')->delete($oldPath)`. On failed store/update, `Storage::disk('public')->delete($newPath)`, keep old image + DB. On remove if implemented, `null` DB + delete file only after DB commit; keep old on failure.
- On validation failure `@error('image')`, print `$message`; `@if` rendered + conditional `old()` cannot restore browser file selection; other fields preserved; tell user re-select image. `old('name')`, `old('course')`, `old('specification')`, `old('price')`, `old('unit')`, `old('is_active')` existing reopen rules preserved; `session()->exists('_old_input.name')`, `session()->has('_old_input.paper_type_id')` untouched.
- Rendering uses `{{ }}`, `Storage::disk('public')->url(...)`, `alt="Foto {{ $package->name }}"`; never render raw client filename/content. Fallback order: `image_path` if set; existing `PKT-A01` hardcoded URL for backwards compatibility; placeholder `inventory_2` icon or existing PKT-A01 placeholder; no falsely showing Paket A image for another product. `image_path=null` remains valid. If path points to missing file, fallback only after `Storage::disk('public')->exists($path)` if checked; otherwise broken image is not data loss.
- KPIs, price, stock, `StockAdmin::overview`, `StockAdmin::adjust`, `StockAdmin::consumeForOrder`, `OrderAdmin`, `CreateOrder`, `order_items` snapshot fields, `orders.total_amount`, `unit_price`, historical orders, stock movements, stock timing `printed→ready`, checkout product selection unchanged. `PaperTypeSeeder` must not overwrite/clear `image_path`; current `updateOrCreate` for PKT-A01 would leave unspecified fields intact; don't add `image_path=null`.
- Scope currently has checkout only `PKT-A01`. We can render image for currently loaded `$package`; we **do not** claim newly added products can be ordered checkout. Uploading image does not make product checkout-selectable. Full checkout per product is separate. Hardcoded checkout thumbnails for unrelated hardcoded products are not part of this plan.
- Add product flow currently `StokController::store` creates `paper_types` `stock=0`, `min_stock=0`, `is_active=true`, `stock` etc; `unit`, `name`, `course`, `specification`, `price`. Image upload extends this, does not reopen non-goals `code`, `description`, `paper_category_id`, `sheets_per_unit`, `min_stock`, editing name/course/specification/unit unless separately requested. Stock restock/opname + price/status unchanged.
- `PaperTypeSeeder` currently `PaperType::query()->where('code','!=','PKT-A01')->update(['is_active'=>false]);`; added products may be disabled if seeder run; not part of image upload; `code=null` SQL nuance. Don't silently change.

## Current State

### Relevant tables

```text
paper_types
├── id
├── paper_category_id → paper_categories.id nullable
├── name
├── code nullable unique
├── course
├── specification nullable
├── price decimal(10,2)
├── unit
├── sheets_per_unit nullable
├── stock unsigned
├── min_stock unsigned
├── description nullable
├── is_active boolean
├── created_at / updated_at
└── [MISSING image_path]      ← migration target

order_items
├── order_id → orders.id
├── paper_type_id → paper_types.id restrictOnDelete
├── paper_name snapshot
├── course snapshot
├── paper_specification snapshot
├── quantity
├── unit snapshot
├── unit_price snapshot
└── timestamps

order_files
├── order_id
├── kind / original_filename / stored_path / mime_type / size_bytes
└── print-file attachments; not reusable for product images

user_profiles
└── avatar_path nullable; not product image

stock_movements
└── stock audit; no image relation
```

### Current flow

1. Admin `GET /stok` → `StokController::index` → `StockAdmin::overview()`; `paperTypes`, `kpi`.
2. Admin add `POST /stok/paper-type` `StokController::store` + `StorePaperTypeRequest`; creates `PaperType`.
3. Admin update `POST /stok/paper-type/update` `StokController::updatePaperType` + `UpdatePaperTypeRequest`; currently `price`, `is_active` only.
4. Admin restock/opname `POST /stok/adjust` → `StockAdmin::adjust`.
5. Admin modal `resources/views/admin/stok/modals.blade.php`; add form `addPaperTypeForm`; stock form `stockAdjustForm`; no `type=file`; forms currently no `enctype`.
6. Admin table uses placeholder `inventory_2`, not product image.
7. Public katalog `GET /katalog-produk` `KatalogProdukController`; active `paper_types`; hardcoded `$images` only `PKT-A01`; currently rendered for all active products only if keyed image exists.
8. Detail `GET /detail-produk/{id?}` `DetailProdukController`; active `PaperType`; hardcoded main + thumbnail image URLs.
9. Checkout `GET /checkout` `CheckoutController`; `PKT-A01`; hardcoded main image; `items[0][paper_type_id]`, `items[0][quantity]`; `unit_price` / `total_amount` are server-side in `CreateOrder`; only one product currently.
10. Order `POST /pesanan` `CreateOrder`; `PaperType::active`; `unit_price`, `price`, name/course/specification/unit snapshot; `total_amount`. Images don't affect ordering, pricing, stock, printing, payment, cancellation.

## Approaches

### A. Optional product image + render existing product pages (**recommended minimal**)

Add nullable `image_path`, admin optional upload on add + replace on existing product; render admin thumbnail + katalog + detail + checkout currently loaded `$package`. Keep `PKT-A01` fallback. No checkout multi-product, no order image snapshot, no remove requirement, no image editing beyond replace.

- **Trade-offs:** one migration + storage setup + UI + rendering + replacement safety. Products with no image keep current fallback. Existing products can add image without changing name/price/stock. Smallest change that lets admins upload product image and show it on product pages.
- **Why others don't fit:** B only admin display wouldn't satisfy “gambar produk” publicly; B full CRUD + checkout per product + order snapshot + stock regression is separate **Full Sellable** work; external URL field would not satisfy file upload; DB BLOB adds DB bloat and backup complexity; storing arbitrary client paths creates traversal/public exposure risks; third-party media library adds dependency for one optional image.

### B. Admin-only product image

Same `image_path` + upload/replace + admin table; no katalog/detail/checkout rendering. **Trade-off:** less code but public product pages don't show admin-uploaded image. Choose only if scope is inventory metadata, not product imagery.

### C. Full sellable multi-product + image (**separate plan**)

Approach A + checkout per product + katalog “Pesan Sekarang” + product picker + `PesananController::storeManual` + quantity per product + seeder conflicts + order rendering + stock tests. **Don't mix into image upload.**

### Dropped

- Store image binary `BLOB` / `longBlob`.
- Store absolute `public_path` / `storage_path` / URL in DB.
- Reuse `order_files`.
- Reuse `user_profiles.avatar_path`.
- `code => image URL` map additions; currently only PKT-A01 and cannot scale.
- `FILESYSTEM_DISK` change; explicit `public`.
- New `products` table or `Product` model.
- Image snapshot in `order_items`.
- No-op form `@if` without actual route.

## Files

**Create**

- `database/migrations/2026_12_10_000001_add_image_path_to_paper_types_table.php` (timestamp adjust to next migration ordering; currently verify no conflicting `2026_12_10_*`)
- `tests/Feature/ProductImageUploadTest.php` (or extend `StokPageTest` if smaller; one focused test file preferred for clean rendered output)

**Modify**

- `app/Models/PaperType.php` — add `'image_path'`.
- `app/Http/Requests/StorePaperTypeRequest.php` — optional `image` validation; `image_path` not accepted from client.
- `app/Http/Requests/UpdatePaperTypeRequest.php` — optional `image` validation if reusing existing update; **`price` + `is_active` remain required**; `image` optional.
- `app/Http/Controllers/StokController.php` — `store` store image; `updatePaperType` replace image; no stock touching.
- `routes/web.php` — no route change if extending `stok.paper-types.store` + `stok.paper-types.update`. Separate `POST /stok/paper-type/{paperType}/image` + `stok.paper-types.image.update`, `DELETE` + `stok.paper-types.image.destroy`, or **remove image** only if chosen.
- `resources/views/admin/stok/index.blade.php` — render thumbnail; preserve existing form; no `@push` conflict.
- `resources/views/admin/stok/modals.blade.php` — `enctype="multipart/form-data"` on add + stock/update form; `<input type="file" name="image" id="paperTypeImage" accept="image/jpeg,image/png,image/webp">`; current image; `@error('image')`; add `id="addPaperTypeImage"`.
- `resources/views/user/katalog-produk/index.blade.php` — replace `$images[$package->code]` fallback with `image_path`, preserve `$images['PKT-A01']`.
- `resources/views/user/detail-produk/index.blade.php` — `mainProductImg` source `image_path` + fallback; don't add false thumbnails; don't confuse hardcoded “Kartu Kendali” etc thumbnails with product image.
- `resources/views/user/checkout/index.blade.php` — main image `image_path` + fallback; no `$package` type change.
- `docs/...` this plan.

**No changes**

- `app/Services/StockAdmin.php`
- `app/Services/CreateOrder.php`
- `app/Services/OrderAdmin.php`
- `app/Models/OrderItem.php`
- `database/migrations/*order*`
- `PaperCategory`, `OrderFile`, `UserProfile`
- stock restock/opname payloads + `stockAdjustForm` type/amount/note/paper_type_id + `@csrf`
- checkout `paper_type_id`, quantity, `PKT-A01` product selection + price authority.
- composer / npm dependencies.

**Rendering helper (small, shared if repeated 4 times)**

```php
$imageUrl = filled($paperType->image_path)
    ? Storage::disk('public')->url($paperType->image_path)
    : null;
```

Keep no custom accessor unless duplication justifies it; Blade `@php` / controller variables can supply `$imageUrl`. If shared `PaperType::imageUrl()` is added, include tests + fallback; don't invent extra abstraction for one view. `use Illuminate\Support\Facades\Storage;` in controller or Blade `Storage::`.

## Data Flow After Change

```text
Admin chooses JPG/PNG/WebP ≤2MB
  → multipart POST add/update
  → server validation (`image`, `mimes`, `max`, `nullable`)
  → Laravel generated file in storage/app/public/products
  → paper_types.image_path = products/{generated}
  → admin table / katalog / detail / checkout `Storage::disk('public')->url(image_path)`
  → order_items for new orders remain unchanged; image not priced/snapshotted
```

**Replace:** old path saved → new generated file stored → DB `image_path` updated → old file removed → new render. If update fails → new temp removed + old DB/file untouched. If replacing when `image_path=null`, no old file deletion. If no new `image`, preserve existing image. If `image` invalid, no DB change + no file change.
**No remove:** replacement only; `image_path=null` products use fallback. If separate remove chosen: DB `image_path=NULL` then delete old file; preserve on failure.

## Tasks

### Task 1: Schema + model

**Files:** migration + `PaperType`; test schema + fillable.
**Interfaces:** `paper_types.image_path` nullable string; `PaperType::$fillable` includes `image_path`; no cast needed; `null` default.
**Produces:** `image_path` relative path or `null`.

- [ ] **Step 1: Write failing tests** `test_paper_type_image_path_nullable_dan_fillable`, `test_migration_rollback_drops_image_path`.
- [ ] **Step 2: Run targeted test; verify FAIL** because column missing.
- [ ] **Step 3: Add migration `$table->string('image_path')->nullable();`, `'image_path'`, `down()->dropColumn('image_path')`.**
- [ ] **Step 4: Run `php artisan test ...`; verify PASS; run `php artisan migrate` on disposable DB / `migrate:fresh --seed` test, not production.**
- [ ] **Step 5: Commit `feat: add product image path`.**

### Task 2: Add-product optional upload

**Files:** `StorePaperTypeRequest`, `StokController::store`, `addPaperTypeForm`, `StokPageTest`, `ProductImageUploadTest`.
**Consumes:** `image_path`, `image`, `Storage`, `StockMovementType` no stock change.
**Produces:** optional `image` on add; `paper_types.image_path` generated relative path; no `image_path` client injection.

- [ ] **Step 1: Write failing tests** with `Storage::fake('public')`, `UploadedFile::fake()->image('produk.jpg', 800, 600)`:
  - valid JPG + PNG + WebP accepted; `image_path` non-null starts `products/`; `Storage::disk('public')->assertExists($path)`; original client filename not used; DB doesn't contain `/tmp`, `public_path`, `storage_path`, URL; other fields + `stock=0`, `is_active`, price etc preserved; no stock movement.
  - no image → `image_path=null`; existing tests still pass.
  - `name`, `course`, `price`, `unit`, `specification` validation unchanged; image `''` / `null` accepted; invalid `abc`, PDF, SVG, `.php`, oversized `2049` KB, `max+1`, spoofed content rejected; no DB row + no stored file on invalid.
  - role `super_admin`, `admin`, `secretary`; `treasurer`, `student`, guest forbidden.
  - rendered `enctype="multipart/form-data"`, `name="image"`, `accept`, `@csrf`; `@error('image')`.
- [ ] **Step 2: Run tests; verify FAIL.**
- [ ] **Step 3: Add `image` validation; `$image = $request->file('image'); $imagePath = $image?->store('products', 'public');`; try/catch compensation on `PaperType::create`; set `image_path`; don't set `image_path` from `$request->validated('image_path')`.**
- [ ] **Step 4: `enctype`, file input, error.**
- [ ] **Step 5: Run targeted + full test; `npm run build`.**
- [ ] **Step 6: Commit `feat: upload product image`.**

### Task 3: Replace image on existing product

**Files:** `UpdatePaperTypeRequest`, `StokController::updatePaperType`, `stockAdjustForm`, rendered current image; tests.
**Consumes:** `paper_type_id`, `price`, `is_active`, `image`, `image_path`, existing modal `old`, `canManageOperations`.
**Produces:** optional replacement; no `image` leaves current `image_path`; valid new image replaces; old generated file removed; `price`, `is_active`, `image_path`, historical orders safe.

- [ ] **Step 1: Write failing tests**
  - product `image_path=null`; upload new; stored; DB set.
  - product old generated file exists; upload replacement; DB path changes; `Storage::disk('public')->assertMissing($oldPath)`; `assertExists($newPath)`; product not deleted; order/stock/price history untouched.
  - no `image` preserves `image_path`, `price`, `is_active`; invalid `image` leaves old DB + old file.
  - invalid price/status image combinations don't accidentally clear image; `formnovalidate` + separate add-image button only if implemented, but keep `Simpan Perubahan Stok` + `Simpan Harga & Status` form actions carefully.
  - replace can happen independently of restock/opname; restock/opname doesn't require image; no nested forms.
  - role + CSRF + validation reopen preserves other fields.
- [ ] **Step 2: Run tests; verify FAIL.**
- [ ] **Step 3: Add `image` rule; process `$request->file('image')`; safe `$oldPath`; `$newPath`; `$paperType->update(['price'=>..., 'is_active'=>..., 'image_path'=>$newPath ?? $oldPath])`; delete old generated file after update; compensation.**
  - **Caveat:** existing `Simpan Harga & Status` `formaction` + shared `stockAdjustForm`. Adding `image` to shared form + `enctype`; make `Simpan Harga & Status` process image; don't accidentally submit image to `stok.adjust`. Since HTML `formaction` sends all form fields, restock/opname endpoint would receive `image`; `AdjustStockRequest` ignores it; if browser blocks required amount, existing `formnovalidate`. Better separate **image replace** button `formaction="{{ route(...image.update) }}" formmethod="post" formnovalidate` if not piggybacking `updatePaperType`.
  - **Ponytail recommendation:** separate `POST /stok/paper-type/{paperType}/image` + `updateImage`, require only `image` + `paper_type_id`, leave price/status untouched. Smaller blast radius than extending `updatePaperType`, at cost one route + controller method. Keep `UpdatePaperTypeRequest` unchanged.
- [ ] **Step 4: Render current thumbnail + replace field.**
- [ ] **Step 5: Run related + full tests.**
- [ ] **Step 6: Commit `feat: replace product image`.**

**Revised route if chosen** `POST /stok/paper-type/image/update`, name `stok.paper-types.image.update`, `StokController::updateImage(UpdateProductImageRequest $request, PaperType $paperType)`. `UpdateProductImageRequest::rules=['image'=>['required','image','mimes:jpg,jpeg,png,webp','max:2048'], 'paper_type_id'=>...]`. Form `formaction`, `formmethod=post`, `formnovalidate`, no nested form. `paper_type_id` hidden already in `stockAdjustForm`, or route model binding id in formaction + hidden. Keep `price`, `is_active`, `amount`, `note`, `type` unaffected. **Use separate route to avoid breaking `Simpan Harga & Status` + `Simpan Perubahan Stok`.**

### Task 4: Public rendering + fallback + `storage:link`

**Files:** katalog + detail + checkout + optional admin table; `config/filesystems` verify no change; tests render `Storage::disk('public')->url`, fallback, no Paket A leakage.
**Consumes:** `image_path`, `$package`, `$paperType`, `$images['PKT-A01']`, currently hardcoded URLs.
**Produces:** correct `src`, `alt`, `loading=lazy`, `object-cover` / `object-contain`, no `image` output escaping issue.

- [ ] **Step 1: Write failing render test** product `name='Produk & Uji'`, `image_path='products/test.png'`; assert `Storage::disk('public')->url('products/test.png')`; `alt="Foto Produk & Uji"` rendered escaped; no Paket A image for `code=PKT-B01`; `image_path=null` fallback `$images['PKT-A01']` only `code=PKT-A01`, icon otherwise; `image_path` existing missing file only check `exists` if desired.
- [ ] **Step 2: Run; verify FAIL.**
- [ ] **Step 3: Render `image_path`; preserve `$images` fallback for PKT-A01.**
- [ ] **Step 4: `php artisan storage:link` local + production instructions; `npm run build`.**
- [ ] **Step 5: Browser check actual JPEG/PNG/WebP + replace + no-image + invalid + permissions; no JS required.**
- [ ] **Step 6: Commit `feat: render product image`.**

### Task 5: Full verification + review

- [ ] Run `php artisan test`; report failures vs baseline; currently `main` full test has pre-existing `KatalogProdukPageTest::test_halaman_katalog_menampilkan_paket_aktif_dari_database` `Rp 50.000` vs `Rp\n 50.000`; no new regressions. Targeted add-product tests `StokPageTest`, `CreateOrderTest`, `StockAdminTest`, `StockDeductionTest`, `KatalogProdukPageTest`, `DetailProdukViewTest`, `CheckoutViewTest`, `CheckoutOrderTest` as relevant.
- [ ] Run `vendor/bin/pint` **on changed files**, not full repo if baseline drift; `npm run build`.
- [ ] `php artisan migrate` on safe DB; `php artisan storage:link`; verify `Storage::disk('public')->url`.
- [ ] `git diff`, `git status`; only intended files + no unrelated `resources/views/auth/login.blade.php` user change; no generated uploaded test files in git; no `public/storage` content; no order/stock history mutation; no price/stock changes.
- [ ] `php artisan test tests/Feature/StokPageTest.php` + full test.
- [ ] Check image validation security: generated names; no SVG; `max`; MIME + extension; no client `image_path`; no `unlink` arbitrary paths; delete only `$oldPath` recorded in DB under `products/`, not request input; no public disk traversal; no secrets.
- [ ] Check `PaperTypeSeeder` doesn't clear `image_path`; migration doesn't require backfill; existing `image_path=null` uses fallback; existing PKT-A01 currently hardcoded image still works.
- [ ] No `git commit` user login change; commit only this plan when only plan created.

## Review Focus

1. **No image in DB currently; add nullable `image_path`, not binary.** What happens existing products `image_path=null`, existing PKT-A01 hardcoded image, other products icon?
2. **Invalid upload:** no image, valid JPEG/PNG/WebP, PDF/SVG/`php`/spoofed image, oversized `2MB`, wrong extension/MIME, empty `''`, `null`, missing, invalid `image` while other fields valid, name/course/price/unit/specification errors + image error together. No partial DB + file on failure.
3. **Replace safety:** old `image_path=null`, old generated file, replacement, repeated replacement, no new image preserves old, invalid replacement preserves old, DB update failure removes newly stored file + retains old, old file deletion failure after DB update leaves broken reference unless transaction/outbox; consider log + manual cleanup. No deleting old file before DB update. No arbitrary delete.
4. **Form actions:** `enctype=multipart/form-data`, `@csrf`, `old`, `@error`, `formnovalidate`, `formaction`, no nested form; add form `name=image`; `paper_type_id`, `amount`, `note`, `type`, `price`, `is_active`, `paper_type_id` preserved. `Simpan Perubahan Stok`, `Simpan Harga & Status`, `Simpan Gambar`, `Tambah Produk` submit correct endpoint + fields.
5. **Rendering:** `Storage::disk('public')->url`, not `asset($image_path)`, not raw `src="{{ $image_path }}"`; path `products/...`, `public/storage` symlink; `APP_URL`; alt escaped; product `name` `&` `'`; no `@js` for src; no unsafe `{!! !!}`.
6. **Scope:** image doesn't change `price`, `unit_price`, `total_amount`, `stock`, `stock_movements`, `order_items`, `orders`, printing, payment, cancellation, `PaperTypeSeeder`, checkout `PKT-A01`, checkout per product, katalog checkout multi-product, `order_items` image snapshot.
7. **Product lifecycle:** new product no image then upload; existing product add image; replace; `is_active=false`; `restrictOnDelete`; hard delete not introduced; removing image only if separate choice. `PaperTypeSeeder` run doesn't clear image. `PaperType::active()` unaffected.
8. **Permissions:** `super_admin`, `admin`, `secretary`; `treasurer`, `student`, guest; `canManageOperations`; CSRF; server-side route.
9. **Production storage:** `storage:link`, permissions on `storage/app/public`, `public/storage`, `APP_URL`, `FILESYSTEM_DISK` irrelevant when explicit `public`; backup uploaded files separately from DB; no generated files committed. Deployments with ephemeral filesystem need S3 or persistent volume; then `Storage::disk('public')` recommendation would need disk switch + URL config, separate infra change.
10. **Migration:** nullable no backfill; rollback drop `image_path` doesn't delete files; optional cleanup separate; test MySQL + SQLite; `Schema::hasColumn('paper_types','image_path')`.

## Non-goals / YAGNI

- No separate `products`, `ProductImage`, `Media`, `OrderFile`, `PaperTypeImage`, `Image` table.
- No image binary in DB; no `BLOB`.
- No multiple images per product; no gallery; no crop/resize/compress pipeline; no thumbnails generated; no WebP conversion; no `intervention/image` / Spatie Media Library.
- No remote image URL upload; no image URL field; no SVG (script risk); no arbitrary disk paths.
- No image `name`, `alt` custom field; generated `alt` from product `name`.
- No `order_items` image snapshot; no print file changes.
- No `image_path` in `PaperTypeSeeder`; no seeded image migration; no hard delete product.
- No checkout per product; no katalog `Pesan Sekarang` checkout routing; no `PesananController::storeManual` change; no public `PKT-A01` change; no order snapshot change.
- No name/course/specification/unit/code/category/description/min_stock editing; no stock timing change; no KPI change; no `is_active` form addition because add product already creates active; existing status editable.
- No stock field in add form; restock/opname existing. No `remove image` unless explicitly chosen; replacement optional not required to satisfy “upload”, but recommended for existing products in Approach A.
- No test weakening; baseline failures not fixed per scope.

## Recommendation

Pick **A**. It satisfies product image upload with minimal schema + disk + form + rendering, while preserving Plan A inventory-only scope. If only admin metadata is required, pick **B**. If product image is meant to sell/display *different products at checkout*, create separate **C Full Sellable** plan; don't bury it in image upload.

## Open Question

Which scope should be used for implementation: **A optional image + render product pages**, **B admin-only**, or **C full checkout per product + image**? If A, which form trigger: reuse **`Simpan Harga & Status`** or add separate **`Simpan Gambar`**? Recommendation: **A + separate `Simpan Gambar` + separate `updateImage` route** to avoid breaking existing price/status + stock actions.
