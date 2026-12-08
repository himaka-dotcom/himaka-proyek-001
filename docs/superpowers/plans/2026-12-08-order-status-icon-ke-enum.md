# Pindahkan Ikon Status Pesanan ke Enum Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Hapus `if/elseif` status dari `resources/views/user/riwayat-pesanan/index.blade.php` dan jadikan `OrderStatus` satu-satunya sumber pemetaan status → ikon.

**Architecture:** `$order->status` sudah di-cast ke `OrderStatus`, dan `label()` sudah tinggal di enum tersebut. Tambahkan `icon(): string` di enum dengan `match`, lalu Blade cukup memanggil `{{ $order->status->icon() }}`. `Order` model tidak perlu diubah: menambah accessor di sana hanya membuat lapisan delegasi tanpa manfaat. Tidak ada perubahan query, route, atau data.

**Tech Stack:** Laravel 13, PHP 8.3, PHPUnit 12, Blade + Tailwind CSS v4.

**Spec:** `resources/views/user/riwayat-pesanan/index.blade.php` baris 63–73; `app/Enums/OrderStatus.php`; `app/Models/Order.php`.

## Global Constraints

- Tidak ada perubahan tampilan: ikon tiap status harus identik dengan hasil saat ini (`Ready` → `inventory_2`, `Ordered`/`Printed` → `print`, `PickedUp` → `check_circle`, `Cancelled` → `cancel`).
- Jangan mengubah `label()`, teks halaman, route, controller, query, atau migration.
- Tanpa dependency baru; gunakan `match` seperti pola `label()`.
- File yang boleh berubah hanya: `app/Enums/OrderStatus.php`, `tests/Unit/OrderStatusTest.php` (baru), `tests/Feature/RiwayatPesananPageTest.php` (baru), `resources/views/user/riwayat-pesanan/index.blade.php`.
- Di luar scope (tetap di Blade): ternary kelas warna (baris 62 dan 89), dot animasi (baris 90–96), dan kondisi `queue_number` (baris 149).

## Review Focus

- `Printed` harus tetap mendapat ikon `print`, sama seperti `Ordered` — ini kondisi yang diminta dipindahkan.
- `Cancelled` tetap `cancel`; dulu ia keluar dari `@else`, jadi tidak boleh hilang saat `match` dibuat tanpa default.
- Pesanan dengan `pickupSession` null, `queue_number` null, atau tanpa item tetap harus bisa dirender.
- Enum case baru di masa depan: `match` tanpa default akan melempar `UnhandledMatchError`. Ini disengaja (fail fast); unit test yang mengiterasi semua case akan langsung menangkapnya.
- `Printed` saat ini punya wrapper ikon abu-abu tetapi badge amber (baris 62 vs 89). Plan ini mempertahankan perilaku itu, tidak memperbaikinya.

---

### Task 1: Tambah `OrderStatus::icon()` (TDD)

**Files:**
- Modify: `app/Enums/OrderStatus.php`
- Test: `tests/Unit/OrderStatusTest.php` (create)

**Interfaces:**
- Produces: `OrderStatus::icon(): string` — nama ikon Material Symbols. Dipakai Task 2.

- [ ] **Step 1: Tulis test yang gagal**

```php
<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_icon_memetakan_setiap_status(): void
    {
        $this->assertSame('print', OrderStatus::Ordered->icon());
        $this->assertSame('print', OrderStatus::Printed->icon());
        $this->assertSame('inventory_2', OrderStatus::Ready->icon());
        $this->assertSame('check_circle', OrderStatus::PickedUp->icon());
        $this->assertSame('cancel', OrderStatus::Cancelled->icon());
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Unit/OrderStatusTest.php`
Expected: FAIL dengan `Call to undefined method App\Enums\OrderStatus::icon()`.

- [ ] **Step 3: Implementasikan `icon()` di `app/Enums/OrderStatus.php`**

```php
public function icon(): string
{
    return match ($this) {
        self::Ordered, self::Printed => 'print',
        self::Ready => 'inventory_2',
        self::PickedUp => 'check_circle',
        self::Cancelled => 'cancel',
    };
}
```

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Unit/OrderStatusTest.php`
Expected: PASS (1 test, 5 assertions).

- [ ] **Step 5: Format dan commit**

Run: `vendor/bin/pint app/Enums/OrderStatus.php tests/Unit/OrderStatusTest.php`
Then: `git add app/Enums/OrderStatus.php tests/Unit/OrderStatusTest.php && git commit -m "refactor: pindahkan ikon status pesanan ke OrderStatus enum"`

### Task 2: Pakai `icon()` di halaman riwayat pesanan

**Files:**
- Modify: `resources/views/user/riwayat-pesanan/index.blade.php:63-73`
- Test: `tests/Feature/RiwayatPesananPageTest.php` (create)

**Interfaces:**
- Consumes: `OrderStatus::icon()` dari Task 1.

- [ ] **Step 1: Tulis feature test penjaga render**

Test ini bersifat karakterisasi (sudah lulus sebelum refactor); tujuannya memastikan halaman tetap dirender untuk semua status setelah Blade diubah.

```php
<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPesananPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_riwayat_merender_semua_status_pesanan(): void
    {
        $user = User::factory()->create();

        foreach (OrderStatus::cases() as $status) {
            Order::factory()->for($user)->create(['status' => $status]);
        }

        $this->actingAs($user)
            ->get(route('riwayat-pesanan'))
            ->assertOk();
    }
}
```

- [ ] **Step 2: Ganti `if/elseif` ikon di Blade**

Dari:

```blade
<span class="material-symbols-outlined text-[20px]">
    @if ($order->status === \App\Enums\OrderStatus::Ready)
        inventory_2
    @elseif ($order->status === \App\Enums\OrderStatus::Ordered || $order->status === \App\Enums\OrderStatus::Printed)
        print
    @elseif ($order->status === \App\Enums\OrderStatus::PickedUp)
        check_circle
    @else
        cancel
    @endif
</span>
```

Menjadi:

```blade
<span class="material-symbols-outlined text-[20px]">{{ $order->status->icon() }}</span>
```

- [ ] **Step 3: Jalankan feature test dan seluruh suite**

Run: `php artisan test tests/Feature/RiwayatPesananPageTest.php`
Expected: PASS.
Run: `composer test`
Expected: seluruh test lulus, tidak ada regresi.

- [ ] **Step 4: Cek tidak ada sisa pemetaan ikon di Blade**

Run: `grep -n "OrderStatus::" resources/views/user/riwayat-pesanan/index.blade.php`
Expected: hanya tersisa baris di luar scope (62, 89, 149); tidak ada lagi di sekitar ikon.

- [ ] **Step 5: Format dan commit**

Run: `vendor/bin/pint tests/Feature/RiwayatPesananPageTest.php`
Then: `git add resources/views/user/riwayat-pesanan/index.blade.php tests/Feature/RiwayatPesananPageTest.php && git commit -m "refactor: gunakan OrderStatus::icon() di halaman riwayat pesanan"`

---

## Self-Review

- Cakupan spec: kondisi `Ordered || Printed` dipindahkan ke `OrderStatus::icon()`; semua status lain ikut terpetakan agar `match` eksplisit.
- Lokasi: enum dipilih karena `label()` sudah di sana dan `$order->status` sudah berupa enum; `Order.php` sengaja tidak disentuh.
- Tipe konsisten: `icon(): string` dipakai dengan nama yang sama di test dan Blade.
- Perilaku berisiko: `Cancelled` (dulu `@else`) dan `Printed` (harus sama dengan `Ordered`) dikunci unit test.
- Tidak ada TBD; di luar scope tercatat eksplisit.
