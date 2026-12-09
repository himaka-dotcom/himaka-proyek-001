# Modal Pop-up Penyesuaian Stok Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Modal penyesuaian stok di halaman `/stok` tampil sebagai pop-up terpusat (bukan slide-over dari kanan), tanpa mengubah field, ID, atau perilaku simpan.

**Architecture:** Hanya satu file Blade: `resources/views/admin/stok/index.blade.php`. Wrapper slide-over (`fixed inset-y-0 right-0`) diganti container pop-up terpusat mengikuti pola modal `admin/user/index.blade.php` (`fixed inset-0 hidden items-center justify-center ... p-4`), dan toggle JS `hidden` ditambah `flex`. Form, input, ID, dan endpoint `stok.adjust` tidak berubah.

**Tech Stack:** Laravel 13 / Blade, Tailwind v4 (token & kelas yang sudah dipakai), vanilla JS inline.

**Spec:** Permintaan user: "ubah modal edit menjadi modal pop up" pada `resources/views/admin/stok/index.blade.php`.

## Global Constraints

- Hanya ubah `resources/views/admin/stok/index.blade.php`; jangan sentuh route/controller/request/PHP.
- Pertahankan semua ID yang dipakai JS: `stockModal`, `stockAdjustForm`, `modalPaperTypeId`, `modalItemName`, `modalCurrentStock`, `modalNeededStock`, `previewBefore`, `previewAfter`, `previewStatus`, `adjustmentAmount`, `adjustmentNotes`.
- Pertahankan field form (`paper_type_id`, `type`, `amount`, `note`), `@csrf`, dan `action="{{ route('stok.adjust') }}"`.
- Teks UI berbahasa Indonesia; kelas Tailwind pakai token yang sudah ada (mis. `bg-surface`, `bg-text-primary/40`, `rounded-3xl`, `p-space-xl`).
- Ikuti pola pop-up yang sudah ada di `resources/views/admin/user/index.blade.php:439-442` dan `resources/views/user/checkout/modals.blade.php:29`.
- Tanpa dependency baru, tanpa test JS baru.

## Review Focus

1. **Klik di dalam form tidak boleh menutup modal.** `onclick` ditaruh di container luar dengan guard `if (event.target === this)`; input, radio, textarea, tombol X/Batal tidak boleh memicu close.
2. **Toggle `hidden` + `flex`.** Container memakai `items-center justify-center` yang hanya bekerja saat `display:flex`; open harus `remove('hidden')` + `add('flex')`, close sebaliknya.
3. **Reopen karena validasi gagal.** `openStockModal(...)` di blok `@if ($errors->any() && old('paper_type_id'))` harus tetap menampilkan pop-up (bukan block tanpa flex) dengan nilai `old()` utuh.
4. **Konten panjang di layar pendek.** `max-h-[90vh]` + body `overflow-y-auto` harus membuat area isi scroll sementara header dan footer (tombol simpan) tetap terlihat.
5. **Layar kecil.** `w-full max-w-lg` + `p-4` harus menyisakan margin; form tidak keluar viewport horizontal.

---

### Task 1: Ubah slide-over menjadi pop-up terpusat

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php` (markup ~271-278, ~290, ~416-418; script ~428-445)

**Interfaces:**
- Consumes: `$paperTypes`, `$kpi`, route `stok.adjust` (tidak berubah).
- Produces: `#stockModal` berperilaku sebagai dialog pop-up; `openStockModal(data)` / `closeStockModal()` tetap nama dan signature yang sama.

- [ ] **Step 1: Baseline**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: PASS (semua tes halaman stok).

Run: `git status --porcelain` dan catat perubahan user yang sudah ada; jangan reset/commit file yang tidak terkait.

- [ ] **Step 2: Ganti wrapper modal**

Di `resources/views/admin/stok/index.blade.php`, ganti:

```blade
<!-- Slide-Over Modal Penyesuaian Stok Manual -->
<div aria-labelledby="slide-over-title" aria-modal="true" class="fixed inset-0 z-50 overflow-hidden hidden"
    id="stockModal" role="dialog">
    <!-- Backdrop Blur -->
    <div class="fixed inset-0 bg-text-primary/40 backdrop-blur-sm transition-opacity" onclick="closeStockModal()">
    </div>
    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
        <form class="w-screen max-w-md bg-surface shadow-2xl flex flex-col justify-between" id="stockAdjustForm"
            method="POST" action="{{ route('stok.adjust') }}">
```

dengan:

```blade
<!-- Modal Pop-up Penyesuaian Stok Manual -->
<div aria-labelledby="stockModalTitle" aria-modal="true"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4"
    id="stockModal" onclick="if (event.target === this) closeStockModal()" role="dialog">
    <form class="w-full max-w-lg max-h-[90vh] bg-surface rounded-3xl shadow-2xl flex flex-col overflow-hidden"
        id="stockAdjustForm" method="POST" action="{{ route('stok.adjust') }}">
```

Lalu hapus dua penutup wrapper lama sehingga akhir modal menjadi:

```blade
        </form>
    </div>
```

(Isi form di antaranya tidak diubah; indentasi isi tidak dipaksa dirapikan agar diff tetap kecil.)

- [ ] **Step 3: Ganti id judul**

`id="slide-over-title"` → `id="stockModalTitle"` pada `<h3>` (agar cocok dengan `aria-labelledby`).

- [ ] **Step 4: Sesuaikan toggle JS**

```js
function openStockModal(data) {
    // ... baris yang sudah ada ...
    stockModal.classList.remove('hidden');
    stockModal.classList.add('flex');
}

function closeStockModal() {
    stockModal.classList.add('hidden');
    stockModal.classList.remove('flex');
}
```

- [ ] **Step 5: Verifikasi statis**

Run: `grep -nE 'slide-over|inset-y-0|right-0|pl-10' resources/views/admin/stok/index.blade.php`
Expected: tidak ada output.

Run: `grep -n "classList" resources/views/admin/stok/index.blade.php`
Expected: empat baris (`remove('hidden')`, `add('flex')`, `add('hidden')`, `remove('flex')`).

- [ ] **Step 6: Tes + build**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: PASS.

Run: `npm run build`
Expected: PASS.

- [ ] **Step 7: Smoke manual di browser (`/stok` sebagai admin)**

- Klik tombol `tune` pada satu baris → pop-up muncul terpusat dengan nama, stok, dan beban cetak benar.
- Isi jumlah + ganti tipe radio → pratinjau berubah.
- Klik area form/isi → modal tidak tertutup; klik backdrop → tertutup; X dan Batal → tertutup.
- Submit `restock` dengan jumlah 0 → validasi gagal dan pop-up terbuka lagi dengan nilai `old()`.
- Perkecil tinggi/lebar jendela → isi modal bisa di-scroll, footer simpan tetap terlihat, tidak ada scroll horizontal.

- [ ] **Step 8: Commit**

```bash
git add resources/views/admin/stok/index.blade.php
git commit -m "style(admin/stok): ubah slide-over penyesuaian stok menjadi modal pop-up"
```

---

## Self-Review

1. **Spec coverage:** wrapper slide-over → pop-up (Task 1 Step 2), toggle tampil (Step 4), id/aria (Step 3), bukti tidak ada sisa slide-over (Step 5), regresi (Step 6-7).
2. **Step scan:** setiap step satu aksi dengan hasil yang bisa dicek; tidak ada "TBD".
3. **Type consistency:** nama fungsi dan ID yang dipakai JS tidak berubah; hanya `slide-over-title` → `stockModalTitle` yang tidak direferensikan JS.
4. **Review Focus:** #1 diuji smoke Step 7; #2 diverifikasi Step 5-7; #3 smoke Step 7; #4-#5 smoke Step 7.
5. **Proportion:** satu task, satu file, tanpa backend/test baru.

**Skipped / YAGNI (ponytail):** tidak mengunci scroll body di belakang modal, tidak menambah tombol Escape, tidak menambah animasi transisi, tidak menambah test otomatis untuk kelas CSS (brittle), tidak menyentuh backend.
