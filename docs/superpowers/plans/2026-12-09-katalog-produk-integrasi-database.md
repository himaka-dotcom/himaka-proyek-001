# Integrasi Katalog Produk ke Database Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Halaman `/katalog-produk` menampilkan paket yang dijual dari tabel `paper_types` (hanya yang aktif), lengkap dengan kategori, harga, stok, dan detail dari database, menggantikan array statis di Blade.

**Architecture:** `KatalogProdukController@index` memuat `PaperType::query()->active()->with('category')->orderBy('name')->get()` dan mengirimnya sebagai `$packages`. View katalog mengganti array `$products` statis dengan `@forelse ($packages as $package)`, membangun chip filter dari kategori paket yang tampil, dan membaca harga/stok/detail dari model. Gambar tetap dipetakan dari `code` karena belum ada kolom media. Modul JS (`katalog-produk.js`) tidak berubah: ia hanya membaca `data-category`, `data-product`, `data-detail`, dan `data-stock`.

**Tech Stack:** Laravel 13, PHP 8.3, Blade, Tailwind v4, PHPUnit feature test (`RefreshDatabase`).

**Spec:** Approved short design (2026-12-09): scope **Render DB saja** untuk `resources/views/user/katalog-produk/index.blade.php`. Produk = `PaperType`; produk aktif (`paper_types.is_active=true`) otomatis tampil; sumber produk baru adalah DB/seeder atau admin stok yang sudah ada. Request awal user: halaman produk dinamis tanpa produk hardcoded. Rencana ini memperbarui draft `2026-12-09-katalog-produk-integrasi-database`.

## Global Constraints

- Scope user memilih **Render DB saja**; no migration, no tambah produk/edit/delete produk, no checkout, no upload media, no perubahan schema.
- Produk baru/ditambahkan harus berupa baris `paper_types` aktif; `paper_category_id` opsional; `price` / `is_active` untuk produk yang sudah ada bisa diubah lewat admin stok di working tree tanpa mengubah rencana ini.
- Produk hardcoded Paket A/B/C, harga/gambar/isi paket statis dihapus; Paket B/C tidak muncul kecuali ada data `paper_types` aktif di DB. Gambar Paket A memakai URL lama keyed `PKT-A01`.
- Caveat: menjalankan `PaperTypeSeeder` menonaktifkan semua `paper_types` kecuali `PKT-A01`; saat ini hanya `PKT-A01` aktif.
- Hanya paket `is_active = true` yang tampil (`PaperType::active()`).
- Route `katalog-produk`, layout user, header/footer, dan `resources/js/user/katalog-produk.js` tidak diubah.
- Harga selalu `Rp {{ number_format((float) $package->price, 0, ',', '.') }}`.
- Tanpa dependency baru, upload media, atau perubahan skema database.
- Gambar paket: map `code => URL` di view, fallback ikon `inventory_2` bila kode tidak dikenal.
- Teks UI Bahasa Indonesia; kelas Tailwind hanya token dari `resources/css/app.css` (mis. `bg-surface`, `border-border-subtle`, `text-status-success`).
- Data uji memakai `PaperCategorySeeder` + `PaperTypeSeeder`; saat ini hanya `PKT-A01` yang aktif (lihat komentar "hanya satu paket yang dijual" di seeder).
- Working tree berisi perubahan user lain: commit hanya file yang disebut task.
- Non-goal: alur keranjang/checkout. Tombol "Pesan Sekarang" tetap demo (badge keranjang + toast), tidak diarahkan ke `detail-produk`.

## Approaches

1. **Render DB saja (picked):** ganti data hardcoded dengan `paper_types` aktif; no schema/no create; perubahan kecil dan produk aktif otomatis muncul. Memenuhi scope user; produk baru diisi di sumber data/admin stok terpisah.
2. **Render DB + minimal Tambah Produk admin:** juga tambah form/route `store`, validation (`name`, `course`, `price`, `code` unik, kategori/spek/stok opsional), permission. Lebih lengkap tapi bukan pilihan user kali ini; interaksi dengan `PaperTypeSeeder` + checkout `PKT-A01` perlu ditangani.
3. **Full CRUD + checkout per produk + upload gambar + edit/delete:** perlu migration `image`, admin CRUD, pilihan produk checkout, snapshot/order/stock regression; scope terlalu besar dan ditolak.

## Review Focus

1. **Paket nonaktif tetap muncul** karena query lupa `active()` → test Task 1 menangkapnya.
2. **Stok habis tapi tombol "Pesan Sekarang" masih bisa diklik** → `@disabled($package->stock < 1)` + test Task 3.
3. **`specification` null** membuat `explode()` error/deprecated → fallback string kosong, daftar isi tidak dirender.
4. **Kategori null** (kolom nullable) membuat label kosong atau chip "undefined" → label fallback "Paket Praktikum", kategori null tidak masuk filter.
5. **Harga decimal string** (`"50000.00"`) diformat salah (mis. `Rp 5000000`) → `(float)` + `number_format` dan test "Rp 50.000".
6. **Chip filter memakai id, bukan slug** sehingga `data-filter` tidak cocok dengan `data-category` → keduanya memakai `category->slug`.

---

### Task 1: Controller mengirim paket aktif ke view

**Files:**
- Modify: `app/Http/Controllers/KatalogProdukController.php`
- Test: `tests/Feature/KatalogProdukPageTest.php`

**Interfaces:**
- Consumes: `App\Models\PaperType` (`scopeActive`, relasi `category`).
- Produces: view `user.katalog-produk.index` menerima `$packages`: `Collection<int, PaperType>`, hanya aktif, terurut `name`, relasi `category` sudah di-load.

- [x] **Step 1: Tulis test yang gagal**

Tambahkan import `App\Models\PaperType`, `Database\Seeders\PaperCategorySeeder`, dan `Database\Seeders\PaperTypeSeeder` di test, lalu tulis:

```php
public function test_controller_hanya_mengirim_paket_aktif_ke_view(): void
{
    $this->withoutVite();
    $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
    PaperType::create([
        'name' => 'Kertas Arsip Lama',
        'course' => 'Arsip',
        'price' => 1000,
        'is_active' => false,
    ]);

    $this->actingAs(User::factory()->create())
        ->get('/katalog-produk')
        ->assertOk()
        ->assertViewHas('packages', fn ($packages) => $packages->count() === 1
            && $packages->first()->code === 'PKT-A01'
            && $packages->first()->relationLoaded('category'));
}
```

- [x] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/KatalogProdukPageTest.php --filter=test_controller_hanya_mengirim_paket_aktif_ke_view`

Expected: FAIL (`packages` belum dikirim / assertViewHas gagal).

- [x] **Step 3: Implementasi controller**

Ganti import `Illuminate\Http\Request` (tidak dipakai) dengan `App\Models\PaperType`, lalu:

```php
public function index()
{
    return view('user.katalog-produk.index', [
        'packages' => PaperType::query()
            ->active()
            ->with('category')
            ->orderBy('name')
            ->get(),
    ]);
}
```

- [x] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/KatalogProdukPageTest.php --filter=test_controller_hanya_mengirim_paket_aktif_ke_view`

Expected: PASS.

- [x] **Step 5: Format lalu commit**

```bash
vendor/bin/pint app/Http/Controllers/KatalogProdukController.php tests/Feature/KatalogProdukPageTest.php
git add app/Http/Controllers/KatalogProdukController.php tests/Feature/KatalogProdukPageTest.php
git commit -m "feat(katalog): kirim paket aktif dari database ke view"
```

---

### Task 2: Kartu dan filter dirender dari `$packages`

**Files:**
- Modify: `resources/views/user/katalog-produk/index.blade.php` (blok `@php` produk, filter chips, section grid)
- Test: `tests/Feature/KatalogProdukPageTest.php`

**Interfaces:**
- Consumes: `$packages` dari Task 1.
- Produces: `$categories` (`Collection<int, PaperCategory>`, unik per slug, urut `sort_order`) dan `$images` (`array<string, string>`) di view. DOM hook dipertahankan: `.filter-chip[data-filter]`, `.product-card[data-category]`, `.order-btn[data-product]`, `.detail-btn[data-detail]`.

- [x] **Step 1: Tulis test yang gagal**

Ganti test lama `test_halaman_katalog_menampilkan_paket_dan_kontrol_interaksi` (masih mengasumsikan 3 paket statis) dengan:

```php
public function test_halaman_katalog_menampilkan_paket_aktif_dari_database(): void
{
    $this->withoutVite();
    $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);

    $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

    $response->assertOk();
    $response->assertSee('Paket A - Bundel Lengkap Kertas Laporan Praktikum');
    $response->assertSee('Rp 50.000');
    $response->assertSee('Paket Bundel');
    $response->assertSee('Kertas Graf/Logaritmik Presisi A4');
    $response->assertSee('data-category="paket-bundel"', false);
    $response->assertDontSee('Paket B — Bundel Hemat Praktikum');
}

public function test_paket_tanpa_kategori_dan_spesifikasi_tetap_terrender(): void
{
    $this->withoutVite();
    PaperType::create([
        'name' => 'Paket Tanpa Kategori',
        'course' => 'Umum',
        'price' => 5000,
        'is_active' => true,
        'specification' => null,
        'paper_category_id' => null,
    ]);

    $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

    $response->assertOk();
    $response->assertSee('Paket Tanpa Kategori');
    $response->assertSee('Paket Praktikum');
}

public function test_chip_filter_dibangun_dari_kategori_paket_aktif(): void
{
    $this->withoutVite();
    $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
    // Dibuat setelah seeder: PaperTypeSeeder menonaktifkan semua selain PKT-A01.
    PaperType::create([
        'name' => 'Kertas Gambar A3',
        'course' => 'Gambar Teknik',
        'price' => 15000,
        'code' => 'KRT-G01',
        'paper_category_id' => PaperCategory::where('slug', 'kertas-gambar')->value('id'),
        'is_active' => true,
    ]);

    $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

    $response->assertSee('data-filter="paket-bundel"', false);
    $response->assertSee('data-filter="kertas-gambar"', false);
}
```

Tambahkan import `App\Models\PaperCategory` bila belum ada.

- [x] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/KatalogProdukPageTest.php --filter='dari_database|chip_filter|tanpa_kategori'`

Expected: FAIL (view masih memakai array statis; nama paket dari DB belum tampil).

- [x] **Step 3: Ganti blok data statis**

Hapus `$products` dan `$filters` di blok `@php` paling atas, ganti dengan:

```php
@php
    $categories = $packages->pluck('category')->filter()->unique('slug')->sortBy('sort_order')->values();
    $images = [
        'PKT-A01' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDgu_Ps5le7bMQpgpsM-L3hUkjybFyTBREtzm44DtgcYrXaNHsez7PAHBIjX_D0qNaD2SLKfHMuy-ip9WhmWiUoCmdOylVSO-GCqGjYim_NwVmbw9amG8cqZnCKyoH40eyqMzxHBgZLC_viPhDWipYtR0NuUS5bbEw2Ev425FJvmhY-_9VjDSbzdZi02I6pPg1vQaihsFBjpF_nTGsq-d2Z6fOr_sjfgPGAwratwY5k',
    ];
@endphp
```

- [x] **Step 4: Render chip filter dari `$categories`**

Di grup filter, ganti `@foreach ($filters as $filter => $label)` dengan `@foreach ($categories as $category)`, `data-filter="{{ $category->slug }}"`, label `{{ $category->name }}`, dan chip "Semua Paket" dengan `data-filter="all"`. Pertahankan kelas `filter-chip` dan `aria-pressed`.

- [x] **Step 5: Render kartu dari `$packages`**

Di `#product-grid`, ganti `@foreach ($products as $product)` + `@endforeach` di sekitar satu kartu hardcoded menjadi `@forelse ($packages as $package)` + `@empty` + `@endforelse`; isi satu `<article>` existing per `$package`. Snapshot `<article>` awal:

```blade
<article class="product-card group flex flex-col overflow-hidden rounded-3xl border border-border-subtle bg-surface shadow-sm transition-shadow hover:shadow-md"
    data-category="{{ $package->category?->slug ?? 'lainnya' }}" data-stock="{{ $package->stock }}">
```

Isi kartu:
- Gambar: `@if ($image = $images[$package->code] ?? null)` → `<img alt="Foto {{ $package->name }}" ... src="{{ $image }}">`; `@else` → div `flex h-full items-center justify-center` berisi ikon `inventory_2`. Pertahankan wrapper `relative aspect-[4/3] overflow-hidden bg-surface-container-low`.
- Label: `{{ $package->category?->name ?? 'Paket Praktikum' }}` (uppercase tracking, seperti sekarang).
- Judul: `{{ $package->name }}`.
- Isi paket:

```blade
@foreach (array_filter(array_map('trim', explode(',', $package->specification ?? ''))) as $item)
    <li class="flex items-start gap-2 font-body-sm text-body-sm text-text-secondary">
        <span class="material-symbols-outlined mt-px text-[16px] text-status-success">check_circle</span>
        <span>{{ $item }}</span>
    </li>
@endforeach
```

- Harga: `Rp {{ number_format((float) $package->price, 0, ',', '.') }}`.
- Tombol: `data-product="{{ $package->name }}"`; detail `data-detail="{{ $package->description ?? $package->specification ?? '' }}"`.

Lalu `@empty`:

```blade
<div class="col-span-full flex flex-col items-center justify-center gap-space-md rounded-3xl border border-dashed border-border-subtle bg-surface p-space-2xl text-center">
    <span class="material-symbols-outlined text-[48px] text-text-muted">inventory_2</span>
    <p class="font-headline-md text-headline-md text-text-primary">Belum ada paket yang dijual</p>
    <p class="font-body-md text-body-md text-text-secondary">Paket praktikum akan tampil di sini setelah diaktifkan oleh pengelola.</p>
</div>
@endforelse
```

- [x] **Step 6: Jalankan semua test halaman, pastikan lulus**

Run: `php artisan test tests/Feature/KatalogProdukPageTest.php`

Expected: PASS (semua test di file).

- [x] **Step 7: Format lalu commit**

```bash
vendor/bin/pint tests/Feature/KatalogProdukPageTest.php
git add resources/views/user/katalog-produk/index.blade.php tests/Feature/KatalogProdukPageTest.php
git commit -m "refactor(katalog): render kartu dan filter dari data paket"
```

---

### Task 3: Status stok, aksi, dan verifikasi akhir

**Files:**
- Modify: `resources/views/user/katalog-produk/index.blade.php` (footer kartu: status, tombol)
- Test: `tests/Feature/KatalogProdukPageTest.php`

**Interfaces:**
- Consumes: `$packages` dan hook `data-stock` dari Task 2; `PaperType::getIsLowStockAttribute()`.
- Produces: tombol `.order-btn` ber-`disabled` saat stok 0; badge stok; modal detail terisi dari DB.

- [x] **Step 1: Tulis test yang gagal**

```php
public function test_paket_stok_habis_menampilkan_status_dan_tombol_nonaktif(): void
{
    $this->withoutVite();
    $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
    PaperType::where('code', 'PKT-A01')->update(['stock' => 0, 'min_stock' => 5]);

    $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

    $response->assertSee('data-stock="0"', false);
    $response->assertSee('Stok Habis');
    $response->assertSee('type="button" disabled', false);
}

public function test_paket_stok_terbatas_menampilkan_status_dan_tombol_aktif(): void
{
    $this->withoutVite();
    $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
    PaperType::where('code', 'PKT-A01')->update(['stock' => 5, 'min_stock' => 20]);

    $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

    $response->assertSee('data-stock="5"', false);
    $response->assertSee('Stok Terbatas');
}

public function test_empty_state_saat_tidak_ada_paket_aktif(): void
{
    $this->withoutVite();

    $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

    $response->assertSee('Belum ada paket yang dijual');
}

public function test_modal_detail_memakai_deskripsi_paket(): void
{
    $this->withoutVite();
    $this->seed([PaperCategorySeeder::class, PaperTypeSeeder::class]);
    PaperType::where('code', 'PKT-A01')->update(['description' => 'Deskripsi panjang dari database.']);

    $response = $this->actingAs(User::factory()->create())->get('/katalog-produk');

    $response->assertSee('data-detail="Deskripsi panjang dari database."', false);
}
```

- [x] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/KatalogProdukPageTest.php --filter='test_paket_stok_habis_menampilkan_status_dan_tombol_nonaktif|test_empty_state_saat_tidak_ada_paket_aktif|test_modal_detail_memakai_deskripsi_paket'`

Expected: FAIL (status stok masih statis, tombol belum disabled, empty state/modal belum dari DB).

- [x] **Step 3: Implementasi status stok dan tombol**

Ganti baris status stok statis dengan:

```blade
@if ($package->stock < 1)
    <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-error">
        <span class="h-1.5 w-1.5 rounded-full bg-error"></span>
        Stok Habis
    </span>
@elseif ($package->is_low_stock)
    <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-status-pending">
        <span class="h-1.5 w-1.5 rounded-full bg-status-pending"></span>
        Stok Terbatas
    </span>
@else
    <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-status-success">
        <span class="h-1.5 w-1.5 rounded-full bg-status-success"></span>
        Stok Tersedia
    </span>
@endif
```

Pada tombol Pesan, tambahkan `@disabled($package->stock < 1)` dan kelas `disabled:cursor-not-allowed disabled:opacity-50`.

- [x] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/KatalogProdukPageTest.php`

Expected: PASS (semua test).

- [x] **Step 5: Build frontend**

Run: `npm run build`

Expected: PASS, entry `katalog-produk` ada di output.

- [x] **Step 6: Smoke manual di browser**

Jalankan dev server, login sebagai user, buka `/katalog-produk`. Cek:
- Hanya paket aktif yang tampil (saat ini 1 kartu: Paket A).
- Harga, kategori, isi paket, dan status stok sesuai DB.
- Klik Detail → modal terbuka dengan deskripsi; ESC menutup.
- Klik Pesan → badge keranjang bertambah dan toast muncul.
- Tidak ada error di console dan tidak ada scroll horizontal.

- [x] **Step 7: Commit**

```bash
git add resources/views/user/katalog-produk/index.blade.php tests/Feature/KatalogProdukPageTest.php
git commit -m "feat(katalog): status stok dan aksi dari data paket"
```
