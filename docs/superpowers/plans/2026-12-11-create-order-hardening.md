# Create Order Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menutup jalur gagal create order yang teridentifikasi: guest checkout mentok validasi identitas, sesi pickup hilang diam-diam, idempotency lintas pemilik, retry kode unik yang bergantung driver, deadlock tanpa retry, rate limit per IP, dan double submit pesanan manual.

**Architecture:** Perbaikan terkonsentrasi di `CreateOrder` (sesi, idempotency, retry kode, retry transaksi), satu perubahan Blade checkout (identitas bisa diisi bila kosong), satu named rate limiter, dan idempotency untuk form manual. Tidak ada migration, dependency, atau perubahan format kode pesanan.

**Tech Stack:** Laravel 13, PHP 8.3, Blade, Eloquent, PHPUnit, Pint. Database produksi MySQL, test SQLite.

**Spec:** Audit create order 2026-12-11 pada percakapan; temuan, prioritas, dan non-goal dirangkum di `Global Constraints`, `Approaches`, dan `Review Focus` di bawah.

## Global Constraints

- Tanpa migration baru dan tanpa dependency baru.
- Format kode pesanan tetap `HMK-` + 6 karakter dari alfabet tanpa `0/O/1/I`.
- Guest checkout tetap didukung; `OrderController::store` sudah menangani guest dan mengarahkan ke halaman lookup.
- Semua error aturan bisnis memakai `OrderRuleViolation` dengan pesan bahasa Indonesia → dipetakan ke 422 oleh `bootstrap/app.php:27`.
- Harga selalu dari database; `total_amount` tetap dihitung dari item.
- Keputusan lama yang dipertahankan: checkout tetap boleh render produk nonaktif dan order-nya ditolak terpisah (`CheckoutViewTest::test_checkout_tetap_render_bila_paket_nonaktif_dan_order_ditolak_terpisah`). Jangan ubah test itu.
- Non-goal: cek stok saat create, kapasitas sesi pickup, konfigurasi CSRF/session, redesign unique index `idempotency_key`, dan 404 admin saat master produk/sesi kosong (tetap 404, bukan target plan ini).
- Verification akhir: `php artisan test` (seluruh suite) dan `vendor/bin/pint --test`.

## Review Focus

1. Guest mengisi nama/NIM di checkout lalu order tersimpan, bukan 422 berulang tanpa jalan keluar; test di Task 1 + `CheckoutOrderTest`.
2. Sesi pickup dihapus/nonaktif di antara validasi dan insert menghasilkan 422, bukan order dengan `pickup_session_id = null`; test di Task 2.
3. Idempotency key milik orang lain tidak mengembalikan order mereka, sehingga kode/NIM mereka tidak bocor lewat redirect; test di Task 3.
4. Tabrakan kode pesanan diulang di SQLite maupun MySQL, bukan 500; test di Task 4.
5. Rate limit tidak lagi satu kuota untuk semua guest di satu IP; test di Task 6.

## Approaches

1. **Identitas checkout:** input `name`/`student_id` readonly hanya bila nilainya sudah terisi (recommended), bukan mewajibkan login. Alternatif: kunci checkout di balik `auth` dan hapus dukungan guest — blast radius lebih besar dan bertentangan dengan redirect lookup yang sudah ada.
2. **Idempotency:** pertahankan unique index global, tapi order lama hanya dikembalikan bila `user_id` dan `student_id` sama; selain itu 422 (recommended). Alternatif: hapus NIM dari URL redirect saja — tidak menutup kebocoran isi order di halaman lookup.
3. **Retry kode unik:** simpan kode percobaan terakhir lalu cek `Order::where('code', $code)->exists()` (recommended). Alternatif: menambah pola pesan per driver (`orders.code` untuk SQLite) atau memperpanjang kode.
4. **Rate limit:** named limiter `orders` per user ID atau session ID (recommended). Alternatif: naikkan angka limit — hanya menunda masalah di jaringan kampus NAT.
5. **Pesanan manual:** hidden UUID + kolom validasi + teruskan ke `CreateOrder` (recommended). Alternatif: hanya disable tombol submit — tidak melindungi dari double click sebelum JS jalan.

## Callers And Surface Checked

- `app/Services/CreateOrder.php`: dipanggil `OrderController::store` (checkout) dan `PesananController::storeManual` (admin).
- `app/Http/Controllers/OrderController.php:18-37`: redirect guest memakai `code` + `student_id` dari order yang dikembalikan.
- `app/Http/Requests/StoreOrderRequest.php`: `pickup_session_id` required + exists active; `idempotency_key` nullable uuid.
- `app/Http/Requests/StoreManualOrderRequest.php`: belum mengenal `idempotency_key`.
- `resources/views/user/checkout/index.blade.php:72-97`: input identitas readonly; hidden `idempotency_key` di baris 43-44.
- `resources/views/admin/pesanan/create.blade.php:51-53`: form manual tanpa idempotency.
- `routes/web.php:22`: `throttle:10,1` pada POST `/pesanan`.
- `app/Providers/AppServiceProvider.php`: masih kosong, tempat named limiter.
- Model/relasi: `Order::$fillable` sudah memuat `idempotency_key`; `PickupSession::scopeActive`; `User::profile()`.
- Test terdampak: `tests/Feature/CheckoutViewTest.php`, `CheckoutOrderTest.php`, `CreateOrderTest.php`, `ManualOrderTest.php`, `OrderConstraintTest.php`.

---

### Task 1: Guest Checkout Bisa Mengisi Identitas

**Files:**
- Modify: `resources/views/user/checkout/index.blade.php:72-97`
- Test: `tests/Feature/CheckoutViewTest.php`

**Interfaces:**
- Consumes: `$user` (`User|null`) dan `$profile` (`UserProfile|null`) dari `CheckoutController@index`.
- Produces: input `name` / `student_id` yang editable saat nilainya kosong, tetap readonly saat sudah terisi profil.

- [ ] **Step 1: Tulis test gagal untuk guest dan profil parsial**

Tambahkan di `CheckoutViewTest`:

```php
public function test_guest_mendapat_input_nama_dan_nim_yang_bisa_diisi(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $response = $this->get('/checkout')->assertOk();

    $response->assertSee('name="name" type="text" value=""', false);
    $response->assertSee('name="student_id" type="text" value=""', false);
    $response->assertDontSee('readonly', false);
}

public function test_nim_kosong_pada_profil_tetap_bisa_diisi(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $user = User::factory()->create(['name' => 'Budi']);

    $response = $this->actingAs($user)->get('/checkout')->assertOk();

    $response->assertSee('name="name" type="text" value="Budi" readonly', false);
    $response->assertDontSee('name="student_id" type="text" value="" readonly', false);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutViewTest.php`
Expected: FAIL pada dua test baru karena guest dan NIM kosong tetap dirender `readonly`.

- [ ] **Step 3: Implementasi di Blade**

Di blok `@php` dekat baris 72-73 tambahkan:

```blade
@php($nameLocked = filled($user?->name))
@php($nimLocked = filled($profile?->student_id))
```

Ubah input nama/NIM agar memakai `old()` dan `@readonly`:

```blade
name="name" type="text" value="{{ old('name', $user?->name) }}" @readonly($nameLocked)
...
name="student_id" type="text" value="{{ old('student_id', $profile?->student_id) }}" @readonly($nimLocked)
```

Pertahankan `data-expected`, `data-verified-input`, dan badge `verified` yang sudah ada (badge tetap berdasarkan `$nameVerified` / `$nimVerified`).

- [ ] **Step 4: Jalankan test terkait**

Run: `php artisan test tests/Feature/CheckoutViewTest.php tests/Feature/CheckoutOrderTest.php`
Expected: PASS semua, termasuk test readonly profil lengkap yang lama.

- [ ] **Step 5: Pint dan commit**

```bash
vendor/bin/pint resources/views/user/checkout/index.blade.php tests/Feature/CheckoutViewTest.php
git add resources/views/user/checkout/index.blade.php tests/Feature/CheckoutViewTest.php
git commit -m "fix(checkout): biarkan identitas kosong diisi manual"
```

---

### Task 2: Sesi Pickup Wajib Ada Dan Aktif Di `CreateOrder`

**Files:**
- Modify: `app/Services/CreateOrder.php:36-38`
- Test: `tests/Feature/CreateOrderTest.php`

**Interfaces:**
- Consumes: `$data['pickup_session_id']` (opsional), `PickupSession::scopeActive`.
- Produces: `OrderRuleViolation('Sesi pengambilan tidak tersedia.')` bila id dikirim tapi tidak ditemukan/nonaktif; `pickup_session_id = null` tetap boleh bila id tidak dikirim.

- [ ] **Step 1: Tulis test gagal**

Tambahkan import `use App\Models\PickupSession;` lalu:

```php
public function test_tolak_sesi_pengambilan_tidak_dikenal(): void
{
    $type = $this->paperType();

    $this->expectException(OrderRuleViolation::class);
    $this->expectExceptionMessage('Sesi pengambilan tidak tersedia.');

    app(CreateOrder::class)->handle($this->payload(
        [['paper_type_id' => $type->id, 'quantity' => 1]],
        ['pickup_session_id' => 999999],
    ));
}

public function test_tolak_sesi_pengambilan_nonaktif(): void
{
    $type = $this->paperType();
    $session = PickupSession::create([
        'name' => 'Sesi Nonaktif',
        'slug' => 'nonaktif',
        'start_time' => '09:00:00',
        'end_time' => '11:30:00',
        'is_active' => false,
    ]);

    $this->expectException(OrderRuleViolation::class);
    $this->expectExceptionMessage('Sesi pengambilan tidak tersedia.');

    app(CreateOrder::class)->handle($this->payload(
        [['paper_type_id' => $type->id, 'quantity' => 1]],
        ['pickup_session_id' => $session->id],
    ));
}

public function test_order_tanpa_sesi_pengambilan_tetap_boleh(): void
{
    $type = $this->paperType();

    $order = app(CreateOrder::class)->handle($this->payload([
        ['paper_type_id' => $type->id, 'quantity' => 1],
    ]));

    $this->assertNull($order->pickup_session_id);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CreateOrderTest.php --filter='sesi_pengambilan'`
Expected: FAIL karena dua kasus pertama tetap membuat order tanpa sesi.

- [ ] **Step 3: Implementasi**

Ganti baris 36-38 dengan:

```php
$session = null;

if (isset($data['pickup_session_id'])) {
    $session = PickupSession::query()
        ->whereKey($data['pickup_session_id'])
        ->where('is_active', true)
        ->first();

    if (! $session) {
        throw new OrderRuleViolation('Sesi pengambilan tidak tersedia.');
    }
}
```

- [ ] **Step 4: Jalankan test terkait**

Run: `php artisan test tests/Feature/CreateOrderTest.php tests/Feature/CheckoutOrderTest.php tests/Feature/ManualOrderTest.php`
Expected: PASS.

- [ ] **Step 5: Pint dan commit**

```bash
vendor/bin/pint app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git add app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git commit -m "fix(order): tolak sesi pickup yang hilang atau nonaktif"
```

---

### Task 3: Idempotency Key Hanya Mengembalikan Order Milik Pemilik Yang Sama

**Files:**
- Modify: `app/Services/CreateOrder.php:25-33, 114-131`
- Test: `tests/Feature/CreateOrderTest.php`

**Interfaces:**
- Consumes: `$data['idempotency_key']`, `$data['user_id']`, `$data['student_id']`.
- Produces: `private function findIdempotentOrder(array $data): ?Order`; melempar `OrderRuleViolation('Kunci idempotensi sudah dipakai pesanan lain.')` bila key sama tapi pemilik berbeda.

- [ ] **Step 1: Tulis test gagal**

Tambahkan import `use App\Models\Order;` lalu:

```php
public function test_idempotency_key_milik_siswa_lain_ditolak(): void
{
    $type = $this->paperType();

    Order::factory()->create([
        'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
        'student_id' => '1111111111',
        'user_id' => null,
    ]);

    $this->expectException(OrderRuleViolation::class);
    $this->expectExceptionMessage('Kunci idempotensi sudah dipakai pesanan lain.');

    app(CreateOrder::class)->handle($this->payload(
        [['paper_type_id' => $type->id, 'quantity' => 1]],
        [
            'student_id' => '2222222222',
            'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
        ],
    ));
}

public function test_idempotency_key_sama_dari_pemilik_sama_mengembalikan_order_lama(): void
{
    $type = $this->paperType();
    $payload = $this->payload(
        [['paper_type_id' => $type->id, 'quantity' => 1]],
        ['idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7'],
    );

    $first = app(CreateOrder::class)->handle($payload);
    $second = app(CreateOrder::class)->handle($payload);

    $this->assertSame($first->id, $second->id);
    $this->assertDatabaseCount('orders', 1);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CreateOrderTest.php --filter='idempotency'`
Expected: FAIL karena test pertama mengembalikan order milik siswa lain, bukan melempar exception.

- [ ] **Step 3: Implementasi helper dan pakai di dua tempat**

Tambahkan method:

```php
private function findIdempotentOrder(array $data): ?Order
{
    $existing = Order::query()
        ->where('idempotency_key', $data['idempotency_key'])
        ->first();

    if (! $existing) {
        return null;
    }

    $sameOwner = $existing->user_id === ($data['user_id'] ?? null)
        && $existing->student_id === trim($data['student_id']);

    if (! $sameOwner) {
        throw new OrderRuleViolation('Kunci idempotensi sudah dipakai pesanan lain.');
    }

    return $existing->load('items.paperType');
}
```

Ganti pre-check di baris 25-33 menjadi:

```php
if (! empty($data['idempotency_key'])) {
    $existing = $this->findIdempotentOrder($data);

    if ($existing) {
        return $existing;
    }
}
```

Ganti pencarian pemenang di blok `catch` (baris 117-125) menjadi:

```php
if (! empty($data['idempotency_key'])) {
    $winner = $this->findIdempotentOrder($data);

    if ($winner) {
        return $winner;
    }
}
```

- [ ] **Step 4: Jalankan test terkait**

Run: `php artisan test tests/Feature/CreateOrderTest.php tests/Feature/CheckoutOrderTest.php`
Expected: PASS, termasuk `test_submit_ulang_dengan_idempotency_key_sama_tidak_menggandakan_order`.

- [ ] **Step 5: Pint dan commit**

```bash
vendor/bin/pint app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git add app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git commit -m "fix(order): batasi idempotency ke pemilik pesanan yang sama"
```

---

### Task 4: Retry Kode Pesanan Unik Tanpa Bergantung Pesan Driver

**Files:**
- Modify: `app/Services/CreateOrder.php:43-134, 176-187`
- Test: `tests/Feature/CreateOrderTest.php`

**Interfaces:**
- Produces: `generateCode()` menjadi `protected` agar bisa dioverride test; `$code` percobaan terakhir dipakai untuk mendeteksi tabrakan lewat query, bukan teks error.

- [ ] **Step 1: Tulis test gagal**

```php
public function test_kode_pesanan_bentrok_diulang_dengan_kode_baru(): void
{
    $type = $this->paperType();
    Order::factory()->create(['code' => 'HMK-DUPLIKAT']);

    $service = new class extends CreateOrder
    {
        private array $codes = ['HMK-DUPLIKAT', 'HMK-UNIK01'];

        protected function generateCode(): string
        {
            return array_shift($this->codes);
        }
    };

    $order = $service->handle($this->payload([
        ['paper_type_id' => $type->id, 'quantity' => 1],
    ]));

    $this->assertSame('HMK-UNIK01', $order->code);
    $this->assertDatabaseCount('orders', 2);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CreateOrderTest.php --filter='kode_pesanan_bentrok'`
Expected: FAIL dengan `UniqueConstraintViolationException` karena pesan SQLite `UNIQUE constraint failed: orders.code` tidak mengandung `orders_code_unique`.

- [ ] **Step 3: Implementasi**

- Sebelum loop: `$code = null;`
- Di closure transaksi: `use ($data, $items, $types, $session, &$code)` lalu `$code = $this->generateCode();` saat membuat order.
- Di blok `catch`, setelah blok idempotency:

```php
if ($code !== null && Order::query()->where('code', $code)->exists()) {
    continue;
}

throw $e;
```

- Hapus pengecekan `str_contains($e->getMessage(), 'orders_code_unique')`.
- Ubah `private function generateCode(): string` menjadi `protected function generateCode(): string`.

- [ ] **Step 4: Jalankan test terkait**

Run: `php artisan test tests/Feature/CreateOrderTest.php tests/Feature/OrderConstraintTest.php tests/Feature/CheckoutOrderTest.php`
Expected: PASS.

- [ ] **Step 5: Pint dan commit**

```bash
vendor/bin/pint app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git add app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git commit -m "fix(order): deteksi tabrakan kode tanpa pesan driver"
```

---

### Task 5: Retry Transaksi Saat Deadlock

**Files:**
- Modify: `app/Services/CreateOrder.php:46`
- Test: `tests/Feature/CreateOrderTest.php`

**Interfaces:**
- Consumes: `DB::transaction($callback, $attempts)` Laravel yang mengulang saat concurrency error.
- Produces: transaksi create order dicoba maksimal 3 kali.

- [ ] **Step 1: Tulis test gagal**

Tambahkan import `use Illuminate\Database\QueryException;` lalu:

```php
public function test_transaksi_diulang_setelah_deadlock(): void
{
    $type = $this->paperType();
    $insertAttempts = 0;

    DB::connection()->beforeExecuting(function (string $query) use (&$insertAttempts): void {
        if (! str_starts_with(trim($query), 'insert into') || ! str_contains($query, 'orders')) {
            return;
        }

        $insertAttempts++;

        if ($insertAttempts === 1) {
            throw new QueryException(
                'sqlite',
                'insert into orders',
                [],
                new \PDOException('Deadlock found when trying to get lock'),
            );
        }
    });

    $order = app(CreateOrder::class)->handle($this->payload([
        ['paper_type_id' => $type->id, 'quantity' => 1],
    ]));

    $this->assertNotNull($order->id);
    $this->assertGreaterThanOrEqual(2, $insertAttempts);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CreateOrderTest.php --filter='deadlock'`
Expected: FAIL karena `QueryException` deadlock langsung dilempar (transaksi hanya dicoba sekali).

- [ ] **Step 3: Implementasi**

Ubah `DB::transaction(function () use (...) { ... })` menjadi:

```php
return DB::transaction(function () use ($data, $items, $types, $session, &$code) {
    // ...
}, 3);
```

- [ ] **Step 4: Jalankan test terkait**

Run: `php artisan test tests/Feature/CreateOrderTest.php`
Expected: PASS.

- [ ] **Step 5: Pint dan commit**

```bash
vendor/bin/pint app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git add app/Services/CreateOrder.php tests/Feature/CreateOrderTest.php
git commit -m "fix(order): ulangi transaksi saat deadlock"
```

---

### Task 6: Rate Limit Per Identitas, Bukan Per IP

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `routes/web.php:22`
- Test: `tests/Feature/CheckoutOrderTest.php`

**Interfaces:**
- Produces: limiter bernama `orders`; route POST `/pesanan` memakai `throttle:orders`.

- [ ] **Step 1: Tulis test gagal**

```php
public function test_rate_limit_dihitung_per_identitas_bukan_per_ip(): void
{
    $first = User::factory()->create();
    $second = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($first)->post(route('orders.store'), []);
    }

    $this->actingAs($first)->post(route('orders.store'), [])->assertStatus(429);
    $this->actingAs($second)->post(route('orders.store'), [])->assertStatus(302);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutOrderTest.php --filter='rate_limit'`
Expected: FAIL karena user kedua berbagi kuota IP dan juga mendapat 429.

- [ ] **Step 3: Implementasi**

Di `AppServiceProvider::boot()`:

```php
RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(10)
    ->by($request->user()?->id ?: $request->session()->getId()));
```

Import `Illuminate\Cache\RateLimiting\Limit`, `Illuminate\Http\Request`, dan `Illuminate\Support\Facades\RateLimiter`.

Di `routes/web.php:22` ganti middleware:

```php
->middleware('throttle:orders');
```

- [ ] **Step 4: Jalankan test terkait**

Run: `php artisan test tests/Feature/CheckoutOrderTest.php`
Expected: PASS, termasuk `test_endpoint_order_dibatasi_rate_limit` (sesi yang sama tetap kena 429 di percobaan ke-11).

- [ ] **Step 5: Pint dan commit**

```bash
vendor/bin/pint app/Providers/AppServiceProvider.php routes/web.php tests/Feature/CheckoutOrderTest.php
git add app/Providers/AppServiceProvider.php routes/web.php tests/Feature/CheckoutOrderTest.php
git commit -m "fix(order): batasi checkout per identitas, bukan per IP"
```

---

### Task 7: Idempotency Untuk Pesanan Manual Admin

**Files:**
- Modify: `resources/views/admin/pesanan/create.blade.php:51-53`
- Modify: `app/Http/Requests/StoreManualOrderRequest.php`
- Modify: `app/Http/Controllers/PesananController.php:54-79`
- Test: `tests/Feature/ManualOrderTest.php`

**Interfaces:**
- Consumes: `CreateOrder` sudah menerima `idempotency_key` (Task 3).
- Produces: form manual mengirim UUID stabil; double submit dengan key sama menghasilkan satu order.

- [ ] **Step 1: Tulis test gagal**

```php
public function test_submit_ulang_manual_dengan_idempotency_key_sama_tidak_menggandakan_order(): void
{
    $this->paperType();
    $session = $this->pickupSession();
    $user = User::factory()->admin()->create();
    $payload = $this->payload($session, [
        'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
    ]);

    $this->actingAs($user)->post(route('orders.manual.store'), $payload);
    $this->actingAs($user)->post(route('orders.manual.store'), $payload);

    $this->assertDatabaseCount('orders', 1);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/ManualOrderTest.php --filter='idempotency'`
Expected: FAIL karena dua submit membuat dua order.

- [ ] **Step 3: Implementasi**

- Di `create.blade.php` setelah `@csrf`:

```blade
<input name="idempotency_key" type="hidden"
    value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
```

- Di `StoreManualOrderRequest::rules()` tambahkan:

```php
'idempotency_key' => ['nullable', 'uuid', 'max:64'],
```

- Di `PesananController::storeManual()` tambahkan ke array `handle()`:

```php
'idempotency_key' => $data['idempotency_key'] ?? null,
```

- [ ] **Step 4: Jalankan test terkait**

Run: `php artisan test tests/Feature/ManualOrderTest.php`
Expected: PASS.

- [ ] **Step 5: Pint dan commit**

```bash
vendor/bin/pint app/Http/Requests/StoreManualOrderRequest.php app/Http/Controllers/PesananController.php tests/Feature/ManualOrderTest.php
git add resources/views/admin/pesanan/create.blade.php app/Http/Requests/StoreManualOrderRequest.php app/Http/Controllers/PesananController.php tests/Feature/ManualOrderTest.php
git commit -m "fix(order): cegah pesanan manual ganda saat double submit"
```

---

## Final Verification

- [ ] `php artisan test` — seluruh suite PASS.
- [ ] `vendor/bin/pint --test` — bersih.
- [ ] Manual check: buka `/checkout` sebagai guest, isi nama/NIM, submit → order tersimpan dan halaman tiket tampil.
- [ ] Manual check: buka `/pesanan/manual` sebagai admin, submit dua kali cepat → hanya satu order.
