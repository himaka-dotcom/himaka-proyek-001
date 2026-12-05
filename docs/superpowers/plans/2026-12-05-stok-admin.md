# Halaman Stok Admin Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Halaman `/stok` menampilkan stok, kebutuhan cetak, dan KPI dari database, serta menyimpan penyesuaian stok sebagai mutasi yang tercatat.

**Architecture:** `StokController` memanggil service `StockAdmin` untuk rekap dan penyesuaian. `AdjustStockRequest` memvalidasi input. `StockAdmin::adjust()` berjalan dalam `DB::transaction` dengan `lockForUpdate`, menulis `stock_movements`, lalu memperbarui `paper_types.stock`. View Blade memakai data yang dikirim controller.

**Tech Stack:** Laravel 13, PHP 8.3, Blade, Tailwind v4 (token yang sudah ada), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-05-stok-page-design.md`

## Global Constraints

- Jangan ubah file di luar daftar task: repo sedang berisi banyak perubahan pengguna yang belum di-commit (`git status`).
- Tanpa migrasi baru, tanpa dependency baru.
- UI berbahasa Indonesia; angka diformat `number_format($n, 0, ',', '.')`.
- Satuan kertas beragam (`lembar`, `pcs`, `set`); KPI memakai label `unit`.
- Penyesuaian stok wajib atomik: `DB::transaction` + `lockForUpdate` pada baris `paper_types`.
- Tes dijalankan dengan `php artisan test <path>` (phpunit memakai sqlite `:memory:`, `RefreshDatabase`).
- Ikuti pola yang sudah ada: `app/Services/OrderAdmin.php` (transaksi + domain rule), `database/factories/OrderItemFactory.php`, `tests/Feature/OrderAdminTest.php`.

## Review Focus

1. Opname 0 harus sah (stok dikosongkan), restock 0 harus ditolak.
2. Order `ready`/`cancelled` tidak boleh menambah kebutuhan cetak.
3. `paper_type_id` basi (jenis kertas dihapus setelah modal dibuka) harus ditolak validasi, bukan 500.
4. `created_by` mutasi harus user yang login.
5. Tipe mutasi `out` harus gagal jelas, tidak diam-diam mengubah stok.

---

### Task 1: Rekap stok & kebutuhan cetak (`StockAdmin::overview`)

**Files:**
- Create: `app/Services/StockAdmin.php`
- Test: `tests/Feature/StockAdminTest.php`

**Interfaces:**
- Consumes: `App\Models\PaperType` (relasi `orderItems`, accessor `is_low_stock`, cast `stock/min_stock/price/is_active`), `App\Enums\OrderStatus`, `App\Models\Order`, `App\Models\StockMovement`.
- Produces:
  ```php
  StockAdmin::overview(): array{
      paperTypes: \Illuminate\Database\Eloquent\Collection<int, PaperType>,
      kpi: array{
          needed: int, deficit: int, deficitTypes: int,
          totalTypes: int, activeTypes: int, inventoryValue: float,
          queueOrders: int, activeOrders: int, lastAudit: string
      }
  }
  ```
  Setiap `PaperType` punya atribut dinamis `needed` (`int|null`) hasil `withSum`.

- [ ] **Step 1: Tulis tes yang gagal**

Buat `tests/Feature/StockAdminTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\StockMovement;
use App\Services\StockAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_menghitung_kebutuhan_cetak_dari_order_ordered_dan_printed(): void
    {
        $paper = $this->paper(['stock' => 10]);

        $this->item(OrderStatus::Ordered, $paper, 5);
        $this->item(OrderStatus::Printed, $paper, 2);
        $this->item(OrderStatus::Ready, $paper, 100);
        $this->item(OrderStatus::Cancelled, $paper, 100);

        $row = app(StockAdmin::class)->overview()['paperTypes']->firstWhere('id', $paper->id);

        $this->assertSame(7, (int) $row->needed);
    }

    public function test_overview_menghitung_kpi(): void
    {
        $low = $this->paper(['stock' => 4, 'min_stock' => 5, 'price' => 1000]);
        $this->paper(['name' => 'Kertas Aman', 'stock' => 10, 'min_stock' => 2, 'price' => 500, 'is_active' => false]);

        $this->item(OrderStatus::Ordered, $low, 10);

        $kpi = app(StockAdmin::class)->overview()['kpi'];

        $this->assertSame(10, $kpi['needed']);
        $this->assertSame(6, $kpi['deficit']);          // 10 dibutuhkan - 4 stok
        $this->assertSame(1, $kpi['deficitTypes']);
        $this->assertSame(2, $kpi['totalTypes']);
        $this->assertSame(1, $kpi['activeTypes']);
        $this->assertSame(9000.0, $kpi['inventoryValue']); // 4*1000 + 10*500
        $this->assertSame(1, $kpi['queueOrders']);
        $this->assertSame(1, $kpi['activeOrders']);
        $this->assertSame('Belum ada audit', $kpi['lastAudit']);
    }

    public function test_overview_menampilkan_audit_terakhir(): void
    {
        $paper = $this->paper();

        StockMovement::create([
            'paper_type_id' => $paper->id,
            'type' => StockMovementType::In,
            'quantity' => 1,
            'stock_before' => 0,
            'stock_after' => 1,
            'created_by' => null,
        ]);

        $this->assertNotSame('Belum ada audit', app(StockAdmin::class)->overview()['kpi']['lastAudit']);
    }

    private function paper(array $attributes = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Kertas Uji',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'is_active' => true,
        ], $attributes));
    }

    private function item(OrderStatus $status, PaperType $paper, int $quantity): OrderItem
    {
        $order = Order::factory()->create(['status' => $status]);

        return OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => $quantity,
        ]);
    }
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StockAdminTest.php`
Expected: FAIL/ERROR karena `App\Services\StockAdmin` belum ada.

- [ ] **Step 3: Implementasi `overview()`**

Buat `app/Services/StockAdmin.php`:

```php
<?php

namespace App\Services;

class StockAdmin
{
    public function overview(): array
    {
        // ...
    }
}
```

Ketentuan body:
- Ambil `PaperType::query()` dengan `withSum(['orderItems as needed' => closure], 'quantity')`; closure membatasi `whereHas('order', status in [OrderStatus::Ordered->value, OrderStatus::Printed->value])`. Urutkan `orderBy('name')`.
- `needed` = Σ `(int) $type->needed`.
- `deficit` = Σ `max(0, needed - stock)`; `deficitTypes` = jumlah tipe dengan `needed > stock`.
- `totalTypes` = jumlah baris; `activeTypes` = yang `is_active`.
- `inventoryValue` = Σ `stock * (float) price`, dikembalikan sebagai `float`.
- `queueOrders` = `Order` berstatus `ordered`; `activeOrders` = status `ordered|printed|ready`.
- `lastAudit`: `StockMovement::query()->max('created_at')`; null → `'Belum ada audit'`, selain itu `Carbon::parse(...)->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB'`.
- Return `['paperTypes' => $paperTypes, 'kpi' => $kpi]`.

- [ ] **Step 4: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/StockAdminTest.php`
Expected: PASS (3 tes).

- [ ] **Step 5: Commit**

```bash
git add app/Services/StockAdmin.php tests/Feature/StockAdminTest.php
git commit -m "feat: rekap stok dan kebutuhan cetak"
```

---

### Task 2: Simpan penyesuaian stok (`StockAdmin::adjust`)

**Files:**
- Modify: `app/Services/StockAdmin.php`
- Test: `tests/Feature/StockAdminTest.php`

**Interfaces:**
- Consumes: `overview()` dan helper `paper()` dari Task 1.
- Produces:
  ```php
  StockAdmin::adjust(
      PaperType $paperType,
      StockMovementType $type,
      int $amount,
      ?string $note,
      ?User $by,
  ): StockMovement
  ```
  Semantik: `In` → sesudah = sebelum + amount, quantity = +amount; `Adjustment` → sesudah = amount (hitungan fisik), quantity = sesudah − sebelum; `Out` → `RuntimeException` (belum didukung UI).

- [ ] **Step 1: Tambah tes yang gagal**

Tambahkan ke `StockAdminTest` (import `App\Models\User`):

```php
public function test_restock_menambah_stok_dan_mencatat_mutasi(): void
{
    $user = User::factory()->admin()->create();
    $paper = $this->paper(['stock' => 10]);

    $movement = app(StockAdmin::class)->adjust($paper, StockMovementType::In, 5, 'Nota #1', $user);

    $this->assertSame(15, $paper->fresh()->stock);
    $this->assertSame(StockMovementType::In, $movement->type);
    $this->assertSame(5, $movement->quantity);
    $this->assertSame(10, $movement->stock_before);
    $this->assertSame(15, $movement->stock_after);
    $this->assertSame('Nota #1', $movement->note);
    $this->assertSame($user->id, $movement->created_by);
}

public function test_opname_menimpa_stok_dan_mencatat_selisih_bertanda(): void
{
    $paper = $this->paper(['stock' => 10]);

    $movement = app(StockAdmin::class)->adjust($paper, StockMovementType::Adjustment, 7, null, null);

    $this->assertSame(7, $paper->fresh()->stock);
    $this->assertSame(-3, $movement->quantity);
    $this->assertSame(10, $movement->stock_before);
    $this->assertSame(7, $movement->stock_after);
}

public function test_tipe_mutasi_out_belum_didukung(): void
{
    $this->expectException(\RuntimeException::class);

    app(StockAdmin::class)->adjust($this->paper(), StockMovementType::Out, 1, null, null);
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StockAdminTest.php --filter=restock`
Expected: FAIL karena method `adjust` belum ada.

- [ ] **Step 3: Implementasi `adjust()`**

Di `StockAdmin`:
- `DB::transaction(function () { ... })`.
- Di dalamnya: `PaperType::query()->lockForUpdate()->findOrFail($paperType->getKey())`, ambil `$before = (int) $fresh->stock`.
- Hitung `[$after, $quantity]` dengan `match ($type)`: `In => [$before + $amount, $amount]`, `Adjustment => [$amount, $amount - $before]`, `Out => throw new RuntimeException('Mutasi stok keluar belum didukung.')`.
- `$fresh->update(['stock' => $after])`, lalu `return $fresh->stockMovements()->create([...])` dengan `type`, `quantity`, `stock_before`, `stock_after`, `note`, `created_by => $by?->getKey()`.

- [ ] **Step 4: Jalankan seluruh tes kelas, pastikan lulus**

Run: `php artisan test tests/Feature/StockAdminTest.php`
Expected: PASS (6 tes).

- [ ] **Step 5: Commit**

```bash
git add app/Services/StockAdmin.php tests/Feature/StockAdminTest.php
git commit -m "feat: simpan penyesuaian stok sebagai mutasi"
```

---

### Task 3: Route, request, dan controller penyesuaian stok

**Files:**
- Create: `app/Http/Requests/AdjustStockRequest.php`
- Modify: `app/Http/Controllers/StokController.php`
- Modify: `routes/web.php:27` (tambah satu baris setelah route `stok`)
- Test: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: `StockAdmin::overview()` dan `adjust()` dari Task 1–2.
- Produces:
  - Route `stok.adjust`: `POST /stok/adjust`.
  - `StokController::index(StockAdmin $stock): View` → `view('admin.stok.index', $stock->overview())`.
  - `StokController::adjust(AdjustStockRequest $request, StockAdmin $stock): RedirectResponse`.
  - `AdjustStockRequest` field: `paper_type_id` (required, exists), `type` (`restock|opname`), `amount` (integer; restock min 1, opname min 0), `note` (nullable, max 255).

- [ ] **Step 1: Tulis tes yang gagal**

Buat `tests/Feature/StokPageTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\PaperType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/stok')->assertRedirect('/login');
    }

    public function test_mahasiswa_tidak_boleh_mengakses_halaman_stok(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/stok')->assertForbidden();
        $this->actingAs($student)->post('/stok/adjust', [])->assertForbidden();
    }

    public function test_admin_menyimpan_restock(): void
    {
        $user = User::factory()->admin()->create();
        $paper = $this->paper();

        $this->actingAs($user)
            ->post('/stok/adjust', [
                'paper_type_id' => $paper->id,
                'type' => 'restock',
                'amount' => 5,
                'note' => 'Nota #7781',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(5, $paper->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $paper->id,
            'type' => 'in',
            'quantity' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
            'created_by' => $user->id,
        ]);
    }

    public function test_admin_menyimpan_opname(): void
    {
        $paper = $this->paper(['stock' => 10]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', [
                'paper_type_id' => $paper->id,
                'type' => 'opname',
                'amount' => 7,
            ])
            ->assertRedirect();

        $this->assertSame(7, $paper->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $paper->id,
            'type' => 'adjustment',
            'quantity' => -3,
        ]);
    }

    public function test_restock_amount_nol_ditolak(): void
    {
        $paper = $this->paper();

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => $paper->id, 'type' => 'restock', 'amount' => 0])
            ->assertSessionHasErrors('amount');
    }

    public function test_opname_amount_nol_diterima(): void
    {
        $paper = $this->paper(['stock' => 10]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => $paper->id, 'type' => 'opname', 'amount' => 0])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $paper->fresh()->stock);
    }

    public function test_paper_type_tidak_dikenal_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => 999999, 'type' => 'restock', 'amount' => 1])
            ->assertSessionHasErrors('paper_type_id');
    }

    public function test_tipe_tidak_dikenal_ditolak(): void
    {
        $paper = $this->paper();

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => $paper->id, 'type' => 'hibah', 'amount' => 1])
            ->assertSessionHasErrors('type');
    }

    private function paper(array $attributes = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Kertas Uji',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'is_active' => true,
        ], $attributes));
    }
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: FAIL pada tes POST karena route `stok.adjust` belum ada (404), dan `test_admin_menyimpan_restock` gagal.

- [ ] **Step 3: Buat `AdjustStockRequest`**

`app/Http/Requests/AdjustStockRequest.php` mengikuti gaya `StoreOrderRequest` (extends `FormRequest`, `authorize(): bool` return `true`). Rules:

```php
return [
    'paper_type_id' => ['required', 'integer', 'exists:paper_types,id'],
    'type' => ['required', Rule::in(['restock', 'opname'])],
    'amount' => ['required', 'integer', 'min:'.($this->input('type') === 'opname' ? 0 : 1)],
    'note' => ['nullable', 'string', 'max:255'],
];
```

Catatan: dua file request lama (`LookupOrderRequest`, `UpdateOrderStatusRequest`) sedang tidak lengkap di repo; jangan dijadikan contoh, pakai `StoreOrderRequest`.

- [ ] **Step 4: Tambah route dan aksi controller**

Di `routes/web.php` setelah baris `Route::get('/stok', ...)`:

```php
Route::post('/stok/adjust', [StokController::class, 'adjust'])->name('stok.adjust');
```

`app/Http/Controllers/StokController.php`:
- `index(StockAdmin $stock): View` → `return view('admin.stok.index', $stock->overview());`.
- `adjust(AdjustStockRequest $request, StockAdmin $stock): RedirectResponse`:
  - `$data = $request->validated();`
  - `$paperType = PaperType::query()->findOrFail($data['paper_type_id']);`
  - panggil `$stock->adjust($paperType, $data['type'] === 'opname' ? StockMovementType::Adjustment : StockMovementType::In, (int) $data['amount'], $data['note'] ?? null, $request->user());`
  - `return back()->with('status', "Stok {$paperType->name} diperbarui.");`

- [ ] **Step 5: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: PASS (7 tes).

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/AdjustStockRequest.php app/Http/Controllers/StokController.php routes/web.php tests/Feature/StokPageTest.php
git commit -m "feat: endpoint penyesuaian stok"
```

---

### Task 4: Hubungkan view stok ke data dan form penyesuaian

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Test: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: `$paperTypes` (`Collection<int, PaperType>` dengan `needed`), `$kpi` (struktur Task 1), route `stok.adjust`, dan `AdjustStockRequest` (field `paper_type_id`, `type`, `amount`, `note`).
- Produces: halaman stok tanpa baris dummy, modal berupa `<form>` yang benar-benar submit.

- [ ] **Step 1: Tambah tes render yang gagal**

Tambahkan ke `StokPageTest` (import `App\Enums\OrderStatus`, `App\Models\Order`, `App\Models\OrderItem`):

```php
public function test_halaman_stok_menampilkan_data_dan_kpi_dari_database(): void
{
    $paper = $this->paper([
        'name' => 'Kertas Uji Unik',
        'course' => 'Praktikum Uji',
        'specification' => 'Spesifikasi Uji',
        'price' => 1234,
        'unit' => 'lembar',
        'stock' => 9,
        'min_stock' => 10,
    ]);

    $order = Order::factory()->create(['status' => OrderStatus::Ordered]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'paper_type_id' => $paper->id,
        'quantity' => 12,
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/stok')
        ->assertOk()
        ->assertSee('Kertas Uji Unik')
        ->assertSee('Spesifikasi Uji')
        ->assertSee('Praktikum Uji')
        ->assertSee('Rp 1.234')
        ->assertSee('Rp 11.106') // nilai inventaris: 9 * 1234
        ->assertSee('9 lembar (Menipis)')
        ->assertSee('12 lembar')
        ->assertSee('1 Aktif di formulir online mahasiswa')
        ->assertSee('action="'.route('stok.adjust').'"', false)
        ->assertSee('name="paper_type_id"', false)
        ->assertSee('name="type" value="restock"', false)
        ->assertSee('name="type" value="opname"', false)
        ->assertSee('name="amount"', false)
        ->assertSee('name="note"', false)
        // baris dummy lama tidak boleh muncul lagi
        ->assertDontSee('Kertas Graf A4 Presisi')
        ->assertDontSee('Jilid Spiral Kawat');
}

public function test_pesan_hasil_penyesuaian_ditampilkan(): void
{
    $this->actingAs(User::factory()->admin()->create())
        ->withSession(['status' => 'Stok Kertas Uji diperbarui.'])
        ->get('/stok')
        ->assertSee('Stok Kertas Uji diperbarui.');
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StokPageTest.php --filter=halaman_stok`
Expected: FAIL (`Kertas Uji Unik` tidak ditemukan karena view masih hardcoded).

- [ ] **Step 3: Ubah view**

Edit `resources/views/admin/stok/index.blade.php`:

1. **Notifikasi** — setelah `</header>`, tambah blok flash dan error seperti `resources/views/admin/pesanan/index.blade.php:35-46`:
   `@if (session('status')) <div class="px-space-lg py-space-md rounded-2xl bg-status-success/10 text-status-success ...">{{ session('status') }}</div> @endif`
   dan `@if ($errors->any())` dengan `bg-status-danger/10 text-status-danger` berisi `{{ $errors->first() }}`.

2. **Tombol header** (baris ~21-40 di file lama):
   - Tombol "Ekspor Laporan Stok (XLS)" dan "Tambah Jenis Kertas": tambah atribut `disabled` + `cursor-not-allowed opacity-60`, hapus `type="button"`? tidak perlu.
   - Tombol "Sesuaikan Stok Fisik": hapus (tidak ada item terpilih; penyesuaian lewat baris tabel).

3. **KPI** (baris ~42-152):
   - KPI 1: angka `{{ number_format($kpi['needed'], 0, ',', '.') }}`, satuan `unit`, subteks `Dari {{ $kpi['activeOrders'] }} pesanan aktif praktikum`, badge `{{ $kpi['queueOrders'] }} Antrean Belum Cetak`.
   - KPI 2: angka `-{{ number_format($kpi['deficit'], 0, ',', '.') }}`, satuan `unit`, subteks `Berdampak pada {{ $kpi['deficitTypes'] }} jenis kertas`.
   - KPI 3: angka `{{ $kpi['totalTypes'] }}`, subteks `{{ $kpi['activeTypes'] }} Aktif di formulir online mahasiswa` (satu baris).
   - KPI 4: angka `Rp {{ number_format($kpi['inventoryValue'], 0, ',', '.') }}`, badge `Audit: {{ $kpi['lastAudit'] }}`.
   - Angka "Lembar" pada KPI 1/2 diganti "unit".

4. **Section "Rekap Kebutuhan Cetak Hari Ini"** (baris ~153-183): hapus seluruh section (kosong, duplikat tabel). Pills filter ikut terhapus.

5. **Filter tabel** (baris ~201-235): hapus search input dan dua dropdown (belum berfungsi, opsinya pun bukan data nyata).

6. **Tabel** (baris ~263-676): ganti keenam `<tr>` hardcoded dengan satu loop. Pertahankan kelas Tailwind yang sudah ada; isi sel:

```blade
@forelse ($paperTypes as $paperType)
    <tr class="hover:bg-surface-container-low/40 transition-colors {{ $paperType->is_active ? '' : 'opacity-75' }}">
        <td class="px-space-md text-center">
            <input class="w-4 h-4 rounded accent-brand-accent" type="checkbox" disabled>
        </td>
        <td class="px-space-md py-space-md">
            <div class="flex items-center gap-space-md">
                <div class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-text-primary shrink-0">
                    <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">{{ $paperType->name }}</span>
                    <span class="font-body-sm text-body-sm text-text-tertiary">{{ $paperType->specification ?? $paperType->code }}</span>
                </div>
            </div>
        </td>
        <td class="px-space-md py-space-md">
            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-primary font-label-xs text-label-xs">{{ $paperType->course }}</span>
        </td>
        <td class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
            Rp {{ number_format((float) $paperType->price, 0, ',', '.') }}
            <span class="font-label-xs text-label-xs text-text-tertiary">/ {{ $paperType->unit }}</span>
        </td>
        <td class="px-space-md py-space-md text-center">
            @if ($paperType->is_low_stock)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/10 text-status-danger font-label-xs text-label-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-status-danger"></span>
                    {{ $paperType->stock }} {{ $paperType->unit }} (Menipis)
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                    {{ $paperType->stock }} {{ $paperType->unit }} (Aman)
                </span>
            @endif
        </td>
        <td class="px-space-md py-space-md text-center font-semibold text-text-primary tabular-nums">
            {{ (int) $paperType->needed }} {{ $paperType->unit }}
        </td>
        <td class="px-space-md py-space-md text-center">
            @if ($paperType->is_active)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">Aktif</span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-highest text-text-secondary font-label-xs text-label-xs font-semibold">Non-aktif</span>
            @endif
        </td>
        <td class="px-space-lg py-space-md text-right">
            <button class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                data-stock-action data-id="{{ $paperType->id }}" data-name="{{ $paperType->name }}"
                data-stock="{{ $paperType->stock }}" data-needed="{{ (int) $paperType->needed }}"
                title="Sesuaikan Stok" type="button">
                <span class="material-symbols-outlined text-[18px]">tune</span>
            </button>
        </td>
    </tr>
@empty
    <tr>
        <td class="px-space-lg py-space-lg text-center text-text-secondary" colspan="8">Belum ada jenis kertas.</td>
    </tr>
@endforelse
```

   Tombol "Edit Master" per baris dihapus (belum ada backend-nya).

7. **Footer tabel** (baris ~680-694): ganti teks menjadi `Menampilkan {{ $paperTypes->count() }} dari {{ $kpi['totalTypes'] }} master kertas praktikum` (tanpa tag di tengah kalimat, agar mudah dites), lalu hapus tombol pagination.

8. **Modal** (baris ~697-845):
   - Ganti `<div class="w-screen max-w-md bg-surface shadow-2xl ...">` (baris ~704) dengan `<form id="stockAdjustForm" class="w-screen max-w-md bg-surface shadow-2xl flex flex-col justify-between" method="POST" action="{{ route('stok.adjust') }}">`, isi `@csrf` dan tambahkan hidden input:
     `<input id="modalPaperTypeId" name="paper_type_id" type="hidden" value="{{ old('paper_type_id') }}">`.
   - Tutup dengan `</form>` di tempat `</div>` baris ~842.
   - Radio: hapus `checked=""`, beri `name="type" value="restock" @checked(old('type', 'restock') === 'restock')` dan `name="type" value="opname" @checked(old('type') === 'opname')`.
   - Input jumlah: `name="amount" value="{{ old('amount') }}" min="0"`; hapus nilai `value="500"`; teks suffix "Lembar (+1 Rim)" → `unit`.
   - Textarea: `name="note" maxlength="255"`, isi `{{ old('note') }}`.
   - Tombol "Simpan Perubahan Stok": `type="submit"`, hapus `onclick="saveStockAdjustment()"`.
   - Semua teks `lbr` di modal (stok saat ini, beban cetak, pratinjau, status) → `unit`; hapus angka default hardcoded `200/650`.
   - Tombol "Batal" tetap `type="button"` dengan `onclick="closeStockModal()"`.

9. **Script** (baris ~847-911): ganti seluruh isi `@push('scripts')` dengan:

```blade
@push('scripts')
    <script>
        const stockModal = document.getElementById('stockModal');
        const amountInput = document.getElementById('adjustmentAmount');
        let activeCurrentStock = 0;
        let activeNeededStock = 0;

        function openStockModal(data) {
            activeCurrentStock = Number(data.stock) || 0;
            activeNeededStock = Number(data.needed) || 0;

            document.getElementById('modalPaperTypeId').value = data.id;
            document.getElementById('modalItemName').innerText = data.name;
            document.getElementById('modalCurrentStock').innerText = activeCurrentStock;
            document.getElementById('modalNeededStock').innerText = activeNeededStock;
            document.getElementById('previewBefore').innerText = activeCurrentStock + ' unit';

            amountInput.value = '';
            calculatePreview();
            stockModal.classList.remove('hidden');
        }

        function closeStockModal() {
            stockModal.classList.add('hidden');
        }

        function calculatePreview() {
            const type = document.querySelector('input[name="type"]:checked')?.value ?? 'restock';
            const amount = parseInt(amountInput.value, 10) || 0;
            const afterStock = type === 'restock' ? activeCurrentStock + amount : amount;
            const diff = afterStock - activeNeededStock;

            document.getElementById('previewAfter').innerText = afterStock + ' unit';

            const statusBox = document.getElementById('previewStatus');

            if (diff >= 0) {
                statusBox.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold';
                statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">check_circle</span> Kebutuhan ' +
                    activeNeededStock + ' unit terpenuhi (Surplus +' + diff + ' unit)';
            } else {
                statusBox.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/15 text-status-danger font-label-xs text-label-xs font-semibold';
                statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">warning</span> Masih defisit ' +
                    Math.abs(diff) + ' unit terhadap antrean cetak';
            }
        }

        document.querySelectorAll('[data-stock-action]').forEach((button) => {
            button.addEventListener('click', () => openStockModal(button.dataset));
        });

        @if ($errors->any() && old('paper_type_id'))
            @php($oldPaper = $paperTypes->firstWhere('id', (int) old('paper_type_id')))
            openStockModal({
                id: @js((string) old('paper_type_id')),
                name: @js($oldPaper?->name ?? ''),
                stock: @js((string) ($oldPaper?->stock ?? 0)),
                needed: @js((string) ($oldPaper?->needed ?? 0)),
            });
            amountInput.value = @js(old('amount'));
            document.getElementById('adjustmentNotes').value = @js(old('note'));
            calculatePreview();
        @endif
    </script>
@endpush
```

- [ ] **Step 4: Jalankan tes view dan seluruh tes terkait**

Run: `php artisan test tests/Feature/StokPageTest.php tests/Feature/StockAdminTest.php`
Expected: PASS (15 tes).

- [ ] **Step 5: Cek format**

Run: `vendor/bin/pint --test app/Services/StockAdmin.php app/Http/Controllers/StokController.php app/Http/Requests/AdjustStockRequest.php tests/Feature/StokPageTest.php tests/Feature/StockAdminTest.php`
Expected: tidak ada file yang perlu diformat. Jika ada, jalankan `vendor/bin/pint <file>` lalu ulangi tes.

- [ ] **Step 6: Commit**

```bash
git add resources/views/admin/stok/index.blade.php tests/Feature/StokPageTest.php
git commit -m "feat: hubungkan halaman stok ke database"
```

---

## Self-Review

- **Spec coverage:** Tabel/KPI dari DB → Task 1 + 4; simpan penyesuaian atomik → Task 2 + 3; validasi → Task 3; kontrak view/modal → Task 4; non-goal tetap di luar (tanpa task).
- **Review Focus:** (1) Task 3 tes restock 0 / opname 0; (2) Task 1 tes kebutuhan; (3) Task 3 tes `paper_type_id` tidak dikenal; (4) Task 3 tes restock `created_by`; (5) Task 2 tes `out`.
- **Type consistency:** `overview()` mengembalikan `paperTypes` + `kpi` dipakai view sebagai `$paperTypes`/`$kpi`; atribut dinamis `needed` dipakai di service, view, dan tes; `adjust()` memakai `PaperType`, `StockMovementType`, `?string $note`, `?User $by`.
