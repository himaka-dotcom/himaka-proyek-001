# Perbaikan Total Pembayaran Halaman Detail Produk Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Harga satuan, total pembayaran, dan kuantitas di `/detail-produk` konsisten dengan data `PKT-A01` di database, dan kuantitas yang dipilih ikut ke checkout.

**Architecture:** `DetailProdukController` memuat satu `PaperType` berkode `PKT-A01`, lalu Blade merender harga dari model (bukan angka hardcode). Modul ES `resources/js/user/detail-produk.js` menangani tombol +/−, menjepit kuantitas 1..10, memperbarui total, dan mengubah `href` checkout menjadi `?qty=n`. `CheckoutController` menjepit `qty` dari query, dan halaman checkout memakainya untuk ringkasan serta input tersembunyi. Harga final tetap dihitung server dari `paper_types.price` saat order disimpan.

**Tech Stack:** Laravel 13, PHP 8.3+, Blade, Tailwind CSS v4, vanilla ES module + `node --test`, PHPUnit 12, SQLite `:memory:`.

**Spec:** permintaan pengguna + `resources/views/user/detail-produk/index.blade.php` + perilaku `PKT-A01` di `database/seeders/PaperTypeSeeder.php` dan `resources/views/user/checkout/index.blade.php`.

## Global Constraints

- Harga sumber tunggal adalah `paper_types.price` untuk `PKT-A01`; jangan pernah mengirim atau mempercayai harga dari klien.
- Total = harga satuan × kuantitas. Kuantitas dijepit 1..10 (sama dengan `max` input di halaman detail).
- Format uang `Rp 50.000`: PHP `number_format($amount, 0, ',', '.')`, JS `Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 })`.
- Bahasa Indonesia, pakai design token yang sudah ada, tanpa dependency baru (`node:test` sudah bawaan Node 22).
- `/detail-produk` dan `/checkout` tetap publik; tidak ada route baru.
- Jangan commit `public/build/`.
- Setiap task diakhiri dengan test terkait lulus + `vendor/bin/pint --test`.

## Review Focus

- **Harga `PKT-A01` berubah di database** → halaman detail dan checkout harus ikut berubah; tidak boleh ada sisa `Rp 10.000` atau `50000` hardcode di Blade.
- **Klik +/− di batas** → kuantitas berhenti di 1 dan 10; input kosong, `abc`, atau desimal tidak boleh menghasilkan total `NaN`.
- **`?qty` dimanipulasi di URL checkout** (`-5`, `999`, `abc`) → dijepit 1..10, dan harga tetap dihitung dari database, bukan dari query.
- **JS gagal dimuat atau dinonaktifkan** → harga awal (qty 1) tetap benar dan link "Pesan Sekarang" tetap menuju checkout.
- **Harga desimal** (mis. `50000.5`) → pembulatan tampilan PHP dan JS harus sama-sama 0 desimal.
- **Harga item berubah antara render dan submit** → sudah ditangani `CreateOrder` yang membaca ulang `paper_types.price`; sudah diuji di `tests/Feature/CreateOrderTest.php::test_harga_dari_database_dan_desimal_tidak_terpotong`, jadi jangan ubah pipeline itu.

---

### Task 1: Harga detail produk dari database

**Files:**
- Modify: `app/Http/Controllers/DetailProdukController.php`
- Modify: `resources/views/user/detail-produk/index.blade.php:96-97,171`
- Modify: `tests/Feature/UserLayoutTest.php`
- Test: `tests/Feature/DetailProdukViewTest.php`

**Interfaces:**
- Produces: view `user.detail-produk.index` menerima `$package` bertipe `App\Models\PaperType`.
- Consumes: scope `PaperType::active()` dan data seeder `PKT-A01`.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/DetailProdukViewTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\PaperType;
use Database\Seeders\PaperTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailProdukViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_harga_detail_produk_diambil_dari_database(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('data-base-price="50000"', false)
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 10.000');
    }

    public function test_perubahan_harga_di_database_ikut_tampil(): void
    {
        $this->withoutVite();
        $this->seed(PaperTypeSeeder::class);
        PaperType::query()->where('code', 'PKT-A01')->update(['price' => 60000]);

        $this->get('/detail-produk')
            ->assertOk()
            ->assertSee('data-base-price="60000"', false)
            ->assertSee('Rp 60.000')
            ->assertDontSee('Rp 50.000');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/DetailProdukViewTest.php`
Expected: FAIL — `Rp 10.000` masih tampil, dan test kedua masih melihat `Rp 50.000`.

- [ ] **Step 3: Muat paket di controller**

`app/Http/Controllers/DetailProdukController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\PaperType;

class DetailProdukController extends Controller
{
    public function index()
    {
        return view('user.detail-produk.index', [
            'package' => PaperType::active()->where('code', 'PKT-A01')->firstOrFail(),
        ]);
    }
}
```

- [ ] **Step 4: Ganti angka hardcode di Blade**

Di `resources/views/user/detail-produk/index.blade.php`, ganti harga satuan (baris 96-97) menjadi:

```blade
<span class="text-3xl font-black tracking-tight text-text-primary sm:text-4xl"
    data-base-price="{{ (float) $package->price }}" id="unitPriceDisplay">Rp {{ number_format((float) $package->price, 0, ',', '.') }}</span>
```

Dan total awal (baris 171) menjadi:

```blade
<p class="text-xl font-extrabold text-text-primary" id="subtotalDisplay">Rp {{ number_format((float) $package->price, 0, ',', '.') }}</p>
```

- [ ] **Step 5: Sesuaikan `UserLayoutTest` dengan sumber data baru**

Di `tests/Feature/UserLayoutTest.php`: tambah `use RefreshDatabase;` dan `use Database\Seeders\PaperTypeSeeder;`, lalu panggil `$this->seed(PaperTypeSeeder::class);` di awal kedua test yang mengakses `/detail-produk`. Tanpa ini, `firstOrFail()` akan gagal karena tabel kosong.

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/DetailProdukViewTest.php tests/Feature/UserLayoutTest.php`
Expected: PASS.

- [ ] **Step 7: Format**

Run: `vendor/bin/pint --test`
Expected: PASS (atau hanya kegagalan pre-existing yang sudah tercatat di AGENTS.md; jangan diperbaiki di task ini).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/DetailProdukController.php resources/views/user/detail-produk/index.blade.php tests/Feature/DetailProdukViewTest.php tests/Feature/UserLayoutTest.php
git commit -m "fix: render detail product price from database"
```

---

### Task 2: Kuantitas mengubah total pembayaran

**Files:**
- Create: `resources/js/user/detail-produk.js`
- Create: `resources/js/user/detail-produk.test.js`
- Modify: `resources/views/user/detail-produk/index.blade.php`
- Modify: `vite.config.js:9`
- Test: `resources/js/user/detail-produk.test.js`, `tests/Feature/DetailProdukViewTest.php`

**Interfaces:**
- Produces: `clampQuantity(value, min = 1, max = 10): number`, `formatRupiah(amount): string`, `lineTotal(unitPrice, quantity): number`, `initDetailProduk(root = document): void`.
- Consumes: elemen `#qtyInput`, `#btnPlus`, `#btnMinus`, `#unitPriceDisplay[data-base-price]`, `#subtotalDisplay`, `#btnOrder[data-checkout-url]` dari Blade.

- [ ] **Step 1: Tulis test yang gagal**

Buat `resources/js/user/detail-produk.test.js`:

```js
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { clampQuantity, formatRupiah, lineTotal } from './detail-produk.js';

test('clampQuantity menjepit 1..10 dan menangani input bukan angka', () => {
    assert.equal(clampQuantity('3'), 3);
    assert.equal(clampQuantity(0), 1);
    assert.equal(clampQuantity('99'), 10);
    assert.equal(clampQuantity('abc'), 1);
    assert.equal(clampQuantity(''), 1);
});

test('lineTotal mengalikan harga satuan dengan kuantitas terjepit', () => {
    assert.equal(lineTotal(50000, 1), 50000);
    assert.equal(lineTotal(50000, 3), 150000);
    assert.equal(lineTotal(50000, 99), 500000);
});

test('formatRupiah memakai pemisah ribuan dan tanpa desimal', () => {
    assert.equal(formatRupiah(150000), 'Rp 150.000');
    assert.equal(formatRupiah(50000.5), 'Rp 50.001');
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `node --test resources/js/user/detail-produk.test.js`
Expected: FAIL — module `./detail-produk.js` belum ada.

- [ ] **Step 3: Implementasi modul**

Buat `resources/js/user/detail-produk.js`:

```js
export function clampQuantity(value, min = 1, max = 10) {
    const parsed = Number.parseInt(value, 10);
    if (Number.isNaN(parsed)) return min;
    return Math.min(max, Math.max(min, parsed));
}

export function formatRupiah(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount);
}

export function lineTotal(unitPrice, quantity) {
    return unitPrice * clampQuantity(quantity);
}

export function initDetailProduk(root = document) {
    const qtyInput = root.querySelector('#qtyInput');
    const btnPlus = root.querySelector('#btnPlus');
    const btnMinus = root.querySelector('#btnMinus');
    const unitPriceEl = root.querySelector('#unitPriceDisplay');
    const subtotalEl = root.querySelector('#subtotalDisplay');
    const orderLink = root.querySelector('#btnOrder');

    if (!qtyInput || !btnPlus || !btnMinus || !unitPriceEl || !subtotalEl) return;

    const unitPrice = Number(unitPriceEl.dataset.basePrice);

    function render() {
        const quantity = clampQuantity(qtyInput.value);
        qtyInput.value = String(quantity);
        subtotalEl.textContent = formatRupiah(lineTotal(unitPrice, quantity));

        if (orderLink) {
            const url = new URL(orderLink.dataset.checkoutUrl, window.location.origin);
            url.searchParams.set('qty', String(quantity));
            orderLink.href = url.toString();
        }
    }

    btnPlus.addEventListener('click', () => {
        qtyInput.value = String(clampQuantity(Number(qtyInput.value) + 1));
        render();
    });

    btnMinus.addEventListener('click', () => {
        qtyInput.value = String(clampQuantity(Number(qtyInput.value) - 1));
        render();
    });

    render();
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => initDetailProduk());
}
```

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `node --test resources/js/user/detail-produk.test.js`
Expected: PASS (3 test).

- [ ] **Step 5: Wiring Blade**

Di `resources/views/user/detail-produk/index.blade.php`:

1. Tambah `aria-live="polite"` pada `#subtotalDisplay`.
2. Ganti tombol "Pesan Sekarang" (baris 176) dari `<button type="button" onclick="...">` menjadi anchor berikut (SVG di dalamnya dipertahankan apa adanya):

```blade
<a class="flex flex-1 items-center justify-center gap-2 rounded-full bg-text-primary px-6 py-4 text-sm font-bold text-surface shadow-lg shadow-zinc-900/10 transition-all hover:scale-[1.01] hover:bg-zinc-800 active:scale-[0.99]"
    data-checkout-url="{{ route('checkout') }}" href="{{ route('checkout') }}" id="btnOrder">
    <span>Pesan Sekarang</span>
    <!-- SVG panah yang sudah ada tetap di sini -->
</a>
```

3. Setelah `@endsection`, tambah:

```blade
@push('scripts')
    @vite('resources/js/user/detail-produk.js')
@endpush
```

- [ ] **Step 6: Tambah test fallback tanpa JS**

Tambahkan di `tests/Feature/DetailProdukViewTest.php`:

```php
public function test_tombol_pesan_tetap_menuju_checkout_tanpa_javascript(): void
{
    $this->withoutVite();
    $this->seed(PaperTypeSeeder::class);

    $this->get('/detail-produk')
        ->assertOk()
        ->assertSee('href="'.route('checkout').'"', false);
}
```

- [ ] **Step 7: Daftarkan entry Vite**

Di `vite.config.js:9`, tambahkan `'resources/js/user/detail-produk.js'` ke array `input`.

- [ ] **Step 8: Jalankan test dan build**

Run: `node --test resources/js/user/detail-produk.test.js`
Expected: PASS.

Run: `php artisan test tests/Feature/DetailProdukViewTest.php`
Expected: PASS.

Run: `npm run build`
Expected: PASS. Pastikan `ls public/build/assets | grep detail-produk` menemukan file hasil build. Jangan commit `public/build/`.

- [ ] **Step 9: Verifikasi manual di browser**

Run: `composer dev`, buka `http://localhost:8000/detail-produk`.
Expected:
- Harga satuan dan total awal sama-sama `Rp 50.000`.
- Klik `+` dua kali → qty `3`, total `Rp 150.000`.
- Klik `−` sampai qty `1`; klik `−` lagi → tetap `1`, total tetap `Rp 50.000`.
- Klik `+` sampai `10`; klik `+` lagi → tetap `10`, total `Rp 500.000`.
- `href` tombol "Pesan Sekarang" berubah menjadi `.../checkout?qty=<qty>`.

- [ ] **Step 10: Format dan commit**

Run: `vendor/bin/pint --test`
Expected: PASS.

```bash
git add resources/js/user/detail-produk.js resources/js/user/detail-produk.test.js resources/views/user/detail-produk/index.blade.php vite.config.js tests/Feature/DetailProdukViewTest.php
git commit -m "fix: update detail product total from quantity"
```

---

### Task 3: Kuantitas diteruskan ke checkout

**Files:**
- Modify: `app/Http/Controllers/CheckoutController.php`
- Modify: `resources/views/user/checkout/index.blade.php:49,262,273,279,285`
- Test: `tests/Feature/CheckoutViewTest.php`

**Interfaces:**
- Consumes: query `qty` (opsional, integer).
- Produces: view `user.checkout.index` menerima `$quantity` (int, 1..10); semua angka ringkasan memakai nilai ini.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `tests/Feature/CheckoutViewTest.php`:

```php
public function test_checkout_memakai_kuantitas_dari_query(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $this->get('/checkout?qty=3')
        ->assertOk()
        ->assertSee('name="items[0][quantity]" type="hidden" value="3"', false)
        ->assertSee('Qty: 3')
        ->assertSee('Rp 150.000');
}

public function test_kuantitas_checkout_dijepit_ke_rentang_1_sampai_10(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $this->get('/checkout?qty=999')
        ->assertOk()
        ->assertSee('name="items[0][quantity]" type="hidden" value="10"', false)
        ->assertSee('Rp 500.000');

    $this->get('/checkout?qty=0')
        ->assertOk()
        ->assertSee('name="items[0][quantity]" type="hidden" value="1"', false)
        ->assertSee('Rp 50.000');

    $this->get('/checkout?qty=abc')
        ->assertOk()
        ->assertSee('name="items[0][quantity]" type="hidden" value="1"', false);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutViewTest.php --filter=kuantitas`
Expected: FAIL — qty masih `1` dan total masih `Rp 50.000` untuk `?qty=3`.

- [ ] **Step 3: Baca dan jepit qty di controller**

`app/Http/Controllers/CheckoutController.php`:

```php
public function index(Request $request)
{
    $quantity = max(1, min(10, $request->integer('qty', 1)));
    $user = auth()->user();

    return view('user.checkout.index', [
        'user' => $user,
        'profile' => $user?->profile,
        'package' => PaperType::active()->where('code', 'PKT-A01')->firstOrFail(),
        'sessions' => PickupSession::active()->ordered()->get(),
        'quantity' => $quantity,
    ]);
}
```

Tambahkan `use Illuminate\Http\Request;` di bagian atas.

- [ ] **Step 4: Pakai `$quantity` di view checkout**

Di `resources/views/user/checkout/index.blade.php`:

- Baris 49: `value="{{ $quantity }}"`.
- Baris 262 (badge gambar): `{{ $quantity }}x`.
- Baris 273: `Qty: {{ $quantity }}`.
- Baris 279 (subtotal): `Rp {{ number_format((float) $package->price * $quantity, 0, ',', '.') }}`.
- Baris 285 (total): ekspresi yang sama dengan subtotal.

- [ ] **Step 5: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/CheckoutViewTest.php`
Expected: PASS (semua test, termasuk test lama).

- [ ] **Step 6: Format dan commit**

Run: `vendor/bin/pint --test`
Expected: PASS.

```bash
git add app/Http/Controllers/CheckoutController.php resources/views/user/checkout/index.blade.php tests/Feature/CheckoutViewTest.php
git commit -m "fix: carry product quantity into checkout"
```

---

## Verifikasi akhir

- [ ] `composer test` → PASS.
- [ ] `node --test resources/js/user/detail-produk.test.js` → PASS.
- [ ] `npm run build` → PASS.
- [ ] `vendor/bin/pint --test` → PASS.
- [ ] Alur manual: `/detail-produk` → pilih qty 3 → total `Rp 150.000` → klik Pesan → `/checkout?qty=3` menampilkan `Qty: 3` dan total `Rp 150.000` → submit order membuat item dengan quantity 3 dan total dari harga DB.
