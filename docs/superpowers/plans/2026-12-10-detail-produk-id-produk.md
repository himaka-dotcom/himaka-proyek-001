# Detail Produk Berdasarkan ID Produk Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Katalog produk memakai `PaperType::$id` untuk membuka halaman detail `/detail-produk/{id}`, dan halaman detail menampilkan data produk aktif dari database yang sesuai id, bukan data `PKT-A01` atau teks produk hardcoded.

**Architecture:** Route `/detail-produk/{id?}` tetap memakai nama `detail-produk`, dengan parameter numerik opsional `id`. `DetailProdukController@index(?int $id = null)` memilih `PaperType::active()` by `whereKey($id)` bila id dikirim; pemanggil lama tanpa id mempertahankan fallback `code = PKT-A01`. Katalog mengganti tombol modal dengan link `route('detail-produk', ['id' => $package->id])`. Blade detail memakai `$package->name`, `$package->description ?: $package->specification`, `$package->price`, dan id produk yang diterima controller; semua caller route yang sudah ada tetap jalan karena id bersifat opsional.

**Tech Stack:** Laravel 13, Blade, Eloquent `PaperType`, JavaScript ES modules, PHPUnit, Pint, Vite. Tidak ada dependency baru dan tidak ada migration baru.

**Spec:** Permintaan pengguna pada percakapan + rekonsiliasi kode saat ini. Rancangan singkat untuk perubahan kecil ini ada di bagian *Approaches* di bawah; menunggu review sebelum implementasi.

## Global Constraints

- Identitas produk adalah `paper_types.id`, bukan `name`, `code`, `PKT-A01`, atau slug kategori.
- Hanya produk `is_active = true` yang boleh tampil di katalog/detail.
- Id tidak ditemukan, bukan numerik, atau produk nonaktif menghasilkan 404; jangan fallback diam-diam ke produk lain ketika id dikirim.
- Route lama `/detail-produk` tanpa id tetap hidup untuk `LoginController`, checkout, riwayat pesanan, dan test lama; fallback legacy tidak perlu diubah.
- Harga tetap berasal dari `paper_types.price`; format `Rp` existing tidak diubah.
- Kategori/specification/description kosong tetap render tanpa error.
- Katalog tanpa produk aktif tetap menampilkan empty state.
- Non-goal: checkout, pemilihan produk checkout, `CheckoutController`, `OrderController`, `PaperTypeSeeder`, halaman admin, image upload, migration kolom gambar, perubahan layout.
- `paper_types` tidak punya kolom gambar; imagery static existing tidak diklaim berasal dari database. Hardcoded imagery/thumbnails dan copy non-produk tidak perlu diperbaiki di perubahan ini.
- Verification: test terfokus, test caller lama, Pint untuk file PHP yang diubah, test JS katalog, build Vite; full `composer test` sebagai pemeriksaan akhir.

## Review Focus

1. Produk kedua/produk non-`PKT-A01` dengan id valid menampilkan nama, harga, dan description/specification produk itu, bukan Paket A; test di Task 1 + Task 3.
2. Request id tidak dikenal atau produk inactive menghasilkan 404, tidak render produk lain; test di Task 1 + Task 2.
3. Setiap kartu katalog memakai id kartu/produk sendiri; dua produk tidak saling menukar link; test di Task 1 + Task 3.
4. Field `description`, `specification`, `category`, `code`, `stock` kosong/null tidak memecahkan rendering; test katalog existing + test detail kosong di Task 1 + Task 3.
5. Pemanggil lama `route('detail-produk')` tanpa id tetap menghasilkan URL dan halaman valid; test existing `UserLayoutTest`, `RiwayatPesananPageTest`, `CheckoutViewTest`, test fallback di Task 1 + Task 2.

## Approaches

1. **Recommended — optional numeric id + preserve legacy no-id.** Tambahkan `id` opsional ke route, pilih active `PaperType` by key ketika id ada, dan pertahankan `PKT-A01` hanya sebagai fallback pemanggil lama tanpa id. Katalog kirim id produk. Blast radius terkecil; tidak perlu mencari produk pengganti untuk login/checkout/riwayat.
2. **Required id + update every caller.** `/detail-produk/{id}` wajib; perbarui login, checkout, riwayat, test, dan pilih id nyata untuk setiap link. Lebih bersih dan menghapus `PKT-A01`, tetapi mengubah perilaku pemanggil yang tidak terkait dan membutuhkan keputusan produk untuk pemanggil yang tidak punya konteks produk.
3. **Query parameter `/detail-produk?id={id}`.** Perubahan route paling kecil dan katalog kirim query id; controller membaca `$request->integer('id')`. Tetap preserve fallback tanpa id. Lebih mudah backward compatible, tetapi path id tidak eksplisit, validasi numerik kurang ketat, dan tidak cocok dengan permintaan “id produk untuk identifikasi” yang lebih baik diwakili route parameter.

Pilihan yang direkomendasikan adalah **Approach 1**, karena memenuhi katalog→detail per produk dengan diff terkecil sambil menjaga caller lama. Scope checkout disengaja dipisahkan; catatan risiko di bawah.

## Callers And Surface Checked

- `resources/views/user/katalog-produk/index.blade.php`: kartu `$package`, tombol **Detail** currently opens `#detail-modal`; `.detail-btn`, `data-detail`, `#detail-modal`, `#modal-body`, `[data-close-modal]` only used by katalog + `katalog-produk.js`.
- `resources/js/user/katalog-produk.js`: `.detail-btn` handler, `modal`, `modalBody`, close/backdrop handlers; `.order-btn`, filter chips, `#cart-badge`, toast are unaffected.
- `app/Http/Controllers/DetailProdukController.php`: currently `PaperType::active()->where('code', 'PKT-A01')->firstOrFail()` + active `PickupSession`.
- `routes/web.php`: `/detail-produk` → `detail-produk`, currently no id; `/katalog-produk` passes `$packages`; no route conflict for `/detail-produk/{id}`.
- `app/Http/Controllers/LoginController.php`: `route('detail-produk')` no id.
- `resources/views/user/checkout/index.blade.php`: `route('detail-produk')` no id; checkout separately hardcodes product in controller and is not changed here.
- `resources/views/user/riwayat-pesanan/index.blade.php`: `route('detail-produk')` no id.
- `tests/Feature/KatalogProdukPageTest.php`, `tests/Feature/DetailProdukViewTest.php`, `tests/Feature/UserLayoutTest.php`, `tests/Feature/RiwayatPesananPageTest.php`, `tests/Feature/CheckoutViewTest.php`, `tests/Feature/CheckoutOrderTest.php`.
- `resources/js/user/katalog-produk.test.js`, `resources/js/user/detail-produk.test.js`; detail-page JS needs no change.
- `app/Models/PaperType.php`: integer Eloquent `$id`, `name`, `code`, `specification`, `description`, `price`, `stock`, `category`; no image attribute. `scopeActive`.
- `database/migrations/2026_11_27_142454_create_paper_types_table.php`, `database/migrations/2026_12_03_000002_add_catalog_fields_to_paper_types_table.php`: no image column.

---

### Task 1: Add Regression Tests For Product Id And Correct Database Content

**Files:**
- Modify: `tests/Feature/KatalogProdukPageTest.php`
- Modify: `tests/Feature/DetailProdukViewTest.php`

**Interfaces:**
- Consumes: route `detail-produk`, optional `id`, model `PaperType::$id`, existing `PaperCategorySeeder`, `PaperTypeSeeder`.
- Produces: failing tests proving current hardcoded `PKT-A01`, modal, hardcoded name, no-id behavior, and correct per-id rendering.

- [ ] **Step 1: Replace katalog modal test with per-product id link test**

Replace `test_modal_detail_memakai_deskripsi_paket` with `test_detail_mengarah_ke_halaman_detail_produk_menggunakan_id_produk`. Seed `PaperCategorySeeder` + `PaperTypeSeeder`; read `$package = PaperType::query()->where('code', 'PKT-A01')->firstOrFail()`; request `/katalog-produk`; assert exact HTML `href="{{ route(...) }}"` in test as:

```php
$response->assertSee(
    'href="'.route('detail-produk', ['id' => $package->id]).'"',
    false
);
$response->assertDontSee('data-detail=', false);
```

- [ ] **Step 2: Update existing katalog modal assertion**

In `test_halaman_katalog_menampilkan_paket_aktif_dari_database`, replace `id="detail-modal"` assertion with assertion that `route('detail-produk', ['id' => $package->id])` is rendered, where `$package = PaperType::query()->where('code', 'PKT-A01')->firstOrFail()`. If `$package` cannot be obtained in test, assert rendered `href=".../detail-produk/` + returned id. Keep `id="toast-notification"`, `id="cart-badge"`, `data-category`, `Rp`, name, category, specification assertions. Keep `id="detail-modal"` only if Approach 1 minimal leaves modal; recommended implementation removes it.

- [ ] **Step 3: Prove katalog links are per card, not hardcoded `PKT-A01`**

Without running `PaperTypeSeeder`, create two active `PaperType` rows. Required fields per migration/model: `name`, `course`, `price`, `is_active`; safe extras `code`, `specification`, `description`, `paper_category_id`. Request `/katalog-produk`. Assert `route('detail-produk', ['id' => $first->id])` and `route('detail-produk', ['id' => $second->id])` are both present, and `/detail-produk/PKT-A01` is not used. Because `paper_types.code` is unique, use `KRT-A01` + `KRT-B01`, not `PKT-A01`. `/detail-produk/PKT-A01` is a non-numeric URL check only; actual hardcoded check is rendered href not containing `PKT-A01` as id.

- [ ] **Step 4: Add `test_detail_produk_memakai_paper_type_dari_id`**

Create two active paper types, e.g. first `name = 'Kertas Paket Satu'`, `price = 50000`, second `name = 'Kertas Gambar A3'`, `code = 'KRT-G01'`, `course = 'Gambar Teknik'`, `price = 15000`, `specification = 'Kertas kalkir A3'`, `description = 'Deskripsi produk dari database.'`, `is_active = true`. Request `route('detail-produk', ['id' => $second->id])`. Assert OK; see `$second->name`, `Rp 15.000`, `$second->description`; see `data-base-price="15000"`, false; `assertDontSee($first->name)`; `assertDontSee('Paket   A')`; `assertDontSee('Rp 50.000')`. Use `$second->id`, not `$second->code`, in the URL.

- [ ] **Step 5: Add `test_detail_produk_memakai_specification_bila_description_kosong`**

Create active product with `description = null`, `specification = 'Item satu, Item dua'`. Request by id. Assert OK + see `Item satu, Item dua`; no error. Separate empty test or extend Step 4 only if implementation chooses checklist; minimal rendering only requires `description ?: specification`.

- [ ] **Step 6: Add `test_detail_produk_tanpa_kategori_dan_spesifikasi_tetap_render_dari_database`**

Create active product `paper_category_id = null`, `specification = null`, `description = null`, unique name/code/course/price. Request by id. Assert OK + name + formatted price + no `Paket Praktikum` requirement (katalog-only fallback). Do not require category output.

- [ ] **Step 7: Add `test_detail_produk_id_tidak_dikenal_dan_inactive_tidak_tampil`**

Request `route('detail-produk', ['id' => $unknownId])` → `assertNotFound`. Create inactive product → request its `id` → `assertNotFound`. Request `/detail-produk/bukan-angka` → `assertNotFound`, relying on `whereNumber`. Request `/detail-produk/{$inactive->id}` must not render `$inactive->name`.

- [ ] **Step 8: Preserve no-id legacy test**

Add `test_detail_produk_tanpa_id_mempertahankan_fallback_legacy`. Seed `PaperTypeSeeder`. Request `/detail-produk`. Assert OK + `Paket A - Bundel Lengkap Kertas Laporan Praktikum` + `Rp 50.000`. Existing `DetailProdukViewTest` price tests already request no-id against `PKT-A01`; they can remain if fallback is implemented, but this test makes the compatibility choice explicit.

- [ ] **Step 9: Run tests to verify they fail**

Run:

```bash
php artisan test tests/Feature/KatalogProdukPageTest.php tests/Feature/DetailProdukViewTest.php
```

Expected: FAIL because katalog renders `.detail-btn`, no `/detail-produk/{id}` route, controller ignores id and reads `PKT-A01`, detail name is hardcoded `Paket   A`, description is hardcoded, and no-id fallback currently targets `PKT-A01`. Existing no-id tests should still pass once implementation preserves fallback.

### Task 2: Add Numeric Product Id Route And Eloquent Lookup

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/DetailProdukController.php`
- Test: `tests/Feature/DetailProdukViewTest.php`
- Test: `tests/Feature/KatalogProdukPageTest.php`

**Interfaces:**
- Consumes: `PaperType::active(): Builder`, `PaperType::$id`, route parameter `id`, `PickupSession::active()->ordered()`.
- Produces: `Route::get('/detail-produk/{id?}', [DetailProdukController::class, 'index'])->name('detail-produk')->whereNumber('id')`.
- Produces: `DetailProdukController::index(?int $id = null): \Illuminate\View\View` (or existing untyped return style if Pint/project convention prefers; parameter name and nullability must match).

- [ ] **Step 1: Change route**

Replace `Route::get('/detail-produk', ...)` with optional `/detail-produk/{id?}` + `whereNumber`. Keep `/detail-produk` matching no-id. Do not create a second route name. Keep route outside `auth`, as currently public. Do not change checkout/login/riwayat because no-id still works. No route `{paperType}` model binding because lookup must explicitly include `is_active`.

- [ ] **Step 2: Change controller query**

Replace hardcoded query with:

```php
$packageQuery = PaperType::active();

if ($id !== null) {
    $packageQuery->whereKey($id);
} else {
    $packageQuery->where('code', 'PKT-A01'); // legacy no-id only
}

$package = $packageQuery->firstOrFail();
```

When `$id` is provided, **only** `whereKey($id)` + `is_active`; do not OR/AND `code = PKT-A01`, do not silently fall back, do not find inactive. Keep `PKT-A01` branch only in `else`, not in id branch. Keep `$sessions`. Preserve view name `user.detail-produk.index`. Return `$package` + `$sessions`. Load `category` only if Blade renders it; minimal recommended rendering does not require it. Do not change image fields because none exist.

- [ ] **Step 3: Run route/controller regression tests**

Run:

```bash
php artisan test tests/Feature/DetailProdukViewTest.php tests/Feature/KatalogProdukPageTest.php tests/Feature/UserLayoutTest.php tests/Feature/RiwayatPesananPageTest.php
```

Expected currently: route/controller tests for id may pass, katalog link test still fails until Task 3; existing no-id tests pass if fallback kept.

### Task 3: Link Katalog Cards By Product Id And Render Product-Specific Detail Data

**Files:**
- Modify: `resources/views/user/katalog-produk/index.blade.php`
- Modify: `resources/views/user/detail-produk/index.blade.php`
- Modify: `resources/js/user/katalog-produk.js`
- Test: `tests/Feature/KatalogProdukPageTest.php`
- Test: `tests/Feature/DetailProdukViewTest.php`
- Test: `resources/js/user/katalog-produk.test.js`

**Interfaces:**
- Consumes: `$package->id`, `$package->name`, `$package->description`, `$package->specification`, `$package->price`, `$package->category`, `$package->stock`, `$package->is_low_stock`.
- Produces: katalog link href `route('detail-produk', ['id' => $package->id])`.
- Produces: detail page `$package` selected by id; title + description + price from that `PaperType`.
- Unchanged: `.order-btn`, `data-product`, cart count, filters, `detail-produk.js`, checkout URLs.

- [ ] **Step 1: Replace katalog Detail button with anchor keyed by id**

Current button shape lines ~99-108. Replace `<button class="detail-btn ..." data-detail="..." type="button">Detail</button>` with an `<a>` keeping existing visual classes + `href="{{ route('detail-produk', ['id' => $package->id]) }}"`. Keep `@disabled` only on `.order-btn`, never on this link. Keep `data-stock`, `data-category`, product name/category/specification/price/stock rendering unchanged. Do not identify by `$package->name`, `$package->code`, `PKT-A01`, `$package->code ?? id`, or `$loop->index`. `@forelse` key not required.

- [ ] **Step 2: Remove katalog modal path (recommended cleanup)**

Remove `data-detail`. Remove `{{-- Modal Detail Paket --}}` `<dialog id="detail-modal">...` from katalog. In `katalog-produk.js`, remove `modal`, `modalBody`, `.detail-btn` listener, `[data-close-modal]`, backdrop `if (modal)`. Keep `modal` names in `resources/js/user/detail-produk.js`; they are unrelated. Update existing test asserting `id="detail-modal"`. If implementer chooses minimal variant, instead add `event.preventDefault()` is **not** correct for an `<a href>`; remove the `.detail-btn` JS listener at minimum so native link navigation is not blocked. Keeping dormant modal markup is acceptable but not recommended.

- [ ] **Step 3: Render actual product in detail title**

Replace `@section('title', 'Paket A — ...')` with `@section('title', $package->name . ' — HIMAKA Logistik')` or `@section('title', $package->name)`. Replace `@section('description', ... hardcoded Paket A ...)` with DB-derived `$package->description ?: $package->specification ?: $package->name`. Replace hardcoded `<h1>Paket   A</h1>` with `{{ $package->name }}`. Replace hardcoded product description paragraph with `{{ $package->description ?: $package->specification }}`; Blade renders empty string if neither exists. Do not invent placeholder product copy. Replace image `alt="Paket A..."` with `alt="Foto {{ $package->name }}"`; source image handling remains explicitly unchanged because no DB image column exists.

- [ ] **Step 4: Keep price source and quantity behavior**

Keep existing `$package->price` in `data-base-price`, `Rp {{ number_format((float) $package->price, 0, ',', '.') }}`, initial `#subtotalDisplay`, JS `unitPrice`, `checkoutUrl`, `clampQuantity`. Price must track whichever `$package->id` was requested. No checkout `paper_type_id` change in this task.

- [ ] **Step 5: Run PHP + JS + view regression tests**

```bash
php artisan test tests/Feature/KatalogProdukPageTest.php tests/Feature/DetailProdukViewTest.php tests/Feature/UserLayoutTest.php tests/Feature/RiwayatPesananPageTest.php tests/Feature/CheckoutViewTest.php
node --test resources/js/user/katalog-produk.test.js resources/js/user/detail-produk.test.js
```

Expected: PASS. Existing `DetailProdukViewTest` no-id price tests continue using seeded `PKT-A01`; katalog tests no longer require `#detail-modal`.

### Task 4: Full Verification And Final Scope Check

**Files:**
- No new product files beyond modifications listed above.

**Interfaces:**
- Consumes all changes from Tasks 1-3; verifies no caller is left with invalid `route('detail-produk')` or hardcoded product identity.

- [ ] **Step 1: Scan callers**

Run equivalents of:

```bash
grep -R "route('detail-produk'\|route(\"detail-produk\"\|/detail-produk" -n app resources routes tests
grep -R "PKT-A01" -n app/Http/Controllers/DetailProdukController.php resources/views/user/katalog-produk resources/views/user/detail-produk
grep -R "data-detail\|detail-modal\|modal-body\|detail-btn" -n resources tests
```

Confirm `PKT-A01` remains only in legacy no-id controller fallback (Approach 1), katalog `$images` key if existing, seeders/tests, checkout (unchanged known issue); not in katalog Detail links. Confirm every `route('detail-produk')` no-id caller still works. Confirm no `route('detail-produk')` caller was accidentally passed `code`, `name`, `PKT-A01`, or `$loop->index`. Confirm no other `.detail-btn` listener needs event coordination.

- [ ] **Step 2: Run focused + full tests**

```bash
php artisan test tests/Feature/KatalogProdukPageTest.php tests/Feature/DetailProdukViewTest.php tests/Feature/UserLayoutTest.php tests/Feature/RiwayatPesananPageTest.php tests/Feature/CheckoutViewTest.php tests/Feature/CheckoutOrderTest.php
composer test
```

- [ ] **Step 3: Lint + build**

```bash
vendor/bin/pint app/Http/Controllers/DetailProdukController.php routes/web.php tests/Feature/KatalogProdukPageTest.php tests/Feature/DetailProdukViewTest.php
node --test resources/js/user/katalog-produk.test.js resources/js/user/detail-produk.test.js
npm run build
```

Pint Blade files are not required; `vendor/bin/pint` formats PHP only. No JS formatter configured. Full test must not be reported as passed unless run.

- [ ] **Step 4: Manual verification in existing app**

Open `/katalog-produk`; click **Detail** on at least two active products; confirm URL `/detail-produk/{id}` uses each `paper_types.id`; name, price, description/specification match admin/DB for `id`; name `Paket A`, price `PKT-A01`, or hardcoded title is not reused for other products; unknown `/detail-produk/999999` and inactive id return 404; `/detail-produk` legacy no-id still opens; filters, order button, checkout link, pickup sessions, quantity, subtotal still work on a rendered detail page.

## Self-Review

- **Spec coverage:** katalog id link (Task 1 + 3); correct active `PaperType` by id (Task 1 + 2); DB name/price/description/specification (Task 1 + 3); all `route('detail-produk')`, `.detail-btn`, modal, `PKT-A01`, katalog/produk-stok/test callers checked; no migration; no checkout scope creep; plan created before implementation.
- **Step scan:** each test/implementation step names file, exact signature or rendered output, command + expected result; no TBDs; no silent fallback when id is invalid; legacy no-id behavior explicitly preserved.
- **Type consistency:** route param `id` ↔ `?int $id`; `PaperType::$id` integer; named route `detail-produk`; view variable remains `$package`; `$package->description`, `$package->specification`, `$package->price`, `$package->name`, `$package->id`; `route('detail-produk', ['id' => $package->id])`.
- **Review Focus:** five likely failure modes listed; each maps to tests in Tasks 1-3. Additional checks cover invalid numeric ids, inactive ids, legacy no-id, empty nullable fields, per-card ids, unchanged checkout/detail JS.
- **Proportion:** small change; no abstraction, no new file for product data, no repository/service, no image schema, no checkout rewrite, no seeder rewrite.

## Known Separate Risks / Follow-ups (Not Required By This Request)

1. **Checkout still chooses `PKT-A01`.** `CheckoutController::index()` uses `where('code', 'PKT-A01')`, checkout hidden input relies on `$package->id`, and `CreateOrder` receives `items[0][paper_type_id]`. Making **Pesan Sekarang** on every detail page checkout *that* product requires a separate task: pass `product`/`paper_type_id` + quantity/session query params, read active `PaperType::findOrFail($id)`, render it, send the selected id, tests for product A + product B + invalid/inactive ids. The katalog **Pesan Sekarang** order button currently only increments demo cart; only its **Detail** link is in scope.
2. **No image source in DB.** `paper_types` has no image/media column. Correct per-product imagery needs schema + storage + admin upload or verified per-product image mapping; do not silently show Paket A images for another product. The minimal plan only fixes hardcoded product name/description/price data, not images.
3. **Static hardcoded copy elsewhere in detail page.** Generic marketing, thumbnails, pickup location, static badges, placeholder buttons are unchanged. They are not shown to be product DB fields in current schema.
4. **No-id legacy fallback.** `/detail-produk` without id remains `PKT-A01`; a fully id-only world should use Recommended **Approach 2**, update no-id callers, then drop `PKT-A01`. Not part of the smallest change.
5. **Other hardcoded products.** `CheckoutController::PKT-A01`, checkout template product-specific output, `PaperTypeSeeder`, docs mentioning only one product, `PesananController`, etc. remain unchanged; see existing `docs/superpowers/plans/2026-12-09-add-produk-stok.md`.
