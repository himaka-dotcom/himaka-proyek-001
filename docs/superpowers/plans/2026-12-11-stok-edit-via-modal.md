# Stok: Tabel Tampilan Saja + Edit Produk lewat Modal — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tabel `/stok` hanya menampilkan data (tanpa input inline); setiap baris punya tombol **Edit** yang membuka modal pop-up berisi semua field, dan modal itu menyimpan satu baris lewat endpoint batch yang sudah ada.

**Architecture:** Modal edit baru di `resources/views/admin/stok/modals.blade.php` memakai form `POST` ke `stok.paper-types.batch-update` dengan payload satu baris `rows[0][...]` (id, stock_before, name, course, specification, description, price, unit, stock, is_active, image) + `stock_note`. Data baris dikirim ke tombol Edit sebagai atribut `data-paper-type` (JSON ter-escape HTML); JavaScript mengisi form saat modal dibuka. Tidak ada perubahan controller, request, route, atau migrasi.

**Tech Stack:** Laravel 13 / PHP 8.3, Blade, Tailwind v4, PHPUnit feature tests.

**Spec:** Permintaan user 2026-12-11: "edit data di modal pop up kayak tambah produk"; tabel cukup "tampilan saja". Tidak ada dokumen spec terpisah.

## Global Constraints

- **Tanpa perubahan backend**: reuse `POST /stok/paper-type/batch` (`stok.paper-types.batch-update`), `UpdatePaperTypesBatchRequest`, `StokController@updateBatch`, `StockAdmin`.
- Tabel jadi read-only untuk semua role; tidak ada input edit di tabel.
- Hanya role `canManageOperations()` (`super_admin`, `admin`, `secretary`) yang melihat tombol Tambah/Edit/Hapus dan modal; `treasurer` hanya melihat data.
- Modal Tambah Produk, alur hapus, `stok.adjust`, KPI, dan footer tabel tidak berubah perilakunya.
- Tanpa dependency baru, tanpa migrasi, tanpa file JS/Vite baru; JavaScript tetap inline di `@push('scripts')` seperti sekarang.
- Teks UI berbahasa Indonesia, mengikuti gaya file sekitar.
- **Tidak ada commit**: working tree berisi perubahan user yang belum di-commit; user yang akan commit.
- Jangan menyentuh file di luar daftar Files tiap task.

## Review Focus

1. **Reopen setelah validasi gagal.** Submit modal edit yang invalid harus kembali membuka modal edit dengan `old()` values (termasuk harga invalid), bukan modal Tambah Produk. File input tidak bisa di-repopulate browser; tampilkan gambar produk saat ini.
2. **`stock_before` adalah snapshot, bukan nilai baru.** `rows[0][stock_before]` harus berisi stok saat halaman dimuat. Kalau user mengubah stok, `rows[0][stock]` berubah dan `StockAdmin::adjust` mencatat mutasi; kalau stok sudah berubah di tab lain, simpan ditolak (guard yang sudah ada).
3. **Escaping JSON di atribut.** Nama/deskripsi bisa berisi `"`, `'`, `&`, `<`, atau baris baru. `data-paper-type="{{ json_encode([...]) }}"` harus tetap valid HTML dan `JSON.parse(trigger.dataset.paperType)` harus menghasilkan objek yang benar.
4. **`is_active` hidden + checkbox.** Unchecked harus tetap mengirim `0`; JS harus mengubah checkbox, bukan hidden input.
5. **Role dan data kosong.** `treasurer` tidak boleh menerima markup modal/route batch; produk tanpa gambar harus menampilkan fallback ikon, bukan `<img src="">`.

---

### Task 1: Tabel tampilan saja + modal edit + prefill

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Modify: `resources/views/admin/stok/modals.blade.php`
- Modify: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: `$paperTypes` (Collection<PaperType>), `$canManage`, `$kpi`.
- Produces: DOM `editPaperTypeModal`, `editPaperTypeForm`, `editPaperTypeImagePreview`, `editPaperTypeImageFallback`; JS `openEditPaperTypeModal(id, reset = true)`, `closeEditPaperTypeModal()`; atribut tombol `data-paper-type-id`, `data-paper-type` (JSON).

- [ ] **Step 1: Tulis tes gagal**

Di `tests/Feature/StokPageTest.php`, ganti `test_tabel_menampilkan_input_inline_dan_satu_tombol_simpan` dengan:

```php
public function test_tabel_hanya_menampilkan_data_dan_modal_edit_menyimpan_semua_field(): void
{
    $paper = $this->paper([
        'name' => 'Kertas Uji Tabel',
        'course' => 'Praktikum Tabel',
        'price' => 1234,
        'unit' => 'lembar',
        'stock' => 9,
        'is_active' => true,
    ]);

    $html = $this->actingAs(User::factory()->admin()->create())
        ->get('/stok')
        ->assertOk()
        ->assertSee('Kertas Uji Tabel')
        ->assertSee('Praktikum Tabel')
        ->assertSee('Rp 1.234')
        ->assertSee('9 lembar')
        ->assertSee('Aktif')
        ->assertSee('data-paper-type-id="'.$paper->id.'"', false)
        ->assertSee('data-paper-type="{&quot;id&quot;:'.$paper->id, false)
        ->assertSee('onclick="openEditPaperTypeModal('.$paper->id.')"', false)
        ->assertSee('id="editPaperTypeModal"', false)
        ->assertSee('id="editPaperTypeForm"', false)
        ->assertSee('action="'.route('stok.paper-types.batch-update').'"', false)
        ->assertSee('name="rows[0][id]"', false)
        ->assertSee('name="rows[0][stock_before]"', false)
        ->assertSee('name="rows[0][name]"', false)
        ->assertSee('name="rows[0][course]"', false)
        ->assertSee('name="rows[0][specification]"', false)
        ->assertSee('name="rows[0][description]"', false)
        ->assertSee('name="rows[0][price]"', false)
        ->assertSee('name="rows[0][unit]"', false)
        ->assertSee('name="rows[0][stock]"', false)
        ->assertSee('name="rows[0][is_active]"', false)
        ->assertSee('name="rows[0][image]"', false)
        ->assertSee('name="stock_note"', false)
        ->assertSee('Simpan Perubahan')
        ->assertDontSee('Simpan Harga')
        ->assertDontSee('Simpan Perubahan Stok')
        ->assertDontSee('Simpan Gambar')
        ->assertDontSee('id="stockModal"', false)
        ->getContent();

    $this->assertStringNotContainsString('id="stockBatchForm"', $html);
    $this->assertStringNotContainsString('id="stockNote"', $html);
    // Field edit hanya ada sekali: di modal, tidak lagi di setiap baris tabel.
    $this->assertSame(1, substr_count($html, 'name="rows[0][name]"'));
    $this->assertSame(1, substr_count($html, 'name="rows[0][stock]"'));
}
```

Ganti `test_bendahara_melihat_tabel_tanpa_form_simpan` dengan:

```php
public function test_bendahara_melihat_tabel_tanpa_tombol_edit(): void
{
    $paper = $this->paper(['name' => 'Kertas Bendahara']);

    $this->actingAs(User::factory()->treasurer()->create())
        ->get('/stok')
        ->assertOk()
        ->assertSee('Kertas Bendahara')
        ->assertDontSee(route('stok.paper-types.batch-update'))
        ->assertDontSee('editPaperTypeModal', false)
        ->assertDontSee('Tambah Produk')
        ->assertDontSee('data-paper-type-id="'.$paper->id.'"', false);
}
```

Di `test_halaman_stok_menampilkan_data_dan_kpi_dari_database`, ganti assertion input inline:

```php
        ->assertSee('Rp 1.234')
        ->assertSee('data-paper-type-id="'.$paper->id.'"', false)
        ->assertSee('name="rows[0][price]"', false)
        ->assertSee('name="rows[0][stock]"', false)
        ->assertSee('name="stock_note"', false)
```

(hapus `assertSee('value="1234.00"', false)`, `assertSee('name="rows[0][id]"', false)`, dan `assertSee('action="'.route('stok.paper-types.batch-update').'"', false)` yang lama; `action` batch tetap ada lewat modal, jadi baris itu boleh dipertahankan.)

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StokPageTest.php --filter='tabel_hanya_menampilkan|bendahara_melihat'`
Expected: FAIL (masih ada input inline dan `stockBatchForm`).

- [ ] **Step 3: Tabel jadi tampilan saja**

Di `resources/views/admin/stok/index.blade.php`:

- Hapus seluruh wrapper `<form id="stockBatchForm" ...>@csrf` (baris ~163-167) dan save bar beserta `</form>` (baris ~324-346).
- Ganti isi tiap sel input menjadi teks:

```blade
{{-- Nama + spesifikasi --}}
<span class="font-headline-sm text-headline-sm text-text-primary">{{ $paperType->name }}</span>
@if ($paperType->specification)
    <span class="font-body-sm text-body-sm text-text-tertiary">{{ $paperType->specification }}</span>
@endif
@if ($paperType->description)
    <span class="font-body-sm text-body-sm text-text-secondary line-clamp-2">{{ $paperType->description }}</span>
@endif

{{-- Jenis --}}
<span class="font-body-sm text-body-sm text-text-primary">{{ $paperType->course }}</span>

{{-- Harga --}}
<span class="font-body-sm text-body-sm text-text-primary tabular-nums">Rp {{ number_format((float) $paperType->price, 0, ',', '.') }}</span>
<span class="font-label-xs text-label-xs text-text-tertiary">/ {{ $paperType->unit }}</span>

{{-- Stok --}}
<span class="font-body-sm text-body-sm font-bold text-text-primary tabular-nums">{{ (int) $paperType->stock }}</span>
<span class="font-label-xs text-label-xs text-text-tertiary">{{ $paperType->unit }}</span>
@if ($paperType->is_low_stock)
    <span class="font-label-xs text-label-xs font-semibold text-status-danger">(Menipis)</span>
@endif

{{-- Status --}}
<span class="inline-flex items-center px-2.5 py-1 rounded-full font-label-xs text-label-xs {{ $paperType->is_active ? 'bg-status-success/10 text-status-success' : 'bg-surface-container-high text-text-secondary' }}">
    {{ $paperType->is_active ? 'Aktif' : 'Nonaktif' }}
</span>
```

- Di kolom Aksi (hanya `$canManage`), tambahkan tombol Edit sebelum tombol Hapus:

```blade
<button
    aria-label="Edit produk {{ $paperType->name }}"
    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-full text-text-primary hover:bg-surface-container-high transition-colors"
    data-paper-type-id="{{ $paperType->id }}"
    data-paper-type="{{ json_encode([
        'id' => $paperType->id,
        'name' => $paperType->name,
        'course' => $paperType->course,
        'specification' => $paperType->specification,
        'description' => $paperType->description,
        'price' => (string) $paperType->price,
        'unit' => $paperType->unit,
        'stock' => (int) $paperType->stock,
        'isActive' => (bool) $paperType->is_active,
        'imageUrl' => $paperType->image_path ? Storage::disk('public')->url($paperType->image_path) : null,
    ]) }}"
    onclick="openEditPaperTypeModal({{ $paperType->id }})"
    title="Edit Produk"
    type="button">
    <span aria-hidden="true" class="material-symbols-outlined text-[18px]">edit</span>
    <span class="font-label-xs text-label-xs">Edit</span>
</button>
```

- Ubah komentar form hapus menjadi: `{{-- Form hapus terpisah; tombol di tabel submit lewat atribut form. --}}`.
- Biarkan header tabel, colspan `{{ $canManage ? 7 : 6 }}`, footer, dan `@include('admin.stok.modals')`.

- [ ] **Step 4: Tambah markup modal edit**

Di `resources/views/admin/stok/modals.blade.php`, di dalam blok `@if (auth()->user()->role->canManageOperations())` setelah modal Tambah Produk, tambahkan:

```blade
@php($editingPaperType = $paperTypes->firstWhere('id', (int) old('rows.0.id')))

<!-- Modal Edit Produk -->
<div aria-labelledby="editPaperTypeModalTitle" aria-modal="true"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4"
    id="editPaperTypeModal" onclick="if (event.target === this) closeEditPaperTypeModal()" role="dialog">
    <form class="w-full max-w-2xl max-h-[90vh] bg-surface rounded-3xl shadow-2xl flex flex-col overflow-hidden"
        enctype="multipart/form-data" id="editPaperTypeForm" method="POST"
        action="{{ route('stok.paper-types.batch-update') }}">
        @csrf
        <input name="rows[0][id]" type="hidden" value="{{ old('rows.0.id') }}">
        <input name="rows[0][stock_before]" type="hidden" value="{{ old('rows.0.stock_before') }}">

        <div class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
                <div class="w-9 h-9 rounded-full bg-text-primary text-surface flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">edit</span>
                </div>
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-text-primary" id="editPaperTypeModalTitle">
                        Edit Produk</h3>
                    <p class="font-label-xs text-label-xs text-text-secondary">Ubah master stok barang / jenis kertas</p>
                </div>
            </div>
            <button aria-label="Tutup dialog"
                class="w-8 h-8 rounded-full bg-surface hover:bg-surface-container-high flex items-center justify-center text-text-secondary transition-colors"
                onclick="closeEditPaperTypeModal()" type="button">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <div class="px-space-xl py-space-lg flex-1 overflow-y-auto flex flex-col gap-space-lg">
            @if (session()->exists('_old_input.rows') && $errors->any())
                <div class="px-space-md py-space-sm rounded-xl bg-status-danger/10 text-status-danger font-label-sm text-label-sm">
                    <ul class="list-disc pl-4 flex flex-col gap-1">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <div class="flex flex-col gap-space-xs sm:col-span-2">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeName">Nama Produk</label>
                    <input class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="editPaperTypeName" maxlength="255" name="rows[0][name]" required type="text"
                        value="{{ old('rows.0.name') }}">
                    @error('rows.0.name')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeCourse">Jenis / Mata Praktikum</label>
                    <input class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="editPaperTypeCourse" maxlength="255" name="rows[0][course]" required type="text"
                        value="{{ old('rows.0.course') }}">
                    @error('rows.0.course')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeUnit">Satuan</label>
                    <input class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="editPaperTypeUnit" maxlength="20" name="rows[0][unit]" required type="text"
                        value="{{ old('rows.0.unit') }}">
                    @error('rows.0.unit')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-space-xs sm:col-span-2">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeSpecification">Spesifikasi</label>
                    <input class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="editPaperTypeSpecification" maxlength="255" name="rows[0][specification]"
                        placeholder="Opsional" type="text" value="{{ old('rows.0.specification') }}">
                    @error('rows.0.specification')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-space-xs sm:col-span-2">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeDescription">Deskripsi</label>
                    <textarea class="w-full min-h-20 px-space-md py-2 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="editPaperTypeDescription" maxlength="2000" name="rows[0][description]"
                        placeholder="Opsional. Tampil di halaman detail produk." rows="3">{{ old('rows.0.description') }}</textarea>
                    @error('rows.0.description')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-space-xs sm:col-span-2">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeImage">Gambar Produk</label>
                    <div class="flex items-center gap-space-sm">
                        <img alt="" class="w-10 h-10 rounded-xl object-cover {{ $editingPaperType?->image_path ? '' : 'hidden' }}"
                            id="editPaperTypeImagePreview"
                            src="{{ $editingPaperType?->image_path ? Storage::disk('public')->url($editingPaperType->image_path) : '' }}">
                        <div class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-text-primary {{ $editingPaperType?->image_path ? 'hidden' : '' }}"
                            id="editPaperTypeImageFallback">
                            <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                        </div>
                        <input accept="image/jpeg,image/png,image/webp"
                            class="h-11 flex-1 cursor-pointer rounded-xl bg-surface-container-low px-2 py-1.5 font-label-md text-label-md text-text-secondary shadow-inner transition-colors file:mr-3 file:h-full file:cursor-pointer file:rounded-lg file:border-0 file:bg-text-primary file:px-4 file:font-label-sm file:text-label-sm file:font-medium file:text-surface hover:file:bg-inverse-surface focus:bg-surface focus:outline-none focus:ring-2 focus:ring-brand-accent/30"
                            id="editPaperTypeImage" name="rows[0][image]" type="file">
                    </div>
                    <span class="font-label-xs text-label-xs text-text-tertiary">Opsional. Format JPG, PNG, atau WebP (maksimal 2 MB).</span>
                    @error('rows.0.image')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypePrice">Harga</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">Rp</span>
                        <input class="w-full h-11 pl-10 pr-4 rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editPaperTypePrice" inputmode="decimal" max="99999999.99" min="0"
                            name="rows[0][price]" required step="0.01" type="number" value="{{ old('rows.0.price') }}">
                    </div>
                    @error('rows.0.price')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeStock">Stok Fisik</label>
                    <input class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="editPaperTypeStock" max="4294967295" min="0" name="rows[0][stock]" required
                        type="number" value="{{ old('rows.0.stock') }}">
                    @error('rows.0.stock')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex items-center gap-space-sm sm:col-span-2">
                    <input name="rows[0][is_active]" type="hidden" value="0">
                    <input class="w-4 h-4 rounded accent-brand-accent" id="editPaperTypeActive"
                        name="rows[0][is_active]" type="checkbox" value="1"
                        @checked(old('rows.0.is_active', $editingPaperType?->is_active))>
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editPaperTypeActive">Aktif di formulir online</label>
                </div>

                <div class="flex flex-col gap-space-xs sm:col-span-2">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="editStockNote">Catatan Mutasi Stok</label>
                    <input class="w-full h-10 px-space-md rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="editStockNote" maxlength="255" name="stock_note"
                        placeholder="Opsional. Dipakai untuk riwayat perubahan stok." type="text"
                        value="{{ old('stock_note') }}">
                </div>
            </div>
        </div>

        <div class="px-space-xl py-space-lg bg-surface-container-low flex flex-wrap items-center justify-end gap-space-sm sm:gap-space-md">
            <button class="inline-flex items-center justify-center px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
                onclick="closeEditPaperTypeModal()" type="button">
                Batal
            </button>
            <button class="inline-flex items-center justify-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm shadow-text-primary/20"
                type="submit">
                <span class="material-symbols-outlined text-[18px]">save</span>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
```

- [ ] **Step 5: Tambah JavaScript prefill**

Di `index.blade.php`, di dalam `<script>` setelah `closeAddPaperTypeModal`, tambahkan:

```js
function openEditPaperTypeModal(id, reset = true) {
    const modal = document.getElementById('editPaperTypeModal');
    const form = document.getElementById('editPaperTypeForm');
    const trigger = document.querySelector('[data-paper-type-id="' + id + '"]');

    if (!modal || !form || !trigger) {
        return;
    }

    if (reset) {
        const data = JSON.parse(trigger.dataset.paperType);

        form.elements['rows[0][id]'].value = data.id;
        form.elements['rows[0][name]'].value = data.name ?? '';
        form.elements['rows[0][course]'].value = data.course ?? '';
        form.elements['rows[0][specification]'].value = data.specification ?? '';
        form.elements['rows[0][description]'].value = data.description ?? '';
        form.elements['rows[0][price]'].value = data.price;
        form.elements['rows[0][unit]'].value = data.unit;
        form.elements['rows[0][stock]'].value = data.stock;
        form.elements['rows[0][stock_before]'].value = data.stock;
        form.elements['stock_note'].value = '';
        form.querySelector('input[type="checkbox"][name="rows[0][is_active]"]').checked = data.isActive;

        const preview = document.getElementById('editPaperTypeImagePreview');
        const fallback = document.getElementById('editPaperTypeImageFallback');

        if (data.imageUrl) {
            preview.src = data.imageUrl;
            preview.classList.remove('hidden');
            fallback.classList.add('hidden');
        } else {
            preview.classList.add('hidden');
            preview.removeAttribute('src');
            fallback.classList.remove('hidden');
        }
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditPaperTypeModal() {
    const modal = document.getElementById('editPaperTypeModal');

    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
```

- [ ] **Step 6: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: PASS.

---

### Task 2: Reopen old input + banner error per produk

**Files:**
- Modify: `resources/views/admin/stok/index.blade.php`
- Modify: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: `old('rows.0.*')`, `session()->exists('_old_input.rows')`, `$errors`.
- Produces: pesan banner `Produk (Nama): ...`; JS reopen `openEditPaperTypeModal(<id>, false)`.

- [ ] **Step 1: Tulis tes gagal**

Ganti `test_banner_error_menyebut_baris_dan_nama_produk` dengan:

```php
public function test_banner_error_menyebut_produk_yang_diedit(): void
{
    $this->paper(['name' => 'A Kertas Lain']);
    $paper = $this->paper(['name' => 'Kertas Graf A4']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('stok.paper-types.batch-update'), [
            'rows' => [[
                'id' => $paper->id,
                'name' => $paper->name,
                'course' => $paper->course,
                'specification' => $paper->specification,
                'price' => 'abc',
                'unit' => $paper->unit,
                'stock' => 0,
                'stock_before' => 0,
                'is_active' => '1',
            ]],
        ])
        ->assertRedirect();

    $this->get('/stok')
        ->assertOk()
        ->assertSee('Kertas Graf A4:')
        ->assertDontSee('A Kertas Lain:')
        ->assertSee('must be a number');
}
```

Di `test_reopen_validation_batch_menampilkan_old_input`, tambahkan assertion setelah yang sudah ada:

```php
        $this->assertStringContainsString('openEditPaperTypeModal('.$paper->id.', false)', $html);
        $this->assertStringNotContainsString('openAddPaperTypeModal(false)', $html);
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StokPageTest.php --filter='banner_error|reopen_validation_batch'`
Expected: FAIL (banner masih menyebut baris pertama; modal belum reopen).

- [ ] **Step 3: Perbaiki banner dan reopen**

Di `index.blade.php`, ganti blok mapping banner:

```blade
@php($rowPaper = str_starts_with($field, 'rows.') ? $paperTypes->firstWhere('id', (int) old('rows.0.id')) : null)
```

dan label:

```blade
<span class="font-semibold">Produk ({{ $rowPaper->name }}):</span>
```

Di akhir `<script>`, setelah blok `@if (session()->exists('_old_input.name'))`, tambahkan:

```blade
@if (session()->exists('_old_input.rows'))
    openEditPaperTypeModal({{ (int) old('rows.0.id') }}, false);
@endif
```

- [ ] **Step 4: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: PASS.

---

### Task 3: Verifikasi akhir

**Files:** tidak ada perubahan.

- [ ] **Step 1: Jalankan tes terkait**

Run: `php artisan test tests/Feature/StokPageTest.php tests/Feature/StokBatchUpdateTest.php`
Expected: PASS.

- [ ] **Step 2: Jalankan seluruh tes**

Run: `composer test`
Expected: PASS.

- [ ] **Step 3: Format**

Run: `vendor/bin/pint`
Expected: hanya `tests/Feature/StokPageTest.php` yang mungkin diformat; tidak ada file lain berubah.

- [ ] **Step 4: Smoke manual (opsional, butuh `composer dev`)**

Login sebagai `admin`, buka `/stok`:
1. Tabel tidak punya input; tombol **Edit** membuka modal dengan data baris yang benar.
2. Ubah nama + harga, simpan; data tabel berubah tanpa reload modal.
3. Ubah stok + isi catatan; simpan; cek `stock_movements` bertambah satu baris `adjustment`.
4. Kosongkan harga lalu simpan; modal tetap terbuka dengan nilai lama dan pesan error.
5. Login `treasurer`; tidak ada tombol Edit/Tambah/Hapus dan tidak ada modal.

## Self-Review

1. **Spec coverage:** tabel tampilan saja (Task 1), edit lewat modal seperti Tambah Produk (Task 1), simpan lewat endpoint batch yang ada (Task 1), old input reopen (Task 2), role (Task 1).
2. **Step scan:** tiap step punya aksi dan verifikasi; tidak ada "TBD".
3. **Type consistency:** `openEditPaperTypeModal(id, reset)` konsisten test ↔ JS; `data-paper-type-id` konsisten tombol ↔ selector JS; field `rows[0][...]` konsisten modal ↔ request batch.
4. **Review Focus:** lima item dipetakan ke test/manual smoke (reopen Task 2, `stock_before` Task 1/3, escaping Task 1, `is_active` Task 1, role Task 1).
5. **Proportion:** tiga task; tidak ada perubahan backend; JS tetap inline mengikuti pola modal Tambah Produk.

**Skipped / YAGNI:** tidak memindahkan JS ke file eksternal, tidak menambah test JS/DOM, tidak mengubah endpoint atau request batch, tidak menghapus `stok.adjust`, tidak menambah pagination/filter, tidak commit.
