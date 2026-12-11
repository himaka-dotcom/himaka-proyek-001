# Stok Inline Batch Edit Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Semua field tabel stok bisa diedit inline dan disimpan dengan satu tombol, sementara setiap perubahan stok tetap tercatat di `stock_movements`.

**Architecture:** Satu form batch membungkus tabel dan mengirim `rows[<index>][...]` ke `StokController::updateBatch`. Request baru memvalidasi array baris. Controller mengunci baris urut id dalam satu transaksi, meng-update field non-stok, dan memakai `StockAdmin::adjust` untuk stok yang berubah. Gambar baru disimpan saat transaksi; gambar lama dihapus setelah commit.

**Tech Stack:** Laravel 13 / PHP 8.3, Blade, Tailwind v4, PHPUnit (`RefreshDatabase`, `Storage::fake('public')`).

**Spec:** `docs/superpowers/specs/2026-12-11-stok-inline-batch-edit-design.md`

## Global Constraints

- Route batch ada di grup `auth` + `role:super_admin,admin,secretary`; UI memakai `auth()->user()->role->canManageOperations()`.
- Stok hanya lewat `StockAdmin::adjust($paperType, StockMovementType::Adjustment, $stock, $note, $user)`. Dilarang `update(['stock' => ...])` langsung.
- `needed` tetap read-only karena dihitung `StockAdmin::overview()`.
- Gambar: disk `public`, folder `products/`, DB menyimpan path relatif; hapus file lama hanya setelah commit dan hanya jika `isProductImagePath()`.
- Tidak ada form bersarang. Form hapus tetap punya `onsubmit="return confirm(this.dataset.confirm)"` dan `data-confirm`.
- Bendahara melihat tabel read-only: input `disabled`, tanpa form simpan dan tanpa tombol hapus.
- KPI, modal tambah produk, alur hapus, endpoint `stok.adjust`, dan `AdjustStockRequest` tidak berubah.
- Tanpa migrasi, tanpa dependency baru.

## Review Focus

1. **Mutasi stok batch:** stok naik, turun, nol, dan tidak berubah. `quantity`, `stock_before`, `stock_after`, `note`, `created_by` harus benar; tidak ada mutasi jika stok sama; stok tidak pernah negatif.
2. **Validasi array:** `rows` kosong, id hilang/duplikat/tidak dikenal, harga tidak valid, stok negatif, `is_active` hilang, gambar rusak/kelebihan ukuran. Tidak boleh ada penulisan sebagian.
3. **Gambar:** penggantian menghapus file lama setelah commit; transaksi gagal tidak menghapus file lama dan membersihkan file baru.
4. **Form:** tidak ada form bersarang; tombol hapus tetap submit ke form hapusnya; `old()` muncul lagi setelah validation error.
5. **Akses:** bendahara, mahasiswa, dan tamu tidak bisa menyimpan; super admin, admin, sekretaris bisa.

---

### Task 1: Endpoint batch update

**Files:**
- Create: `app/Http/Requests/UpdatePaperTypesBatchRequest.php`
- Modify: `routes/web.php` (grup sekretaris, setelah route `stok.paper-types.image.update`)
- Modify: `app/Http/Controllers/StokController.php` (setelah `updatePaperType`)
- Test: `tests/Feature/StokBatchUpdateTest.php`

**Interfaces:**
- Consumes: `StockAdmin::adjust(PaperType $paperType, StockMovementType $type, int $amount, ?string $note, ?User $by): StockMovement`; `PaperType`; `Storage::disk('public')`.
- Produces: `POST /stok/paper-type/batch` named `stok.paper-types.batch-update`; payload `rows[<index>][id|name|course|specification|price|unit|stock|stock_before|is_active|image]` + `stock_note`; controller method `updateBatch(UpdatePaperTypesBatchRequest $request, StockAdmin $stock): RedirectResponse`.

- [ ] **Step 1: Write the failing tests** in `tests/Feature/StokBatchUpdateTest.php`

```php
public function test_admin_menyimpan_semua_field_dan_mencatat_mutasi_stok(): void
{
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $paper = $this->paper(['stock' => 10, 'price' => 1000, 'is_active' => true]);

    $this->actingAs($admin)
        ->post(route('stok.paper-types.batch-update'), [
            'rows' => [[
                'id' => $paper->id,
                'name' => 'Kertas Baru',
                'course' => 'Praktikum Baru',
                'specification' => 'Spesifikasi Baru',
                'price' => '2500.50',
                'unit' => 'paket',
                'stock' => 7,
                'is_active' => '0',
                'image' => $this->imageUpload('baru.jpg'),
            ]],
            'stock_note' => 'Opname bulanan',
        ])
        ->assertRedirect()
        ->assertSessionHas('status')
        ->assertSessionHasNoErrors();

    $fresh = $paper->fresh();
    $this->assertSame('Kertas Baru', $fresh->name);
    $this->assertSame('2500.50', $fresh->price);
    $this->assertSame('paket', $fresh->unit);
    $this->assertFalse($fresh->is_active);
    $this->assertSame(7, $fresh->stock);
    $this->assertStringStartsWith('products/', $fresh->image_path);
    Storage::disk('public')->assertExists($fresh->image_path);
    $this->assertDatabaseHas('stock_movements', [
        'paper_type_id' => $paper->id,
        'type' => 'adjustment',
        'quantity' => -3,
        'stock_before' => 10,
        'stock_after' => 7,
        'note' => 'Opname bulanan',
        'created_by' => $admin->id,
    ]);
}
```

Also write:
- `test_stok_tidak_berubah_tidak_membuat_mutasi`: post stok sama, `assertDatabaseCount('stock_movements', 0)`.
- `test_batch_menolak_input_tidak_valid`: cases `rows` hilang, `id` 0/999999/duplikat, `name` kosong, `price` `abc`/`-1`/`1.234`, `stock` `-1`/`abc`, `is_active` `garbage`, `stock_note` 256 karakter, `image` file bukan gambar. Setiap case `assertSessionHasErrors([...])` dan `assertDatabaseCount('paper_types', 1)`.
- `test_batch_role_dan_tamu`: `treasurer` dan `student` `assertForbidden`; guest `assertRedirect(route('login'))`; `superAdmin`, `admin`, `secretary` `assertRedirect()`.
- `test_batch_mengganti_gambar_dan_menghapus_gambar_lama`: taruh `products/lama.jpg` di fake disk, paper `image_path='products/lama.jpg'`, kirim gambar baru, lalu `assertMissing('products/lama.jpg')` dan `assertExists($fresh->image_path)`.
- `test_batch_validasi_gagal_tidak_menghapus_gambar_lama`: file lama ada, kirim harga invalid + gambar baru, `assertExists('products/lama.jpg')`, `image_path` DB tidak berubah.
- `test_batch_tidak_mengubah_order_dan_snapshot_harga`: order item `unit_price` dan `orders.total_amount` tidak berubah setelah batch.
- Helper `paper(array $attributes = [])` dan `imageUpload(string $filename)` menyalin pola `StokPageTest` / `ProductImageUploadTest` (base64, karena GD tidak tersedia).

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/StokBatchUpdateTest.php`
Expected: FAIL karena route `stok.paper-types.batch-update` belum ada.

- [ ] **Step 3: Implement `UpdatePaperTypesBatchRequest`**

```php
class UpdatePaperTypesBatchRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('rows');
        if (! is_array($rows)) {
            return;
        }
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            foreach (['name', 'course', 'unit'] as $field) {
                if (isset($row[$field]) && is_string($row[$field])) {
                    $rows[$index][$field] = trim($row[$field]);
                }
            }
            $specification = $row['specification'] ?? null;
            $rows[$index]['specification'] = is_string($specification) && trim($specification) === ''
                ? null
                : (is_string($specification) ? trim($specification) : $specification);
        }
        $this->merge(['rows' => $rows]);
    }

    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.id' => ['required', 'integer', 'distinct', 'exists:paper_types,id'],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.course' => ['required', 'string', 'max:255'],
            'rows.*.specification' => ['nullable', 'string', 'max:255'],
            'rows.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'rows.*.unit' => ['required', 'string', 'max:20'],
            'rows.*.stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'rows.*.is_active' => ['required', 'boolean'],
            'rows.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'stock_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'rows.*.id' => 'produk',
            'rows.*.name' => 'nama produk',
            'rows.*.course' => 'jenis praktikum',
            'rows.*.specification' => 'spesifikasi',
            'rows.*.price' => 'harga',
            'rows.*.unit' => 'satuan',
            'rows.*.stock' => 'stok',
            'rows.*.is_active' => 'status aktif',
            'rows.*.image' => 'gambar produk',
            'stock_note' => 'catatan stok',
        ];
    }
}
```

- [ ] **Step 4: Add the route**

```php
Route::post('/stok/paper-type/batch', [StokController::class, 'updateBatch'])->name('stok.paper-types.batch-update');
```

- [ ] **Step 5: Implement `StokController::updateBatch`**

Signature: `public function updateBatch(UpdatePaperTypesBatchRequest $request, StockAdmin $stock): RedirectResponse`.

Behavior:
1. `$data = $request->validated(); $rows = collect($data['rows'])->keyBy('id')->sortKeys();`
2. `$note = $data['stock_note'] ?? null; $user = $request->user(); $newImages = []; $oldImages = [];`
3. `DB::transaction(function () use (...) { ... })`:
   - `PaperType::query()->lockForUpdate()->whereIn('id', $rows->keys())->orderBy('id')->get()->keyBy('id')`.
   - Untuk setiap `$index => $row` di `$data['rows']`: ambil model dari koleksi; jika `$request->hasFile("rows.$index.image")`, `store('products', 'public')` (lempar `RuntimeException` jika gagal), catat ke `$newImages`, catat `image_path` lama ke `$oldImages`, set path baru.
   - `$paperType->update([...name, course, specification, price, unit, is_active => (bool) $row['is_active'], image_path...])`.
   - Jika `(int) $row['stock'] !== (int) $row['stock_before']`: tolak dengan `ValidationException::withMessages(["rows.{$index}.stock" => ...])` bila `stock_before` tidak sama dengan stok baris terkunci; selain itu `$stock->adjust($paperType, StockMovementType::Adjustment, (int) $row['stock'], $note, $user)`.
4. `catch (Throwable $e)`: hapus semua `$newImages` dari disk `public`, lalu `throw $e`.
5. Setelah transaksi: hapus `array_unique($oldImages)` yang lolos `isProductImagePath()`, bungkus `try/catch (Throwable)` + `Log::warning`.
6. `return back()->with('status', 'Perubahan stok disimpan.');`

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan test tests/Feature/StokBatchUpdateTest.php`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Requests/UpdatePaperTypesBatchRequest.php app/Http/Controllers/StokController.php routes/web.php tests/Feature/StokBatchUpdateTest.php
git commit -m "feat(stok): simpan semua field sekaligus dengan mutasi stok"
```

---

### Task 2: Tabel inline + satu tombol simpan

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Modify: `resources/views/admin/stok/modals.blade.php`
- Modify: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: route `stok.paper-types.batch-update`; payload shape dari Task 1.
- Produces: satu form `id="stockBatchForm"` membungkus tabel + save bar; input `rows[<loop index>][...]`; `stock_note`; tombol `Simpan Perubahan`.

- [ ] **Step 1: Write failing page tests** di `StokPageTest`
  - `test_tabel_menampilkan_input_inline_dan_satu_tombol_simpan`: `assertSee('action="'.route('stok.paper-types.batch-update').'"', false)`, `name="rows[0][id]"`, `[name]`, `[course]`, `[specification]`, `[price]`, `[unit]`, `[stock]`, `[is_active]`, `[image]`, `name="stock_note"`, `Simpan Perubahan`; `assertDontSee('Simpan Harga')`, `assertDontSee('Simpan Perubahan Stok')`, `assertDontSee('Simpan Gambar')`, `assertDontSee('id="stockModal"', false)`.
  - `test_bendahara_melihat_tabel_tanpa_form_simpan`: `assertDontSee(route('stok.paper-types.batch-update'))`, `assertDontSee('Simpan Perubahan')`.
  - `test_reopen_validation_batch_menampilkan_old_input`: post batch dengan `price='1.234'` dan `name='Nama Lama Baru'`, lalu GET `/stok` dan `assertSee('value="Nama Lama Baru"')`, `assertSee('value="1.234"')`.
  - Hapus `test_modal_menampilkan_field_edit_harga_dan_status`, `test_reopen_validation_menampilkan_old_harga_status`, `test_reopen_validation_bila_paper_type_id_invalid`.
  - Update `test_halaman_stok_menampilkan_data_dan_kpi_dari_database`: ganti assertion form `stok.adjust` menjadi assertion form batch; ganti `assertSee('Rp 1.234')` untuk baris tabel menjadi `assertSee('value="1234.00"', false)` (KPI `Rp 11.106` tetap).
  - Update `test_mahasiswa_tidak_boleh_mengakses_halaman_stok` dan `test_bendahara_boleh_melihat_stok_tapi_tidak_boleh_mengubahnya`: tambah `post(route('stok.paper-types.batch-update'), [])->assertForbidden()`.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: FAIL karena form batch dan input inline belum ada.

- [ ] **Step 3: Rewrite tabel di `index.blade.php`**
  - `@php($canManage = auth()->user()->role->canManageOperations())` di awal section.
  - Hapus kolom checkbox.
  - Buka `<form id="stockBatchForm" method="POST" action="{{ route('stok.paper-types.batch-update') }}" enctype="multipart/form-data">` hanya jika `$canManage`, tepat sebelum container tabel.
  - Setiap sel editable berisi input `name="rows[{{ $loop->index }}][field]"` dengan `value="{{ old("rows.{$loop->index}.field", $paperType->field) }}"` dan `@disabled(! $canManage)`. Field: `id` hidden, `name`, `specification`, `course`, `price` (`type="number" step="0.01" min="0" max="99999999.99"`), `unit`, `stock` (`type="number" min="0"`), `is_active` (hidden `0` + checkbox `1`, `@checked(old(...))`), `image` (`type="file" accept="image/jpeg,image/png,image/webp"`).
  - Kolom `Perlu Dicetak` tetap teks read-only.
  - Tombol hapus memakai `form="delete-paper-type-{{ $paperType->id }}"` dan hanya tampil jika `$canManage`.
  - Save bar di bawah tabel (di dalam form): input `stock_note` (`maxlength="255"`, `value="{{ old('stock_note') }}"`) + tombol submit `Simpan Perubahan`.
  - Tutup `</form>` sebelum footer summary.
  - Render form hapus di luar form batch, setelah footer summary, dibungkus `<div>` per form agar tidak ada `</form><form`:

```blade
@if ($canManage)
    @foreach ($paperTypes as $paperType)
        <div>
            <form action="{{ route('stok.paper-types.destroy', $paperType) }}"
                data-confirm="{{ 'Hapus produk '.$paperType->name.'? Jika memiliki riwayat pesanan/stok atau stok tersisa, sistem akan menolak.' }}"
                id="delete-paper-type-{{ $paperType->id }}" method="POST"
                onsubmit="return confirm(this.dataset.confirm)">
                @csrf
                @method('DELETE')
            </form>
        </div>
    @endforeach
@endif
```

- [ ] **Step 4: Hapus modal stok lama**
  - Di `modals.blade.php`, hapus seluruh `<div id="stockModal">...</div>` (baris 1-225). Sisakan modal tambah produk.
  - Di `index.blade.php`, hapus tombol `data-stock-action`, JS `openStockModal` / `closeStockModal` / `calculatePreview` / `formatPrice` / `priceToDisplay`, listener `stockAdjustForm`, dan blok `@if (session()->has('_old_input.paper_type_id'))`.
  - Pertahankan `openAddPaperTypeModal` / `closeAddPaperTypeModal` dan blok reopen tambah produk.

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test tests/Feature/StokPageTest.php tests/Feature/DeletePaperTypeTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add resources/views/admin/stok/index.blade.php resources/views/admin/stok/modals.blade.php tests/Feature/StokPageTest.php
git commit -m "feat(stok): edit inline semua field dengan satu tombol simpan"
```

---

### Task 3: Dokumentasi + verifikasi penuh

**Files:**
- Modify: `docs/superpowers/specs/2026-12-11-stok-inline-batch-edit-design.md` (sudah ada)
- Modify: `docs/superpowers/plans/2026-12-11-stok-inline-batch-edit.md` (file ini)

- [ ] **Step 1: Jalankan seluruh test**

Run: `php artisan test`
Expected: PASS. Jika ada failure di luar file yang disentuh, catat sebagai baseline dan jangan ubah test itu.

- [ ] **Step 2: Format PHP**

Run: `vendor/bin/pint app/Http/Requests/UpdatePaperTypesBatchRequest.php app/Http/Controllers/StokController.php routes/web.php tests/Feature/StokBatchUpdateTest.php tests/Feature/StokPageTest.php`
Expected: tidak ada error.

- [ ] **Step 3: Build frontend**

Run: `npm run build`
Expected: sukses (kelas Tailwind baru terkompilasi).

- [ ] **Step 4: Review diff**

Run: `git status --short && git diff --stat`
Expected: hanya file task ini yang berubah; perubahan user lain tidak tersentuh.

- [ ] **Step 5: Commit dokumentasi**

```bash
git add docs/superpowers/specs/2026-12-11-stok-inline-batch-edit-design.md docs/superpowers/plans/2026-12-11-stok-inline-batch-edit.md
git commit -m "docs(stok): desain dan plan edit inline batch"
```
