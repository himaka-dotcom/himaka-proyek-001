# Memindahkan JavaScript Stok Barang ke File Eksternal — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pindahkan seluruh JavaScript di `resources/views/admin/stok/index.blade.php` (blok `<script>` + semua atribut `onclick`/`onchange`/`oninput`) ke `resources/js/admin/stok.js`, dimuat lewat Vite, dengan **nol JavaScript tersisa di Blade** dan perilaku UI tidak berubah.

**Architecture:** Modul ES baru `resources/js/admin/stok.js`, dimuat hanya di halaman ini via `@push('scripts')` + `@vite('resources/js/admin/stok.js')` (layout `layouts.dashboard` sudah punya `@stack('scripts')` di akhir body; `@vite` di layout memuat `resources/js/portal.js` secara global). Event handler inline diganti `addEventListener`, data dipindah ke atribut `data-*`. Modul tidak membuat global `window.*`. Logika murni inti (`computePreview`) dipisah agar bisa diuji `node --test` tanpa DOM.

**Tech Stack:** Laravel 13 / Blade, Vite 8 + laravel-vite-plugin (`@vite`, input array di `vite.config.js`), vanilla JS (ES module, `"type": "module"`), `node --test` (bawaan Node 22, tanpa dependency baru). Tidak ada test runner JS yang sudah ada.

**Spec:** Permintaan user: "buat plan untuk memindahkan javascript pada @resources/views/admin/stok/index.blade.php". File aktual di disk = `resources/views/admin/stok/index.blade.php`, 911 baris, `@extends('layouts.dashboard')`, `@endsection` di baris ~845 lalu `@push('scripts')` di ~847, `@stack('scripts')` di layout. (AGENTS.md bilang proyek frontend-only, tapi view admin sudah ada di disk; tidak relevan untuk plan ini.)

## Global Constraints

- Laravel 13 / PHP ^8.3; Tailwind v4; tidak ada framework JS.
- Vite input admin = `resources/js/portal.js` + `resources/css/portal.css` di `layouts.dashboard`; Vite `input` array di `vite.config.js` harus menyertakan file baru.
- `.npmrc` `ignore-scripts=true` → `npm install` tidak build; `npm run build` dijalankan eksplisit.
- `.npmrc`/package.json `"type": "module"`; `@push`/`@stack` Blade sudah ada.
- `vendor/bin/pint` hanya PHP; tidak ada linter JS.
- **Jangan ubah backend/route/migration.** Tidak ada penyimpanan data: `saveStockAdjustment()` saat ini hanya `alert(...)`, `adjustmentNotes` dibaca tapi tidak dipakai, `let activeCurrentStock=200 / activeNeededStock=650` nilai awal; **ponytail: jangan tambah fitur, jangan perbaiki bug UI tanpa diminta.**
- Pertahankan string UI Indonesia verbatim, kelas Tailwind verbatim, IDs verbatim (`stockModal`, `modalItemName`, `modalCurrentStock`, `modalNeededStock`, `previewBefore`, `previewAfter`, `previewStatus`, `adjustment_type`, `adjustmentAmount`, `adjustmentNotes`, `slide-over-title`).
- Satu file baru + dua file disentuh; tidak ada abstraksi baru selain `computePreview` + `initStockModal`.

## Review Focus

Lima input/kondisi paling berisiko, plus pengujian yang menguncinya:

1. **Nama barang berisi `&`.** `Kartu Kendali &amp; Lembar Asistensi` (baris ~458) dan `Jilid Spiral Kawat &amp; Mika Bening` (~665). Bila inline `onclick` dipindah ke `data-name`, HTML-decoding atribut harus menghasilkan `&` di JS, dan tidak boleh ada `&amp;` di teks modal (`modalItemName`). → test Task 4 memeriksa nama dengan `&` utuh; jangan pakai `&` mentah di atribut.
2. **`adjustmentAmount` kosong/invalid/negatif.** Original `parseInt(...) || 0` → kosong/sampah jadi `0`; `value="500"` awal **tidak direset** saat buka modal; `type="number"` mengizinkan negatif (restok negatif mengurangi; opname negatif `afterStock<0`). → test `computePreview` Task 3: `''→0`, `NaN→0`, `amount=0`, `amount=-n`, initial `500`.
3. **Tipe `restock` vs `opname`.** `restock`: `after = current + amount`; `opname`: `after = amount` (hitung ulang pasti); fallback `'restock'` bila tak ada radio tercentang; `diff = after - needed`; `diff >= 0` → surplus hijau `bg-status-success/15 text-status-success`, `diff < 0` → defisit merah `bg-status-danger/15 text-status-danger`; batas `diff === 0` = surplus `+0`. → test `computePreview` Task 3: `diff===0`, `diff>0`, `diff<0`; plus radio default Task 4.
4. **Kuir bubbling backdrop (perilaku original!).** Original backdrop `onclick="closeStockModal()"` **juga menutup modal saat klik di dalam panel** (event bubbling); tombol X/Batal/Simpan ikut memicu backdrop (close dua kali; `saveStockAdjustment` juga `closeStockModal`). Keputusan: **konversi verbatim, pertahankan semantik original** agar ini bukan perubahan perilaku diam-diam. Jika mau, perbaikan `if (e.target === backdrop)` dilakukan sebagai PR terpisah. → smoke check Task 5: klik di dalam panel perilakunya sama dengan sebelumnya; X/Batal/Simpan tertutup.
5. **`openStockModal` tidak mengubah nilai form.** Original `calculatePreview()` dipanggil saat buka dengan `adjustmentAmount` apa adanya (awal `500`, atau sisa input sebelumnya), dan `previewBefore` diisi `current + ' lbr'`, `modalCurrentStock`/`modalNeededStock` sebagai teks; kondisi awal tombol `restock` tercentang tidak diubah. → test Task 4: buka modal baris kedua tidak me-reset `adjustmentAmount`, `previewAfter` dihitung dari nilai input saat ini.

(Juga dicatat: `notes` di `saveStockAdjustment` dibaca tapi tak dipakai — biarkan; `saveStockAdjustment` hanya `alert` + close; `adjustment_type` name grouping; `activeCurrentStock/activeNeededStock` modul-level.)

## File Structure

- **Create** `resources/js/admin/stok.js` — seluruh JS pindahan + wiring; **satu tanggung jawab**: interaksi stok modal halaman ini.
- **Create** `resources/js/admin/stok.test.js` — `node --test`, hanya menguji `computePreview` (fungsi murni). Tidak ada dependency baru.
- **Modify** `vite.config.js` — tambah `resources/js/admin/stok.js` ke `laravel({ input: [...] })`.
- **Modify** `resources/views/admin/stok/index.blade.php` — hapus blok `@push('scripts') <script>...</script> @endpush`; hapus 14 atribut `onclick`/`onchange`/`oninput`; tambah `data-*`; `@push('scripts') @vite('resources/js/admin/stok.js') @endpush`. Tidak menyentuh markup/kelas/string lain.
- Tidak ada perubahan `resources/js/portal.js`, `resources/js/app.js`, `layouts/dashboard.blade.php`, route, PHP.

**JS mana yang dipindahkan (inventaris lengkap, 14 situs + 1 blok):**
- `<script>` lines ~848-910: `let activeCurrentStock=200`, `let activeNeededStock=650`, `openStockModal`, `closeStockModal`, `calculatePreview`, `saveStockAdjustment` → verbatim.
- `onclick="openStockModal('Kertas Graf A4 Presisi', 200, 650)"` (header ~30 **dan** baris ~320) + baris 389 `('Kertas Kop Himpunan A4', 800, 480)` + ~458 `('Kartu Kendali &amp; Lembar Asistensi', 100, 120)` + ~527 `('Map Kancing Plastik Lab (Biru)', 80, 48)` + ~596 `('Kertas Kalkir Presisi A3', 150, 0)` + ~665 `('Jilid Spiral Kawat &amp; Mika Bening', 45, 18)`.
- `onclick="closeStockModal()"`: backdrop ~701, X ~721, Batal ~832. `onclick="saveStockAdjustment()"` ~837.
- `onchange="calculatePreview()"` ×2 radio ~749/761; `oninput="calculatePreview()"` `adjustmentAmount` ~779.

---

## Task 1: Baseline verify (sebelum menyentuh apa pun)

**Files:** tidak ada perubahan.
**Interfaces:** Consumes nothing; Produces baseline hijau.

- [ ] **Step 1: Catat working tree & jalankan build baseline**

Run: `git status --porcelain` (catat perubahan user yang sudah ada — jangan reset/overwrite; file target sudah berisi reformat indentasi user!)
Run: `npm run build` → PASS, `dist/` terbentuk. **Jangan commit `dist/`.**

- [ ] **Step 2: Baseline test & lint**

Run: `composer test` → PASS.
Run: `vendor/bin/pint --test` → PASS (catat kegagalan pre-existing bila ada; lihat gotcha AGENTS.md re unused import `BerandaController`; jangan "fix" di plan ini kecuali sudah rusak).

- [ ] **Step 3: Catat nomor baris aktual** untuk edit (file user sedang di-reformat; baris di atas bersifat pendekatan; verifikasi dengan `grep -nE 'onclick=|onchange=|oninput=|<script'`).

---

## Task 2: Buat `resources/js/admin/stok.js` (pindahkan verbatim + wiring)

**Files:**
- Create: `resources/js/admin/stok.js`

**Interfaces:**
- Produces: `export function computePreview(currentStock, neededStock, type, amount): { afterStock: number, diff: number, fulfilled: boolean }` (konsumsi Task 3; DOM-free).
- Produces: `export function initStockModal(root?: Document|HTMLElement): void` (konsumsi hanya auto-init di bawah; idempotent).
- Consumes: IDs/names verbatim dari Blade (Task 4 menambah `data-*`, tidak mengubah ID).

- [ ] **Step 1: Buat modul** dengan fungsi `openStockModal`, `closeStockModal`, `calculatePreview`, `saveStockAdjustment` **body verbatim** dari `<script>` original; tetapkan `activeCurrentStock/activeNeededStock` modul-level; jangan `window.*`.
- [ ] **Step 2: Ekstrak `computePreview` murni.** Pindahkan cabang asli verbatim ke fungsi murni, `calculatePreview()` memanggilnya untuk lalu melakukan DOM update; `amount` tetap `parseInt(raw) || 0` di caller (keputusan Task 4 vs `computePreview` menerima number — kirim angka sudah-parse).

  ```js
  export function computePreview(currentStock, neededStock, type, amount) {
      const afterStock = type === 'restock' ? currentStock + amount : amount; // 'opname' exact count
      const diff = afterStock - neededStock;
      return { afterStock, diff, fulfilled: diff >= 0 };
  }
  ```

- [ ] **Step 3: `initStockModal(root = document)`.** Auto-`init` hanya `if (typeof document !== 'undefined' && document.getElementById('stockModal'))`. Wiring di Task 4.
- [ ] **Step 4: Verifikasi sintaks** Run: `node --check resources/js/admin/stok.js`. Expected: no output. **Belum** edit Blade/Vite.

---

## Task 3: Test `computePreview` dengan `node --test`

**Files:**
- Create: `resources/js/admin/stok.test.js`
**Interfaces:** Consumes `computePreview` dari Task 2 (import `./stok.js`; pastikan auto-init **tidak** jalan di Node: guard `typeof document`).

- [ ] **Step 1: Tulis test murni** `node:test` + `node:assert/strict`, tanpa DOM:

  ```js
  import { test } from 'node:test';
  import assert from 'node:assert/strict';
  import { computePreview } from './stok.js';

  // restok menambah; opname mengganti; fallback hanya di caller
  test('restock menambah stok', () => assert.deepEqual(computePreview(200, 650, 'restock', 500), { afterStock: 700, diff: 50, fulfilled: true }));
  test('opname mengganti stok pasti', () => assert.deepEqual(computePreview(200, 650, 'opname', 100), { afterStock: 100, diff: -550, fulfilled: false }));
  test('amount 0 → tidak berubah', () => assert.deepEqual(computePreview(200, 650, 'restock', 0), { afterStock: 200, diff: -450, fulfilled: false }));
  test('restock negatif mengurangi', () => assert.equal(computePreview(200, 650, 'restock', -50).afterStock, 150));
  test('opname negatif → afterStock negatif', () => assert.equal(computePreview(200, 650, 'opname', -10).afterStock, -10));
  test('diff === 0 → fulfilled (Surplus +0)', () => assert.deepEqual(computePreview(200, 650, 'restock', 450), { afterStock: 650, diff: 0, fulfilled: true }));
  test('opname initial 500 parity dengan original', () => assert.equal(computePreview(800, 480, 'restock', 500).afterStock, 1300)); // contoh baris Kertas Kop
  ```

  (`parseInt(raw)||0` untuk `''`/sampah **tidak** di `computePreview`; diuji di Task 4 smoke. Jika implementer memilih `computePreview` menerima raw string, pindahkan `parseInt||0` ke dalamnya — konsisten Task 2 Step 2.)
- [ ] **Step 2: Run** `node --test resources/js/admin/stok.test.js`. Expected: all pass. **Jangan** tambah vitest/jest.

---

## Task 4: Bersihkan Blade + wiring event listener + Vite

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Modify: `vite.config.js:9`
- Consumes: `initStockModal` Task 2.
**Skipped (ponytail):** tidak menyentuh string/kelas/markup selain atribut JS.

- [ ] **Step 1: `openStockModal` sites (7).** Ganti `onclick="openStockModal('NAMA', C, K)"` → `data-action="adjust-stock" data-name="NAMA" data-current="C" data-needed="K"`. NAMA `Kartu Kendali &amp;...`/`Jilid Spiral...&amp;...` pakai `&amp;` di HTML (decode → `&` di JS); hindari `&` mentah.
- [ ] **Step 2: close/save.** Backdrop: `onclick="closeStockModal()"` → `data-action="close-stock-modal"`. X/Batal → `data-action="close-stock-modal"`. Simpan → `data-action="save-stock"`. (Pertahankan semantik bubbling original; lihat Review Focus #4.)
- [ ] **Step 3: preview triggers.** Radio `adjustment_type`: hapus `onchange`; `adjustmentAmount`: hapus `oninput`. Wiring di JS:

  ```js
  root.querySelectorAll('input[name="adjustment_type"]').forEach((el) => el.addEventListener('change', calculatePreview));
  root.querySelector('#adjustmentAmount')?.addEventListener('input', calculatePreview);
  ```

  `calculatePreview` tetap `typeElem ? typeElem.value : 'restock'` + `parseInt(...) || 0`.
- [ ] **Step 4: handler delegation.** Satu listener klik (atau binding per elemen); `closeStockModal` backdrop pakai elemen backdrop langsung agar semantik Review Focus #4 identik. `saveStockAdjustment` body verbatim (`notes` dibiarkan, `alert(...)`, `closeStockModal()`).
- [ ] **Step 5: hapus `<script>` + `@push`.** Hapus `@push('scripts') <script>...</script> @endpush` (lines ~847-911). Tambah di tempatnya (atau di dalam `@section`, pilih satu; layout `@stack` di luar section):

  ```blade
  @push('scripts')
      @vite('resources/js/admin/stok.js')
  @endpush
  ```

  `@endsection` sebelumnya tetap; jangan tinggalkan `@push` menggantung.
- [ ] **Step 6: `vite.config.js`.** Tambah `'resources/js/admin/stok.js'` ke `laravel.input`.
- [ ] **Step 7: Build** Run: `npm run build`. Expected: PASS, `dist/assets/stok-*.js` terbentuk.
- [ ] **Step 8: Konfirmasi nol JS di Blade** Run: `grep -nE 'onclick=|onchange=|oninput=|<script' resources/views/admin/stok/index.blade.php`. Expected: no output (selain `@vite`... `@vite` bukan `<script>` literal).
- [ ] **Step 9: Blade render** Run `composer test`, plus buka `/admin/stok` lokal (`composer dev`) untuk pastikan tidak ada `@push` error Blade.

---

## Task 5: Verifikasi end-to-end (manual smoke, tanpa menambah infra)

**Files:** tidak ada perubahan. (Ponytail: tidak menambah test browser.)

- [ ] **Step 1: Run** `composer test` + `vendor/bin/pint --test`. PASS.
- [ ] **Step 2: Run** `node --test resources/js/admin/stok.test.js`. PASS.
- [ ] **Step 3: `npm run build`.** PASS.
- [ ] **Step 4: Smoke `/admin/stok` di browser**, checklist:
  - header "Sesuaikan Stok Fisik" + tombol `tune` baris membuka `#stockModal`, `modalItemName` benar incl. `&` (Kartu Kendali & Lembar Asistensi; Jilid Spiral Kawat & Mika Bening); `modalCurrentStock/modalNeededStock/previewBefore`; `previewAfter` dihitung dari `adjustmentAmount` saat ini (`value=500`, tidak direset).
  - radio `restock` default; `restock` → `current+amount`; `opname` → `after=amount`; input kosong → `0`; `diff>=0` hijau + `Surplus +N`; `diff<0` merah + `Masih defisit N`.
  - tutup via X, Batal, backdrop, `closeStockModal`; `saveStockAdjustment` → `alert(...)` + close; perilaku klik-dalam-panel sama dengan sebelum pindahan (Review Focus #4).
- [ ] **Step 5: Commit** (komit hanya 4 file; **jangan** `dist/`):

  ```bash
  git add resources/js/admin/stok.js resources/js/admin/stok.test.js vite.config.js resources/views/admin/stok/index.blade.php
  git commit -m "refactor(admin/stok): pindahkan JS blade ke resources/js/admin/stok.js via Vite"
  ```

---

## Self-Review

1. **Spec coverage:** pindah `<script>` (Task 2), pindah 14 inline handler (Task 4), Vite register + `@vite` (Task 4), perilaku identik + test (Tasks 3/5), nol JS tersisa di Blade (Task 4 Step 8). Tidak ada backend. Gap: tidak ada test render Blade otomatis — dicakup `composer test` + smoke Task 5; tidak ada infra browser ditambahkan (ponytail).
2. **Step scan:** tiap step satu aksi + verifikasi; tidak ada "TBD". Keputusan tegas: delegation vs binding per-elemen (Task 4 Step 4), `computePreview` signature number (Task 2 Step 2 + catatan Task 3), preserve bubbling (Review Focus #4).
3. **Type consistency:** `computePreview(currentStock, neededStock, type, amount)` konsisten Task 2↔3; `initStockModal(root=document)`; fungsi `openStockModal/closeStockModal/calculatePreview/saveStockAdjustment` nama sama seperti original; `data-action` nilai `adjust-stock/close-stock-modal/save-stock`.
4. **Review Focus:** 5 item + test/todo masing-masing (Task 3 test `computePreview`, Task 4 smoke). Item #4 sengaja **tidak** diam-diam diperbaiki.
5. **Proportion:** ~4 task, plan tidak memuat body penuh selain satu fungsi murni + test + wiring inti.

**Skipped / YAGNI (ponytail):** tidak menambah CSP/stopPropagation fix, tidak memperbaiki quirk bubbling backdrop, tidak menghapus `notes` tak terpakai, tidak me-reset `adjustmentAmount`, tidak pakai shared `portal.js`, tidak menambah vitest, tidak menyentuh `portal.js`/`app.js`, tidak menambah test render Blade, tidak commit `dist/`. Risiko tertinggi: semantik **event bubbling backdrop** saat konversi handler (Review Focus #4) dan **HTML-decoding `&amp;`→`&`** di `data-name`; keduanya ditandai & diuji.
