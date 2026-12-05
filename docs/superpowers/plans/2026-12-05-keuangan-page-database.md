# Halaman Keuangan dari Database Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti seluruh angka hardcoded di halaman `/keuangan` dengan agregat nyata dari `orders`, `order_items`, dan metode bayar.

**Architecture:** `KeuanganController` menghitung tiga variabel (`$items`, `$kpi`, `$methods`) lewat query agregasi; Blade merender KPI card, tabel, footer, jumlah item, dan tanggal dari variabel itu.

**Tech Stack:** Laravel 13, Blade, PHPUnit, MariaDB (dev) / SQLite (test).

**Spec:** `docs/superpowers/specs/2026-12-05-keuangan-page-database-design.md`

## Global Constraints

- Ekstensi `intl` tidak tersedia: format Rupiah wajib `'Rp '.number_format($n, 0, ',', '.')`.
- Pesanan berstatus `cancelled` dikecualikan dari semua angka uang.
- Lunas/belum lunas dari `orders.payment_status`; pecahan metode dari `orders.payment_method` (null = "Lainnya").
- View tetap `@extends('layouts.dashboard')` dan memakai token Tailwind yang sudah ada.
- Ikuti gaya bahasa Indonesia pada label yang sudah ada.

## Review Focus

- Pesanan cancelled ikut terhitung → semua angka harus berasal dari query yang sama yang mengecualikannya.
- Database kosong → tidak boleh division by zero; halaman menampilkan Rp 0 dan "Belum ada transaksi".
- Pesanan lunas tanpa `payment_method` → masuk "Lainnya" dan total metode tetap sama dengan kas diterima.
- Item tanpa snapshot (`paper_name`/`unit` null) → tampil "Tanpa nama"/"unit", tidak error.
- Nominal desimal → dibulatkan ke rupiah penuh oleh `number_format`.

---

### Task 1: Agregasi keuangan dari database

**Files:**
- Modify: `app/Http/Controllers/KeuanganController.php`
- Modify: `resources/views/admin/keuangan/index.blade.php`
- Test: `tests/Feature/KeuanganPageTest.php` (create)

**Interfaces:**
- Consumes: `App\Enums\OrderStatus`, `App\Enums\PaymentStatus`, `App\Models\Order`, `App\Models\OrderItem`.
- Produces: view data `$items` (koleksi baris dengan `paper_name`, `unit`, `unit_price`, `sold`, `paid_qty`, `paid_amount`, `unpaid_qty`, `unpaid_amount`, `subtotal`), `$kpi` (array `potential`, `received`, `receivable`, `orders`, `paidOrders`, `unpaidOrders`, `paidPct`, `unpaidPct`), `$methods` (koleksi ber-key `cash`/`qris`/`transfer`/`lainnya`).

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/KeuanganPageTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/keuangan')->assertRedirect('/login');
    }

    public function test_mahasiswa_tidak_boleh_mengakses_halaman_keuangan(): void
    {
        $this->actingAs(User::factory()->create())->get('/keuangan')->assertForbidden();
    }

    public function test_halaman_menampilkan_agregat_dan_mengecualikan_cancelled(): void
    {
        $paper = $this->paper();

        $paid = Order::factory()->pickedUp()->create([
            'total_amount' => 3000,
            'payment_method' => PaymentMethod::Cash,
        ]);
        $this->item($paid, $paper, quantity: 3);

        $unpaid = Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'payment_status' => PaymentStatus::Unpaid,
            'total_amount' => 2000,
        ]);
        $this->item($unpaid, $paper, quantity: 2);

        $cancelled = Order::factory()->cancelled()->create(['total_amount' => 9999]);
        $this->item($cancelled, $paper, quantity: 9);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/keuangan')
            ->assertOk()
            ->assertSee('Kertas Uji Unik')
            ->assertSee('Rp 5.000')   // potensi = 3000 + 2000
            ->assertSee('Rp 3.000')   // diterima
            ->assertSee('Rp 2.000')   // piutang
            ->assertSee('Tunai: Rp 3.000')
            ->assertSee('2 pesanan tercatat')
            ->assertSee('1 pesanan dilunasi')
            ->assertSee('1 pesanan menunggu pelunasan')
            ->assertSee('60%')
            ->assertSee('40%')
            ->assertDontSee('9.999')
            ->assertDontSee('Paket A - Bundel Praktikum Fisdas');
    }

    public function test_halaman_kosong_menampilkan_nol_tanpa_error(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/keuangan')
            ->assertOk()
            ->assertSee('Rp 0')
            ->assertSee('0%')
            ->assertSee('Belum ada transaksi');
    }

    public function test_pesanan_lunas_tanpa_metode_masuk_lainnya(): void
    {
        Order::factory()->pickedUp()->create(['total_amount' => 900, 'payment_method' => null]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/keuangan')
            ->assertSee('Lainnya: Rp 900');
    }

    public function test_item_tanpa_snapshot_tetap_tampil(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'total_amount' => 1000,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $this->paper()->id,
            'paper_name' => null,
            'unit' => null,
            'quantity' => 1,
            'unit_price' => 1000,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/keuangan')
            ->assertOk()
            ->assertSee('Tanpa nama');
    }

    private function paper(): PaperType
    {
        return PaperType::create([
            'name' => 'Kertas Uji Unik',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'is_active' => true,
        ]);
    }

    private function item(Order $order, PaperType $paper, int $quantity): void
    {
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'paper_name' => $paper->name,
            'unit' => $paper->unit,
            'quantity' => $quantity,
            'unit_price' => $paper->price,
        ]);
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/KeuanganPageTest.php`
Expected: FAIL (mis. `Kertas Uji Unik` tidak ditemukan, `Belum ada transaksi` tidak ada).

- [ ] **Step 3: Implementasikan agregasi di `KeuanganController::index()`**

```php
public function index(): View
{
    $base = Order::query()->where('status', '!=', OrderStatus::Cancelled->value);

    $potential = (float) (clone $base)->sum('total_amount');
    $received = (float) (clone $base)->where('payment_status', PaymentStatus::Paid)->sum('total_amount');
    $receivable = (float) (clone $base)->where('payment_status', PaymentStatus::Unpaid)->sum('total_amount');
    $orders = (clone $base)->count();
    $paidOrders = (clone $base)->where('payment_status', PaymentStatus::Paid)->count();
    $unpaidOrders = (clone $base)->where('payment_status', PaymentStatus::Unpaid)->count();

    $kpi = [
        'potential' => $potential,
        'received' => $received,
        'receivable' => $receivable,
        'orders' => $orders,
        'paidOrders' => $paidOrders,
        'unpaidOrders' => $unpaidOrders,
        'paidPct' => $potential > 0 ? (int) round($received / $potential * 100) : 0,
        'unpaidPct' => $potential > 0 ? (int) round($receivable / $potential * 100) : 0,
    ];

    $methods = (clone $base)
        ->where('payment_status', PaymentStatus::Paid)
        ->selectRaw("coalesce(payment_method, 'lainnya') as method, sum(total_amount) as amount")
        ->groupBy('method')
        ->pluck('amount', 'method');

    $items = OrderItem::query()
        ->join('orders', 'orders.id', '=', 'order_items.order_id')
        ->where('orders.status', '!=', OrderStatus::Cancelled->value)
        ->groupBy('order_items.paper_name', 'order_items.unit', 'order_items.unit_price')
        ->orderBy('order_items.paper_name')
        ->selectRaw('order_items.paper_name, order_items.unit, order_items.unit_price')
        ->selectRaw('sum(order_items.quantity) as sold')
        ->selectRaw(
            'sum(case when orders.payment_status = ? then order_items.quantity else 0 end) as paid_qty,
             sum(case when orders.payment_status = ? then order_items.quantity * order_items.unit_price else 0 end) as paid_amount,
             sum(case when orders.payment_status = ? then order_items.quantity else 0 end) as unpaid_qty,
             sum(case when orders.payment_status = ? then order_items.quantity * order_items.unit_price else 0 end) as unpaid_amount,
             sum(order_items.quantity * order_items.unit_price) as subtotal',
            [PaymentStatus::Paid->value, PaymentStatus::Paid->value, PaymentStatus::Unpaid->value, PaymentStatus::Unpaid->value],
        )
        ->get();

    return view('admin.keuangan.index', compact('items', 'kpi', 'methods'));
}
```

Tambahkan import yang diperlukan (`App\Enums\OrderStatus`, `App\Enums\PaymentStatus`, `App\Models\Order`, `App\Models\OrderItem`, `Illuminate\View\View`).

- [ ] **Step 4: Ubah view agar memakai data**

Di `resources/views/admin/keuangan/index.blade.php`:

- Chip tanggal: `Hari Ini ({{ now()->locale('id')->translatedFormat('l, d F Y') }})`.
- Hapus grup chip filter modul (tombol mati).
- KPI 1: `Rp {{ number_format($kpi['potential'], 0, ',', '.') }}`, subjudul `{{ $kpi['orders'] }} pesanan tercatat`, badge `{{ $kpi['paidPct'] }}% Terkumpul`.
- KPI 2: `Rp {{ number_format($kpi['received'], 0, ',', '.') }}`, subjudul `{{ $kpi['paidOrders'] }} pesanan dilunasi`, badge `{{ $kpi['paidPct'] }}% Terkumpul`. Bar metode: loop `['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'lainnya' => 'Lainnya']`, tampilkan hanya yang `> 0`, label `{{ $label }}: Rp {{ number_format($amount, 0, ',', '.') }}`, lebar segmen `$kpi['received'] > 0 ? $amount / $kpi['received'] * 100 : 0`.
- KPI 3: `Rp {{ number_format($kpi['receivable'], 0, ',', '.') }}`, subjudul `{{ $kpi['unpaidOrders'] }} pesanan menunggu pelunasan`, badge `{{ $kpi['unpaidPct'] }}% Tertunda`.
- Judul tabel: badge `{{ $items->count() }} Item`.
- Tabel: `@forelse ($items as $item)` menggantikan 5 baris hardcoded. Nama `{{ $item->paper_name ?: 'Tanpa nama' }}`, tarif `Rp {{ number_format($item->unit_price, 0, ',', '.') }} / {{ $item->unit ?: 'unit' }}`, terjual `{{ $item->sold }} {{ $item->unit ?: 'unit' }}`, lunas `Rp {{ number_format($item->paid_amount, 0, ',', '.') }}` + `{{ $item->paid_qty }} {{ $item->unit ?: 'unit' }}`, belum lunas analog, subtotal `Rp {{ number_format($item->subtotal, 0, ',', '.') }}`. `@empty` → satu baris `Belum ada transaksi`.
- `tfoot`: lunas `Rp {{ number_format($items->sum('paid_amount'), 0, ',', '.') }}`, belum `Rp {{ number_format($items->sum('unpaid_amount'), 0, ',', '.') }}`, total `Rp {{ number_format($items->sum('subtotal'), 0, ',', '.') }}`; label "Total Keseluruhan (Sesi Aktif)" → "Total Keseluruhan".
- Footer kartu: `Menampilkan {{ $items->count() }} jenis kertas`.

- [ ] **Step 5: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Feature/KeuanganPageTest.php`
Expected: PASS (6 tests).

- [ ] **Step 6: Jalankan seluruh suite dan formatter**

Run: `composer test && vendor/bin/pint --test`
Expected: semua test PASS, Pint bersih (perbaiki dengan `vendor/bin/pint` bila perlu).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/KeuanganController.php resources/views/admin/keuangan/index.blade.php tests/Feature/KeuanganPageTest.php
git commit -m "feat: tampilkan data keuangan dari database"
```
