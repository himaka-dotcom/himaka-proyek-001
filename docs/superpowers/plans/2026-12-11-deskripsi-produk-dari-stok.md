# Deskripsi Produk dari Halaman Stok — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Deskripsi produk diisi/diubah dari halaman Stok admin, tersimpan di `paper_types.description`, dan tampil di halaman detail produk (tidak di katalog).

**Architecture:** Kolom `description` (text, nullable) sudah ada di `paper_types` dan sudah ditampilkan di halaman detail. Pekerjaan tinggal menambah input di form Stok (batch inline + modal tambah produk), validasi request, penyimpanan di `StokController`, dan mengisi bagian "Deskripsi Lengkap" di halaman detail.

**Tech Stack:** Laravel 13, Blade, PHPUnit feature tests, Tailwind v4.

**Spec:** Rancangan singkat yang disetujui di percakapan (2026-12-11); ringkasannya ada di bagian Goal/Architecture di atas.

## Global Constraints

- Bahasa UI dan nama tes: Indonesia, mengikuti gaya file sekitar.
- Batas deskripsi: `max:2000`; string kosong di-trim dan diubah menjadi `null` (pola sama dengan `specification`).
- Deskripsi kosong saat ditampilkan: fallback ke `specification`.
- Tanpa dependency baru.
- Jangan menyentuh file yang sudah dimodifikasi pengguna tanpa hubungan dengan fitur ini.
- **Tidak ada commit**: working tree berisi perubahan lain yang belum di-commit; user yang akan commit.

## Review Focus

- Deskripsi multiline (baris baru) harus tampil apa adanya di halaman detail tanpa mengizinkan HTML → pakai `{{ }}` + `whitespace-pre-line`.
- Mengosongkan textarea harus benar-benar menghapus deskripsi (jadi `null`), bukan menyimpan string kosong.
- Baris lama tanpa field `description` (payload lama) tidak boleh menimpa deskripsi yang sudah ada → pertahankan nilai lama bila key tidak dikirim.
- Bendahara (read-only) melihat textarea `disabled` dan tidak bisa menyimpannya.
- Old input deskripsi harus tampil lagi setelah validasi gagal (batch dan modal).

---

### Task 1: Batch form Stok menyimpan deskripsi

**Files:**
- Modify: `app/Http/Requests/UpdatePaperTypesBatchRequest.php`
- Modify: `app/Http/Controllers/StokController.php` (method `updateBatch`)
- Modify: `resources/views/admin/stok/index.blade.php` (sel produk, di bawah input `specification`)
- Test: `tests/Feature/StokBatchUpdateTest.php`, `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: kolom `paper_types.description` (sudah ada, `PaperType::$fillable` sudah memuat `description`).
- Produces: field request `rows.*.description` (nullable string, max 2000).

- [x] **Step 1: Tulis tes gagal**

Di `tests/Feature/StokBatchUpdateTest.php`:
- `test_admin_menyimpan_semua_field_dan_mencatat_mutasi_stok`: tambahkan `'description' => 'Deskripsi Baru'` pada override payload dan `$this->assertSame('Deskripsi Baru', $fresh->description);` setelah assert specification.
- `test_batch_menolak_input_tidak_valid`: tambahkan baris `['description' => str_repeat('a', 2001), 'error' => 'rows.0.description'],`.
- Tambah tes baru:

```php
public function test_batch_mengosongkan_deskripsi_menjadi_null_dan_mempertahankan_bila_tidak_dikirim(): void
{
    $paper = $this->paper(['description' => 'Deskripsi Lama']);

    // Key tidak dikirim: deskripsi lama dipertahankan.
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('stok.paper-types.batch-update'), $this->payload($paper))
        ->assertSessionHasNoErrors();
    $this->assertSame('Deskripsi Lama', $paper->fresh()->description);

    // Textarea dikosongkan: menjadi null.
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('stok.paper-types.batch-update'), $this->payload($paper->fresh(), [
            'description' => '',
        ]))
        ->assertSessionHasNoErrors();
    $this->assertNull($paper->fresh()->description);
}
```

Di `tests/Feature/StokPageTest.php`, `test_tabel_menampilkan_input_inline_dan_satu_tombol_simpan`: tambahkan `->assertSee('name="rows[0][description]"', false)`.

- [x] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StokBatchUpdateTest.php tests/Feature/StokPageTest.php --filter='menyimpan_semua_field|mengosongkan_deskripsi|input_inline'`
Expected: FAIL (deskripsi `null`, assertion textarea tidak ditemukan).

- [x] **Step 3: Implementasi**

`app/Http/Requests/UpdatePaperTypesBatchRequest.php`:
- `prepareForValidation`: setelah blok `specification`, terapkan pola yang sama untuk `description`.
- `rules`: tambahkan `'rows.*.description' => ['nullable', 'string', 'max:2000'],`.
- `attributes`: tambahkan `'rows.*.description' => 'deskripsi',`.

`app/Http/Controllers/StokController.php` (`updateBatch`), di dalam `$paperType->update([...])`:
```php
'description' => array_key_exists('description', $row) ? $row['description'] : $paperType->description,
```

`resources/views/admin/stok/index.blade.php`, tepat setelah input `specification`:
```blade
<textarea
    class="w-full min-h-16 px-space-sm py-1.5 rounded-lg bg-surface-container-low font-body-sm text-body-sm text-text-tertiary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner disabled:bg-transparent disabled:shadow-none disabled:ring-0 disabled:opacity-100"
    maxlength="2000" name="rows[{{ $loop->index }}][description]"
    placeholder="Deskripsi produk (opsional)" rows="2" @disabled(! $canManage)>{{ old("rows.{$loop->index}.description", $paperType->description) }}</textarea>
```

- [x] **Step 4: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/StokBatchUpdateTest.php tests/Feature/StokPageTest.php`
Expected: PASS.

---

### Task 2: Modal Tambah Produk menerima deskripsi

**Files:**
- Modify: `app/Http/Requests/StorePaperTypeRequest.php`
- Modify: `app/Http/Controllers/StokController.php` (method `store`)
- Modify: `resources/views/admin/stok/modals.blade.php`
- Test: `tests/Feature/StokPageTest.php`

**Interfaces:**
- Consumes: kolom `paper_types.description`.
- Produces: field request `description` (nullable string, max 2000).

- [x] **Step 1: Tulis tes gagal**

Di `tests/Feature/StokPageTest.php`:
- `test_admin_dapat_menambah_produk_paper_type`: tambahkan `'description' => 'Deskripsi produk baru'` ke payload dan `'description' => 'Deskripsi produk baru'` ke `assertDatabaseHas`.
- `test_menambah_produk_validasi_wajib_dan_invalid`: tambahkan

```php
$this->actingAs($admin)
    ->post(route('stok.paper-types.store'), array_merge($valid, ['description' => str_repeat('a', 2001)]))
    ->assertSessionHasErrors('description');
```

- `test_modal_menampilkan_form_tambah_produk`: tambahkan `->assertSee('name="description"', false)`.

- [x] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/StokPageTest.php --filter='menambah_produk|modal_menampilkan'`
Expected: FAIL.

- [x] **Step 3: Implementasi**

`app/Http/Requests/StorePaperTypeRequest.php`:
- `prepareForValidation`: trim `description`, string kosong → `null` (pola `specification`).
- `rules`: `'description' => ['nullable', 'string', 'max:2000'],`.

`app/Http/Controllers/StokController.php` (`store`), di `PaperType::query()->create([...])`: tambahkan `'description' => $data['description'] ?? null,`.

`resources/views/admin/stok/modals.blade.php`, setelah field spesifikasi:
```blade
<div class="flex flex-col gap-space-xs sm:col-span-2">
    <label class="font-label-sm text-label-sm text-text-primary font-semibold"
        for="addPaperTypeDescription">Deskripsi</label>
    <textarea
        class="w-full min-h-20 px-space-md py-2 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
        id="addPaperTypeDescription" maxlength="2000" name="description"
        placeholder="Opsional. Tampil di halaman detail produk." rows="3">{{ old('description') }}</textarea>
    @error('description')
        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
    @enderror
</div>
```

- [x] **Step 4: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/StokPageTest.php`
Expected: PASS.

---

### Task 3: Tampilkan deskripsi di halaman detail produk

**Files:**
- Modify: `resources/views/user/detail-produk/index.blade.php` (bagian "Rincian Lengkap Produk")
- Test: `tests/Feature/DetailProdukViewTest.php`

**Interfaces:**
- Consumes: `$package->description` (string|null), fallback `$package->specification`.

- [x] **Step 1: Tulis tes gagal**

Di `tests/Feature/DetailProdukViewTest.php`:

```php
public function test_deskripsi_lengkap_dari_database_tampil_di_detail_produk(): void
{
    $this->withoutVite();
    $this->seed(PaperTypeSeeder::class);
    PaperType::query()->where('code', 'PKT-A01')->update([
        'description' => "Baris pertama deskripsi.\nBaris kedua deskripsi.",
    ]);

    $this->get('/detail-produk')
        ->assertOk()
        ->assertSee('Baris pertama deskripsi.')
        ->assertSee('Baris kedua deskripsi.');
}

public function test_detail_produk_tanpa_deskripsi_memakai_spesifikasi(): void
{
    $this->withoutVite();
    $this->seed(PaperTypeSeeder::class);
    PaperType::query()->where('code', 'PKT-A01')->update([
        'description' => null,
        'specification' => 'Spesifikasi pengganti',
    ]);

    $this->get('/detail-produk')
        ->assertOk()
        ->assertSee('Spesifikasi pengganti');
}
```

- [x] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test tests/Feature/DetailProdukViewTest.php --filter='deskripsi'`
Expected: FAIL (bagian "Deskripsi Lengkap" belum berisi teks).

- [x] **Step 3: Implementasi**

Di `resources/views/user/detail-produk/index.blade.php`, setelah tombol tab "Deskripsi Lengkap" di dalam `<section aria-label="Rincian Lengkap Produk">`:

```blade
<div class="py-6">
    <p class="whitespace-pre-line font-body-md text-body-md leading-relaxed text-text-secondary">
        {{ $package->description ?: $package->specification ?: 'Belum ada deskripsi untuk produk ini.' }}
    </p>
</div>
```

- [x] **Step 4: Jalankan tes, pastikan lulus**

Run: `php artisan test tests/Feature/DetailProdukViewTest.php`
Expected: PASS.

---

### Task 4: Verifikasi akhir

- [x] **Step 1: Jalankan seluruh tes**

Run: `composer test`
Expected: PASS.

- [x] **Step 2: Format**

Run: `vendor/bin/pint`
Expected: hanya file yang disentuh plan ini yang diformat; cek `git status` tidak ada file lain yang berubah.

- [x] **Step 3: Cek halaman secara manual (opsional)**

Login sebagai admin, buka `/stok`, isi deskripsi salah satu produk, simpan, lalu buka `/detail-produk/{id}` dan pastikan deskripsi tampil.
