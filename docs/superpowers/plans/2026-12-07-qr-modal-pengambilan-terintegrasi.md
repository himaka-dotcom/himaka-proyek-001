# QR Modal Pengambilan Terintegrasi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Modal QR di halaman cek status menampilkan kode pesanan, NIM, jadwal, dan lokasi dari pesanan yang benar-benar dibuat user, dengan QR yang mengarah ke halaman tiket pesanan itu.

**Architecture:** `modals.blade.php` sudah berada di halaman yang menerima `$order` dari `OrderController@lookup`. Isi modal dirender dari `$order`; konten contoh hanya dipakai saat `$order` null (mode simulasi). `resources/js/app.js` menggambar QR asli dari `data-qr-payload` memakai `qrcode-generator` saat modal dibuka. Tidak ada perubahan controller, route, atau DB.

**Tech Stack:** Laravel 13 Blade, Tailwind v4 tokens, Vite 8, `qrcode-generator`, PHPUnit Feature.

**Spec:** Permintaan user 2026-12-07: "integrasikan isi modal sesuai dengan yang dipesan user"; user memilih modal QR pengambilan. Acuan markup: `resources/views/partials/landing/cek-status/modals.blade.php` dan `template.html`.

## Global Constraints

- Scope hanya modal QR dan aksi QR/unduh yang terhubung: `resources/views/partials/landing/cek-status/modals.blade.php`, `resources/js/app.js`, `package.json`/`package-lock.json`, dan test baru. Tidak menyentuh `OrderController`, route, migration, atau model.
- `$order` bisa `null` (halaman `/cek-status-tiket` tanpa query). Partial tidak boleh error; mode simulasi tetap menampilkan konten contoh yang sudah ada (`#PRK-2024-0039`).
- Lokasi yang benar untuk modal ini: **Sekretariat HIMAKA, Gedung F Lt. 5 (D.507)**. Teks "Valid untuk Loket PKM Lt. 2" di modal dihapus.
- Payload QR = `route('orders.lookup', ['code' => $order->code, 'student_id' => $order->student_id])`, di-escape Blade di atribut HTML.
- Hanya satu dependency baru: `qrcode-generator` (frontend). Tidak ada library QR PHP.
- Teks UI berbahasa Indonesia; pakai token Tailwind v4 yang sudah ada di `resources/css/app.css` (tidak ada token baru).
- Verifikasi wajib: `php artisan test`, `vendor/bin/pint --test`, `npm run build`.

## Review Focus

1. Halaman tanpa order (`/cek-status-tiket`): modal QR tetap ada, payload kosong, JS tidak error. → Task 1 test 2, Task 3 step 2.
2. Order tanpa sesi pengambilan (`pickup_session_id` null): baris jadwal tidak boleh error. → Task 1 test 1 memakai factory tanpa sesi.
3. NIM/kode di URL: payload harus persis hasil `route()` (`&` menjadi `&amp;` di HTML). → Task 1 test 1 membandingkan `e(route(...))`.
4. Layar pendek/mobile: kartu modal dengan data tambahan tidak terpotong. → Task 2 step 2 menambah `max-h-[90vh] overflow-y-auto`.
5. Modal dibuka dua kali: SVG tidak diduplikasi. → Task 3 step 2 memakai guard `data-rendered`.

---

### Task 1: Test gagal dulu — modal QR memakai data order

**Files:**
- Create: `tests/Feature/CekStatusQrModalTest.php`
- No production code in this task.

**Interfaces:**
- Consumes: `GET /cek-status-tiket` (`orders.lookup`), `$order` dari `OrderController@lookup`, `Order::factory()->withItems()`, `PaperTypeSeeder`.
- Produces: kontrak `data-qr-payload="<url>"`, teks `Valid untuk Loket Sekretariat HIMAKA`, dan tidak adanya `#PRK-2024-0039` saat order ada.

- [ ] **Step 1: Tulis test order asli dan mode simulasi**

```php
<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\PaperTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CekStatusQrModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_modal_qr_menampilkan_data_pesanan_asli(): void
    {
        $this->seed(PaperTypeSeeder::class);

        $order = Order::factory()->withItems(1)->create([
            'name' => 'Muhammad Raditya',
            'student_id' => '2110512034',
        ]);

        $this->withoutVite();

        $this->get(route('orders.lookup', [
            'code' => $order->code,
            'student_id' => $order->student_id,
        ]))
            ->assertOk()
            ->assertSee('data-qr-payload="'.e(route('orders.lookup', [
                'code' => $order->code,
                'student_id' => $order->student_id,
            ])).'"', false)
            ->assertSee('Valid untuk Loket Sekretariat HIMAKA')
            ->assertDontSee('#PRK-2024-0039')
            ->assertDontSee('Loket PKM Lt. 2');
    }

    public function test_modal_qr_tetap_tampil_tanpa_pesanan(): void
    {
        $this->withoutVite();

        $this->get(route('orders.lookup'))
            ->assertOk()
            ->assertSee('id="qr-modal"', false)
            ->assertSee('data-qr-payload=""', false);
    }
}
```

- [ ] **Step 2: Jalankan, pastikan gagal untuk alasan yang benar**

Run: `php artisan test tests/Feature/CekStatusQrModalTest.php`

Expected: 2 test FAIL. Test 1 gagal di `data-qr-payload` (atribut belum ada) dan masih menemukan `#PRK-2024-0039`; test 2 gagal karena `data-qr-payload` belum ada.

---

### Task 2: Render isi modal dari `$order`

**Files:**
- Modify: `resources/views/partials/landing/cek-status/modals.blade.php:21-180`

**Interfaces:**
- Consumes: `$order` (`App\Models\Order`, bisa null) dari `pages/cek-status-tiket` → `OrderController@lookup`; relasi `pickupSession`; kolom `code`, `student_id`, `pickup_date`, `pickup_session`.
- Produces: `#qr-code[data-qr-payload]`, `#qr-order-code`, badge lokasi baru; dipakai Task 3.

- [ ] **Step 1: Siapkan variabel di awal partial**

Tambahkan sebelum blok toast/QR:

```blade
@php
    $qrOrder = $order ?? null;
    $qrPayload = $qrOrder
        ? route('orders.lookup', ['code' => $qrOrder->code, 'student_id' => $qrOrder->student_id])
        : '';
@endphp
```

- [ ] **Step 2: Perbaiki badge lokasi dan batasi tinggi kartu**

- Badge baris 38–45: ganti teks `Valid untuk Loket PKM Lt. 2` menjadi `Valid untuk Loket Sekretariat HIMAKA • Gedung F Lt. 5 (D.507)` (dot tetap `animate-ping`, class lain tidak berubah).
- Kartu modal baris 26–27: tambahkan `max-h-[90vh] overflow-y-auto` pada class.

- [ ] **Step 3: Hubungkan QR ke payload**

Wrapper SVG baris 58–60; SVG fallback yang ada tetap dipertahankan di dalamnya:

```blade
<div
    class="p-4 bg-white rounded-xl shadow-inner mb-4 flex items-center justify-center"
    data-qr-payload="{{ $qrPayload }}"
    id="qr-code"
>
```

- [ ] **Step 4: Ganti kotak kode hardcoded dengan data order**

Blok baris 161–172 diganti menjadi:

```blade
<div class="w-full bg-surface-container-low rounded-xl p-3 mb-5">
    <span class="font-body-sm text-body-sm text-text-secondary block">Kode Pesanan:</span>
    <span class="font-code-num text-headline-sm text-primary-container tracking-wider font-bold"
        id="qr-order-code">{{ $qrOrder?->code ?? '#PRK-2024-0039' }}</span>
    @if ($qrOrder)
        <div class="mt-2 pt-2 border-t border-border-subtle flex items-center justify-between gap-3 font-body-sm text-body-sm text-text-secondary">
            <span>NIM</span>
            <span class="font-code-num text-text-primary">{{ $qrOrder->student_id }}</span>
        </div>
        <div class="flex items-center justify-between gap-3 font-body-sm text-body-sm text-text-secondary">
            <span>Jadwal</span>
            <span class="text-right text-text-primary">
                {{ $qrOrder->pickup_date?->translatedFormat('d M Y') }}
                {{ $qrOrder->pickupSession?->time_range ?? strtoupper($qrOrder->pickup_session ?? '') }}
            </span>
        </div>
    @endif
</div>
```

- [ ] **Step 5: Jalankan test Task 1**

Run: `php artisan test tests/Feature/CekStatusQrModalTest.php`

Expected: 2 PASS.

---

### Task 3: Gambar QR asli dan sinkronkan aksi unduh

**Files:**
- Modify: `package.json`, `package-lock.json` (via npm), `resources/js/app.js:1-79`

**Interfaces:**
- Consumes: `#qr-code[data-qr-payload]`, `#qr-order-code` dari Task 2.
- Produces: `renderQrCode()` internal; `toggleQRModal(true)` menggambar QR sekali per halaman.

- [ ] **Step 1: Pasang dependency**

Run: `npm install qrcode-generator`

Expected: `package.json` menambah `qrcode-generator`; `package-lock.json` berubah.

- [ ] **Step 2: Tambah import dan helper di `resources/js/app.js`**

Di baris 1 (setelah komentar `// Landing page interactions...`):

```js
import qrcode from "qrcode-generator";

function renderQrCode() {
    const holder = document.getElementById("qr-code");
    if (!holder || holder.dataset.rendered === "true" || !holder.dataset.qrPayload) {
        return;
    }

    const qr = qrcode(0, "M");
    qr.addData(holder.dataset.qrPayload);
    qr.make();
    holder.innerHTML = qr.createSvgTag(4, 0);

    const svg = holder.querySelector("svg");
    if (svg) svg.setAttribute("class", "w-48 h-48 text-text-primary");
    holder.dataset.rendered = "true";
}
```

- [ ] **Step 3: Panggil saat modal dibuka**

`toggleQRModal` baris 50–60: pada cabang `show`, panggil `renderQrCode();` sebelum `modal.classList.remove("hidden")`.

- [ ] **Step 4: Toast unduhan memakai kode asli**

`triggerDownloadSimulation` baris 77–79:

```js
window.triggerDownloadSimulation = function () {
    const code = document.getElementById("qr-order-code")?.textContent.trim();
    window.showToast(code
        ? `E-Tiket ${code} berhasil disimpan dalam format PNG.`
        : "E-Tiket berhasil disimpan dalam format PNG.");
};
```

- [ ] **Step 5: Verifikasi library menghasilkan QR untuk payload**

Run:

```bash
node -e "const qrcode=require('qrcode-generator');const qr=qrcode(0,'M');qr.addData('http://localhost:8000/cek-status-tiket?code=HMK-TEST23&student_id=2110512034');qr.make();const svg=qr.createSvgTag(4,0);if(!svg.includes('<svg')||qr.getModuleCount()<21)process.exit(1);console.log('QR modules:',qr.getModuleCount());"
```

Expected: mencetak `QR modules: <n>` dengan `n >= 21` dan exit code 0.

- [ ] **Step 6: Build frontend**

Run: `npm run build`

Expected: sukses dan menghasilkan bundle baru di `public/build`.

- [ ] **Step 7: Cek manual di browser**

Jalankan `php artisan serve`, buka halaman tiket order asli, klik **Tampilkan QR Code Fullscreen**:

- QR berubah dari SVG fallback menjadi QR hasil generate.
- Kode, NIM, jadwal, dan lokasi sesuai order; tidak ada `#PRK-2024-0039`.
- Tutup lalu buka lagi: SVG tidak dobel (guard `data-rendered`).
- Scan QR dengan kamera ponsel: membuka URL tiket order tersebut (di lokal perlu `APP_URL` yang bisa diakses ponsel; minimal pastikan isi `data-qr-payload` benar).

---

### Task 4: Verifikasi akhir

- [ ] **Step 1: Suite penuh**

Run: `composer test`

Expected: semua PASS, termasuk 2 test baru di `CekStatusQrModalTest`.

- [ ] **Step 2: Lint**

Run: `vendor/bin/pint --test tests/Feature/CekStatusQrModalTest.php`

Expected: bersih.

- [ ] **Step 3: Build**

Run: `npm run build`

Expected: sukses.

---

## Self-Review

- **Spec coverage:** isi modal (kode, NIM, jadwal) = Task 2 Step 4; QR yang benar-benar mewakili pesanan = Task 2 Step 3 + Task 3 Step 2–3; lokasi salah = Task 2 Step 2; aksi unduh yang masih hardcoded = Task 3 Step 4.
- **Step scan:** setiap step menulis satu hal yang bisa dicek; tidak ada step "TBD" atau "handle edge cases".
- **Type consistency:** `$qrOrder`, `$qrPayload`, `#qr-code`, `#qr-order-code`, dan `data-qr-payload` dipakai konsisten di Task 1–3.
- **Review Focus:** lima baris di atas masing-masing punya test/step di task yang memiliki kodenya (1→Task 1/3, 2→Task 1, 3→Task 1, 4→Task 2, 5→Task 3).
- **Out of scope (sengaja):** menyelaraskan teks lokasi "PKM Lt. 2" di halaman lain (`status-guide.blade.php`, `alur-pemesanan`, `beranda`), membuat unduhan PNG sungguhan, dan mengubah modal sukses "Pesanan Berhasil Dibuat".
