# Edit Harga & Status Kertas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tambahkan field **Harga** dan **Status Aktif** di modal stok yang sudah ada agar admin/sekretaris dapat mengubah `paper_types.price` dan `paper_types.is_active`, tanpa mengubah penyesuaian stok.

**Architecture:** Gunakan form yang sudah ada di `resources/views/admin/stok/modals.blade.php`, tetapi submit field harga/status lewat tombol terpisah dengan `formaction="{{ route('stok.paper-types.update') }}"`, `formmethod="post"`, `formnovalidate`. Endpoint terpisah `StokController::updatePaperType()` + `UpdatePaperTypeRequest` memperbarui hanya `price` dan `is_active`; `stok.adjust` dan `StockAdmin::adjust()` tidak diubah.

**Tech Stack:** Laravel 13 / PHP 8.3, Blade, Tailwind v4, PHPUnit; tidak ada migration atau dependency baru.

**Spec:** Permintaan user: “tambahka field untuk edit harga, status buat plan dulu.” Field `price` + `is_active` pada `PaperType`, bukan order status.

## Global Constraints

- Modal existing di `resources/views/admin/stok/modals.blade.php`, di-include dari `resources/views/admin/stok/index.blade.php`; jangan buat modal kedua.
- Pertahankan `stockModal`, `stockAdjustForm`, `modalPaperTypeId`, `stockAdjustForm` fields `paper_type_id`, `type`, `amount`, `note`, `@csrf`, dan `stok.adjust`.
- Field baru `name="price"`, `name="is_active"`, `id="paperTypePrice"`, `id="paperTypeActive"`, `name="is_active" type="hidden" value="0"` + checkbox `name="is_active" type="checkbox" value="1"`.
- UI berbahasa Indonesia: `Harga`, `Status Aktif`, `Simpan Harga & Status`, `Aktif`, `Non-aktif`; uang memakai format `Rp` + `number_format(..., 0, ',', '.')` pada output tabel.
- `price`: `required`, `numeric`, `min:0`, `max:99999999.99`, `decimal:0,2`; tidak ada perubahan skema karena `paper_types.price` `decimal(10,2)`.
- `is_active`: `required`, `boolean`; checked checkbox mengirim `1`, unchecked mengirim `0`; hidden `0` + checkbox `1`.
- `paper_type_id`: `required`, `integer`, `exists:paper_types,id`.
- Endpoint `POST /stok/paper-type/update`, name `stok.paper-types.update`; request field `paper_type_id`, `price`, `is_active`.
- Akses mengikuti `stok.adjust`: route group `auth`, `role:super_admin,admin,secretary`; view button mengikuti `auth()->user()->role->canManageOperations()`. Tidak ada permission baru.
- `price` hanya berlaku untuk pesanan baru; jangan mengubah `orders.total_amount`, `order_items.unit_price`, `stock_movements`, `stock`, atau data historis. `StockAdmin::overview()` `inventoryValue` memakai `stock * paper_types.price` saat ini.
- `is_active` mempengaruhi `PaperType::active`, `CreateOrder::loadActiveTypes`, `StoreOrderRequest`, checkout/formulir mahasiswa; status ini bukan status pesanan.
- `PaperType::price` sudah `decimal:2`, `PaperType::is_active` sudah `boolean`.
- `old('paper_type_id')`, `old('price')`, `old('is_active')`, `old('amount')`, `old('note')`, `old('type')` harus dipertahankan; reopen modal ketika session `_old_input.paper_type_id`. `@if` di dalam `@push` memeriksa `session()->has(...)`, karena `$errors->any()` tidak tersedia saat pushed script dievaluasi dan `old('paper_type_id')` bisa berisi `0`, `'0'`, `'abc'`, atau `''`.
- `openStockModal()` menerima data `id`, `name`, `stock`, `needed`, `price`, `active`, mengisi field baru, dan tidak mereset field harga/status user saat validation gagal.
- `php artisan test`, `vendor/bin/pint`, `npm run build`; test target `tests/Feature/StokPageTest.php`.
- Baseline catat: `StokPageTest::test_halaman_stok_menampilkan_data_dan_kpi_dari_database` saat ini gagal di assertion `Rp 11.106` karena KPI `Rp` dan `{{ ... }}` terpisah baris; jangan dianggap regresi feature ini kecuali diff menyentuhnya.

## Review Focus

1. `price=0`, `price=0.01`, `price=1234.56`, `price=99999999.99`, integer `1234`, string `'1234.56'` diterima; `price=''`, `price=null`, `price='-1'`, `price='abc'`, `price='1.234'`, `price='99999999.991'`, `price='100000000'`, dan `price` hilang ditolak dengan validation, bukan SQL error. Test `test_edit_harga_menerima_nol_dan_desimal`, `test_edit_harga_menolak_input_tidak_valid`.
2. `is_active=1`, `is_active=0`, `is_active=true`, `is_active=false`, `is_active='1'`, `is_active='0'` diterima; checked mengirim `1`, unchecked mengirim `0`, `is_active='garbage'`, `is_active=null`, `is_active` hilang ditolak; hidden `0` + checkbox `1` tidak saling menimpa salah. Test `test_edit_status_aktif_dan_nonaktif`, `test_edit_status_menolak_nilai_tidak_valid`.
3. `paper_type_id=0`, `paper_type_id='abc'`, `paper_type_id=999999`, id kertas sudah dihapus, dan id hilang ditolak; tidak ada `findOrFail` 500. Test `test_edit_harga_status_menolak_paper_type_tidak_dikenal`.
4. Submit `Simpan Harga & Status` hanya mengubah `price` + `is_active`, tidak membuat `stock_movements`, tidak mengubah `stock`, tidak mengubah `order_items.unit_price`, `orders.total_amount`, atau order historis; submit `Simpan Perubahan Stok` tidak ikut mengubah harga/status. Test `test_edit_harga_status_tidak_menyentuh_stok_dan_order`, `test_form_dua_aksi_terpisah`.
5. Kertas `PaperType::is_active=false` tidak muncul di `PaperType::active`, `CreateOrder`, atau pilihan checkout; `price` berubah mempengaruhi pesanan baru dan `inventoryValue`, bukan harga pesanan lama. Khususnya `CheckoutController` saat ini `PaperType::active()->where('code','PKT-A01')->firstOrFail()`, jadi test `PKT-A01` inactive sebelum menyatakan checkout aman. Test `test_status_nonaktif_memblokir_pesanan_baru`, `test_harga_baru_mempengaruhi_pesanan_baru_bukan_lama`.
6. Validation gagal membuka ulang modal dengan `old('price')`, `old('is_active')`, `old('paper_type_id')`, dan nilai stok `old(...)` existing; field yang user ubah tidak reset. Test `test_reopen_validation_menampilkan_old_harga_status`.
7. Kertas `price='0.00'`, `price='0.01'`, `is_active=0`, stok `0`, `needed=0`, paper type name berisi `&`/`'` harus ter-render aman; `data-price`, `data-active` terisi; modal bisa dibuka untuk kertas aktif/non-aktif. Test `test_modal_prefill_harga_status`, `test_modal_escaping`.
8. Role `super_admin`, `admin`, `secretary` boleh; `treasurer`, `student`, guest, dan `canManageOperations=false` tidak boleh; validation tidak bocor data. Test `test_bendahara_dan_mahasiswa_tidak_boleh_edit_harga_status`, `test_tamu_diarahkan_ke_login`.
9. Tombol `formnovalidate` memastikan field `amount` kosong pada form stok tidak memblokir submit harga/status; tombol `Simpan Perubahan Stok` tetap membutuhkan `amount`, `type`, `paper_type_id`, `note` opsional. Test `test_formnovalidate_memisahkan_validasi`, `test_stock_form_tetap_validasi_amount`.
10. `@checked(old('is_active', ...))`, `value="{{ old('price') }}"`, Blade `@csrf`, hidden `@method` tidak ditambahkan; route `POST`, bukan `PATCH`, karena `formmethod` HTML hanya `get|post`. Tidak ada nested `<form>`. Render test memastikan tidak ada form dalam form.

---

### Task 1: Endpoint edit `price` + `is_active`

**Files:**
- Create: `app/Http/Requests/UpdatePaperTypeRequest.php`
- Modify: `app/Http/Controllers/StokController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: `App\Models\PaperType`, `Illuminate\Http\Request`, `AdjustStockRequest` style project; route group `StokController` existing.
- Produces:
  ```php
  StokController::updatePaperType(UpdatePaperTypeRequest $request): RedirectResponse
  ```
- `UpdatePaperTypeRequest::authorize(): bool` returns `true`; route authorization di `routes/web.php`.
- `UpdatePaperTypeRequest::rules(): array`:
  ```php
  [
      'paper_type_id' => ['required', 'integer', 'exists:paper_types,id'],
      'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
      'is_active' => ['required', 'boolean'],
  ]
  ```
- Route:
  ```php
  Route::post('/stok/paper-type/update', [StokController::class, 'updatePaperType'])
      ->name('stok.paper-types.update');
  ```
  ditambahkan di route group `super_admin,admin,secretary`, sebelum/parsama `stok.adjust`, tanpa mengubah group `stok`.
- `$data = $request->validated();`
- `$paperType = PaperType::query()->findOrFail($data['paper_type_id']);`
- `$paperType->update(['price' => $data['price'], 'is_active' => $request->boolean('is_active')]);`
- `return back()->with('status', "Harga dan status {$paperType->name} diperbarui.");`

- [ ] **Step 1: Write failing feature tests**

Tambahkan test minimal pertama:

```php
public function test_admin_mengedit_harga_dan_status(): void
{
    $paper = $this->paper(['price' => 1000, 'is_active' => true, 'stock' => 3]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('stok.paper-types.update'), [
            'paper_type_id' => $paper->id,
            'price' => '1234.56',
            'is_active' => '0',
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $fresh = $paper->fresh();

    $this->assertSame('1234.56', $fresh->price);
    $this->assertFalse($fresh->is_active);
    $this->assertSame(3, $fresh->stock);
    $this->assertDatabaseCount('stock_movements', 0);
}
```

Tambahkan test `test_edit_harga_menerima_nol_dan_desimal`: POST `price=0`, assert `0.00`, lalu POST `price=0.01`, assert `0.01`, lalu POST `price=99999999.99`, assert `99999999.99`. Tidak menulis stock movement.

Tambahkan test `test_edit_status_aktif_dan_nonaktif`: POST `is_active=1`, assert `true`; POST `is_active=0`, assert `false`; `price` pada request harus diisi valid. Assert `PaperType::active()->find($paper->id)` `null` ketika `is_active=false`, `not null` ketika `is_active=true`.

Tambahkan test `test_edit_harga_menolak_input_tidak_valid` dengan data provider atau loop; kirim `price` `''`, `null`, `-1`, `'-0.01'`, `'abc'`, `'1.234'`, `'99999999.991'`, `'100000000'`, `'NaN'`, `'INF'`, hilang; assert session has errors `price`, stok/harga lama tidak berubah. `''`, `null`, hilang, `'abc'`, `'-1'`, overflow ditolak; `'1.234'`, `'99999999.991'`, `'100000000'`, `'-0.01'`, `'NaN'`, `'INF'`, `null`, hilang disertakan untuk pastikan `numeric`, `min`, `max`, `decimal`, `required`.

Tambahkan test `test_edit_status_menolak_nilai_tidak_valid`; kirim `is_active=null`, `'garbage'`, `'2'`, `'yes-please'`, hilang; assert errors `is_active`. Karena hidden `0`, unchecked checkbox valid `0`, bukan hilang pada form real.

Tambahkan test `test_edit_harga_status_menolak_paper_type_tidak_dikenal`; `paper_type_id=0`, `'abc'`, `999999`, id kertas dihapus, hilang; assert errors `paper_type_id`, no exception.

Tambahkan test `test_edit_harga_status_tidak_menyentuh_stok_dan_order`. Buat `PaperType`, `Order`, `OrderItem`, `StockMovement` existing, catat `orders.total_amount`, `order_items.unit_price`, `paper_types.stock`, `stock_movements` count; POST `price`, `is_active`; assert snapshot order + stock + movement unchanged. Jika test `StockMovement` existing tidak perlu created_by. Reuse helper `$this->paper`, `Order::factory`, `OrderItem::factory`.

Tambahkan test `test_bendahara_dan_mahasiswa_tidak_boleh_edit_harga_status`; `treasurer`, `student`; POST valid; assert forbidden, `price`/`is_active` unchanged. Untuk guest `get` login test existing; POST guest assert redirect `/login`. Untuk `super_admin`, `secretary`, test POST valid + assert ok. `admin` dicakup test pertama.

Tambahkan test `test_harga_baru_mempengaruhi_pesanan_baru_bukan_lama`. Pattern `CreateOrderTest`, `OrderItem`. Buat paper `price=1000`, order awal quantity 1, assert `unit_price=1000`, `total_amount=1000`; update `price=1500`; create order baru quantity 1; assert order lama `1000`, order baru `unit_price=1500`, `total_amount=1500`; tidak mengubah order lama. Bisa test `StockAdmin::overview()['kpi']['inventoryValue']`, `stock=1`, `price=1500`, assert `1500.0`.

- [ ] **Step 2: Run test to verify it fails**

Run:
```bash
php artisan test tests/Feature/StokPageTest.php --filter='edit_harga|edit_status|paper_type|harga_dan_status|harga_baru|bendahara_dan_mahasiswa_tidak_boleh_edit'
```
Expected: FAIL karena route `stok.paper-types.update` belum ada (`404`/`RouteNotFoundException`) dan `UpdatePaperTypeRequest` belum ada; validation test juga belum punya rules.

- [ ] **Step 3: Implement request, controller, route**

Buat `app/Http/Requests/UpdatePaperTypeRequest.php` dengan `authorize(): bool => true`, `rules(): array` di atas; ikuti `AdjustStockRequest`. `use` tidak perlu `Rule`.

Di `StokController`, tambah `use App\Http\Requests\UpdatePaperTypeRequest;`, `updatePaperType()`. Jangan ubah `adjust()`. Jangan menambahkan field `price`/`is_active` ke `AdjustStockRequest`.

Route `POST /stok/paper-type/update`, name `stok.paper-types.update`, di group `auth`,`role:super_admin,admin,secretary`, **tidak** menaruh di group `stok.adjust` terpisah. Tidak ada `Route::patch`, `Route::put`, `@method`, atau `PaperType` route model binding.

- [ ] **Step 4: Run test to verify it passes**

Run:
```bash
php artisan test tests/Feature/StokPageTest.php --filter='edit_harga|edit_status|paper_type|harga_dan_status|harga_baru|bendahara_dan_mahasiswa_tidak_boleh_edit'
```
Expected: PASS untuk test Task 1. Jika test `Rp 11.106` ikut match `paper_type`, jalankan `php artisan test tests/Feature/StokPageTest.php` dan bandingkan baseline; failure `Rp 11.106` pre-existing tidak disembunyikan.

- [ ] **Step 5: Format + commit hanya file task**

Run `vendor/bin/pint app/Http/Controllers/StokController.php app/Http/Requests/UpdatePaperTypeRequest.php routes/web.php tests/Feature/StokPageTest.php`.
Commit hanya file ini jika working tree user memungkinkan; jangan ikut commit perubahan user lain.

---

### Task 2: Field Harga + Status di modal + prefill

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Modify: `resources/views/admin/stok/modals.blade.php`
- Test: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes `stok.paper-types.update` + field `paper_type_id`, `price`, `is_active` dari Task 1.
- Produces `#paperTypePrice`, `#paperTypeActive`, `name="price"`, `name="is_active"`, `formaction`, `formmethod="post"`, `formnovalidate`; `openStockModal(data)` mengisi `price` + `active`.
- `PaperType` table trigger `data-price="{{ $paperType->price }}"`, `data-active="{{ $paperType->is_active ? '1' : '0' }}"`.

- [ ] **Step 1: Add rendering test**

```php
public function test_modal_menampilkan_field_edit_harga_dan_status(): void
{
    $paper = $this->paper([
        'price' => 1234.56,
        'is_active' => false,
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/stok')
        ->assertOk()
        ->assertSee('Harga')
        ->assertSee('Status Aktif')
        ->assertSee('Simpan Harga & Status')
        ->assertSee('name="price"', false)
        ->assertSee('name="is_active"', false)
        ->assertSee('id="paperTypePrice"', false)
        ->assertSee('id="paperTypeActive"', false)
        ->assertSee('name="is_active" type="hidden" value="0"', false)
        ->assertSee('name="is_active" type="checkbox" value="1"', false)
        ->assertSee('formaction="'.route('stok.paper-types.update').'"', false)
        ->assertSee('formmethod="post"', false)
        ->assertSee('formnovalidate', false)
        ->assertSee('data-price="1234.56"', false)
        ->assertSee('data-active="0"', false);
}
```

Catat `@checked` tidak di-render `checked=""` secara statis karena `openStockModal` mengisi checkbox saat modal dibuka; test browser prefill di Task 3. Catat HTML attribute order test sesuai output actual. Jangan mengharuskan `value="{{ old('price') }}"` mengandung `1234.56` dari DB; DB prefill dilakukan JS.

Tambah test `test_modal_escaping`; name `Kertas & 'A'`, paper price `0.01`, `is_active=1`, render `assertSee(..., false)` untuk atribut Blade escaped atau DOM check Task 3.

Tambah test `test_form_dua_aksi_terpisah`; assert form `stockAdjustForm` memiliki `action=stok.adjust` + `method=POST`; tombol `Simpan Perubahan Stok` **tidak** punya `formaction`, tombol `Simpan Harga & Status` punya `formaction=stok.paper-types.update`; tidak ada nested `<form>`. Browser test dapat memastikan `.formAction` target per button.
Tambah test `test_formnovalidate_memisahkan_validasi`, render `formnovalidate` pada tombol `Simpan Harga & Status`, `amount` min=0 + server required; test browser submit `amount=''` + `price=100`, `is_active=1`, `paper_type_id=id`, `form.action=route('stok.adjust')`, `button.formAction=route('stok.paper-types.update')`; browser `formnovalidate` test di Task 3.
Tambah test `test_stock_form_tetap_validasi_amount`; test browser `Simpan Perubahan Stok` dengan `amount=''` tidak memanggil `stok.adjust`, atau server `AdjustStockRequest` tetap memvalidasi `amount`. `Simpan Harga & Status` `formnovalidate`, `Simpan Perubahan Stok` `formnovalidate` agar field `price` pada shared form tidak memblokir stock adjustment.

- [ ] **Step 2: Run test to verify it fails**

Run `php artisan test tests/Feature/StokPageTest.php --filter=modal_menampilkan_field_edit_harga_dan_status`
Expected: FAIL karena field + button + `data-*` + `formaction` belum ada.

- [ ] **Step 3: Add fields to existing modal**

Di `resources/views/admin/stok/modals.blade.php`, tambahkan di body sebelum **Radio Tipe Perubahan** atau sebelum **Keterangan**, **jangan** mengubah `stok` fields. Struktur minimal:

```blade
<!-- Edit Harga & Status -->
<div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
    <div class="flex flex-col gap-space-xs">
        <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="paperTypePrice">
            Harga</label>
        <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">Rp</span>
            <input
                class="w-full h-11 pl-10 pr-4 rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface shadow-inner"
                id="paperTypePrice" inputmode="decimal" max="99999999.99" min="0" name="price"
                placeholder="0" step="0.01" type="number" value="{{ old('price') }}">
        </div>
        @error('price')
            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
        @enderror
    </div>
    <label
        class="flex items-center justify-between gap-space-sm p-space-md rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high transition-colors"
        for="paperTypeActive">
        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Status Aktif</span>
        <input name="is_active" type="hidden" value="0">
        <input @checked(old('is_active', true)) class="w-4 h-4 rounded text-brand-accent cursor-pointer border-none"
            id="paperTypeActive" name="is_active" type="checkbox" value="1">
    </label>
    @error('is_active')
        <span class="font-label-xs text-label-xs text-status-danger sm:col-span-2">{{ $message }}</span>
    @enderror
</div>
```
**Catatan plan:** jangan biarkan `@error('price')` hanya muncul di luar grid tanpa styling; ikuti kondisi render test actual. `@checked(old('is_active', true))` hanya initial render; `openStockModal` akan mengisi status kertas.
Tombol baru di footer bersama `Simpan Perubahan Stok`:

```blade
<button
    class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
    formaction="{{ route('stok.paper-types.update') }}" formmethod="post" formnovalidate type="submit">
    <span class="material-symbols-outlined text-[18px]">payments</span>
    <span>Simpan Harga &amp; Status</span>
</button>
```
Label `Simpan Harga & Status`, Blade escape `&amp;`.
Ordering: tombol master-data boleh sebelum tombol stock; untuk memastikan Enter di field `price` tidak trigger stock, tombol `Simpan Harga & Status` harus first `submit`. Tapi field price ditambah di body sebelum amount, jika tombol master di footer first, Enter trigger master. Browser test.
Tombol `Simpan Perubahan Stok` existing type=submit, no `formaction`.
`formnovalidate` pada master button + stock button; server validation per endpoint.

Di table `resources/views/admin/stok/index.blade.php`, tambah `data-price`, `data-active` pada `[data-stock-action]`; jangan mengubah `data-id`, `data-name`, `data-stock`, `data-needed`.

- [ ] **Step 4: Prefill + reopen logic**

Di `@push('scripts')` `openStockModal()` existing `resources/views/admin/stok/index.blade.php`, tambahkan:

```js
document.getElementById('paperTypePrice').value = data.price ?? '';
document.getElementById('paperTypeActive').checked =
    String(data.active ?? '1') === '1' || data.active === true;
```

Table `data.price` dari Blade decimal string; table + reopen `active` selalu `'0'`/`'1'`.
Jangan mengubah `amountInput`, `modalPaperTypeId`, `modalItemName`, `preview*`.
Jangan reset `paperTypePrice` di `closeStockModal`.
Jangan mengunci field karena `canManageOperations`, karena halaman hanya menampilkan tombol untuk role yang bisa operasi; endpoint server tetap mengecek role.
Reopen `@if` existing:
```blade
@if (session()->has('_old_input.paper_type_id'))
    price: @js(old('price', $oldPaper?->price ?? '')),
    active: @js(old('is_active', $oldPaper?->is_active ? '1' : '0') ? '1' : '0'),
@endif
```
`old('is_active')` `'0'`/`0`/`false`, hilang mengikuti default kertas; `old('is_active')` `'1'`/`1`/`true` output `'1'`. Input invalid `'garbage'` tidak bisa direpresentasikan pada checkbox; pesan validation `is_active` tetap ditampilkan.
No `old()` restore separate because `openStockModal` called last.

- [ ] **Step 5: Run test + render checks**

Run `php artisan test tests/Feature/StokPageTest.php --filter='modal|form_dua_aksi|formnovalidate|stock_form_tetap'`.
Expected PASS. Run `npm run build`. Expected PASS.

- [ ] **Step 6: Commit only view + JS + test** (jika working tree user memungkinkan; jangan `git add` perubahan user lain).

---

### Task 3: Integration verification

**Files:** tidak ada perubahan baru; verify rendered + browser + full suite.

- [ ] **Step 1: Render + Blade check** `php artisan view:cache`; `php artisan test tests/Feature/StokPageTest.php`; `git diff --check`.
- [ ] **Step 2: Browser smoke `/stok` sebagai `super_admin`/`admin`/`secretary`.** Buka modal pada kertas `price=1234.56`, `is_active=true`, `stock=10`, `needed=5`. Assert `paperTypePrice.value='1234.56'`, `paperTypeActive.checked=true`, `modalPaperTypeId.value=id`.
- [ ] **Step 3:** Ubah `price=1500`, `is_active=false`, `amount=''`, `note=''`; klik **Simpan Harga & Status**. Browser `formnovalidate` melewati `amount` required. Assert `price=1500.00`, `is_active=false`, `stock` tidak berubah, no `stock_movements` baru; tabel harga `Rp 1.500`, status `Non-aktif`, `Formulir Mahasiswa` `Non-aktif`, `inventoryValue` recalculated.
- [ ] **Step 4:** Klik **Simpan Perubahan Stok**; `formnovalidate` pada tombol ini melewati validasi field `price`, `AdjustStockRequest` tetap memvalidasi `amount`. Jangan mengirim amount 0 untuk restock; gunakan `type=opname`, `amount=10`, `note='smoke'`. Stock adjustment berjalan, `price` + `is_active` tidak diubah stock adjust.
- [ ] **Step 5:** Kosongkan `price`, klik **Simpan Harga & Status**; server reopen modal + error `price`, `paperTypePrice` tidak reset; `is_active` current.
- [ ] **Step 6:** Test checkout `PKT-A01` `is_active=true` + `price`, `/checkout`, order baru `unit_price`, `total_amount`, order lama tidak berubah. Test `PKT-A01` `is_active=false`; ketahui `CheckoutController` `firstOrFail`, jangan menyatakan graceful jika belum diubah.
- [ ] **Step 7:** Run `php artisan test`, `vendor/bin/pint --test`, `npm run build`. Full suite: list semua failure; bandingkan baseline currently 6 known failures; tidak menyembunyikan.
- [ ] **Step 8:** Review diff hanya file task; pastikan `git diff` perubahan user lain (`resources/views/partials/user/header.blade.php`, existing target edits) tidak diubah/direvert.

---

## Self-Review

1. **Spec coverage:** field harga `price`, field status `is_active`, inside existing `modals.blade.php`, server-side edit `price`,`is_active`, no migration, no change stock adjustment, historical order protection, permissions, validation, old reopen, prefill, status + price output.
2. **Step scan:** test-first, run-fail, implement, run-pass, verify, commit per task; commands + expected output. `formnovalidate`, `formaction`, `formmethod`, `@checked`, `@csrf`, `@error`, `@js`, `@include`, route names, controller signature, request rules match.
3. **Type consistency:** `price` numeric/decimal `PaperType->price`, validated `price`, `price` data attr `data-price`, `paperTypePrice`; `is_active` boolean `PaperType->is_active`, `is_active` `'0'/'1'`, `paperTypeActive`, `data-active`, `$request->boolean('is_active')`; `paper_type_id` integer id `modalPaperTypeId`, `paper_type_id`. `UpdatePaperTypeRequest`, `updatePaperType`, `stok.paper-types.update`.
4. **Review Focus:** semua poin listed + explicitly added tests; `CheckoutController::PKT-A01`, checkout `PaperType::active`, `CreateOrder`, `StockAdmin::inventoryValue`, form nested, permissions, escaping, historical snapshots, `formnovalidate`, reopen `old`, zero/empty/invalid/overflow, status active/inactive.
5. **Proportion:** satu endpoint + satu request + satu route + field + prefill + test; tidak menambah service/migration/audit/status enum.
6. **Not included / YAGNI:** tidak menambah edit `name`, `course`, `unit`, `stock`, `min_stock`, `code`, `paper_category_id`, `description`; tidak menambah order status; tidak menambah audit harga/status; tidak reprice order lama; tidak memperbaiki baseline `Rp 11.106`, full-suite pre-existing failure, `StockAdmin` formatting; **PKT-A01:** test membuktikan `PaperType::active()->...->firstOrFail()` membuat checkout `404` saat `PKT-A01` non-aktif; `CheckoutController` diubah ke `PaperType::query()->where('code', 'PKT-A01')->firstOrFail()`, `/checkout` tetap render tetapi `CreateOrder`/`StoreOrderRequest` menolak order. Tidak menambah pesan checkout khusus atau disable button.
7. **Rulings made:** `status` = `PaperType.is_active`, `Aktif`/`Non-aktif`, bukan order status; `price` = `PaperType.price`, harga satuan kertas, numeric `min=0`, max DB `99999999.99`, scale `2`; separate `POST` endpoint + shared form submit recommended; reuse `canManageOperations` + existing route group; no commit if user working tree has uncommitted changes.
