# Checkout → Database Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Halaman checkout menyimpan pesanan nyata (order + item + sesi ambil + metode bayar) ke database, lalu mengarahkan user ke tiket status pesanan.

**Architecture:** Form checkout diubah menjadi form POST biasa ke route `orders.store` yang sudah ada. `CheckoutController` mengisi view dengan data dari DB (profil user, sesi ambil aktif, paket). `StoreOrderRequest` memvalidasi payload baru dan `CreateOrder` menyimpan snapshot pesanan. Tidak ada tabel paket/cart baru: "Paket A" adalah satu baris `paper_types` berkode `PKT-A01`.

**Tech Stack:** Laravel 13, PHP 8.3, Blade, PHPUnit 12, SQLite (`:memory:` untuk test).

**Spec:** permintaan pengguna + mockup `resources/views/user/checkout/index.blade.php`

## Global Constraints

- Harga selalu dari `paper_types.price`; input klien tidak boleh menentukan harga.
- Pakai pipeline yang ada (`OrderController::store` → `StoreOrderRequest` → `CreateOrder`); jangan buat tabel paket/cart baru.
- Checkout tetap publik; identitas boleh diisi tamu, dan di-prefill dari profil kalau user login.
- Copy UI Bahasa Indonesia dan tetap memakai design token yang sudah ada.
- Setiap task diakhiri dengan test terkait lulus + `vendor/bin/pint --test`.

## Review Focus

- **Double submit** (klik dua kali / retry setelah timeout) tidak boleh membuat dua order → `idempotency_key`.
- **Sesi dinonaktifkan** antara halaman dibuka dan form disubmit harus ditolak.
- **Harga paket berubah** antara render dan submit → total dihitung ulang dari DB.
- **Tamu vs mahasiswa login** → `user_id` nullable, identitas tamu tetap tersimpan.
- **Kapasitas sesi penuh** tidak dicek (di luar scope; beri komentar `shortcut:` di service).

---

### Task 1: Kolom `class_name` pada orders

**Files:**
- Create: `database/migrations/2026_12_05_000001_add_class_name_to_orders_table.php`
- Modify: `app/Models/Order.php`
- Test: `tests/Feature/SchemaCompletenessTest.php`

**Interfaces:**
- Produces: kolom `orders.class_name` (nullable string 50) dan `Order::$fillable` berisi `class_name`.

- [ ] **Step 1: Tulis test yang gagal**

Di `tests/Feature/SchemaCompletenessTest.php`, tambahkan `'class_name'` ke array kolom `orders` pada `test_kolom_yang_dipakai_ui_tersedia()`.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/SchemaCompletenessTest.php --filter=test_kolom_yang_dipakai_ui_tersedia`
Expected: FAIL karena kolom `class_name` belum ada.

- [ ] **Step 3: Buat migration dan tambahkan fillable**

Migration baru: `$table->string('class_name', 50)->nullable()->after('contact');` di `up()`, dan `$table->dropColumn('class_name');` di `down()`.

Tambahkan `'class_name'` ke `$fillable` di `app/Models/Order.php`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/SchemaCompletenessTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_12_05_000001_add_class_name_to_orders_table.php app/Models/Order.php tests/Feature/SchemaCompletenessTest.php
git commit -m "feat: add class_name snapshot to orders"
```

---

### Task 2: Seed Paket A sebagai paper type

**Files:**
- Modify: `database/seeders/PaperTypeSeeder.php`
- Test: `tests/Feature/CheckoutViewTest.php`

**Interfaces:**
- Produces: `PaperType` dengan `code = 'PKT-A01'`, `name = 'Paket A — Bundel Lengkap Laporan'`, `price = 50000`, `unit = 'paket'`, `is_active = true`. Dipakai Task 3–5.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `tests/Feature/CheckoutViewTest.php` (pakai `RefreshDatabase`):

```php
public function test_seeder_menyediakan_paket_a(): void
{
    $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);

    $package = PaperType::query()->where('code', 'PKT-A01')->first();

    $this->assertNotNull($package);
    $this->assertEqualsWithDelta(50000, (float) $package->price, 0.001);
    $this->assertTrue($package->is_active);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutViewTest.php --filter=test_seeder_menyediakan_paket_a`
Expected: FAIL (`$package` null).

- [ ] **Step 3: Tambahkan item ke `PaperTypeSeeder`**

Tambahkan ke array `$items`:

```php
[
    'code' => 'PKT-A01',
    'category' => 'kertas-praktikum',
    'name' => 'Paket A — Bundel Lengkap Laporan',
    'course' => 'Semua Praktikum',
    'specification' => '50 lbr Graf, 1 Rim Kop A4, 10 lbr Buffalo',
    'price' => 50000,
    'unit' => 'paket',
    'sheets_per_unit' => null,
    'stock' => 100,
    'min_stock' => 10,
    'is_active' => true,
],
```

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/CheckoutViewTest.php --filter=test_seeder_menyediakan_paket_a`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/seeders/PaperTypeSeeder.php tests/Feature/CheckoutViewTest.php
git commit -m "feat: seed Paket A paper type for checkout"
```

---

### Task 3: Checkout membaca DB dan menjadi form POST sungguhan

**Files:**
- Modify: `app/Http/Controllers/CheckoutController.php`
- Modify: `resources/views/user/checkout/index.blade.php`
- Modify: `routes/web.php` (hapus 3 route duplikat di grup admin: `detail-produk`, `checkout`, `riwayat-pesanan`; versi publik tetap ada)
- Test: `tests/Feature/CheckoutViewTest.php`

**Interfaces:**
- Produces: view `user.checkout.index` menerima `$user` (User|null), `$profile` (UserProfile|null), `$package` (PaperType), `$sessions` (Collection<PickupSession>).
- Form field names: `name`, `student_id`, `contact`, `class_name`, `pickup_date`, `pickup_session_id`, `payment_method`, `notes`, `items[0][paper_type_id]`, `items[0][quantity]`.

- [ ] **Step 1: Tulis test yang gagal**

Ganti isi `tests/Feature/CheckoutViewTest.php` dengan dua test:

```php
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\User;
use Database\Seeders\PaperTypeSeeder;
use Database\Seeders\PickupSessionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_menampilkan_data_database_dan_form_post(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $response = $this->get('/checkout');

        $response->assertOk();
        $response->assertSee('action="'.route('orders.store').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('Paket A');
        $response->assertSee('Rp 50.000');
        $response->assertSee('Sesi Pagi');
        $response->assertSee('Sesi Siang');
        $response->assertSee('name="pickup_session_id"', false);
        $response->assertSee('name="payment_method"', false);
        $response->assertSee('name="items[0][paper_type_id]"', false);
        $response->assertSee('name="pickup_date"', false);
        $response->assertSee('id="btn-submit-order"', false);
    }

    public function test_checkout_mengisi_identitas_dari_profil_user_login(): void
    {
        $this->withoutVite();
        $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

        $user = User::factory()->create(['name' => 'Muhammad Raditya']);
        $user->profile()->create([
            'student_id' => '2110512034',
            'phone' => '081289123456',
            'major' => 'Teknik Informatika (S1)',
            'class_name' => 'IF-4A',
        ]);

        $this->actingAs($user)->get('/checkout')
            ->assertOk()
            ->assertSee('Muhammad Raditya')
            ->assertSee('2110512034')
            ->assertSee('081289123456')
            ->assertSee('IF-4A');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutViewTest.php`
Expected: FAIL (view belum menerima data, form belum ada).

- [ ] **Step 3: Implementasi controller**

```php
public function index()
{
    $user = auth()->user();

    return view('user.checkout.index', [
        'user' => $user,
        'profile' => $user?->profile,
        'package' => PaperType::active()->where('code', 'PKT-A01')->firstOrFail(),
        'sessions' => PickupSession::active()->ordered()->get(),
    ]);
}
```

- [ ] **Step 4: Ubah blade menjadi form nyata**

Di `resources/views/user/checkout/index.blade.php`:

1. Bungkus grid utama dengan `<form id="checkout-form" method="POST" action="{{ route('orders.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter items-start">` … `</form>` (ganti `<div>` grid pembungkus kolom kiri/kanan), lalu `@csrf` di awal.
2. Tambahkan hidden input:
   - `pickup_date` = `old('pickup_date', now()->toDateString())`
   - `items[0][paper_type_id]` = `$package->id`
   - `items[0][quantity]` = `1`
3. Identitas: ubah input readonly menjadi input biasa dengan `name` dan `value="{{ old('name', $user?->name) }}"`, `student_id` dari `$profile?->student_id`, `contact` dari `$profile?->phone`, `class_name` dari `$profile?->class_name`. Teks prodi/fakultas memakai `$profile?->major ?? 'Teknik Informatika (S1)'`.
4. Sesi: loop `$sessions`; radio `name="pickup_session_id"` `value="{{ $session->id }}"`, `@checked(old('pickup_session_id', $sessions->first()?->id) == $session->id)`, tampilkan `$session->name` dan `$session->time_range`.
5. Notes: `name="notes"` dengan isi `{{ old('notes') }}`.
6. Pembayaran: radio `name="payment_method" value="cash"` (bukan `cod`; enum `PaymentMethod::Cash`), tetap berlabel "Bayar Tunai di Loket (COD)".
7. Ringkasan: pakai `$package->name`, `$package->specification`, dan `Rp {{ number_format((float) $package->price, 0, ',', '.') }}` untuk subtotal dan total.
8. Tambahkan blok error ringkas di atas form:

```blade
@if ($errors->any())
    <div class="lg:col-span-12 rounded-lg border border-status-danger/30 bg-status-danger/10 p-3 text-sm text-status-danger">
        <ul class="list-disc pl-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
```

9. Tombol submit: `type="submit"` (bukan `button`). Ganti handler JS submit palsu dengan:

```js
const checkoutForm = document.getElementById('checkout-form');
if (checkoutForm && btnSubmit) {
    checkoutForm.addEventListener('submit', () => {
        btnSubmit.innerHTML = '<span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span><span>Memproses Pesanan...</span>';
        btnSubmit.disabled = true;
    });
}
```

(Hapus `setTimeout` dan redirect `#order-success`.)

- [ ] **Step 5: Hapus route duplikat**

Di `routes/web.php`, hapus tiga route GET (`detail-produk`, `checkout`, `riwayat-pesanan`) di dalam grup admin; versi publik di bawah tetap dipakai.

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/CheckoutViewTest.php`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/CheckoutController.php resources/views/user/checkout/index.blade.php routes/web.php tests/Feature/CheckoutViewTest.php
git commit -m "feat: render checkout from database and post real form"
```

---

### Task 4: Validasi dan simpan order checkout

**Files:**
- Modify: `app/Http/Requests/StoreOrderRequest.php`
- Modify: `app/Services/CreateOrder.php`
- Modify: `app/Http/Controllers/OrderController.php`
- Create: `tests/Feature/CheckoutOrderTest.php`

**Interfaces:**
- Consumes: `orders.class_name` (Task 1), `PaperType` PKT-A01 (Task 2).
- Produces: `CreateOrder::handle()` menerima `user_id`, `pickup_session_id`, `payment_method`, `class_name` dan menyimpan `pickup_session` (slug snapshot).
- `OrderController::store` mengirim `user_id` dari user yang login.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/CheckoutOrderTest.php`:

```php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaperType;
use App\Models\PickupSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_menyimpan_order_item_dan_sesi(): void
    {
        [$session, $type] = $this->fixtures();

        $response = $this->post(route('orders.store'), $this->payload($session, $type));

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.lookup', [
            'code' => $order->code,
            'student_id' => $order->student_id,
        ]));

        $this->assertSame('pagi', $order->pickup_session);
        $this->assertSame($session->id, $order->pickup_session_id);
        $this->assertSame('cash', $order->payment_method->value);
        $this->assertSame('IF-4A', $order->class_name);
        $this->assertSame('Titip teman', $order->notes);
        $this->assertNull($order->user_id);
        $this->assertEqualsWithDelta(50000, (float) $order->total_amount, 0.001);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'paper_type_id' => $type->id,
            'quantity' => 1,
            'unit_price' => 50000,
        ]);
    }

    public function test_user_login_tercatat_sebagai_pemilik_order(): void
    {
        [$session, $type] = $this->fixtures();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('orders.store'), $this->payload($session, $type));

        $this->assertSame($user->id, Order::query()->firstOrFail()->user_id);
    }

    public function test_menolak_sesi_yang_tidak_aktif(): void
    {
        [$session, $type] = $this->fixtures();
        $session->update(['is_active' => false]);

        $this->post(route('orders.store'), $this->payload($session, $type))
            ->assertSessionHasErrors('pickup_session_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_menolak_metode_pembayaran_tidak_dikenal(): void
    {
        [$session, $type] = $this->fixtures();

        $this->post(route('orders.store'), $this->payload($session, $type, [
            'payment_method' => 'bitcoin',
        ]))->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
    }

    private function fixtures(): array
    {
        $session = PickupSession::create([
            'name' => 'Sesi Pagi',
            'slug' => 'pagi',
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'is_active' => true,
        ]);

        $type = PaperType::create([
            'name' => 'Paket A',
            'code' => 'PKT-A01',
            'course' => 'Semua Praktikum',
            'specification' => '50 lbr Graf',
            'price' => 50000,
            'unit' => 'paket',
            'is_active' => true,
        ]);

        return [$session, $type];
    }

    private function payload(PickupSession $session, PaperType $type, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Muhammad Raditya',
            'student_id' => '2110512034',
            'contact' => '081289123456',
            'class_name' => 'IF-4A',
            'pickup_date' => now()->toDateString(),
            'pickup_session_id' => $session->id,
            'payment_method' => 'cash',
            'notes' => 'Titip teman',
            'items' => [
                ['paper_type_id' => $type->id, 'quantity' => 1],
            ],
        ], $overrides);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutOrderTest.php`
Expected: FAIL (field baru belum divalidasi/disimpan).

- [ ] **Step 3: Tambahkan aturan validasi**

Di `StoreOrderRequest::rules()` tambahkan:

```php
'class_name' => ['nullable', 'string', 'max:50'],
'pickup_session_id' => [
    'required', 'integer',
    Rule::exists('pickup_sessions', 'id')->where('is_active', true),
],
'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
```

Tambahkan `use App\Enums\PaymentMethod;` di bagian atas file.

- [ ] **Step 4: Simpan field baru di `CreateOrder`**

Di `handle()`, sebelum transaksi:

```php
$session = isset($data['pickup_session_id'])
    ? PickupSession::query()->find($data['pickup_session_id'])
    : null;
```

Di `Order::create([...])` tambahkan:

```php
'user_id' => $data['user_id'] ?? null,
'pickup_session' => $session?->slug,
'pickup_session_id' => $session?->id,
'payment_method' => $data['payment_method'] ?? null,
'class_name' => $data['class_name'] ?? null,
```

(Hapus `pickup_session`/`pickup_session_id` dari baris lama supaya tidak dobel.) Tambahkan `use App\Models\PickupSession;` dan perbarui docblock `@param` dengan key baru.

Tambahkan satu komentar di dekat resolusi sesi:

```php
// shortcut: kapasitas sesi belum dicek, tambahkan saat antrean loket mulai penuh.
```

- [ ] **Step 5: Kirim `user_id` dari controller**

Di `OrderController::store`:

```php
$order = $orders->handle(array_merge($request->validated(), [
    'user_id' => $request->user()?->id,
]));
```

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/CheckoutOrderTest.php tests/Feature/CreateOrderTest.php`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Requests/StoreOrderRequest.php app/Services/CreateOrder.php app/Http/Controllers/OrderController.php tests/Feature/CheckoutOrderTest.php
git commit -m "feat: validate and persist checkout order fields"
```

---

### Task 5: Proteksi double submit dengan idempotency key

**Files:**
- Modify: `app/Http/Requests/StoreOrderRequest.php`
- Modify: `app/Services/CreateOrder.php`
- Modify: `resources/views/user/checkout/index.blade.php`
- Test: `tests/Feature/CheckoutOrderTest.php`

**Interfaces:**
- Consumes: `orders.idempotency_key` (sudah ada di schema).
- Produces: submit ulang dengan key yang sama mengembalikan order yang sama, bukan membuat order baru.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `CheckoutOrderTest`:

```php
public function test_submit_ulang_dengan_idempotency_key_sama_tidak_menggandakan_order(): void
{
    [$session, $type] = $this->fixtures();
    $payload = $this->payload($session, $type, [
        'idempotency_key' => '7c9e6679-7425-40de-944b-e07fc1f90ae7',
    ]);

    $this->post(route('orders.store'), $payload);
    $this->post(route('orders.store'), $payload);

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 1);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutOrderTest.php --filter=test_submit_ulang_dengan_idempotency_key_sama_tidak_menggandakan_order`
Expected: FAIL (2 order).

- [ ] **Step 3: Implementasi**

1. `StoreOrderRequest`: `'idempotency_key' => ['nullable', 'uuid', 'max:64'],`
2. `CreateOrder::handle()` di awal:

```php
if (! empty($data['idempotency_key'])) {
    $existing = Order::query()
        ->where('idempotency_key', $data['idempotency_key'])
        ->first();

    if ($existing) {
        return $existing->load('items.paperType');
    }
}
```

3. Di `Order::create([...])` tambahkan `'idempotency_key' => $data['idempotency_key'] ?? null,`.
4. Di blok `catch (UniqueConstraintViolationException $e)`: kalau pesan berisi `orders_idempotency_key_unique`, kembalikan order yang sudah ada:

```php
if (str_contains($e->getMessage(), 'orders_idempotency_key_unique')) {
    return Order::query()
        ->where('idempotency_key', $data['idempotency_key'])
        ->firstOrFail()
        ->load('items.paperType');
}
```

5. Blade: tambahkan hidden input `idempotency_key` = `old('idempotency_key', (string) \Illuminate\Support\Str::uuid())`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/CheckoutOrderTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Requests/StoreOrderRequest.php app/Services/CreateOrder.php resources/views/user/checkout/index.blade.php tests/Feature/CheckoutOrderTest.php
git commit -m "feat: make checkout submission idempotent"
```

---

### Task 6: Verifikasi penuh

- [ ] **Step 1: Format**

Run: `vendor/bin/pint`
Expected: tidak ada file tersisa yang tidak terformat.

- [ ] **Step 2: Seluruh test**

Run: `composer test`
Expected: PASS semua.

- [ ] **Step 3: Cek manual di DB lokal**

```bash
php artisan migrate
php artisan db:seed --class=PaperTypeSeeder
php artisan serve
```

Buka `/checkout`, isi form, submit, lalu cek `/pesanan` (login admin) atau query `orders`/`order_items` memastikan baris baru tersimpan dengan sesi, metode bayar `cash`, dan total 50.000.

- [ ] **Step 4: Commit sisa perubahan (jika ada)**

```bash
git add -A
git commit -m "chore: verify checkout order persistence"
```
