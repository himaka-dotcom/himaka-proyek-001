# Add Produk pada Admin Stok Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Tambahkan aksi **Tambah Jenis Kertas / Produk** pada `/stok` agar admin/sekretaris dapat membuat baris `paper_types` baru, lalu mengisi stok dan memantau/mutasi stok lewat alur `StockAdmin` yang sudah ada.

**Architecture:** Gunakan `PaperType` yang sudah ada sebagai master produk; **tidak perlu tabel `products` baru**. Tambahkan `POST` `StokController::store()` + `StorePaperTypeRequest`, route `stok.paper-types.store`, dan modal/form terpisah. Produk baru dibuat `stock=0`, `min_stock=0`, `is_active=true`; stok awal/koreksi memakai restok/opname existing, bukan menulis `stock` langsung. Scope plan ini **inventory-only**; checkout publik tetap hardcoded `PKT-A01`.

**Tech Stack:** Laravel 13 / PHP 8.3, Blade, Tailwind v4, PHPUnit; tidak ada migration atau dependency baru.

**Spec:** Permintaan pengguna untuk add produk pada `resources/views/admin/stok/index.blade.php`; temuan struktur DB + flow dari repo. Scope dipilih pengguna: **Plan A inventory-only**, bukan checkout multi-produk. Lihat **Approaches**.

## Global Constraints

- Halaman target `resources/views/admin/stok/index.blade.php`; modal existing `resources/views/admin/stok/modals.blade.php`; jangan buat modal kedua bila bisa reuse pola existing.
- Controller target `app/Http/Controllers/StokController.php`; service target `app/Services/StockAdmin.php`; model `app/Models/PaperType.php`; routes `routes/web.php`.
- Tombol existing `Tambah Jenis Kertas` saat ini `cursor-not-allowed opacity-60`, `type="button"`, belum punya action; kata-kata UI proyek pakai Bahasa Indonesia dan token Tailwind existing. Boleh label `Tambah Produk`, tetapi field DB tetap `paper_types`.
- Akses mengikuti route `stok.adjust` + `stok.paper-types.update`: `auth` + `role:super_admin,admin,secretary`; view action hanya `auth()->user()->role->canManageOperations()`. `treasurer`, `student`, guest ditolak server-side.
- **Tidak ada hard delete produk.** `order_items.paper_type_id` `restrictOnDelete`; nonaktifkan `paper_types.is_active=false`, pertahankan histori. `stock_movements.paper_type_id` `cascadeOnDelete`, alasan lain jangan hapus.
- `PaperType::$fillable`: `paper_category_id`, `name`, `code`, `course`, `specification`, `price`, `unit`, `sheets_per_unit`, `stock`, `min_stock`, `description`, `is_active`.
- `paper_types` schema:
  - `id`, `paper_category_id` nullable FK `paper_categories.id` `nullOnDelete`
  - `name` string(255) required
  - `code` string(30) nullable unique
  - `course` string(255) required
  - `specification` string(255) nullable
  - `price` decimal(10,2) required; input `required`, `numeric`, `min:0`, `max:99999999.99`, `decimal:0,2`
  - `unit` string(20) default `lembar`
  - `sheets_per_unit` unsigned integer nullable
  - `stock` unsigned integer default `0`
  - `min_stock` unsigned integer default `0`
  - `description` text nullable
  - `is_active` boolean default `true`
  - `created_at`, `updated_at`
- `PaperType` casts `price` `decimal:2`, `stock` integer, `min_stock` integer, `sheets_per_unit` integer, `is_active` boolean.
- `paper_categories` schema: `id`, `name`, `slug`, `description`, `is_active`, `sort_order`, timestamps; **tidak wajib** untuk scope minimal. `paper_category_id=null`.
- `order_items` schema + rules:
  - `order_id` FK `orders.id` `cascadeOnDelete`
  - `paper_type_id` FK `paper_types.id` `restrictOnDelete`
  - `paper_name`, `course`, `paper_specification`, `unit` snapshot nullable di DB; diisi `CreateOrder`
  - `quantity` unsigned integer
  - `unit_price` decimal(10,2); harga diambil server dari `paper_types.price`, bukan client
  - `UNIQUE(order_id, paper_type_id)`
  - snapshot `paper_name`, `course`, `paper_specification`, `unit`, `unit_price` tidak berubah saat master produk berubah
- `stock_movements` schema:
  - `paper_type_id`, `type` (`in` / `out` / `adjustment`), `quantity` integer bertanda
  - `stock_before`, `stock_after`, `reference` nullable, `note` nullable, `created_by` nullable FK `users.id` `nullOnDelete`, timestamps
  - `in`: `quantity=amount`, `stock_after=stock_before+amount`
  - `adjustment`: `quantity=stock_after-stock_before`, bisa positif/negatif/nol; `stock_after=amount`
  - `out`: `quantity=-amount`, `stock_after=stock_before-amount`
- `StockAdmin::adjust()` memakai `DB::transaction`, `lockForUpdate`, `stock`, `note`, `created_by`; menolak `stock_after < 0`. `AdjustStockRequest` `restock` `amount` minimal 1; `opname` `amount` minimal 0; `note` `max:255`.
- `StockAdmin::overview()` `paperTypes` semua produk aktif/non-aktif, `withSum('orderItems as needed', 'quantity')` hanya `orders.status` `ordered` + `printed`; `needed` `0` bila kosong; `deficit=Σmax(0, needed-stock)`; `deficitTypes`; `totalTypes`; `activeTypes`; `inventoryValue=Σstock * price` (nilai inventaris saat ini, bukan cost purchase); KPI `queueOrders`, `activeOrders`, `lastAudit`.
- `StokController::index` returns `StockAdmin::overview()`; `session('status')`, `$errors`. Flash `status`; validation `back` + `withInput` dari Laravel.
- `StokController::updatePaperType()` existing hanya update `price`, `is_active`; `StokController::adjust()` existing `restock`→`in`, `opname`→`adjustment`. Tidak mengubah order histori.
- `StockAdmin::consumeForOrder()` dipanggil `OrderAdmin::updateStatus()` pada `printed -> ready`, **bukan** `ordered -> printed`; melakukan `lockForUpdate`, check stock, reduce `paper_types.stock`, insert `out`, `reference=order.code`, `quantity=-quantity`, `note`, `stock_before`, `stock_after`. Jika stok kurang `OrderRuleViolation`, transaksi gagal.
- `CreateOrder::handle()` public flow `OrderController::store` + `StoreOrderRequest`; `PaperType::active()`; items `paper_type_id` + `quantity`; order `ordered`; `total_amount=Σquantity * paper_types.price`. Public checkout contoh existing `CheckoutController::PKT-A01`, `DetailProdukController::PKT-A01`, `resources/views/user/checkout/index.blade.php`, katalog `resources/views/user/katalog-produk/index.blade.php`.
- **Current hardcoded product constraints:** `CheckoutController::index` currently `PaperType::query()->where('code','PKT-A01')->firstOrFail()`, not active; `CheckoutController` does not filter active; `DetailProdukController` uses `PaperType::active()->where('code','PKT-A01')->firstOrFail()`; checkout form only `items[0]`; `PesananController::storeManual` currently chooses `PaperType::query()->active()->firstOrFail()`, **not** `$data['paper_type_id']`, comment says only one package; `KatalogProdukController::index` returns view with hardcoded products in Blade; `database/seeders/PaperTypeSeeder.php` `updateOrCreate(code=PKT-A01,...)`, then sets `is_active=false` for `code != PKT-A01` (SQL `!=` tidak match `code=null`; produk code kosong perlu check terpisah); `resources/views/admin/pesanan/create.blade.php` says only one package; `docs/superpowers/specs/2026-12-05-stok-page-design.md` originally marks add/edit kertas as non-goal; current request would explicitly override add scope.
- Pricing: changing `price` affects new order `unit_price`, `orders.total_amount`, `StockAdmin::inventoryValue`, but not existing `orders`, `order_items`, `stock_movements`. Price `0`, decimal `0.01`, `99999999.99` valid; `''`, `null`, `-1`, `abc`, `1.234`, `99999999.991`, `100000000`, `NaN`, `INF`, missing rejected.
- UI formatting output `Rp` + `number_format(..., 0, ',', '.')`; harga preserve existing `formatPrice` / `priceToDisplay` behavior bila dipakai; jangan kirim angka ber-separator `1.234` ke validator numeric.
- Baseline test run `php artisan test tests/Feature/StokPageTest.php`: **22 passed, 1 failed**, 126 assertions; failure pre-existing `StokPageTest::test_halaman_stok_menampilkan_data_dan_kpi_dari_database` at `Rp 11.106`, karena output `Rp` dan `{{ ... }}` terpisah newline. Jangan anggap regresi feature ini kecuali diff menyentuhnya; jangan “fix” baseline tanpa scope.

## Review Focus

1. Produk baru valid `name`, `course`, `price`, `unit`, `specification`; `name=''`, `name=null`, `name=hilang`, `course=''`, `price=''`, `price=null`, `price='abc'`, `price='-1'`, `price='1.234'`, `price='99999999.991'`, `price='100000000'`, `unit=''`, `unit>20`, `specification>255`, `name>255`, `course>255` ditolak validation, tidak SQL error; `price=0`, `price=0.01`, `price=1234`, `price=1234.56`, `price=99999999.99`, string numeric valid diterima; name/course berisi `&` / `'` ter-render aman.
2. Role `super_admin`, `admin`, `secretary` boleh; `treasurer`, `student`, guest ditolak; UI button hanya `canManageOperations`; request `authorize=true` karena route middleware, **server-side route tetap wajib**; validation tidak membocorkan data.
3. Validation gagal membuka ulang add modal + `old('name')`, `old('course')`, `old('specification')`, `old('price')`, `old('unit')`, `old('is_active')`, `old('paper_type_id')` pada stock modal existing tetap aman; jangan menimpa `paper_type_id`, `amount`, `note`, `type` existing; pisahkan session `_old_input` add form vs stock adjust; jangan menyentuh `session()->has('_old_input.paper_type_id')` existing.
4. Produk baru `stock=0`, `min_stock=0`, `paper_category_id=null`, `code=null`, `sheets_per_unit=null`, `description=null`, `is_active=true`; `unit='lembar'` bila tidak diisi; `price` numeric string disimpan decimal; `stock` unsigned tidak pernah negatif; `needed=0`; KPI `totalTypes`, `activeTypes`, `inventoryValue`, `deficit` tidak rusak; produk aktif muncul di `PaperType::active()`.
5. Produk baru bisa `restock`: `amount=1` integer minimal; `StockMovementType::In`; `stock_before=0`, `stock_after=amount`, `quantity=amount`, `created_by=user`, `note`; `stock_movements` ditambah hanya oleh `StockAdmin::adjust`, bukan create produk; `stock` final = amount; `amount=0` ditolak untuk restock, `amount=0` valid untuk `opname`.
6. Produk baru bisa `opname`: `amount=0`, `amount>0`, exact physical stock; `quantity=after-before`, `stock_before`, `stock_after`; opname `amount` integer `min:0`; `amount` missing/invalid/negative ditolak; stock before no negative.
7. Flow pesanan baru untuk produk baru **hanya bila checkout memilih `paper_type_id`**: `CreateOrder` memerlukan produk `is_active=true`, `quantity` integer `1..50` dari `StoreOrderRequest`, `unit_price=paper_types.price`, snapshot `paper_name`, `course`, `paper_specification`, `unit`, `total_amount`; stok dipotong `printed -> ready`, tidak saat `ordered`, `ordered -> printed`, `ready`, `picked_up`, `cancelled`. Jangan mengklaim checkout publik sudah menjual produk baru.
8. `is_active=false` mencegah order baru `StoreOrderRequest` + `CreateOrder`; order lama tidak dihapus/diubah; `price`, `name`, `course`, `specification`, `unit` tidak diedit oleh plan ini; nonaktif via `StokController::updatePaperType` existing; `PaperTypeSeeder` akan menonaktifkan produk selain PKT-A01 bila dijalankan pada baris `code` terisi; `code=null` perlu check terpisah; jangan mengandalkan seeder di samping produk admin.
9. **Scope check:** jangan menambah migration `products`, `image`, `paper_category_id`, `code`, `min_stock`, `sheets_per_unit`, `description`, `unit` options, `stock` field di create form, `stock_movements` manual `out`, ekspor XLS, filter/search, bulk action, checkout multi-produk, katalog DB, atau permission baru. “Full sellable” memerlukan plan terpisah.

---

## Current State

### Struktur DB relevan

```text
paper_types (master produk / jenis kertas / paket)
├── order_items.paper_type_id       restrictOnDelete
│   ├── order_id                    cascadeOnDelete
│   ├── paper_name                  snapshot
│   ├── course                      snapshot
│   ├── paper_specification         snapshot
│   ├── quantity
│   ├── unit                        snapshot
│   └── unit_price                  snapshot
└── stock_movements.paper_type_id   cascadeOnDelete
    ├── type                        in | out | adjustment
    ├── quantity                    positif/negatif tergantung type
    ├── stock_before / stock_after
    ├── reference / note
    └── created_by

orders
└── order_items.order_id
    orders.status = ordered | printed | ready | picked_up | cancelled

paper_categories
└── paper_types.paper_category_id   nullable, nullOnDelete
```

### Flow data aktual

1. Admin `GET /stok` → `StokController::index` → `StockAdmin::overview()` → `paperTypes`, `kpi` → `admin.stok.index`.
2. `StockAdmin::overview()` menghitung `needed` dari `order_items.quantity` untuk order `ordered` + `printed`; membandingkan `paper_types.stock`; `deficit`; `inventoryValue`.
3. Admin existing **Simpan Perubahan Stok** `POST /stok/adjust` `paper_type_id`, `type=restock|opname`, `amount`, `note` → `AdjustStockRequest` → `StockAdmin::adjust` `StockMovementType::In` / `StockMovementType::Adjustment`.
4. Admin existing **Simpan Harga & Status** `POST /stok/paper-type/update` `paper_type_id`, `price`, `is_active` → `UpdatePaperTypeRequest` → `PaperType::update(price,is_active)`; tidak membuat `stock_movements`; tidak menyentuh `stock`, order, order item.
5. Order baru `POST /pesanan` → `StoreOrderRequest` → `OrderController::store` → `CreateOrder::handle`.
6. `CreateOrder` mengambil `PaperType::active()`, harga dari DB, membuat `order_items`, `orders.total_amount`, snapshot; order `ordered`.
7. `OrderAdmin::updateStatus`: `ordered→printed`, `ordered→cancelled`, `printed→ready`, `ready→picked_up`; pembatalan hanya dari `ordered`; cancelled/picked_up terminal.
8. Saat `printed→ready`, `StockAdmin::consumeForOrder()` mengurangi `paper_types.stock` dan membuat `stock_movements.type=out`.
9. Print slip order status `printed`, bukan konsumsi stok; stok keluar saat `ready`.
10. Public catalog `/katalog-produk` hardcoded; checkout `PKT-A01` hardcoded; admin manual `PesananController::storeManual` memilih active pertama, **bukan produk pilihan**; relevan bila scope full checkout.

---

## Approaches

### A. Inventory-only add product (**dipilih pengguna**)

Buat `paper_types` baru dari admin stok, default `stock=0`, active, harga + katalog minimal, lalu gunakan restock + opname existing. **Tidak mengubah checkout.** Baik bila “add produk” berarti tambah master stok, bukan produk bisa dipesan mahasiswa.

- **Trade-off:** produk baru aktif di stok tidak otomatis muncul di checkout publik karena checkout/katalog existing hardcoded `PKT-A01`.
- **Risk:** user mengira produk bisa dipesan; harus eksplisit di UI/plan.

### B. Full sellable product

Semua A + checkout product picker + kirim `paper_type_id`; hapus hardcoded `PKT-A01` di `CheckoutController`, `DetailProdukController`, checkout; katalog DB; admin manual memilih produk; stop `PaperTypeSeeder` menonaktifkan produk lain; quantity per produk; tests checkout/order/katalog; field `image`, `paper_category_id`, `description`, `code`, `min_stock`, `sheets_per_unit` hanya bila diperlukan.

- **Trade-off:** diff lebih besar, perlu produk mana yang dijual, image, unit, kategori, harga, detail, quantity rules, seeder conflict, order snapshot.
- **Recommendation:** pilih B hanya bila tujuan user adalah produk muncul + bisa dipesan, bukan hanya stok.

### Approaches dibuang

- **Tidak menambah apa-apa:** restock/opname hanya untuk produk existing, tidak memenuhi add produk.
- **CRUD penuh produk:** terlalu besar; edit name/course/unit/specification/code, kategori, image, hapus, filter tidak diminta.
- **Tabel `products` baru:** tidak perlu karena `paper_types` sudah master inventory + order + stock.

---

## Files

**Modify**

- `resources/views/admin/stok/index.blade.php`
  - aktifkan tombol Tambah Jenis Kertas / Produk
  - trigger `openAddPaperTypeModal()`
  - tampilkan flash/error existing
  - render add modal include existing `admin.stok.modals`
  - jangan menghilangkan stock modal existing
- `resources/views/admin/stok/modals.blade.php`
  - modal `addPaperTypeModal`, form `addPaperTypeForm`, `@csrf`, `method="POST"`, `action="{{ route('stok.paper-types.store') }}"`
  - fields `name`, `course`, `specification`, `price`, `unit`, `is_active` bila memilih checkbox; minimal `unit=lembar`
  - `@error`, `old()`, close/cancel, `@if (session()->has('_old_input.name')) openAddPaperTypeModal(); @endif` bila validation add form
  - pisahkan reopen existing stock `session()->has('_old_input.paper_type_id')`
- `app/Http/Controllers/StokController.php`
  - `store(StorePaperTypeRequest $request): RedirectResponse`
  - reuse `PaperType`, `StockMovementType`, `StockAdmin` hanya bila stok awal ditambah; minimal no initial stock
- `routes/web.php`
  - `POST /stok/paper-type` name `stok.paper-types.store`, dalam `super_admin,admin,secretary`, jangan ubah group `stok` view `super_admin,admin,secretary,treasurer`
- `tests/Feature/StokPageTest.php`
  - test render, create valid/invalid, role, restock, order flow snapshot, nonaktif, KPI

**Create**

- `app/Http/Requests/StorePaperTypeRequest.php`
- `docs/superpowers/plans/2026-12-09-add-produk-stok.md` (plan ini)

**No migration**; `paper_types` sudah punya kolom yang dibutuhkan.

**Interfaces**

```php
// app/Http/Requests/StorePaperTypeRequest.php
public function authorize(): bool;       // return true; route middleware menjaga akses
public function rules(): array;         // lihat validation di bawah

// app/Http/Controllers/StokController.php
public function store(StorePaperTypeRequest $request): RedirectResponse;
```

```php
// Validation minimal
[
    'name' => ['required', 'string', 'max:255'],
    'course' => ['required', 'string', 'max:255'],
    'specification' => ['nullable', 'string', 'max:255'],
    'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
    'unit' => ['required', 'string', 'max:20'], // default lembar; bila tidak diisi prepareForValidation merge
    // 'code' => ['nullable','string','max:30','unique:paper_types,code'], // hanya bila ditampilkan
    // 'is_active' => ['required','boolean'],   // hanya bila ditampilkan; default true
    // 'stock' => ['nullable','integer','min:0'], // hanya bila scope menambah stok awal
]
```

```php
// Create minimal
$data = $request->validated();
$paperType = PaperType::query()->create([
    'name' => trim($data['name']),
    'course' => trim($data['course']),
    'specification' => $data['specification'] ?? null,
    'price' => $data['price'],
    'unit' => $data['unit'] ?? 'lembar',
    'stock' => 0,
    'min_stock' => 0,
    'is_active' => true,
    // paper_category_id, code, sheets_per_unit, description tetap null/default
]);
```

**Initial stock opsional, hanya bila requirement meminta field stok awal:** bungkus create + `StockAdmin::adjust($paperType, StockMovementType::In, (int)$amount, 'Stok awal saat produk ditambahkan.', $request->user())` dalam satu `DB::transaction`; panggil `adjust` hanya `amount > 0`; produk dibuat `stock=0`. Butuh test atomic rollback bila adjust gagal. **Jangan update `stock` langsung.**

---

## Tasks

### Task 1: `StorePaperTypeRequest` + `StokController::store` + route

**Files:**
- Create: `app/Http/Requests/StorePaperTypeRequest.php`
- Modify: `app/Http/Controllers/StokController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/StokPageTest.php`

**Consumes:** `PaperType`, `StockAdmin`, `StockMovementType`, `OrderStatus`, route group existing, `StokController` style.
**Produces:** `StokController::store(StorePaperTypeRequest $request): RedirectResponse`; route `stok.paper-types.store`; `StorePaperTypeRequest::rules(): array`; created `PaperType` `id`, `name`, `course`, `specification`, `price`, `unit`, `stock=0`, `min_stock=0`, `is_active=true`.

- [x] **Step 1: Write failing tests**

```php
public function test_admin_dapat_menambah_produk_paper_type(): void
{
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('stok.paper-types.store'), [
            'name' => 'Paket B Uji',
            'course' => 'Praktikum B',
            'specification' => 'Kertas graf + kop',
            'price' => '25000.50',
            'unit' => 'paket',
        ])
        ->assertRedirect()
        ->assertSessionHas('status')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('paper_types', [
        'name' => 'Paket B Uji',
        'course' => 'Praktikum B',
        'specification' => 'Kertas graf + kop',
        'price' => '25000.50',
        'unit' => 'paket',
        'stock' => 0,
        'min_stock' => 0,
        'is_active' => 1,
    ]);
    $this->assertDatabaseCount('stock_movements', 0);
}
```

Tambah test terpisah `test_menambah_produk_validasi_wajib_dan_invalid`, `test_menambah_produk_role`, `test_modal_menampilkan_form_tambah_produk`, `test_validation_reopen_old_add_product`, `test_produk_baru_tidak_mengubah_order_lama`. Jika `code` disertakan, test `unique`; jika `stock` disertakan, test restock + `stock_movements`; jika `is_active` disertakan, test `0`/`1` + invalid.

- [x] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/StokPageTest.php --filter=test_admin_dapat_menambah_produk_paper_type`
Expected: FAIL route `stok.paper-types.store` not defined or `StokController::store` not found; bukan mengubah test untuk menyembunyikan kegagalan.

- [x] **Step 3: Implement `store` + request + route**

Create `StorePaperTypeRequest` dengan `authorize(): bool`, `rules(): array`; `prepareForValidation` hanya merge `unit=lembar`, `stock=0`, `is_active=1`, `code=null` bila field terkait; trim `name`, `course`, `specification`, `code`, `unit`; `specification=''` menjadi `null`.

`StokController::store` create `PaperType`; status `"Produk {$paperType->name} ditambahkan."`; `return back()->with('status', ...);`. Jangan menyentuh `orders`, `order_items`, `stock_movements`, `price` history, stock existing.

Route:
```php
Route::post('/stok/paper-type', [StokController::class, 'store'])
    ->name('stok.paper-types.store');
```
dalam group `super_admin,admin,secretary`; path nama bisa `/stok/paper-type` atau `/stok/paper-types`, konsisten test + form.

- [x] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/StokPageTest.php --filter=test_admin_dapat_menambah_produk_paper_type`
Expected: PASS

- [x] **Step 5: Commit**

```bash
git add app/Http/Requests/StorePaperTypeRequest.php app/Http/Controllers/StokController.php routes/web.php tests/Feature/StokPageTest.php
git commit -m "feat: add paper type from stok"
```

### Task 2: Form modal + button + JS + Blade validation

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Modify: `resources/views/admin/stok/modals.blade.php`
- Test: `tests/Feature/StokPageTest.php`

**Consumes:** route `stok.paper-types.store`, `old()`, `$errors`, `session()->has`, `canManageOperations`, `priceToDisplay` / `formatPrice` hanya bila reuse, `closeStockModal` existing.
**Produces:** `openAddPaperTypeModal(): void`, `closeAddPaperTypeModal(): void`, DOM ids `addPaperTypeModal`, `addPaperTypeForm`, `addPaperTypeName`, `addPaperTypeCourse`, `addPaperTypeSpecification`, `addPaperTypePrice`, `addPaperTypeUnit`, `addPaperTypeActive` bila checkbox; fields names `name`, `course`, `specification`, `price`, `unit`, `is_active`.

- [x] **Step 1: Write failing render test**

```php
$this->actingAs(User::factory()->admin()->create())
    ->get('/stok')
    ->assertOk()
    ->assertSee('Tambah Produk') // atau 'Tambah Jenis Kertas'
    ->assertSee('action="'.route('stok.paper-types.store').'"', false)
    ->assertSee('name="name"', false)
    ->assertSee('name="course"', false)
    ->assertSee('name="price"', false)
    ->assertSee('name="unit"', false);
```

Assert `@csrf` hasil `_token`, `type="submit"`. Test non-operations `assertDontSee` / forbidden post. Test treasurer can view stok tetapi tidak lihat button.

- [x] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/StokPageTest.php --filter=test_modal_menampilkan_form_tambah_produk`
Expected: FAIL form/button belum ada.

- [x] **Step 3: Implement UI**

- Enable tombol existing; remove `cursor-not-allowed opacity-60`; add `onclick="openAddPaperTypeModal()"`; wrap `@if (auth()->user()->role->canManageOperations())`.
- Add separate add modal **jangan nested form**; copy style `stockModal`; `role="dialog"`, `aria-modal`, `aria-labelledby`, close on overlay optional, close buttons `type=button`.
- Fields:
  - `name` required maxlength 255
  - `course` required maxlength 255, label Jenis / Mata Praktikum
  - `specification` optional maxlength 255
  - `price` required numeric `step="0.01"` `min="0"` `max="99999999.99"`, `value="{{ old('price') }}"`, label Harga `Rp`
  - `unit` required maxlength 20 `value="{{ old('unit', 'lembar') }}"`, label Satuan; tidak membatasi enum di DB
  - `is_active` hidden `0` + checkbox `1` `@checked(old('is_active', true))` **hanya jika scope checkbox**; default `true` bila tidak ada field
  - `code`, `min_stock`, `paper_category_id`, `description`, `sheets_per_unit`, `stock` **jangan ditambahkan** scope minimal
- `@error('name')`, `@error('course')`, `@error('specification')`, `@error('price')`, `@error('unit')`, `@error('is_active')`, print `$message`.
- JS `openAddPaperTypeModal()` reset form only when no `old()` / session reopen; remove `hidden`, add `flex`; close inverse. Preserve `old` values Blade sudah prefill.
- Reopen validation:
```php
@if (session()->has('_old_input.name'))
    openAddPaperTypeModal();
@endif
```
hanya jika name termasuk add form; stock adjust tidak mengirim `name`. Jangan reset user fields di JS setelah Blade `old`. Saat `openAddPaperTypeModal()` dipanggil manual, reset form; saat reopen validation, jangan reset. Bedakan `openAddPaperTypeModal(reset = true)`; reopen panggil `openAddPaperTypeModal(false)`.
- Jangan overwrite `stockAdjustForm` submit conversion; price add `type=number` bila tidak reuse `formatPrice`. Jika reuse `formatPrice`, add listener konversi `price` `.` thousands + `,` decimal → `.`, seperti stock form, **hanya pada `addPaperTypeForm`, jangan mengandalkan handler `stockAdjustForm`.**

- [x] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/StokPageTest.php --filter=test_modal_menampilkan_form_tambah_produk`
Expected: PASS

- [x] **Step 5: Commit**

```bash
git add resources/views/admin/stok/index.blade.php resources/views/admin/stok/modals.blade.php tests/Feature/StokPageTest.php
git commit -m "feat: add product creation modal"
```

### Task 3: Verify product can restock + order + nonaktif without checkout hardcode

**Files:**
- Test: `tests/Feature/StokPageTest.php`
- Test: `tests/Feature/StockAdminTest.php`
- Test: `tests/Feature/CreateOrderTest.php`
- **No implementation** bila test membuktikan existing `StockAdmin` + `CreateOrder`; jangan mengubah checkout.

**Consumes:** `PaperType`, `StockAdmin`, `StockMovementType`, `CreateOrder`, `OrderStatus`, `StokController`.
**Produces:** test proof created product `id` bisa `restock`, `opname`, create `order_items`, order snapshot; `is_active=false` memblokir order baru.

- [x] **Step 1: Write tests**

```php
// produk baru -> restock -> order (CreateOrder direct, bukan public checkout PKT-A01)
$paper = PaperType::query()->create([... minimal fields ..., 'price' => 12500, 'unit' => 'lembar', 'stock' => 0, 'is_active' => true]);
app(StockAdmin::class)->adjust($paper, StockMovementType::In, 3, 'Stok awal', $admin);

$order = app(CreateOrder::class)->handle([
    'name' => 'Mahasiswa Uji',
    'student_id' => '12345',
    'pickup_date' => now('Asia/Jakarta')->toDateString(),
    'items' => [['paper_type_id' => $paper->id, 'quantity' => 1]],
]);

$item = $order->items()->firstOrFail();
$this->assertSame('...name...', $item->paper_name);
$this->assertSame('12500.00', $item->unit_price); // cast output string; adjust exact assertion
$this->assertSame('12500.00', $order->total_amount);
$this->assertSame(3, $paper->fresh()->stock); // stok keluar belum terjadi printed->ready
```

Test `printed->ready` hanya bila perlu; butuh order `ordered->printed->ready`, payment tidak memblokir `ready` picked_up; `OrderAdmin::updateStatus`. Assert `stock=2`, `stock_movements type=out quantity=-1`. Test `is_active=false` `CreateOrder` throws `OrderRuleViolation`. Test `stock` tidak keluar saat ordered/printed. **Jangan test public checkout `PKT-A01`.**

- [x] **Step 2: Run test**

Run targeted test; jika produk existing `CreateOrder` sudah support, test hanya mengunci flow dan **tidak perlu implementation**. FAIL hanya bila test helper / field mismatch atau ada gap nyata. Jika test sudah PASS, jangan menambah kode.

- [x] **Step 3: Implement only if test exposes actual gap**

Jangan menambah feature checkout. Bila `PesananController::storeManual` test menunjukkan admin manual memilih active pertama, catat sebagai **scope conflict**, jangan diam-diam ubah.

- [x] **Step 4: Run targeted + related tests**

```bash
php artisan test tests/Feature/StokPageTest.php tests/Feature/StockAdminTest.php tests/Feature/CreateOrderTest.php tests/Feature/StockDeductionTest.php
```
Expected PASS kecuali baseline `StokPageTest::test_halaman_stok_menampilkan_data_dan_kpi_dari_database` Rp newline.

- [x] **Step 5: Commit** hanya test changes / minimal fix yang disetujui.

### Task 4: Full verification + plan self-review

**Files:** no production changes; plan doc `docs/superpowers/plans/2026-12-09-add-produk-stok.md`.

- [x] Run baseline diff test `php artisan test tests/Feature/StokPageTest.php`; catat baseline `Rp 11.106` vs pre-existing.
- [x] Run full `php artisan test`.
- [x] Run `vendor/bin/pint`.
- [x] Run `npm run build`.
- [x] Run `git diff`, `git status`; confirm no unrelated files; confirm no test expectations weakened; confirm no order/stock history mutation; confirm no `stock` update bypass `StockAdmin::adjust`.
- [x] Check `php artisan migrate` tidak diperlukan; schema existing `paper_types`.
- [x] Self-review terhadap `Review Focus`, test **add product**, **restock**, **opname**, **order snapshot**, **stock consume printed→ready**, **nonaktif**, **price**, **validation**, **role**, **checkout hardcoded**.
- [x] Commit `git add ... && git commit -m "feat: add product on admin stok"`.

---

## Full Sellable Product: Scope Terpisah

Bila pilihan **B**, buat plan terpisah, jangan menyelundupkan ke Task 1–4. Tugas tambahan:

1. Tentukan source katalog: `paper_types` + kolom baru (`image`, `description`, `paper_category_id`, `code`, `sheets_per_unit`, `min_stock`, metadata lain) atau tabel product baru. **No reuse `PKT-A01`.**
2. Ubah `KatalogProdukController::index` + katalog Blade dari hardcoded array ke DB; filter hanya `is_active`.
3. Ubah `CheckoutController::index` agar paket/cart product id dari request; hapus `where('code','PKT-A01')`; pakai `PaperType::active()`.
4. Ubah checkout Blade dari `items[0][paper_type_id]` hardcode ke pilihan produk; dukung multi-item bila diminta; quantity per produk; harga tampil dari DB; jangan percaya price client.
5. Ubah `DetailProdukController::index` agar produk detail dinamis; hapus `PKT-A01`; route `detail-produk` query product id/code; image/copy/specification.
6. Ubah `PesananController::storeManual` agar memakai `paper_type_id` validated, bukan `PaperType::query()->active()->firstOrFail()`; update `StoreManualOrderRequest`; hapus komentar “hanya satu paket”; test admin memilih produk B/C.
7. Pastikan `CreateOrder` sudah support multi product + `UNIQUE(order_id,paper_type_id)`, quantity per produk, `unit_price`, `unit`, snapshot; total per produk; `StockAdmin::consumeForOrder` per `paper_type_id`; `order_items` unique tidak menghalangi produk berbeda.
8. Public checkout `StoreOrderRequest` `Rule::exists('paper_types','id')->where('is_active',true)`, `distinct`, `quantity`; checkout validation error produk nonaktif.
9. Seeder `PaperTypeSeeder` jangan `update is_active=false where code != PKT-A01`; jangan menonaktifkan admin-added products; test run seeder dengan produk lain.
10. KPI unit mixed; catalog copy “hanya satu paket”; test PKT-A01 inactive + produk baru active; test order lama snapshot; test stock insufficiency; test concurrent order stock lock; test price change; test nonaktif; test `paper_category_id`; test `code` uniqueness.
11. Update docs `dokumentasi/alur_data_pemesanan.md`, `docs/superpowers/specs`, `PesananController`, `CheckoutController`, `DetailProdukController`, `PaperTypeSeeder`, hardcoded views.

---

## Non-goals / YAGNI

- Tidak ada separate `products` table.
- Tidak ada migration; `paper_types` cukup.
- Tidak ada field `image`, `paper_category_id`, `code`, `min_stock`, `sheets_per_unit`, `description`, `stock`, `is_active` extra di form minimal; `code=null`, `paper_category_id=null`, `sheets_per_unit=null`, `min_stock=0`, `description=null`, `stock=0`, `is_active=true`.
- Tidak ada edit `name`, `course`, `specification`, `unit`, `code`, kategori; hanya add + existing price/status + stock adjust.
- Tidak ada hard delete; gunakan `is_active=false`.
- Tidak ada perbaikan baseline `Rp 11.106`, test existing gagal, formatting `StockAdmin`, KPI, checkout `PKT-A01`, `PaperTypeSeeder`, `PesananController::storeManual`, katalog hardcoded; scope **Full Sellable Product** terpisah.
- Tidak ada ekspor XLS, filter, search, bulk, stock `out`, print logic, payment changes.
- Stok awal tidak dimasukkan di form minimal; gunakan **Stok Masuk (Restok Baru)** existing.
- Tidak ada perubahan `docs/superpowers/specs/2026-12-05-stok-page-design.md`; catat current request overrides its original add/edit non-goal.

## Decision

**Scope dipilih pengguna: A inventory-only.** Tambah master `paper_types`, form produk, validasi, stock restock/opname existing; produk baru `stock=0`, `is_active=true`. **B full sellable product tidak termasuk**; checkout publik `PKT-A01`, katalog hardcoded, admin manual, `PaperTypeSeeder`, checkout multi-produk tidak diubah. **Stock timing tidak diubah:** stok dipotong `printed → ready`, bukan `ordered`.
