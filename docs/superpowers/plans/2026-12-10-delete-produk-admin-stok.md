# Delete Produk pada Admin Stok Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tambahkan aksi **Hapus** per produk pada `/stok` untuk menghapus permanen produk yang benar-benar belum memiliki riwayat, dengan menolak penghapusan yang dapat merusak pesanan, stok, atau produk sistem; produk berriwayat dapat **Non-aktif**.

**Architecture:** Reuse `PaperType`, `StokController`, route group admin yang sudah ada, dan form Blade di `admin.stok.index`; tidak perlu migration, tabel baru, dependency, atau permission baru. `destroy(PaperType $paperType)` memakai `DB::transaction`, re-check + `lockForUpdate`, menolak hard delete bila `orderItems`, `stockMovements`, stok, atau `PKT-A01`, lalu menghapus baris. Cleanup gambar `products/...` terjadi **setelah DB commit**, hanya bila aman + tidak dipakai produk lain; produk yang tidak bisa dihapus permanen diarahkan ke `is_active=false`.

**Tech Stack:** Laravel 13 / PHP 8.3, Blade, Tailwind v4, PHPUnit, Laravel Storage `public`; tidak ada library baru.

**Spec:** Permintaan pengguna untuk plan delete produk di `resources/views/admin/stok/index.blade.php`; konteks schema/controller/routes/tests dari repository. Tidak ada design doc terpisah. Baseline relevan sebelum perubahan: `php artisan test tests/Feature/StokPageTest.php tests/Feature/ProductImageUploadTest.php` → **50 passed, 435 assertions**.

## Global Constraints

- Target halaman `resources/views/admin/stok/index.blade.php`; modal existing tidak perlu diubah.
- Controller `app/Http/Controllers/StokController.php`; route `routes/web.php`; model `app/Models/PaperType.php`; no migration.
- Akses **server-side + view**: `auth` + `role:super_admin,admin,secretary`, sama dengan `stok.paper-types.store`, `stok.paper-types.update`, `stok.paper-types.image.update`, `stok.adjust`. View action hanya `auth()->user()->role->canManageOperations()`. `treasurer`, `student`, guest ditolak.
- `UserRole::canManageOperations()` existing memuat `SuperAdmin`, `Admin`, `Secretary`; jangan membuat permission baru.
- **No hard delete jika ada `order_items`.** `order_items.paper_type_id` `restrictOnDelete`; pesanan lama/cancelled + pesanan aktif + snapshot order tetap memerlukan baris `paper_types`.
- **No hard delete jika ada `stock_movements`.** `stock_movements.paper_type_id` `cascadeOnDelete`; hard delete biasa akan diam-diam menghapus audit mutasi stok. `StockAdmin::overview`, `OrderReport`, order history tidak boleh kehilangan data.
- **No hard delete jika `stock !== 0`.** Jangan membuang stok fisik/inventaris. Produk yang tidak boleh dihapus permanen bisa `is_active=false`.
- **No hard delete `PKT-A01`.** `CheckoutController::index`, `DetailProdukController::index`, `resources/views/user/checkout/index.blade.php`, `PaperTypeSeeder`, dan test existing masih hard-code `code='PKT-A01'`. Untuk menghapus produk ini perlu plan terpisah memperbaiki checkout/katalog + seeder. Kali ini `PKT-A01` ditolak dengan pesan jelas.
- **No blanket force delete.** Jangan `forceDelete`, `truncate`, raw delete, `onDelete('cascade')`, atau menonaktifkan FK. `restrictOnDelete` tetap jaring pengaman terakhir; `cascadeOnDelete` stock movement justru alasan check wajib.
- Hard delete untuk produk `is_active=true` + `is_active=false` yang: stok `0`, `! $fresh->orderItems()->exists()`, `! $fresh->stockMovements()->exists()`, bukan `PKT-A01`. Jangan mengubah pesanan, snapshot, order item, stock movement, harga, stok, `total_amount`, `unit_price`, atau history.
- Fallback existing untuk produk berriwayat / stok / produk sistem: `POST stok.paper-types.update` dengan `paper_type_id`, `price` current + `is_active=0`, atau lewat modal **Simpan Harga & Status** dengan **Status Aktif** dimati-kan. Tidak menambah tombol nonaktif baru.
- Validation trust boundary: `@csrf`, `@method('DELETE')`, server route authorization + role middleware, route model binding id, tidak menerima `image_path`, `force`, `paper_type_id`, `order`, atau flag lain dari client. Error key `paper_type`.
- Flash sukses existing `session('status')`; error existing `$errors->any()` + `$errors->first()`. Success copy `Produk {name} dihapus.`. Error copy harus jelas, contoh `Produk tidak dapat dihapus karena memiliki riwayat pesanan. Nonaktifkan produk.`, `Produk tidak dapat dihapus karena memiliki riwayat mutasi stok. Nonaktifkan produk.`, `Stok produk masih tersisa. Nonaktifkan produk.`, `Produk PKT-A01 masih dipakai checkout. Nonaktifkan produk.`. Jangan `withInput` untuk form DELETE ini.
- Gambar product current `image_path`, disimpan disk `public` di `products/`, dibuat oleh `StokController::store`, diperbarui `updateImage`. Reuse private `isProductImagePath()`: path mulai `products/`, tidak ada `..`, tidak ada `\0`. Hapus file hanya jika `image_path` string nonempty + safe + tidak dipakai `paper_types` lain + produk DB sudah terhapus. Jangan hapus file `products/` di luar kondisi itu. Image yang shared atau unsafe dibiarkan; image `null` / `''` diabaikan.
- Image cleanup **best effort setelah DB commit**: `Storage::disk('public')->delete($imagePath)`. Jika return `false` atau throw, log warning; jangan rollback produk karena DB sudah committed, jangan mengklaim file fisik pasti terhapus, dan jangan menghapus file lain. Orphan file lebih aman daripada data hilang. Jika produk ditolak, file tidak disentuh.
- Concurrency: check + delete di transaction; `$fresh = PaperType::query()->lockForUpdate()->findOrFail($paperType->getKey());`, re-check stok + relasi pada `$fresh`, bukan object lama. `StockAdmin::adjust`, `StockAdmin::consumeForOrder`, `CreateOrder`, update image membaca/mengubah produk; `restrictOnDelete` + FK menjadi pengaman terakhir. `QueryException` karena race FK harus menjadi error penghapusan, **tanpa cleanup image**; jangan retry buta + jangan menelan error DB lain.
- KPI `StockAdmin::overview` tidak perlu diubah: setelah baris bersih dihapus `totalTypes`, `activeTypes`, `inventoryValue`, `needed`, `deficit`, dan KPI admin terkait recompute dari DB. Produk yang dihapus wajib `stock=0`, `needed=0`, tidak punya order item; tidak mengubah stok fisik atau mutasi. Produk Non-aktif fallback tidak dihapus baris.
- Scope tidak termasuk: full soft delete + restore, permanent delete products with history, checkout multi-produk, checkout `PKT-A01` rework, image force delete, bulk delete, edit name/course/unit/specification/code, migration `deleted_at`, request class baru, service baru, event/audit baru. Existing disabled bulk checkbox tidak diaktifkan.
- Preserve perubahan user yang sudah ada di working tree, terutama `resources/views/auth/login.blade.php`; jangan revert / overwrite. Baseline hanya membaca + test.

## Approaches

### A. Safe hard delete for clean products + Nonaktif fallback (**dipilih**)

Tambahkan `DELETE` `stok.paper-types.destroy` + `StokController::destroy` + per-row form `Hapus`. Hard delete hanya bila produk tidak memiliki referensi + stok kosong + bukan `PKT-A01`; tolak sisanya. Bersihkan image yang aman setelah commit. Produk yang tidak bisa dihapus permanen di-`is_active=false`, tidak `force`.

- **Trade-off:** tidak memenuhi permanently erase product yang sudah memiliki pesanan/stok/mutasi. Itu disengaja karena schema `restrictOnDelete`, `cascadeOnDelete`, snapshot history, audit, stok fisik, dan produk checkout. Produk yang tidak dijual lagi tetap hilang dari katalog aktif lewat Non-aktif; produk bersih terhapus sepenuhnya.
- **Ukuran:** perubahan minimum ~1 controller method, 1 route, 1 per-row form, test feature; no schema.
- **Rekomendasi:** pilih A bila “delete produk” berarti menghapus produk yang belum dipakai + menyembunyikan produk berriwayat, bukan menghapus history.

### B. Full soft delete

Tambahkan migration `deleted_at`, `SoftDeletes`, tombol `destroy` memanggil `$paperType->delete()`, hapus produk dari query aktif + admin, pertahankan `order_items`, `stock_movements`, snapshot, image. Tidak pernah `forceDelete`. FK restrict tidak lagi memblok hard delete karena baris masih ada; proteksi pindah ke query + test. `PKT-A01` checkout hard-coded harus dijaga / diperbaiki agar tidak `firstOrFail` setelah produk di-soft-delete.

- **Trade-off:** diff lebih besar; harus verify `PaperType::active`, checkout, `CheckoutController`, `DetailProdukController`, `CreateOrder::loadActiveTypes`, `StockAdmin::overview`, `OrderReport`, `DashboardSummary`, `PesananController`, `OrderAdmin`, image retention, restore. “Delete” tidak berarti data benar-benar dihapus dari DB.
- **Pilih hanya bila:** requirement adalah “hapus dari katalog” + preserve history, bukan erase data.

### C. Non-aktif `is_active=false` only

Alias tombol **Hapus** → `is_active=false`; no schema, preserve history + stok; produk hilang dari katalog aktif + tidak bisa order baru; baris produk tetap di admin Stok, KPI existing tetap menghitung produk Non-aktif.

- **Trade-off:** tidak benar-benar delete produk; user melihat status Non-aktif, bukan baris hilang; jangan menghapus image/stok. Bisa jadi **fallback** setelah Approach A menolak hard delete.
- **Pilih hanya bila:** tujuan user hanya stop selling, bukan remove master produk.

### Rejected

- **Cascade delete pesanan/stok:** menghapus history + snapshot + audit; melanggar asumsi order + inventory; tidak aman.
- **Hard delete `PKT-A01` tanpa checkout rework:** `CheckoutController` + `DetailProdukController` + seeder + view checkout rusak `firstOrFail`.
- **Hard delete produk aktif dengan stok tanpa koreksi:** stok fisik hilang; stock correction sebelum delete justru membuat stock movement + menghalangi permanent delete. Nonaktif lebih tepat.
- **No-op / hanya tombol UI:** route + authorization + server checks wajib; confirmation bukan pengaman data.
- **Soft delete + permanent delete sekaligus:** terlalu luas; scope tidak meminta restore + permanent purge.

## Current State

### Code findings

- `resources/views/admin/stok/index.blade.php`
  - `@forelse ($paperTypes as $paperType)`, KPI `$kpi`, table `Aksi`.
  - Existing per-row action `data-stock-action`, `openStockModal(button.dataset)`, `data-id`, price/status form via `resources/views/admin/stok/modals.blade.php`.
  - Per-row button hanya `@if (auth()->user()->role->canManageOperations())`.
  - `session('status')`, `$errors`. Header `Tambah Produk` gated `canManageOperations`.
  - Tidak ada `destroy`, tombol `Hapus`, atau DELETE form.
- `resources/views/admin/stok/modals.blade.php`
  - `stockAdjustForm` `POST stok.adjust`, `@csrf`, `modalPaperTypeId`; `formaction stok.paper-types.update`, `stok.paper-types.image.update`.
  - `paperTypePrice`, `paperTypeActive`, `paperTypeImage`, `paperTypeImageCurrent`; existing `formnovalidate`.
  - `addPaperTypeForm` `POST stok.paper-types.store`, `@csrf`, image upload; jangan nested form.
- `app/Http/Controllers/StokController.php`
  - `index`, `store`, `updatePaperType`, `updateImage`, `adjust`, `adjust` response; `back()->with('status', ...)`, `back()->withErrors` validation handled by requests.
  - `store` membuat `PaperType` `stock=0`, `min_stock=0`, `is_active=true`, optional `image_path`; cleanup uploaded image bila DB create gagal.
  - `updatePaperType` hanya update `price`, `is_active`; `paper_type_id`.
  - `updateImage` `oldPath`, `newPath`, update `image_path`; after DB update delete `oldPath` bila safe `isProductImagePath`; not pattern for product row delete but reusable `isProductImagePath`.
  - `isProductImagePath` private checks `str_starts_with($path, 'products/')`, `!str_contains($path, '..')`, `!str_contains($path, "\0")`.
  - `Storage::disk('public')`, upload `store('products', 'public')`.
- `app/Models/PaperType.php`
  - `HasFactory`; `$fillable`; casts `stock`, `min_stock`, `is_active`, `price`.
  - `orderItems(): HasMany`, `stockMovements(): HasMany`, `category`, `scopeActive`, `scopeLowStock`, `getIsLowStockAttribute`.
  - **No `SoftDeletes`, no `deleted_at`, no `booted` delete listener.**
- `database/migrations/2026_11_27_142454_create_paper_types_table.php` + `2026_12_03_000002_add_catalog_fields_to_paper_types_table.php`
  - `paper_types` base `id`, `name`, `course`, `price`, `is_active`, timestamps + catalog fields; `image_path` added `2026_12_10_000001`.
  - `stock`, `min_stock`, `unit`, `code`, `specification`, `paper_category_id`, etc. existing nullable/default per migration; current `PaperTypeSeeder` values.
- `database/migrations/2026_11_27_142517_create_order_items_table.php`
  - `order_id` `cascadeOnDelete`; `paper_type_id` `constrained('paper_types')->restrictOnDelete`; unique `(order_id,paper_type_id)`.
  - Snapshot fields in `OrderItem` + `CreateOrder`: `paper_name`, `course`, `paper_specification`, `unit`, `unit_price`, `quantity`; order totals not recalculated on master update/delete.
- `database/migrations/2026_12_03_000010_create_stock_movements_table.php`
  - `paper_type_id` `constrained('paper_types')->cascadeOnDelete`; `type`, `quantity`, `stock_before`, `stock_after`, `reference`, `note`, `created_by`, timestamps.
- `app/Models/OrderItem.php`, `app/Models/StockMovement.php`, `app/Services/StockAdmin.php`
  - `orderItems`, `stockMovements`, `StockAdmin::overview`, `StockAdmin::adjust`, `StockAdmin::consumeForOrder`.
  - `overview` loads all `paper_types`, calculates `needed`, `deficit`, `totalTypes`, `activeTypes`, `inventoryValue`, etc.; no delete hook.
- `app/Services/CreateOrder.php`
  - `PaperType::active()`, create `order_items`, server price; history must remain valid.
- `routes/web.php`
  - `Route::middleware(['auth','role:super_admin,admin,secretary,treasurer'])` read `stok`.
  - `Route::middleware(['auth','role:super_admin,admin,secretary'])` operations; existing `POST /stok/paper-type`, `POST /stok/paper-type/update`, `POST /stok/paper-type/image/update`, `POST /stok/adjust`.
  - Route naming `stok.paper-types.*`; proposed `DELETE /stok/paper-type/{paperType}` name `stok.paper-types.destroy`.
- Hard-coded `PKT-A01`
  - `app/Http/Controllers/CheckoutController::index` `PaperType::query()->where('code','PKT-A01')->firstOrFail()`.
  - `app/Http/Controllers/DetailProdukController::index` `PaperType::active()->where('code','PKT-A01')->firstOrFail()` bila id null; katalog memakai id numeric.
  - `database/seeders/PaperTypeSeeder` `updateOrCreate(['code'=>'PKT-A01'],...)`, sets other codes inactive.
  - `resources/views/user/checkout/index.blade.php` order `items[0]`, checkout multi-produk tidak ada.
- Prior plan `docs/superpowers/plans/2026-12-09-add-produk-stok.md` sudah menyebut **“Tidak ada hard delete produk. `order_items` restrictOnDelete + `stock_movements` cascadeOnDelete; nonaktifkan + pertahankan histori.”**
- Existing tests
  - `tests/Feature/StokPageTest.php`: render, add, price/status, order preservation, role, image separation, KPI; helper `paper()`; `Order`, `OrderItem`, `PaperType`, `User`.
  - `tests/Feature/ProductImageUploadTest.php`: storage fake, image upload, replace old generated image after DB update, old image preserved if shared? replace-image test checks order/stock preserved + file replacement; `isProductImagePath` cases + `products/` cleanup tests partly via image update; role.
  - `tests/Feature/KatalogProdukPageTest`, `CheckoutViewTest`, `CheckoutOrderTest`, `OrderReportTest`, `PaperTypeSeederTest` relevant regression.
- Baseline targeted run currently passes: **50 tests / 435 assertions**.

## Review Focus

1. **Produk bersih:** `stock=0`, `orderItems=0`, `stockMovements=0`, `code != PKT-A01`, `image_path=null` → DELETE success, baris hilang, `session('status')`, `stock_movements` tidak bertambah + order existing tidak berubah. Produk `is_active=true/false` yang bersih tetap boleh dihapus; KPI tidak error.
2. **Riwayat pesanan:** order `ordered`, `printed`, `ready`, `picked_up`, `cancelled`, pesanan lama + pesanan produk ini → reject; `order_items` + order + snapshot + `orders.total_amount` + `unit_price` + `paper_name` tidak berubah; `orderItems()->exists()` memeriksa semua status, bukan hanya `PaperType::active`. Produk tidak dihapus.
3. **Riwayat stok:** `stock_movements.type=in`, `out`, `adjustment`, `quantity` +/-, `stock_before`, `stock_after`, `reference`, `note`, `created_by` existing → reject; jangan cascade. Produk `stock=0` tetapi stock movement history tetap memblok. Produk `stock >0` tetapi tidak ada movement tetap memblok terpisah.
4. **Stok + kebutuhan:** `stock=1`, `stock>0`, stok negative tidak relevan; `needed` aktif + produk tanpa order item; stock positive block. Produk ber-order `needed>0` sudah block `order_items`. Koreksi stok sebelum delete biasanya membuat stock movement + tetap block; rekomendasi Nonaktif.
5. **Image:** `image_path=null`, `''`, `products/x.jpg`, `products/x.webp`, `products/x.png`, shared path, `products/../x`, `products/x\0`, `../x`, `public/x`, `x`, `/tmp/x`, `products-safe/x`, file hilang, file delete return `false`, file delete throw. Hapus hanya safe + unshared `products/` file; produk di luar `products/` dihapus DB tanpa menyentuh file; shared file tidak dihapus; rejected delete tidak menyentuh file; no image = no storage call. Gambar yang sudah dipakai order? Jika product itu punya order item product can't delete; image shared check terpisah. Orphan file boleh tersisa, data lain tidak boleh hilang.
6. **Role + auth:** `super_admin`, `admin`, `secretary` allowed; `treasurer`, `student`, guest rejected; `treasurer` read-only `/stok` tidak melihat button + POST/DELETE still forbidden server-side; no permission inferred from button. `@csrf`, `@method('DELETE')`, confirmation tidak replace server checks.
7. **Confirmation + UX:** product name shown safely in confirmation; cancel = no request; confirm = DELETE to `route('stok.paper-types.destroy', $paperType)`; no nested form; button accessible `aria-label="Hapus produk {{ $paperType->name }}"` + `title`; status + error rendered existing; `name` / `course` / etc containing `&`, `'`, `"`, `<`, `>` rendered/escaped safely. No `old` dependency. Fallback Nonaktif discoverable on rejected delete. No product name leak beyond existing admin rendering.
8. **Protected `PKT-A01`:** `code='PKT-A01'`, even `stock=0`, no order/stock, image null → reject; file not touched; checkout + detail + seeder + catalog tests tetap hijau. Nonaktif `PKT-A01` allowed.
9. **Validation + errors:** invalid/missing `paperType` id → route validation/404, no delete; guest vs forbidden vs blocked distinguished; error response `back()->withErrors(['paper_type' => ...])`; no `force`. Unknown DB error not converted into silent success; no image cleanup unless DB delete committed. `QueryException` race from `restrictOnDelete` returns blocked error; no orphaned DB; no unintended `stock_movements` cascade in success because check + FK + transaction.
10. **Race conditions:** concurrent `CreateOrder`, `StockAdmin::adjust`, `StockAdmin::consumeForOrder`, `updateImage`, another delete. Re-check inside transaction with row lock. Concurrent insertion can make DB reject restricted delete; concurrent stock movement can be seen on re-check if lock acquired first; image not deleted if DB not committed. On success no other product references shared image. Failure leaves original product + history + file. `order_items` FK remains final guard.
11. **Regression + scope:** existing order history rendering uses `paperType?->name ?? paper_name`; `OrderReport` joins `paper_types`, but blocked products with `order_items` are never removed; products without `order_items` contribute no order rows. Product `PaperTypeSeeder` re-run not tested as data-preserving restore. Full checkout + catalog + order tests + Stok + ProductImage run. No bulk delete + no hard delete toggle + no schema + no checkout rework. No changes to `resources/views/auth/login.blade.php`.

---

## Files

**Modify**

- `resources/views/admin/stok/index.blade.php`
  - Add per-row `<form method="POST" action="{{ route('stok.paper-types.destroy', $paperType) }}" onsubmit="...confirm...">`, `@csrf`, `@method('DELETE')`, submit button. Reuse existing `canManageOperations` block. Keep existing `data-stock-action` form/modal structure. No nested forms. No change `modals.blade.php`.
- `app/Http/Controllers/StokController.php`
  - Add `use Illuminate\Support\Facades\DB;` (and `use Illuminate\Support\Facades\Log;` only if log warning chosen; existing `RuntimeException`, `Throwable`, `Storage`, `PaperType`, `RedirectResponse` already imported; `QueryException` only if named).
  - Add `public function destroy(PaperType $paperType): RedirectResponse`.
  - Reuse `isProductImagePath`. No request class. No service. No change `store`, `updatePaperType`, `updateImage`, `adjust`, `isProductImagePath`.
- `routes/web.php`
  - Add `Route::delete('/stok/paper-type/{paperType}', [StokController::class, 'destroy'])->name('stok.paper-types.destroy');` inside `super_admin,admin,secretary` group. Do not widen `treasurer`; `canManageOperations` view check reuse.
- Tests
  - Prefer create `tests/Feature/DeletePaperTypeTest.php`; reuse patterns from `StokPageTest`, `ProductImageUploadTest`. If test count pressure, add to existing `StokPageTest` + `ProductImageUploadTest`. No fixture changes.
  - Relevant existing `tests/Feature/StokPageTest.php`, `tests/Feature/ProductImageUploadTest.php`, `tests/Feature/KatalogProdukPageTest.php`, `tests/Feature/CheckoutViewTest.php`, `tests/Feature/CheckoutOrderTest.php`, `tests/Feature/OrderReportTest.php`, `tests/Feature/PaperTypeSeederTest.php` regression only.

**No create**: migration, request class, service, policy, component, JS file, image, seeder change.

## Interfaces

```php
// app/Http/Controllers/StokController.php
public function destroy(PaperType $paperType): RedirectResponse;
```

```php
// proposed route name / method
Route::delete(
    '/stok/paper-type/{paperType}',
    [StokController::class, 'destroy'],
)->name('stok.paper-types.destroy');
```

```php
// internal expectations
// DB::transaction(callable): mixed
// PaperType::query()->lockForUpdate()->findOrFail($paperType->getKey()): PaperType
// PaperType::query()->where('image_path', $imagePath)->exists(): bool
// Storage::disk('public')->delete($imagePath): bool
// back()->with('status', string): RedirectResponse
// back()->withErrors(['paper_type' => string]): RedirectResponse
```

## Tasks

### Task 1: Add failing tests for safe product deletion

**Files:**
- Create: `tests/Feature/DeletePaperTypeTest.php`
- Modify: none until tests prove missing route + method + button.

**Interfaces:**
- Consumes: `PaperType::create`, `Order`, `OrderItem`, `StockMovement`, `User`, `Storage`, `route('stok.paper-types.destroy', $paperType)`, `route('stok.paper-types.update', ...)`, `auth()->user()->role->canManageOperations()`.
- Produces: expected contract for `StokController::destroy`, `stok.paper-types.destroy`, Blade form.

- [ ] **Step 1: Write rendering test**

Test `test_tombol_hapus_produk_render_untuk_admin_dan_sekretaris`:
- Create `PaperType` `name=Produk Hapus`, `course=Praktikum`, `price=1000`, `unit=lembar`, `stock=0`, `is_active=true`.
- `actingAs(User::factory()->admin()->create())->get('/stok')->assertOk()`.
- `assertSee('Hapus')`.
- `assertSee('action="'.route('stok.paper-types.destroy', $paper->id).'"', false)`.
- `assertSee('name="_method" value="DELETE"', false)`.
- `assertSee('name="_token"', false)`.
- Repeat `secretary` + `superAdmin`, or data-provider roles.
- `treasurer` + `student` `assertDontSee(route(...))`; `PKT-A01` protection is server test, not view test.

- [ ] **Step 2: Write clean-delete test**

Test `test_admin_menghapus_produk_bersih_tanpa_mengubah_history`:
- `$paper` name `Produk Bersih`, `stock=0`, `code=PRODUK-BERSIH` if set, `image_path=null`.
- `$existingOrder` + `$existingItem` **on another `PaperType`** to prove unrelated order not changed, or snapshot counts.
- `actingAs(admin)->delete(route(...))->assertRedirect()->assertSessionHas('status', "Produk Produk Bersih dihapus.")`.
- `assertDatabaseMissing('paper_types', ['id' => $paper->id])`.
- `assertDatabaseCount('stock_movements', 0)`.
- If unrelated order item exists, `assertDatabaseHas` + order `total_amount` + `unit_price` unchanged. Simpler separate regression.

- [ ] **Step 3: Write reject tests**

Test `test_hapus_produk_dengan_order_item_ditolak`:
- `$paper` stock `0`.
- `Order::factory()->create(['total_amount' => 1234])`.
- `OrderItem::factory()->create(['order_id' => $order->id, 'paper_type_id' => $paper->id, 'quantity' => 2, 'unit_price' => 1000, 'paper_name' => 'Snapshot Lama', ...])`.
- Capture `order` attributes + item attributes.
- `delete(...)->assertRedirect()->assertSessionHasErrors('paper_type')`.
- `assertDatabaseHas('paper_types', ['id' => $paper->id])`; order item + order unchanged.

Test `test_hapus_produk_dengan_stock_movement_ditolak`:
- `$paper` stock `0`.
- `StockMovement::create(['paper_type_id' => $paper->id, 'type'=>'in','quantity'=>1,'stock_before'=>0,'stock_after'=>1,'note'=>'test','created_by'=>$admin->id])`.
- `delete(...)` errors `paper_type`; product + stock movement remain; no cascade. Note DB stock inconsistency in test okay only to test guard; `stock` separate reject test.

Test `test_hapus_produk_stok_positif_ditolak`:
- `stock=1`, no order/stock movements; `delete`; product remains; no stock movement created; stock still `1`; no file touched.

Test `test_hapus_produk_pkt_a01_ditolak`:
- `code='PKT-A01'`, `stock=0`, no refs; `delete`; product remains; checkout protected; no file touched.

- [ ] **Step 4: Write role tests**

Test `test_hapus_produk_role`:
- allowed `superAdmin`, `admin`, `secretary`; each gets own clean product; `delete` assert redirect + session no errors + DB missing.
- `treasurer`, `student`: `delete` `assertForbidden`; product remains.
- Guest: `delete` `assertRedirect(route('login'))`; product remains. Reset guard `forgetUser` if needed.
- Do not create guest form test.

- [ ] **Step 5: Run test to verify it fails**

Run:
```bash
php artisan test tests/Feature/DeletePaperTypeTest.php
```
Expected: FAIL because `stok.paper-types.destroy` route / `StokController::destroy` / `Hapus` button does not exist. Do not implement before seeing red for the intended reason.

### Task 2: Add safe `StokController::destroy` + route

**Files:**
- Modify: `app/Http/Controllers/StokController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/DeletePaperTypeTest.php`

**Interfaces:**
- Consumes: `PaperType`, `DB`, `Storage`, `isProductImagePath`, `$paperType->orderItems`, `$paperType->stockMovements`, `$paperType->stock`, `$paperType->code`, `$paperType->image_path`, `$paperType->name`.
- Produces: `RedirectResponse` success/error; `$imagePathToDelete` for post-commit cleanup; no public API shape changed besides new route.

- [ ] **Step 1: Register `DELETE stok.paper-types.destroy`**

Route `DELETE /stok/paper-type/{paperType}`; inside `auth` + `role:super_admin,admin,secretary`; **not** in read-only `treasurer` group; **not** public. No `Route::resource` rework.

- [ ] **Step 2: Implement `destroy` transaction + checks**

Required order inside `DB::transaction`:
1. `$fresh = PaperType::query()->lockForUpdate()->findOrFail($paperType->getKey());`.
2. Capture `$name`, `$imagePath`, `$id`.
3. `if ($fresh->code === 'PKT-A01') return rejection` (transaction returns rejection, no delete; `return back()->withErrors...` can happen inside transaction; image not touched. Simpler helper local `$error`, return `['error'=>...]`. Plan leaves exact private helper out; no abstraction unless needed.)
4. `if ($fresh->orderItems()->exists()) reject`.
5. `if ($fresh->stockMovements()->exists()) reject`.
6. `if ((int) $fresh->stock !== 0) reject`.
7. `$imagePathToDelete = safe + unshared candidate`, evaluated **before** `$fresh->delete()` as `$imagePath`; after `$fresh->delete()`, re-evaluate `PaperType::query()->where('image_path', $imagePath)->exists()` if safe. Or check shared before delete `whereKeyNot($fresh->getKey())`. Simpler after delete query no `whereKeyNot`.
8. `$fresh->delete()`.
9. Return `['name'=>$name, 'image_path'=>$imagePathToDelete, 'error'=>null]`.
- Empty `$imagePathToDelete`, `null`, `''`, unsafe, shared → no storage.
- No `is_active` check; Nonaktif + history rules still apply.
- No `stockMovements` delete manual; no `orderItems` delete; no force.
- No `stock` update; no order/snapshot update.
- `$paperType` route object can be stale; use `$fresh`.

Implementation style to keep small:
```php
$result = DB::transaction(function () use ($paperType): array { ... });

if (isset($result['error'])) {
    return back()->withErrors(['paper_type' => $result['error']]);
}
```
Do not put `back()->withErrors` inside transaction + return type mismatch. 
`$result['image_path'] ?? null`, `$result['name']`. 
For early rejects inside transaction, return `['error'=>'...']`; transaction commits no changes. Fine.
Catch `\Illuminate\Database\QueryException` around `DB::transaction`, return `back()->withErrors(['paper_type' => '...']);` only for FK restricted race. But since early rejects don't throw, any `QueryException` on `$fresh->delete()` likely FK. We can state plan; implementer verify driver. Rethrow non-FK. Do not delete `$imagePathToDelete` because transaction threw. 
After transaction success:
```php
$imagePath = $result['image_path'] ?? null;
if (is_string($imagePath) && $imagePath !== '') { try { Storage::disk('public')->delete($imagePath); } catch (Throwable) { log... } }
return back()->with('status', "Produk {$result['name']} dihapus.");
```
Because `isProductImagePath` returns bool. 
`Storage::disk('public')->delete` returns bool; check `if (! Storage::...->delete(...)) log`. Catch `Throwable`. Could avoid `Log` by `report($e)`. `report` helper. But no need log requirement. But plan says log warning. Could require `Log::warning`. 
Success flash regardless image cleanup; perhaps log. 
No `DB::afterCommit` inside transaction; image cleanup after `DB::transaction` returns. 
No `Storage::delete` before DB commit. 

- [ ] **Step 3: Run targeted backend tests**

Run `php artisan test tests/Feature/DeletePaperTypeTest.php`. Expected PASS. Then `vendor/bin/pint app/Http/Controllers/StokController.php routes/web.php tests/Feature/DeletePaperTypeTest.php`.

### Task 3: Add per-row `Hapus` button + confirmation

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Test: `tests/Feature/DeletePaperTypeTest.php`

**Interfaces:**
- Consumes: `route('stok.paper-types.destroy', $paperType)`, `$paperType->name`, `$paperType->id`, `auth()->user()->role->canManageOperations()`.
- Produces: per-row `DELETE` form; no JS state; confirmation uses existing browser `confirm` + no new dependency. Reuse existing styles/tokens.

- [ ] **Step 1: Add button test first**

Test `test_form_hapus_produk_confirmation_dan_csrf`, check `@method('DELETE')`, `@csrf`, route, `Hapus`, confirmation text `Hapus produk`, product name presence, no nested form. `assertStringNotContainsString('</form><form'...)` existing pattern optional.

- [ ] **Step 2: Add Blade form**

Inside existing `@if (auth()->user()->role->canManageOperations())` `Aksi` cell:
- Keep existing tune `<button data-stock-action ...>`.
- Add:
```blade
<form action="{{ route('stok.paper-types.destroy', $paperType) }}"
      class="inline-flex"
      method="POST"
      onsubmit="return confirm(@js('Hapus produk '.$paperType->name.'?'))">
    @csrf
    @method('DELETE')
    <button aria-label="Hapus produk {{ $paperType->name }}"
            class="... text-status-danger ..."
            title="Hapus Produk"
            type="submit">
        <span aria-hidden="true" class="material-symbols-outlined text-[18px]">delete</span>
        <span class="...">Hapus</span>
    </button>
</form>
```
- Use no inline injected product name except `@js(...)` + Blade attribute escaping; if simpler `onsubmit="return confirm('Hapus produk ini?')"`, avoid product name injection. Requirement only confirmation. Safe choice `onsubmit="return confirm('Hapus produk ini? Tindakan ini tidak dapat dibatalkan untuk produk bersih.')"`. But products with history will reject; text `Hapus produk ini?` sufficient. Confirmation title can't show name without careful escaping. Say plan requires safe name. 
- Confirmation honest text `Hapus produk "{{ name }}"? Produk yang sudah punya riwayat pesanan/stok atau stok tersisa akan ditolak; gunakan Non-aktif.`. If using `@js`, verify rendered safety. 
- Existing icon-only pattern uses `<span class=material-symbols-outlined>`. We can use icon-only + `aria-label` + `title`; plus `Hapus` text optional. Keep label `Hapus`. 
- No `formnovalidate` needed. No nested `@method('DELETE')` conflict; separate form.
- `form` inside `td`, no `enctype`. 
- Button classes use existing `hover:bg-surface-container-high`, `text-status-danger`, `hover:text-status-danger`, not invent tokens? `text-status-danger` already used. `hover:text-status-danger` exists likely. Use no unknown. 
- `class="inline-flex items-center justify-center p-2 rounded-full text-status-danger hover:bg-surface-container-high transition-colors"`. 
- `form` `onsubmit="return confirm(...)"`. 
- Confirmation copy `Hapus produk ini? Jika memiliki riwayat pesanan/stok atau stok tersisa, sistem akan menolak.`. 
- `aria-label` `Hapus produk {{ $paperType->name }}`. 

- [ ] **Step 3: Run rendering tests + page regression**

Run `php artisan test tests/Feature/DeletePaperTypeTest.php tests/Feature/StokPageTest.php`. Expected PASS.
Run `npm run build` only if Blade inline JS / assets verification needed; no JS file change. `vendor/bin/pint --test`. Blade formatting can run `vendor/bin/pint`, which formats PHP not Blade? Pint doesn't format Blade. No need npm build because no JS/CSS, but final full verification can run `npm run build`.

### Task 4: Image lifecycle tests + implementation

**Files:**
- Modify: `app/Http/Controllers/StokController.php`
- Test: `tests/Feature/DeletePaperTypeTest.php` + `tests/Feature/ProductImageUploadTest.php`

**Interfaces:**
- Consumes `isProductImagePath`, `Storage::disk('public')`, `$imagePath`.
- Produces `$imagePathToDelete`; no public interface change.

- [ ] **Step 1: Add image cleanup test**

Test `test_hapus_produk_menghapus_gambar_products_terkait`:
- `Storage::fake('public')`.
- `$path='products/produk.jpg'`; `Storage::disk('public')->put($path, 'image')`.
- `Storage::disk('public')->put('products/other.jpg', 'other')`.
- `PaperType::create([... 'image_path'=>$path, 'stock'=>0])`.
- `delete`; `Storage::disk('public')->assertMissing($path); assertExists('products/other.jpg')`; product + no order/stock.

Test `test_hapus_produk_menghapus_gambar_hanya_bila_tidak_dipakai_produk_lain`:
- Two products share `$path`, stock 0 no history; create actual file; delete one; file remains + other product `image_path=$path`; delete other after file remains + product removed; file cleanup perhaps after other product removal if not checked. Only verify after first delete. 
- Note currently `updateImage` deletion checks shared old path only against still-existing other products. We mirror.

Test `test_hapus_produk_tidak_menghapus_file_di_luar_products_atau_path_tidak_aman`:
- `$unsafePaths = ['x.jpg','public/x.jpg','products/../x.jpg','products//x.jpg'? ...]`. `products//x.jpg` safe prefix + no `..`, `Storage::delete` could delete `products//x.jpg` which normalizes `products/x.jpg`! Existing `isProductImagePath` would allow double slash. Don't add test `products//x.jpg` unless verifying current helper. `isProductImagePath` only rejects `..`, NUL, prefix. `products//x.jpg` starts with `products/`; then `products//x.jpg` path resolution may alias `products/x.jpg`. But app-generated paths are safe. Requirement says reuse helper, don't expand. We can list `products/../x`, `public/x`, `x`, `/tmp/x`, `products/x\0`. 
- `products/` alone no `..`, safe `str_starts_with`, would call `delete('products/')`. But harmless. We can test only clearly rejected. 
- `Storage::put('public/x.jpg')`, `Storage::put('x.jpg')`; create `PaperType` image_path `public/x.jpg`, delete product, `public/x.jpg` + `x.jpg` remains. 
- `products/../x.jpg` would require create `x.jpg`; `Storage::put('products/../x.jpg')`; can test `x.jpg` remains. But `Storage::put` itself resolves `..`. We can create `x.jpg`, product `products/../x.jpg`, delete product, `x.jpg` remains. `isProductImagePath` rejects `..`. 
- `products/x\0.jpg` `Storage::put` would throw; just create product with NUL path, no actual file, delete product, no exception from `isProductImagePath`. 
- Null + empty. 

Test `test_rejected_delete_meninggalkan_gambar`:
- Product has `image_path=products/keep.jpg`, stock=1 or order; create file; delete rejected; file still exists + product still references. 

Test `test_image_delete_gagal_tidak_rollback_db_atau_menghapus_file_lain` optional. We can't rely `Storage::fake` delete failure. We can mock `Storage::disk` `delete` returns false or throws. Requirement verification review focus, but implementation says best effort. Could test `Storage::disk('public')->delete` returning false scenario using mock. But not necessary in minimal. However verification plan says test return `false`, throw; Review Focus lists. We should make test steps match. We can say separate test `test_gagal_cleanup_gambar_tidak_membuat_delete_produk_gagal` mock disk `delete` throw; product DB missing; other files safe. 
No need overkill.

- [ ] **Step 2: Implement cleanup**

Reuse `isProductImagePath`; no path sanitization reimplementation. `$imagePathToDelete` only if `$imagePath` `string`, nonempty, `isProductImagePath`, and no other `PaperType` references it. After `$fresh->delete`, `PaperType::query()->where('image_path', $imagePath)->exists()` returns shared check. 
After `DB::transaction`, best-effort `Storage::disk('public')->delete`, catch `Throwable`, `Log::warning`. Don't `throw`. Return success. Check return `false`, log warning. Don't check `Storage::exists` before delete. 
No file rename/copy. No public URL deletion. No directory removal. No image `Storage::delete` for `oldPath` other than current `image_path`. 
On DB rejected or exception before commit, no cleanup. 

- [ ] **Step 3: Run image + stock regression**

Run:
```bash
php artisan test tests/Feature/DeletePaperTypeTest.php tests/Feature/ProductImageUploadTest.php tests/Feature/StokPageTest.php
```
Expected PASS; no other `products/` file removed. 

### Task 5: Full verification + review

**Files:** no further product changes unless a check fails. Review diff only touches controller, route, Blade, tests + this plan. Preserve `resources/views/auth/login.blade.php`.

- [ ] **Step 1: Run formatter**

```bash
vendor/bin/pint
```
Then inspect diff; do not let formatter touch unrelated `resources/views/auth/login.blade.php`. Pint may touch unrelated files if run repo-wide; prefer targeted `vendor/bin/pint app/Http/Controllers/StokController.php routes/web.php tests/Feature/DeletePaperTypeTest.php`. Blade not handled. 

- [ ] **Step 2: Run relevant feature tests**

```bash
php artisan test \
  tests/Feature/DeletePaperTypeTest.php \
  tests/Feature/StokPageTest.php \
  tests/Feature/ProductImageUploadTest.php \
  tests/Feature/KatalogProdukPageTest.php \
  tests/Feature/CheckoutViewTest.php \
  tests/Feature/CheckoutOrderTest.php \
  tests/Feature/OrderReportTest.php \
  tests/Feature/PaperTypeSeederTest.php
```
Expected PASS. Verify `PKT-A01`, checkout + detail + order snapshots + order reports. 

- [ ] **Step 3: Run full test + frontend build**

```bash
composer test
npm run build
```
Expected `composer test` PASS; `npm run build` PASS. If full baseline has unrelated failures, rerun baseline on `git stash` only if safe; do not touch user `resources/views/auth/login.blade.php`. Report any pre-existing failures separately, not as caused by this change. 

- [ ] **Step 4: Claim-by-claim review**

- Claim `delete safe product`: evidence test DB missing + status + KPI recompute.
- Claim `preserve order history`: evidence order/order_item snapshot + total + restrict test + `OrderReport`.
- Claim `preserve stock history`: evidence reject `stock_movements`, no cascade, stock value check.
- Claim `preserve image safety`: evidence `products/` + safe + unshared + no touch on reject + shared + failed cleanup.
- Claim `authorization`: evidence roles + view + CSRF + server route.
- Claim `protected PKT-A01`: evidence reject + checkout/detail tests.
- Claim `no scope creep`: diff no migration + no checkout rework + no bulk + no soft delete + no unrelated formatting. 
- Check `git diff` + `git status`; do not revert user `resources/views/auth/login.blade.php`. 

## Final Response Requirements

When implementation happens, report exactly what changed + tests run + tests not run + blocked/rejected products + `PKT-A01`, `order_items`, `stock_movements`, `stock`, image `products/`, `is_active` fallback + pre-existing failures + no claim full permanent delete for products with history. 
For **this plan-only turn**, no product code has been changed; only this plan document is added. 

## Ponytail Notes

- Skipped full soft-delete + permanent purge + checkout rework; not needed for smallest safe “delete clean product” + Nonaktif fallback. If requirement really means delete products with pesanan/stok history, choose Approach B/C or add explicit permanent-purge + history policy.
- Risk: hard delete only works for products with `stock=0`, no `order_items`, no `stock_movements`, not `PKT-A01`; products with history must be Nonaktif. Risk image cleanup after DB commit can leave orphan file, which is safer than deleting shared/unsafe data. 
- Existing modified `resources/views/auth/login.blade.php` in working tree was not inspected as part of this scope and must not be overwritten. 
