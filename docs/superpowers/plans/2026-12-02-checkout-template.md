# Port template.html → user/checkout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementasikan konten `<main>` dari `template.html` ke `resources/views/user/checkout/index.blade.php` sebagai halaman checkout yang berjalan di layout proyek.

**Architecture:** View checkout sudah `@extends('layouts.user')`. Kita hanya isi `@section('content')` dengan konten `<main>` template (breadcrumb/stepper, kartu Identitas Praktikan, kartu Lokasi & Sesi Pengambilan, kartu Metode Pembayaran, kolom kanan Ringkasan Pesanan), buang `<header>`/`<footer>`/`<main>` wrapper template karena layout sudah menyediakan, dan petakan nama token Tailwind template ke token proyek di `resources/css/app.css`. Logika interaktif (toggle sesi, toggle pembayaran, simulasi submit) diporting via `@push('scripts')`. Tidak ada CDN Tailwind, tidak ada perubahan CSS shared, tidak ada route baru.

**Tech Stack:** Laravel 13 / PHP ^8.3, Blade, Tailwind CSS v4 (`@theme` di `resources/css/app.css`, Vite build), vanilla JS inline. Font Plus Jakarta Sans + Material Symbols Outlined dimuat layout `layouts.user`.

**Spec:** `template.html` (root repo; konten yang diminta pengguna). View tujuan `resources/views/user/checkout/index.blade.php`.

## Global Constraints

- Tailwind v4; token di `resources/css/app.css @theme`; pakai kelas token, jangan hardcode warna bila token ada.
- View checkout `@extends('layouts.user')`, section `content`, `title`, `description`, `@stack('scripts')`.
- Jangan tambah dependency, jangan tambah route, jangan ubah `template.html`, jangan ubah layout `layouts.user`, jangan ubah CSS shared.
- Tidak ada route yang saat ini mengarah ke `user.checkout.index`; verifikasi render tanpa menambah route.
- Bahasa Indonesia konten; pertahankan copy template verbatim.

## Pemetaan token template → token proyek (karena `layouts.user` memakai app.css, bukan CDN config template)

Template punya token sendiri; proyek TIDAK punya sebagian. Saat porting, petakan:

| Template | Proyek |
|---|---|
| `bg-canvas` | `bg-surface-canvas` (body layout sudah `bg-surface-canvas`; bisa dibiarkan) |
| `text-on-surface`, `text-text-primary` | `text-on-surface` / `text-text-primary` (keduanya ada) |
| `text-text-secondary` | `text-text-secondary` (ada) |
| `text-text-tertiary` | `text-text-muted` (tidak ada `text-text-tertiary`) |
| `text-on-primary`, `bg-on-primary`, `bg-primary`, `text-primary`, `hover:text-text-primary` | sama (ada) |
| `border-border-default` | `border-border-subtle` (tidak ada `border-default`; atau `border-border-strong`) |
| `border-border-subtle` | `border-border-subtle` (ada) |
| `bg-surface`, `bg-surface-container-low`, `bg-surface-container-lowest`, `bg-surface-variant`, `bg-surface-bright`, `hover:bg-surface-bright` | sama (ada) |
| `bg-ink-hover`, `bg-ink-hover/80`, `hover:bg-black` | `bg-text-primary`, `bg-text-primary/80`, `hover:bg-black` (tidak ada `ink-hover`) |
| `bg-brand-subtle` | `bg-primary/10` (tidak ada `brand-subtle`) |
| `bg-accent-cream` | `bg-amber-50` (tidak ada `accent-cream`) |
| `bg-accent-lavender` | `bg-primary/10` / `bg-surface-container-low` (tidak ada `accent-lavender`) |
| `bg-status-success`, `text-status-success` | sama (ada) |
| `bg-status-warning` | `bg-status-pending` (tidak ada `status-warning`; `status-pending` #F59E0B) |
| `font-body-md`, `font-body-sm`, `font-headline-sm`, `font-headline-lg`, `font-label-md`, `font-label-lg` | sama (ada) |
| `font-label-xs` | `text-xs font-medium` (tidak ada `font-label-xs`) |
| `font-display-kpi` | `text-3xl font-bold tracking-tight` (tidak ada `display-kpi`) |
| `rounded-lg`, `rounded-xl`, `rounded-full`, `rounded` | sama; CATATAN: proyek `--radius-lg` = 0.5rem, template = 2rem. Pakai `rounded-lg` gaya proyek atau `rounded-2xl` bila butuh sudut besar. |
| `px-margin-mobile`, `md:px-margin`, `gap-gutter`, `gap-space-*`, `p-space-*`, `m*-space-*`, `pt/pb/px/py-space-*`, `sm:p-space-xl`, `mt-space-md` | sama (ada di `@theme`) |
| `font-mono`, `tracking-*`, `uppercase`, `line-clamp-1`, `truncate`, `shadow-*`, `focus:shadow-[...]`, `active:scale-[0.99]`, `peer`, `sr-only`, responsive `sm:/md:/lg:/xl:` | Tailwind bawaan / utility arbitrary; tetap |

## Approaches yang dipertimbangkan

1. **Adaptasi token + pakai `layouts.user`, isi `@section('content')` saja (DIPILIH).** Perubahan minimal; tidak ada CSS baru; tidak ada CDN kedua; pakai header/footer proyek; konsisten `layouts.user`.
2. **Verbatim standalone + CDN Tailwind + config template + header/footer template.** Paling identik visual, tapi duplikat framework CSS (CDN + Vite app.css), melewati layout `layouts.user`, bertabrakan token; melanggar konvensi proyek.
3. **Verbatim + tambah token hilang ke `app.css @theme`.** Lebih identik, tapi menambah CSS shared dan tidak bisa menyamakan `rounded-lg` (proyek 0.5rem vs template 2rem); risiko efek samping landing.

## Review Focus

- `layouts.user` membungkus `<main class="w-full flex-1">`; jangan ikut salin `<main>`, `<header>`, `<footer>`, base `<style>`, CDN `<script src="https://cdn.tailwindcss.com">`, `#tailwind-config`, font `<link>`, atau `@vite` template. Bila ikut tersalin, styling pecah/dobel header.
- Nama kelas template yang TIDAK ada di `app.css` (`bg-canvas`, `border-default`, `text-text-tertiary`, `ink-hover`, `brand-subtle`, `accent-cream`, `accent-lavender`, `status-warning`, `font-label-xs`, `font-display-kpi`, `on-surface-variant` di konteks user...) diam-diam tidak di-generate Tailwind v4 → pastikan sudah dipetakan; cek output build.
- `font-label-xs`/`font-display-kpi` tidak ada di proyek → ganti utility Tailwind bawaan; jangan asumsikan muncul.
- JS template memanggil elemen yang tidak ada (`#btn-voucher`, `#voucher-input`, `#voucher-msg`) dan `window.location.href='#order-success'` tanpa target; `#order-success` tidak ada di markup. Buang kode voucher mati; pertahankan/simulasikan hanya toggle + submit sesuai template, JANGAN tambah form/route.
- `@push('scripts')` di dalam `@section('content')` agar `@stack('scripts')` di layout menerima; jangan taruh `<script>` di luar section tanpa push.
- `material-symbols-outlined` butuh font Material Symbols dimuat layout (`layouts.user` sudah memuat); icon names (mis. `progress_activity`, `arrow_forward`, `done`, `verified`, `check_circle`, `chat`, `pin_drop`, `apartment`, `account_balance_wallet`, `shopping_bag`, `chevron_right`, `person`, `badge`) harus valid.
- Konten `<img src>` eksternal `https://lh3.googleusercontent.com/...` & link `wa.me` placeholder; pertahankan, jangan unduh. Alt text di `data-alt` pada `<img>` template TIDAK sama dengan `alt`; pertahankan apa adanya atau tambah `alt`. (Honest render.)
- `rounded-lg` beda radius antara template & proyek; catat sebagai perbedaan visual yang diterima atau pakai `rounded-2xl`.

---

### Task 1: Implementasi markup konten checkout

**Files:**
- Modify: `resources/views/user/checkout/index.blade.php`

**Interfaces:**
- Consumes: `layouts.user` (`@section('content')`, `@section('title')`, `@section('description')`, `@stack('scripts')`).
- Produces: halaman Blade `user.checkout.index` yang kontennya setara template `<main>`; tidak ada fungsi/route baru.

- [ ] **Step 1: Ganti isi `resources/views/user/checkout/index.blade.php`.** Pertahankan `@extends('layouts.user')`, tambah `@section('title', 'Penyelesaian Berkas Praktikum — Checkout')`, `@section('description', ...)`, isi `@section('content') ... @endsection`. Salin konten `<main>` template (root `<div class="flex flex-col w-full">`, padding `max-w-7xl mx-auto px-margin-mobile md:px-margin py-space-lg sm:py-space-xl`, top bar breadcrumb + stepper, grid `lg:grid-cols-12`, kolom kiri `lg:col-span-7 xl:col-span-8`, kolom kanan `lg:col-span-5 xl:col-span-4 sticky top-28`, kartu 1–3 kiri, kartu Ringkasan kanan, `#session-selector`, `#payment-selector`, `#btn-submit-order`, `#pickup-notes`, `name="session_time"`, `name="payment_method"`, `id="input-wa"`, `id="input-kelas"`). Terapkan pemetaan token Tabel. Buang `<main>/<header>/<footer>`, CDN tailwind, `#tailwind-config`, font links, base `<style>`, kode voucher mati. Salin copy verbatim. JANGAN tambah route.

- [ ] **Step 2: Porting interaktif via `@push('scripts')`.** Porting blok `<script>` template: toggle `.session-card` (`shadow-[0_0_0_2px_#18181B]` aktif vs `shadow-[0_0_0_1px_rgba(229,231,235,1)]`, title `text-text-primary`/`text-text-secondary`, ikon `w-4 h-4` ... `done`), toggle `.payment-card`, dan `#btn-submit-order` simulasi (spinner `progress_activity`, `disabled`, lalu redirect `#order-success`). Pastikan kelas `text-text-tertiary` → `text-text-muted`. Buang blok voucher (`#btn-voucher`/`#voucher-input`/`#voucher-msg`) karena elemen tidak ada. `@endpush`.

- [ ] **Step 3: Verifikasi render + build.** Jalankan `php artisan view:clear`, render `view('user.checkout.index')->render()` (mis. `php artisan tinker --execute=...`) pastikan tidak ada `ViewException`/syntax Blade; `npm run build`; pastikan kelas terpetakan ikut di-generate di CSS output.

- [ ] **Step 4: Tes + lint.** `composer test`, `vendor/bin/pint --test resources/views/user/checkout/index.blade.php`. Harus hijau / tidak ada perubahan.

---

## Self-Review

- **Cakupan spec:** konten `<main>` template (identitas, lokasi & sesi, pembayaran, ringkasan, breadcrumb/stepper, tombol, JS) → Task 1 & 2. Header/footer template sengaja TIDAK diporting karena `layouts.user`. Voucher JS mati dibuang. Template `<head>`/CDN/base style sengaja tidak diporting. Tidak ada requirement route/DB → tidak ada.
- **Scan langkah:** setiap langkah satu aksi dengan hasil cek; tidak ada body kode yang wajib dibuat sendiri selain markup setara template + mapping; tidak ada "TBD".
- **Konsistensi:** id/kelas (`session-card`, `payment-card`, `btn-submit-order`, `session-selector`, `payment-selector`, `#input-wa`, `#input-kelas`, `#pickup-notes`, `session_time`, `payment_method`, `text-text-primary`, `text-text-muted`, `border-border-subtle`, `shadow-[0_0_0_2px_#18181B]`, `w-4 h-4`, `bg-ink-hover`→`bg-text-primary`) sama antara markup & JS. Catatan: JS template memakai `text-text-tertiary`; karena token diganti `text-text-muted`, pastikan selector JS ikut `text-text-muted`.
- **Review Focus:** 5 poin di atas.
- **Proporsi:** perubahan tunggal file; tidak menambah CSS; tidak ada kode baru selain markup+inline JS setara.

## Eksekusi

Setelah rencana disetujui, pilih: **Subagent-driven** (subagent + reviewer per task) atau **Native** (implementasi langsung di sesi ini). Rekomendasi **Native**: satu task kecil, file tunggal.
