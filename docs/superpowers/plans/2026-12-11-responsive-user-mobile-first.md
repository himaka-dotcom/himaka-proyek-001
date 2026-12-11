# Responsive Mobile-First: Landing & Halaman User — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tampilan web nyaman dipakai di HP (mulai 360px) untuk landing publik dan halaman user: navigasi bisa diakses, tidak ada overflow horizontal, dan elemen utama tidak terjepit.

**Architecture:** Dua header (landing & user) mendapat tombol hamburger + panel dropdown inline yang dibuka oleh satu fungsi global `window.toggleMobileNav(id, button)` di `resources/js/app.js` (pola yang sama dengan `toggleFaq`). Perbaikan layout bertarget: ringkasan checkout hanya sticky di desktop, stepper bisa di-scroll, dekorasi glow landing di-clip di level `<main>`, dan grid kecil di halaman user dirapikan. Tidak ada dependency baru, tidak ada framework JS.

**Tech Stack:** Laravel 13 / PHP 8.3, Blade, Tailwind v4, PHPUnit feature tests, Vite.

**Spec:** Tidak ada dokumen spec terpisah. Asumsi yang disetujui user: **mobile-first** (prioritas HP), cakupan **landing publik + halaman user setelah login**. Admin, dashboard, dan halaman auth di luar cakupan.

## Global Constraints

- Mobile-first. Acuan lebar uji: **360px, 390px, 768px, 1280px**.
- Tanpa dependency baru; JavaScript tetap vanilla, pola global function di `resources/js/app.js` (`window.toggleFaq`, `window.showToast`, dst.).
- Tailwind v4 token yang ada (`text-text-primary`, `px-margin-mobile`, dst.) dipakai ulang; tidak menambah token baru.
- Jangan menyentuh halaman admin, dashboard, auth, atau controller.
- Teks UI berbahasa Indonesia, mengikuti gaya file sekitar.
- **Tidak ada commit**: working tree berisi perubahan user yang belum di-commit; user yang akan commit.
- Jangan menyentuh file di luar daftar Files tiap task.
- Setelah perubahan view: `npm run build` harus sukses dan `php artisan test` harus hijau.

## Review Focus

1. **Menu mobile tidak bisa ditutup / aria tidak sinkron.** Tombol harus punya `aria-expanded` yang berubah `true`/`false`, ikon berganti `menu`/`close`, dan panel benar-benar `hidden` saat ditutup.
2. **Overflow horizontal dari glow dekoratif.** Elemen `absolute w-[600px]`/`w-[720px]` di hero landing bisa melebarkan halaman di 360px; cek `scrollWidth <= clientWidth` di setiap halaman landing.
3. **Sticky checkout di HP.** Ringkasan pesanan tidak boleh menempel saat kolomnya ada di bawah form (satu kolom); sticky hanya boleh aktif `lg:` ke atas.
4. **Target sentuh kecil.** Tombol ikon header (cart, akun, hamburger) minimal 40–44px agar tidak salah tekan di HP.
5. **Regresi tes yang sudah ada.** Menambah elemen ke header tidak boleh melanggar `assertDontSee` di `UserLayoutTest` (mis. "Pesan Sekarang / Login" tidak boleh muncul di header user).

---

### Task 1: Toggle nav mobile bersama + header landing

**Files:**
- Modify: `resources/views/partials/landing/header.blade.php`
- Modify: `resources/js/app.js`
- Create: `tests/Feature/ResponsiveLayoutTest.php`

**Interfaces:**
- Produces: `window.toggleMobileNav(id: string, button?: HTMLElement): void` di `app.js`; markup `#landing-mobile-nav` + tombol `aria-controls="landing-mobile-nav"`.

- [ ] **Step 1: Tulis tes gagal**

Buat `tests/Feature/ResponsiveLayoutTest.php`:

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class ResponsiveLayoutTest extends TestCase
{
    public function test_header_landing_punya_tombol_dan_panel_navigasi_mobile(): void
    {
        $this->withoutVite();
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('aria-controls="landing-mobile-nav"', false);
        $response->assertSee('aria-expanded="false"', false);
        $response->assertSee('id="landing-mobile-nav"', false);
        $response->assertSee("toggleMobileNav('landing-mobile-nav'", false);
    }
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/ResponsiveLayoutTest.php`
Expected: FAIL karena `aria-controls="landing-mobile-nav"` tidak ditemukan.

- [ ] **Step 3: Tambah `toggleMobileNav` di `resources/js/app.js`**

Sisipkan setelah `window.toggleFaq`:

```js
window.toggleMobileNav = function (id, button) {
    const panel = document.getElementById(id);
    if (!panel) return;

    const willOpen = panel.classList.contains("hidden");
    panel.classList.toggle("hidden", !willOpen);
    button?.setAttribute("aria-expanded", String(willOpen));

    const icon = button?.querySelector(".material-symbols-outlined");
    if (icon) icon.textContent = willOpen ? "close" : "menu";
};
```

- [ ] **Step 4: Tambah tombol hamburger + panel di header landing**

Di `resources/views/partials/landing/header.blade.php`, di dalam `<div class="flex items-center gap-3">` (sebelum link login):

```blade
<button
    class="xl:hidden inline-flex h-10 w-10 items-center justify-center rounded-full text-text-primary transition-colors hover:bg-surface-container-low"
    type="button"
    aria-controls="landing-mobile-nav"
    aria-expanded="false"
    aria-label="Buka menu navigasi"
    onclick="toggleMobileNav('landing-mobile-nav', this)">
    <span class="material-symbols-outlined text-[22px]">menu</span>
</button>
```

Lalu setelah `</div>` pembungkus `h-16` (masih di dalam `<header>`):

```blade
<nav
    class="hidden xl:hidden border-t border-border-subtle bg-surface px-4 py-3 shadow-lg"
    id="landing-mobile-nav"
    aria-label="Navigasi mobile">
    <div class="flex flex-col gap-1 font-label-lg text-label-lg">
        <x-nav-link href="{{ route('beranda') }}" :active="request()->routeIs('beranda', 'home')">Beranda</x-nav-link>
        <x-nav-link href="{{ route('alur-pemesanan') }}" :active="request()->routeIs('alur-pemesanan')">Alur Pemesanan</x-nav-link>
        <x-nav-link href="{{ route('ketentuan-cod') }}" :active="request()->routeIs('ketentuan-cod')">Ketentuan COD</x-nav-link>
        <x-nav-link href="{{ route('orders.lookup') }}" :active="request()->routeIs('orders.lookup')">Cek Status Tiket</x-nav-link>
    </div>
    <a class="mt-3 inline-flex w-full items-center justify-center rounded-full bg-text-primary px-5 py-2.5 font-label-lg text-label-lg text-surface sm:hidden"
        href="/login">Pesan Sekarang / Login</a>
</nav>
```

- [ ] **Step 5: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/ResponsiveLayoutTest.php`
Expected: PASS.

- [ ] **Step 6: Cek manual di browser**

Buka `/` di lebar 360px: tombol hamburger tampil, panel terbuka/tertutup, `aria-expanded` berubah, ikon berganti `close`. Di 1280px tombol hilang dan nav desktop tetap tampil.

---

### Task 2: Nav mobile + target sentuh header user

**Files:**
- Modify: `resources/views/partials/user/header.blade.php`
- Modify: `tests/Feature/UserLayoutTest.php`

**Interfaces:**
- Consumes: `window.toggleMobileNav(id, button)` dari Task 1.
- Produces: markup `#user-mobile-nav` + tombol `aria-controls="user-mobile-nav"`.

- [ ] **Step 1: Tulis tes gagal**

Tambahkan ke `tests/Feature/UserLayoutTest.php`:

```php
public function test_user_header_punya_tombol_dan_panel_navigasi_mobile(): void
{
    $this->withoutVite();
    $this->seed(PaperTypeSeeder::class);
    $response = $this->get('/detail-produk');

    $response->assertOk();
    $response->assertSee('aria-controls="user-mobile-nav"', false);
    $response->assertSee('id="user-mobile-nav"', false);
    $response->assertSee("toggleMobileNav('user-mobile-nav'", false);
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/UserLayoutTest.php`
Expected: FAIL karena `aria-controls="user-mobile-nav"` tidak ditemukan.

- [ ] **Step 3: Perbesar target sentuh tombol ikon**

Di `resources/views/partials/user/header.blade.php`, ubah tombol cart dari `h-9 w-9` menjadi `h-10 w-10` (badge tetap `-right-1 -top-1`).

- [ ] **Step 4: Tambah hamburger + panel**

Di dalam `<div class="flex shrink-0 items-center gap-2">`, setelah link profil:

```blade
<button
    class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-full border border-border-subtle bg-surface-card text-text-primary transition-colors hover:bg-surface-container-low"
    type="button"
    aria-controls="user-mobile-nav"
    aria-expanded="false"
    aria-label="Buka menu navigasi"
    onclick="toggleMobileNav('user-mobile-nav', this)">
    <span class="material-symbols-outlined text-[22px]">menu</span>
</button>
```

Setelah `</div>` pembungkus header (masih di dalam `<header>`):

```blade
<nav
    class="hidden md:hidden border-t border-border-subtle bg-surface-card px-4 py-3 text-xs font-semibold"
    id="user-mobile-nav"
    aria-label="Navigasi user mobile">
    <div class="flex flex-col gap-1">
        <x-nav-link class="w-full" :href="route('katalog-produk')" :active="request()->routeIs('katalog-produk*')">Produk</x-nav-link>
        <x-nav-link class="w-full" :href="route('riwayat-pesanan')" :active="request()->routeIs('riwayat-pesanan*')">Riwayat Pesanan</x-nav-link>
        <x-nav-link class="w-full" :href="route('profile')" :active="request()->routeIs('profile*')">Profil</x-nav-link>
    </div>
</nav>
```

Catatan: ketiga route butuh login; perilakunya sama dengan nav desktop (redirect ke login).

- [ ] **Step 5: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/UserLayoutTest.php`
Expected: PASS, termasuk tes lama `test_user_page_uses_separate_user_header_and_footer`.

- [ ] **Step 6: Cek manual**

Di 360px: hamburger tampil dan panel terbuka/tertutup; cart/akun tetap ≥40px. Di 768px ke atas hamburger hilang.

---

### Task 3: Checkout mobile (sticky & stepper)

**Files:**
- Modify: `resources/views/user/checkout/index.blade.php`
- Modify: `tests/Feature/CheckoutViewTest.php`

**Interfaces:**
- Produces: kelas `lg:sticky lg:top-28` pada kolom ringkasan; stepper `max-w-full overflow-x-auto` dengan item `shrink-0 whitespace-nowrap`.

- [ ] **Step 1: Tulis tes gagal**

Tambahkan ke `tests/Feature/CheckoutViewTest.php`:

```php
public function test_ringkasan_checkout_hanya_sticky_di_desktop(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $response = $this->get('/checkout');

    $response->assertOk();
    $response->assertSee('lg:sticky lg:top-28', false);
    $response->assertDontSee('gap-space-md sticky top-28', false);
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/CheckoutViewTest.php --filter=sticky`
Expected: FAIL karena masih `sticky top-28` tanpa prefix `lg:`.

- [ ] **Step 3: Ubah sticky jadi desktop-only**

Di `resources/views/user/checkout/index.blade.php` baris kolom ringkasan (sekitar baris 274), ubah:

```blade
class="lg:col-span-5 xl:col-span-4 flex flex-col gap-space-md sticky top-28"
```

menjadi:

```blade
class="lg:col-span-5 xl:col-span-4 flex flex-col gap-space-md lg:sticky lg:top-28"
```

- [ ] **Step 4: Buat stepper bisa di-scroll di layar kecil**

Pada pembungkus stepper (sekitar baris 19–20), ubah kelas menjadi:

```blade
class="flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-full border border-border-subtle self-start md:self-center max-w-full overflow-x-auto"
```

Tambahkan `shrink-0 whitespace-nowrap` pada ketiga `<div class="flex items-center gap-1 ...">` langkah (1. Paket Terpilih, 2. Data & Ambil, 3. Konfirmasi).

- [ ] **Step 5: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/CheckoutViewTest.php`
Expected: PASS semua.

- [ ] **Step 6: Cek manual**

Di 360px: ringkasan tidak menempel saat scroll; stepper bisa digeser tanpa menembus layar. Di 1280px: ringkasan tetap sticky saat scroll form.

---

### Task 4: Landing bebas overflow horizontal

**Files:**
- Modify: `resources/views/layouts/landing.blade.php`
- Modify: `resources/views/partials/landing/alur-pemesanan/hero.blade.php`

**Interfaces:**
- Produces: `<main class="... overflow-x-clip">` sebagai pengaman dekorasi; tidak mengubah perilaku sticky/scroll karena `overflow-x: clip` bukan scroll container.

- [ ] **Step 1: Tambah pengaman clip di layout**

Di `resources/views/layouts/landing.blade.php`:

```blade
<main class="w-full pt-16 bg-surface flex-1 overflow-x-clip">
```

- [ ] **Step 2: Clip glow hero alur-pemesanan secara lokal**

Di `resources/views/partials/landing/alur-pemesanan/hero.blade.php`, container pembungkus glow (baris 2–4) diberi `overflow-hidden`:

```blade
<div class="relative w-full max-w-7xl mx-auto px-6 lg:px-12 pt-8 pb-12 overflow-hidden">
```

- [ ] **Step 3: Cek overflow semua halaman landing**

Jalankan app (`php artisan serve` + `npm run dev`), buka tiap halaman di 360px, lalu di DevTools Console:

```js
document.documentElement.scrollWidth <= document.documentElement.clientWidth
```

Halaman: `/`, `/alur-pemesanan`, `/ketentuan-cod`, `/cek-status-tiket`.
Expected: `true` di semua halaman. Jika `false`, cari elemen pelakunya:

```js
[...document.querySelectorAll('*')].filter(el => el.getBoundingClientRect().right > innerWidth + 1).map(el => el.outerHTML.slice(0, 120))
```

lalu beri `overflow-x-auto` (untuk konten seperti tabel) atau `overflow-hidden` (untuk dekorasi) pada pembungkus terdekatnya.

- [ ] **Step 4: Cek desktop tidak berubah**

Di 1280px, glow dan layout hero alur-pemesanan tetap tampil seperti sebelumnya (hanya ter-clip, tidak berubah posisi).

---

### Task 5: Rapikan halaman user (detail produk & riwayat)

**Files:**
- Modify: `resources/views/user/detail-produk/index.blade.php`
- Modify: `resources/views/user/riwayat-pesanan/index.blade.php`

**Interfaces:**
- Produces: grid badge detail produk 2 kolom di HP; kode pesanan riwayat tidak menembus kartu.

- [ ] **Step 1: Grid badge detail produk**

Di `resources/views/user/detail-produk/index.blade.php` (sekitar baris 71), ubah:

```blade
<div class="grid grid-cols-3 gap-2 pt-2">
```

menjadi:

```blade
<div class="grid grid-cols-2 gap-2 pt-2 sm:grid-cols-3">
```

- [ ] **Step 2: Cegah kode pesanan menembus kartu riwayat**

Di `resources/views/user/riwayat-pesanan/index.blade.php` (sekitar baris 81–83), beri `min-w-0` pada `<div>` pembungkus kode & tanggal, dan `break-all` pada span kode:

```blade
<div class="min-w-0">
    <span class="font-headline-sm text-headline-sm font-bold text-text-primary font-mono break-all">{{ $order->code }}</span>
```

- [ ] **Step 3: Cek manual**

Di 360px: dua badge detail produk tidak terjepit; kartu riwayat dengan kode panjang tidak melebarkan layar. Di 640px ke atas badge kembali 3 kolom.

---

### Task 6: Verifikasi akhir

**Files:** Tidak ada perubahan file (hanya verifikasi).

- [ ] **Step 1: Build frontend**

Run: `npm run build`
Expected: sukses tanpa error Vite/Tailwind.

- [ ] **Step 2: Seluruh test suite**

Run: `composer test`
Expected: semua test PASS.

- [ ] **Step 3: Format PHP**

Run: `vendor/bin/pint --test tests/Feature/ResponsiveLayoutTest.php tests/Feature/UserLayoutTest.php tests/Feature/CheckoutViewTest.php`
Expected: tidak ada perubahan yang diminta.

- [ ] **Step 4: Matriks manual**

Untuk setiap lebar **360px, 390px, 768px, 1280px**, buka: `/`, `/alur-pemesanan`, `/ketentuan-cod`, `/cek-status-tiket`, `/detail-produk`, `/checkout`, serta `/katalog-produk`, `/riwayat-pesanan`, `/profile` (login dulu).

Checklist per halaman:
- Tidak ada scroll horizontal (`scrollWidth <= clientWidth`).
- Nav bisa dibuka/ditutup di bawah breakpoint (`xl` untuk landing, `md` untuk user).
- Tombol/tautan utama bisa ditekan tanpa salah tekan (≥40px).
- Teks tidak terpotong/tertumpuk.
