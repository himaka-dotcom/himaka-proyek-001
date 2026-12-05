# Dashboard Admin dari Database Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti seluruh data hardcoded di `/dashboard` (sapaan, tanggal, 4 kartu KPI, peringatan stok, aksi cepat, tabel pesanan, tab, footer) dengan data nyata dari database.

**Architecture:** `DashboardSummary` mengumpulkan agregat pesanan, kas, stok menipis, dan pesanan terbaru. `DashboardController` mengirim hasilnya plus user login ke view. Blade hanya merender; tidak ada angka statis yang tersisa.

**Tech Stack:** Laravel 13, PHP 8.3, Blade, Tailwind v4 (token yang sudah ada), PHPUnit (SQLite in-memory).

**Spec:** Tidak ada spec terpisah; kontrak data mengikuti model/enum yang ada (`Order`, `PaperType`, `PickupSession`) dan plan ini.

## Global Constraints

- Jangan ubah file di luar daftar task: repo berisi perubahan pengguna yang belum di-commit.
- Tanpa migrasi baru, tanpa dependency baru.
- Pesanan `cancelled` tidak dihitung sebagai pesanan aktif, antrean, siap diambil, atau kas.
- "Hari ini" memakai `today()` pada `created_at`, `paid_at`, dan `picked_up_at`.
- Rupiah selalu `'Rp '.number_format($n, 0, ',', '.')`; persen dibulatkan `round()`.
- Tanggal header memakai `now()->locale('id')->translatedFormat('l, d F Y')` (pola halaman Keuangan).
- Satuan stok mengikuti `paper_types.unit` (lembar/pcs/set); jangan konversi ke rim.
- Tabel menampilkan maksimal 5 pesanan terbaru.
- Non-goal: filter tab dan kolom pencarian belum berfungsi; jangan menambah JS/filter baru.
- Tes dijalankan `php artisan test <path>` dengan `RefreshDatabase` (SQLite `:memory:`).

## Review Focus

1. Database kosong → semua angka 0, tanpa division by zero, dan empty state tampil.
2. Pesanan `cancelled` → tidak masuk KPI aktif/antrean/siap/kas, tetapi tetap muncul di hitungan "Semua" dan tabel terbaru.
3. Pesanan belum lunas yang sudah `ready` → masuk COD pending, bukan kas masuk; `paid_at` null tidak masuk kas.
4. `min_stock` 0 atau stok 0 → progress bar tidak error (0%).
5. Item pesanan tanpa snapshot (`paper_name`/`unit` null) → tampil fallback "Tanpa nama"/"unit", tidak error.

---

### Task 1: Sapaan, tanggal, dan KPI pesanan

**Files:**
- Create: `app/Services/DashboardSummary.php`
- Modify: `app/Http/Controllers/DashboardController.php`
- Modify: `resources/views/admin/dashboard/index.blade.php`
- Test: `tests/Feature/DashboardTest.php`

**Interfaces:**
- Consumes: `App\Enums\OrderStatus`, `App\Models\Order`, `App\Models\User` (relasi `profile`).
- Produces:
  ```php
  DashboardSummary::counts(): array{
      active: int, queue: int, ready: int,
      pickedUpToday: int, createdToday: int, cancelled: int
  }
  ```
  Semantik: `active` = `ordered + printed + ready`; `queue` = `ordered + printed`; `ready` = `ready`; `pickedUpToday` = status `picked_up` dengan `picked_up_at` hari ini; `createdToday` = `created_at` hari ini; `cancelled` = `cancelled`.
  Controller mengirim view data `$user` (`User` dengan `profile`) dan `$counts` (array di atas).

- [ ] **Step 1: Tulis test yang gagal**

Ganti isi `tests/Feature/DashboardTest.php` dengan:

```php
<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_renders(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Utama')
            ->assertSee('Admin Portal');
    }

    public function test_sapaan_dan_kpi_mengikuti_user_dan_database(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Admin Uji']);
        $user->profile()->create([
            'position' => 'Admin Lab',
            'division' => 'Sekretariat D.507',
            'shift' => 'Pagi (08:00 - 12:00)',
        ]);

        Order::factory()->create(['status' => OrderStatus::Ordered]);
        Order::factory()->create(['status' => OrderStatus::Printed]);
        Order::factory()->create(['status' => OrderStatus::Ready]);
        Order::factory()->pickedUp()->create(['picked_up_at' => now()]);
        Order::factory()->cancelled()->create();

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();

        $response
            ->assertSee('Admin Uji')
            ->assertSee('Admin Lab')
            ->assertSee('Sekretariat D.507')
            ->assertSee('Pagi (08:00 - 12:00)')
            ->assertSee(now()->locale('id')->translatedFormat('l, d F Y'));

        $this->assertSame([
            'active' => 3,
            'queue' => 2,
            'ready' => 1,
            'pickedUpToday' => 1,
            'createdToday' => 5,
            'cancelled' => 1,
        ], $response->viewData('counts'));
    }

    public function test_dashboard_kosong_menampilkan_nol(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertOk();

        $this->assertSame([
            'active' => 0,
            'queue' => 0,
            'ready' => 0,
            'pickedUpToday' => 0,
            'createdToday' => 0,
            'cancelled' => 0,
        ], $response->viewData('counts'));
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/DashboardTest.php`
Expected: FAIL (`Admin Uji` tidak ditemukan; `viewData('counts')` null).

- [ ] **Step 3: Buat `DashboardSummary::counts()`**

Buat `app/Services/DashboardSummary.php`:

```php
<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;

class DashboardSummary
{
    public function counts(): array
    {
        $counts = Order::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($n) => (int) $n);

        $get = fn (OrderStatus $status) => (int) ($counts[$status->value] ?? 0);

        return [
            'active' => $get(OrderStatus::Ordered) + $get(OrderStatus::Printed) + $get(OrderStatus::Ready),
            'queue' => $get(OrderStatus::Ordered) + $get(OrderStatus::Printed),
            'ready' => $get(OrderStatus::Ready),
            'pickedUpToday' => Order::query()
                ->where('status', OrderStatus::PickedUp->value)
                ->whereDate('picked_up_at', today())
                ->count(),
            'createdToday' => Order::query()->whereDate('created_at', today())->count(),
            'cancelled' => $get(OrderStatus::Cancelled),
        ];
    }
}
```

- [ ] **Step 4: Hubungkan `DashboardController`**

```php
<?php

namespace App\Http\Controllers;

use App\Services\DashboardSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardSummary $summary): View
    {
        return view('admin.dashboard.index', [
            'user' => $request->user()->loadMissing('profile'),
            'counts' => $summary->counts(),
        ]);
    }
}
```

- [ ] **Step 5: Ubah header dan KPI 1–3 di view**

Di `resources/views/admin/dashboard/index.blade.php`:

- Tanggal (baris 12): `{{ now()->locale('id')->translatedFormat('l, d F Y') }}`.
- Sapaan (baris 33–34): `Selamat Datang, {{ $user->name }} 👋`.
- Baris deskripsi (baris 37–39):
  ```blade
  {{ $user->profile?->position ?? $user->role->label() }}
  @if ($user->profile?->division) • {{ $user->profile->division }} @endif
  @if ($user->profile?->shift) • Shift {{ $user->profile->shift }} @endif
  ```
- KPI 1: angka `{{ $counts['active'] }}`; badge `Hari ini`; subteks `{{ $counts['createdToday'] }} pesanan baru masuk sesi hari ini`.
- KPI 2: angka `{{ $counts['queue'] }}`.
- KPI 3: angka `{{ $counts['ready'] }}`; badge `{{ $counts['pickedUpToday'] }} diambil hari ini`.

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/DashboardTest.php`
Expected: PASS (3 tests).

- [ ] **Step 7: Jalankan seluruh suite dan formatter**

Run: `composer test && vendor/bin/pint --test`
Expected: semua test PASS, Pint bersih (perbaiki dengan `vendor/bin/pint` bila perlu).

- [ ] **Step 8: Commit**

```bash
git add app/Services/DashboardSummary.php app/Http/Controllers/DashboardController.php resources/views/admin/dashboard/index.blade.php tests/Feature/DashboardTest.php
git commit -m "feat: sapaan dan KPI dashboard dari database"
```

---

### Task 2: Kas COD, peringatan stok, dan aksi cepat

**Files:**
- Modify: `app/Services/DashboardSummary.php`
- Modify: `app/Http/Controllers/DashboardController.php`
- Modify: `resources/views/admin/dashboard/index.blade.php`
- Test: `tests/Feature/DashboardTest.php`

**Interfaces:**
- Consumes: `counts()` dari Task 1, `App\Enums\PaymentStatus`, `App\Models\PaperType` (scope `active`, `lowStock`).
- Produces:
  ```php
  DashboardSummary::cash(): array{
      received: float, pending: float, total: float,
      receivedCount: int, pendingCount: int,
      receivedPct: int, pendingPct: int
  }
  DashboardSummary::lowStock(): \Illuminate\Database\Eloquent\Collection<int, PaperType>
  ```
  Semantik: `received` = Σ `total_amount` order lunas dengan `paid_at` hari ini (kecuali cancelled); `pending` = Σ `total_amount` order belum lunas berstatus `ordered|printed|ready`; `total` = received + pending; persen = `total > 0 ? round(x / total * 100) : 0`. `lowStock()` = `PaperType::active()->lowStock()` diurutkan naik berdasarkan rasio `stock/min_stock` (rasio 0 bila `min_stock` 0).

- [ ] **Step 1: Tambah test yang gagal**

Tambahkan ke `DashboardTest` (import `App\Enums\PaymentMethod`, `App\Enums\PaymentStatus`, `App\Models\PaperType`):

```php
public function test_kas_dan_stok_menipis_mengikuti_database(): void
{
    Order::factory()->create([
        'status' => OrderStatus::Ordered,
        'payment_status' => PaymentStatus::Unpaid,
        'total_amount' => 2000,
    ]);
    Order::factory()->pickedUp()->create([
        'total_amount' => 3000,
        'payment_method' => PaymentMethod::Cash,
        'paid_at' => now(),
    ]);
    Order::factory()->cancelled()->create([
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total_amount' => 9999,
    ]);

    PaperType::create(['name' => 'Kertas Rendah', 'course' => 'Praktikum Uji', 'stock' => 3, 'min_stock' => 7, 'unit' => 'rim', 'price' => 1000, 'is_active' => true]);
    PaperType::create(['name' => 'Kertas Aman', 'course' => 'Praktikum Uji', 'stock' => 10, 'min_stock' => 2, 'unit' => 'lembar', 'price' => 1000, 'is_active' => true]);
    PaperType::create(['name' => 'Kertas Nonaktif', 'course' => 'Praktikum Uji', 'stock' => 1, 'min_stock' => 5, 'unit' => 'pcs', 'price' => 1000, 'is_active' => false]);

    $response = $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();

    $this->assertSame([
        'received' => 3000.0,
        'pending' => 2000.0,
        'total' => 5000.0,
        'receivedCount' => 1,
        'pendingCount' => 1,
        'receivedPct' => 60,
        'pendingPct' => 40,
    ], $response->viewData('cash'));

    $response
        ->assertSee('Rp 5.000')
        ->assertSee('Rp 3.000 (1 Masuk)')
        ->assertSee('Rp 2.000 (1 COD)')
        ->assertSee('width: 60%', false)
        ->assertSee('width: 40%', false)
        ->assertSee('Kertas Rendah')
        ->assertSee('Kritis (-4 rim)')
        ->assertSee('3 rim')
        ->assertSee('Minimum: 7 rim')
        ->assertSee('width: 43%', false)
        ->assertDontSee('Kertas Aman')
        ->assertDontSee('Kertas Nonaktif');
}

public function test_kas_dan_stok_kosong_tanpa_error(): void
{
    $response = $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();

    $this->assertSame([
        'received' => 0.0,
        'pending' => 0.0,
        'total' => 0.0,
        'receivedCount' => 0,
        'pendingCount' => 0,
        'receivedPct' => 0,
        'pendingPct' => 0,
    ], $response->viewData('cash'));

    $response
        ->assertSee('Rp 0 (0 Masuk)')
        ->assertSee('Rp 0 (0 COD)')
        ->assertSee('Semua stok di atas batas minimum');
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/DashboardTest.php --filter=kas`
Expected: FAIL karena `cash()`/`lowStock()` belum ada dan `viewData('cash')` null.

- [ ] **Step 3: Tambah `cash()` dan `lowStock()` ke `DashboardSummary`**

Import `App\Enums\PaymentStatus`, `App\Models\PaperType`, `Illuminate\Database\Eloquent\Collection`.

```php
public function cash(): array
{
    $receivedQuery = Order::query()
        ->where('status', '!=', OrderStatus::Cancelled->value)
        ->where('payment_status', PaymentStatus::Paid->value)
        ->whereDate('paid_at', today());

    $received = (float) (clone $receivedQuery)->sum('total_amount');
    $receivedCount = (clone $receivedQuery)->count();

    $pendingQuery = Order::query()
        ->where('payment_status', PaymentStatus::Unpaid->value)
        ->whereIn('status', [
            OrderStatus::Ordered->value,
            OrderStatus::Printed->value,
            OrderStatus::Ready->value,
        ]);

    $pending = (float) (clone $pendingQuery)->sum('total_amount');
    $pendingCount = (clone $pendingQuery)->count();
    $total = $received + $pending;

    return [
        'received' => $received,
        'pending' => $pending,
        'total' => $total,
        'receivedCount' => $receivedCount,
        'pendingCount' => $pendingCount,
        'receivedPct' => $total > 0 ? (int) round($received / $total * 100) : 0,
        'pendingPct' => $total > 0 ? (int) round($pending / $total * 100) : 0,
    ];
}

public function lowStock(): Collection
{
    return PaperType::query()
        ->active()
        ->lowStock()
        ->get()
        ->sortBy(fn (PaperType $type) => (int) $type->min_stock > 0
            ? (int) $type->stock / (int) $type->min_stock
            : 0)
        ->values();
}
```

- [ ] **Step 4: Kirim data baru dari controller**

Tambahkan ke array view: `'cash' => $summary->cash(), 'lowStock' => $summary->lowStock()`.

- [ ] **Step 5: Ubah kartu kas, peringatan stok, dan aksi cepat di view**

- Kartu 4: angka utama `Rp {{ number_format($cash['total'], 0, ',', '.') }}`; segmen hijau `style="width: {{ $cash['receivedPct'] }}%;"`, segmen kuning `style="width: {{ $cash['pendingPct'] }}%;"`; label bawah (tulis inline agar mudah dites):
  ```blade
  <span class="text-status-success font-semibold">Rp {{ number_format($cash['received'], 0, ',', '.') }} ({{ $cash['receivedCount'] }} Masuk)</span>
  <span class="text-text-secondary">Rp {{ number_format($cash['pending'], 0, ',', '.') }} ({{ $cash['pendingCount'] }} COD)</span>
  ```
- Subjudul peringatan stok: `{{ $lowStock->count() }} jenis kertas di bawah batas minimum.`
- Tombol "Tambah Stok Fisik" jadi `<a href="{{ route('stok') }}">` (kelas tetap).
- Ganti 3 kartu stok hardcoded dengan loop:
  ```blade
  @forelse ($lowStock->take(3) as $type)
      @php
          $min = (int) $type->min_stock;
          $stock = (int) $type->stock;
          $pct = $min > 0 ? min(100, (int) round($stock / $min * 100)) : 0;
          $deficit = max(0, $min - $stock);
      @endphp
      <div class="p-space-md rounded-2xl bg-surface-container-low border border-border-subtle flex flex-col justify-between gap-space-md shadow-xs">
          <div class="flex items-start justify-between gap-space-xs">
              <span class="font-label-md text-label-md text-text-primary font-semibold leading-snug">{{ $type->name }}</span>
              <span class="px-2 py-0.5 rounded-full {{ $pct <= 50 ? 'bg-error-container text-on-error-container' : 'bg-accent-cream text-status-warning' }} font-label-xs text-label-xs font-semibold whitespace-nowrap">
                  {{ $pct <= 50 ? 'Kritis' : 'Menipis' }}@if ($deficit > 0) (-{{ $deficit }} {{ $type->unit }})@endif
              </span>
          </div>
          <div class="flex items-baseline justify-between pt-space-xs">
              <span class="font-body-sm text-body-sm text-text-secondary">Sisa: <strong class="text-text-primary font-headline-sm">{{ $stock }} {{ $type->unit }}</strong></span>
              <span class="font-label-xs text-label-xs text-text-tertiary">Minimum: {{ $min }} {{ $type->unit }}</span>
          </div>
          <div class="w-full bg-surface-container h-1.5 rounded-full overflow-hidden">
              <div class="{{ $pct <= 50 ? 'bg-status-danger' : 'bg-status-warning' }} h-full" style="width: {{ $pct }}%;"></div>
          </div>
      </div>
  @empty
      <p class="md:col-span-3 font-body-sm text-body-sm text-text-secondary">Semua stok di atas batas minimum.</p>
  @endforelse
  ```
- Aksi cepat: label "Pesanan Perlu Cetak" → `{{ $counts['queue'] }} berkas dalam antrean`, `href="{{ route('pesanan') }}"`; "Rekap Cetak & Stok" → `href="{{ route('orders.export') }}"`; "Tambah Jenis Kertas" → `href="{{ route('stok') }}"`.

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/DashboardTest.php`
Expected: PASS (5 tests).

- [ ] **Step 7: Jalankan seluruh suite dan formatter**

Run: `composer test && vendor/bin/pint --test`
Expected: semua test PASS, Pint bersih.

- [ ] **Step 8: Commit**

```bash
git add app/Services/DashboardSummary.php app/Http/Controllers/DashboardController.php resources/views/admin/dashboard/index.blade.php tests/Feature/DashboardTest.php
git commit -m "feat: kas COD dan peringatan stok dashboard dari database"
```

---

### Task 3: Tabel pesanan terbaru, tab, dan footer

**Files:**
- Modify: `app/Services/DashboardSummary.php`
- Modify: `app/Http/Controllers/DashboardController.php`
- Modify: `resources/views/admin/dashboard/index.blade.php`
- Test: `tests/Feature/DashboardTest.php`

**Interfaces:**
- Consumes: `counts()` dari Task 1; `App\Models\Order` (relasi `items`, `pickupSession`), `App\Models\PickupSession`.
- Produces:
  ```php
  DashboardSummary::latestOrders(int $limit = 5): \Illuminate\Database\Eloquent\Collection<int, Order>
  DashboardSummary::total(): int
  ```
  `latestOrders()` memuat `items` dan `pickupSession`, urut `id` terbaru, maksimal `$limit`. `total()` = seluruh pesanan (termasuk cancelled) untuk tab "Semua" dan footer.

- [ ] **Step 1: Tambah test yang gagal**

Tambahkan ke `DashboardTest` (import `App\Enums\PaymentMethod`, `App\Enums\PaymentStatus`, `App\Models\OrderItem`, `App\Models\PaperType`, `App\Models\PickupSession` bila belum):

```php
public function test_tabel_menampilkan_lima_pesanan_terbaru_dari_database(): void
{
    $paper = PaperType::create([
        'name' => 'Kertas Tabel', 'course' => 'Praktikum Uji',
        'stock' => 100, 'min_stock' => 1,
        'unit' => 'lembar', 'price' => 50000, 'is_active' => true,
    ]);
    $session = PickupSession::create([
        'name' => 'Sesi Pagi', 'slug' => 'pagi',
        'start_time' => '09:00:00', 'end_time' => '11:30:00',
    ]);

    foreach (range(1, 6) as $i) {
        $order = Order::factory()->create([
            'code' => 'HMK-UJI-0'.$i,
            'name' => 'Mahasiswa '.$i,
            'student_id' => '21105120'.$i.'0',
            'total_amount' => 50000,
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => PaymentMethod::Qris,
            'pickup_date' => now(),
            'pickup_session' => 'pagi',
            'pickup_session_id' => $session->id,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'paper_name' => $paper->name,
            'unit' => $paper->unit,
            'quantity' => 1,
        ]);
    }

    $response = $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();

    $response
        ->assertSee('HMK-UJI-06')
        ->assertDontSee('HMK-UJI-01')
        ->assertSee('Mahasiswa 6')
        ->assertSee('Siap Diambil di Loket')
        ->assertSee('Lunas (QRIS)')
        ->assertSee('09:00 – 11:30 WIB')
        ->assertSee('Semua (6)')
        ->assertSee('Perlu Diproses (0)')
        ->assertSee('Siap Diambil (6)')
        ->assertSee('dari total 6 pesanan');

    $this->assertCount(5, $response->viewData('orders'));
    $this->assertSame(6, $response->viewData('orderTotal'));
}

public function test_tabel_pesanan_kosong_menampilkan_empty_state(): void
{
    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Belum ada pesanan');
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/DashboardTest.php --filter=tabel`
Expected: FAIL (`HMK-UJI-06` tidak ditemukan karena tabel masih hardcoded).

- [ ] **Step 3: Tambah `latestOrders()` dan `total()` ke `DashboardSummary`**

```php
public function latestOrders(int $limit = 5): Collection
{
    return Order::query()
        ->with(['items', 'pickupSession'])
        ->latest('id')
        ->limit($limit)
        ->get();
}

public function total(): int
{
    return Order::query()->count();
}
```

- [ ] **Step 4: Kirim data baru dari controller**

Tambahkan ke array view: `'orders' => $summary->latestOrders(), 'orderTotal' => $summary->total()`.

- [ ] **Step 5: Ganti tabel, tab, dan footer di view**

- Tab: `Semua ({{ $orderTotal }})`, `Perlu Diproses ({{ $counts['queue'] }})`, `Siap Diambil ({{ $counts['ready'] }})`.
- Ganti lima `<tr>` hardcoded dengan:
  ```blade
  @forelse ($orders as $order)
      @php
          [$statusClass, $dotClass] = match ($order->status) {
              \App\Enums\OrderStatus::Ordered => ['bg-status-warning/15 text-status-warning', 'bg-status-warning'],
              \App\Enums\OrderStatus::Printed => ['bg-accent-lavender text-brand-accent', 'bg-brand-accent'],
              \App\Enums\OrderStatus::Ready => ['bg-status-success/10 text-status-success', 'bg-status-success'],
              \App\Enums\OrderStatus::PickedUp => ['bg-surface-container-high text-text-secondary', 'bg-text-secondary'],
              \App\Enums\OrderStatus::Cancelled => ['bg-status-danger/10 text-status-danger', 'bg-status-danger'],
          };
          $firstItem = $order->items->first();
      @endphp
      <tr class="h-16 hover:bg-surface-container-low/50 transition-colors">
          <td class="px-space-xl py-space-md">
              <span class="font-label-md text-label-md font-semibold text-text-primary font-mono tracking-tight">{{ $order->code }}</span>
          </td>
          <td class="px-space-lg py-space-md">
              <div class="flex flex-col">
                  <span class="font-label-md text-label-md text-text-primary font-semibold">{{ $order->name }}</span>
                  <span class="font-body-sm text-body-sm text-text-secondary">NIM: {{ $order->student_id }}</span>
              </div>
          </td>
          <td class="px-space-lg py-space-md">
              @if ($firstItem)
                  <div class="inline-flex items-center gap-space-xs px-2.5 py-1 rounded-md bg-surface-container-low font-label-xs text-label-xs text-text-primary">
                      <span class="font-semibold">{{ $firstItem->paper_name ?: 'Tanpa nama' }}</span>
                      <span class="text-text-secondary">• {{ $firstItem->quantity }}x {{ $firstItem->unit ?: 'unit' }}</span>
                      @if ($order->items->count() > 1)
                          <span class="text-text-secondary">+{{ $order->items->count() - 1 }} item</span>
                      @endif
                  </div>
              @else
                  <span class="font-label-xs text-label-xs text-text-tertiary">Tanpa item</span>
              @endif
          </td>
          <td class="px-space-lg py-space-md">
              <div class="flex flex-col">
                  <span class="font-label-md text-label-md font-semibold text-text-primary">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                  @if ($order->payment_status === \App\Enums\PaymentStatus::Paid)
                      <span class="font-label-xs text-label-xs text-status-success font-medium">Lunas ({{ $order->payment_method?->label() ?? 'Lainnya' }})</span>
                  @else
                      <span class="font-label-xs text-label-xs text-status-warning font-medium">COD (Belum Bayar)</span>
                  @endif
              </div>
          </td>
          <td class="px-space-lg py-space-md">
              <div class="flex items-center gap-space-xs text-text-primary">
                  <span class="material-symbols-outlined text-[16px] text-text-secondary">schedule</span>
                  <span class="font-body-sm text-body-sm font-medium">
                      {{ $order->pickup_date?->format('d M Y') ?? '-' }} • {{ $order->pickupSession?->time_range ?? strtoupper($order->pickup_session ?? '-') }}
                  </span>
              </div>
          </td>
          <td class="px-space-lg py-space-md">
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $statusClass }} font-label-xs text-label-xs font-semibold">
                  <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                  {{ $order->status->label() }}
              </span>
          </td>
          <td class="px-space-xl py-space-md text-right">
              <a class="inline-flex px-3 py-1.5 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container font-label-sm text-label-sm transition-colors"
                  href="{{ route('pesanan', ['detail' => $order->id]) }}">Detail</a>
          </td>
      </tr>
  @empty
      <tr>
          <td class="px-space-xl py-space-lg text-center text-text-secondary" colspan="7">Belum ada pesanan.</td>
      </tr>
  @endforelse
  ```
  Catatan: tombol aksi lama diganti satu tautan ke panel detail Pesanan karena aksi status sudah ada di halaman Pesanan.
- Footer: `Menampilkan {{ $orders->count() }} pesanan terkini dari total {{ $orderTotal }} pesanan`; tautan `Lihat Semua {{ $orderTotal }} Pesanan di Menu Pesanan` dengan `href="{{ route('pesanan') }}"`.
- Hapus satu `</div>` penutup ganda di akhir `@section('content')`.

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/DashboardTest.php`
Expected: PASS (7 tests).

- [ ] **Step 7: Jalankan seluruh suite dan formatter**

Run: `composer test && vendor/bin/pint --test`
Expected: semua test PASS, Pint bersih.

- [ ] **Step 8: Commit**

```bash
git add app/Services/DashboardSummary.php app/Http/Controllers/DashboardController.php resources/views/admin/dashboard/index.blade.php tests/Feature/DashboardTest.php
git commit -m "feat: tabel pesanan terbaru dashboard dari database"
```

---

## Self-Review

- **Spec coverage:** Sapaan + tanggal → Task 1; KPI pesanan (aktif, antrean, siap, diambil hari ini) → Task 1; kas COD → Task 2; peringatan stok + aksi cepat → Task 2; tabel, tab, footer → Task 3. Empty state ada di Task 1 (nol), Task 2 (kas/stok), Task 3 (tabel).
- **Review Focus:** (1) Task 2 `test_kas_dan_stok_kosong_tanpa_error`; (2) Task 1 memastikan cancelled tidak masuk `active`/`queue`/`ready`; (3) Task 2 membedakan `received` (paid_at) dan `pending` (unpaid aktif); (4) Task 2 guard `min_stock > 0`; (5) Task 3 fallback `paper_name`/`unit`.
- **Type consistency:** `counts()` dipakai di Task 1–3 (`$counts['queue']`, `$counts['ready']`); `cash()` dan `lowStock()` dipakai view Task 2; `latestOrders()`/`total()` dipakai view Task 3 sebagai `$orders`/`$orderTotal`. Semua nominal kas dikembalikan `float`, persen `int`.
