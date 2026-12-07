# Checkout Verified Kondisional Implementation Plan

**Goal:** Di `resources/views/user/checkout/index.blade.php`, ikon `verified` hanya muncul di Nama Lengkap, NIM, dan Program Studi setelah datanya diperiksa lolos — bukan tanpa syarat seperti sekarang.

**Architecture:** Satu file Blade saja. Badge dibungkus `@if` yang membandingkan nilai tampil terhadap sumber profil (`$user`/`$profile` dari `CheckoutController`), jadi tidak ada perubahan controller, route, validasi, JS, atau DB.

**Tech Stack:** Laravel 13 Blade + Tailwind v4 tokens + Material Symbols (sudah terpasang). Test: PHPUnit Feature.

**Spec:** Permintaan user 2026-12-06: "berikan verified untuk semua kolom yang saya sebutkan dengan syarat periksa dulu baru kasih verified".

## Global Constraints

- Plan only in this step; no code is written until user approves this plan.
- Scope hanya 3 kolom di Kartu 1 (Identitas Praktikan): Nama Lengkap, NIM, Program Studi. Kolom lain (WA `chat`, sesi `check_circle`) tidak diubah.
- Nama & NIM tetap `<input>` editable dengan `name="name"` / `name="student_id"` apa adanya; Prodi tetap `<div>` read-only, tidak ditambah input/hidden field.
- Tidak ada perubahan `CheckoutController`, `StoreOrderRequest`, migration, route, atau file JS/CSS terpisah. JS live-sync (Approach 2, dipilih user) ditulis inline di `@push('scripts')` blade yang sama.
- Ikon yang lolos sama persis: `<span class="material-symbols-outlined text-[17px] text-status-success">verified</span>`.

## Hasil Cek Kondisi Saat Ini

| Kolom | Baris | Ikon sekarang | Syarat sekarang |
| --- | --- | --- | --- |
| Nama Lengkap | 80–90 | `verified` hijau | Tanpa syarat — tampil juga untuk guest/kosong |
| NIM | 91–101 | `check_circle` hijau (bukan `verified`) | Tanpa syarat — tampil juga untuk guest/kosong |
| Program Studi | 102–110 | Tidak ada ikon | Nilai fallback `'Teknik Informatika (S1)'` tampil walau profil kosong |

Sumber data (`app/Http/Controllers/CheckoutController.php:17-21`): `$user = auth()->user()`, `$profile = $user?->profile`. Nama dari `users.name`; NIM & major dari `user_profiles` (`app/Models/UserProfile.php:15,18`).

Validasi submit (`app/Http/Requests/StoreOrderRequest.php:19-20`): `name` required max:255, `student_id` required max:30. `major` tidak dikirim/di-submit sama sekali — jadi untuk Prodi, "periksa" hanya bisa berarti nilai profil memang terisi.

## Kriteria Lolos Periksa (definisi usulan)

Badge muncul hanya jika SEMUA terpenuhi untuk kolom itu:

1. **Nama Lengkap:** `filled($user?->name)` DAN nilai tampil sama dengan profil: `old('name', $user?->name) === $user?->name`. Guest, nama kosong/spasi saja, atau hasil edit (`old`) yang menyimpang dari profil → tanpa badge.
2. **NIM:** `filled($profile?->student_id)` DAN `old('student_id', $profile?->student_id) === $profile?->student_id`. (Nilai dari profil juga sudah melewati max:30 saat profil disimpan — `app/Http/Controllers/UserController.php:158`.)
3. **Program Studi:** `filled($profile?->major)`. Teks fallback `Teknik Informatika (S1)` tidak pernah dapat badge karena bukan data profil.

Catatan: `filled()` Laravel sudah menolak string kosong dan spasi-saja (`blank()`), jadi tidak perlu `trim()` manual atau regex format NIM.

## Approaches

1. **Blade `@if` saja (direkomendasikan).** Badge dirender server-side dari kondisi di atas. Trade-off: kalau user mengedit input di browser tanpa reload, badge lama tetap terlihat sampai halaman di-render ulang.
2. **Blade `@if` + JS live-sync (DIPILIH user, 2026-12-06).** Ikon nama/NIM selalu dirender dengan `data-expected` (= nilai profil); JS di `@push('scripts')` men-toggle `style.display` pada event `input` — tampil hanya jika `expected.trim() !== '' && input.value === expected`, plus `syncVerified()` sekali saat load. Prodi read-only tetap Blade `@if` saja (tidak ada yang diedit, JS tidak menambah nilai). Test server menghitung badge *terlihat* = semua `">verified<"` dikurangi yang `display:none">verified<`. Trade-off: perilaku live tidak ter-cover test PHP — diverifikasi manual (Task 3 Step 4).
   - **Koreksi implementasi (2026-12-06):** class Tailwind `hidden` TIDAK dipakai untuk menyembunyikan badge — utility v4 ada di `@layer utilities` sedangkan `.material-symbols-outlined` (Google Fonts, unlayered, `display:inline-block`) mengalahkannya; terbukti computed display tetap `block` walau class `hidden` terpasang. Karena itu dipakai inline `style="display:none"`, yang selalu menang dan tidak butuh rebuild CSS.
3. **Tanpa syarat (tambah ikon ke Prodi saja).** Ditolak — melanggar syarat user, dan fallback Prodi akan terlihat seperti data terverifikasi.

## Review Focus

- Guest membuka `/checkout`: nol ikon `verified` di ketiga kolom, walau input nama/NIM kosong.
- User login profil lengkap: tepat 3 ikon `verified` (nama, NIM, prodi) — NIM berganti dari `check_circle` menjadi `verified`.
- User login profil parsial (mis. hanya nama): hanya 1 ikon; NIM kosong dan Prodi kosong (fallback text) tanpa badge.
- Setelah submit gagal validasi dan kembali dengan `old()`: bila user mengubah nama/NIM dari profil, badge kolom itu hilang; bila tidak diubah, badge tetap ada.
- Nilai profil berisi spasi saja: tanpa badge (`filled()` menolak).
- Teks input panjang tidak tertutup ikon: tambah `pr-10` pada input nama & NIM (ikon absolut di kanan).
- (Approach 1) Edit langsung di browser: badge belum ikut berubah — keterbatasan yang diterima, bukan bug test.

---

### Task 1: Test gagal dulu — badge kondisional

**Files:**
- Modify: `tests/Feature/CheckoutViewTest.php` (tambah 3 test; pola mengikuti `test_checkout_mengisi_identitas_dari_profil_user_login` baris 49–68: seed `PickupSessionSeeder` + `PaperTypeSeeder`, `withoutVite()`)
- No production code in this task.

**Interfaces:**
- Consumes: `GET /checkout` (`CheckoutController@index`) dengan view `user.checkout.index`.
- Produces: assertion memakai `substr_count($response->getContent(), 'text-status-success">verified<')` karena `assertSee` tidak bisa menghitung kemunculan.

- [ ] **Step 1: Tulis test guest = 0 badge**

```php
public function test_guest_tidak_melihat_verified_di_identitas(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $response = $this->get('/checkout')->assertOk();

    $this->assertSame(0, substr_count($response->getContent(), 'text-status-success">verified<'));
}
```

- [ ] **Step 2: Tulis test profil lengkap = 3 badge, profil parsial = 1 badge**

```php
public function test_profil_lengkap_menampilkan_tiga_verified(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $user = User::factory()->create(['name' => 'Siti Aminah']);
    $user->profile()->create([
        'student_id' => '2310513010',
        'major' => 'Sistem Informasi (S1)',
    ]);

    $response = $this->actingAs($user)->get('/checkout')->assertOk();

    $this->assertSame(3, substr_count($response->getContent(), 'text-status-success">verified<'));
}

public function test_profil_parsial_hanya_name_yang_verified(): void
{
    $this->withoutVite();
    $this->seed([PickupSessionSeeder::class, PaperTypeSeeder::class]);

    $user = User::factory()->create(['name' => 'Budi']);

    $response = $this->actingAs($user)->get('/checkout')->assertOk();

    $this->assertSame(1, substr_count($response->getContent(), 'text-status-success">verified<'));
    $response->assertSee('Teknik Informatika (S1)'); // fallback tetap tampil, tanpa badge
}
```

- [ ] **Step 3: Jalankan, pastikan gagal untuk alasan yang benar**

Run: `php artisan test tests/Feature/CheckoutViewTest.php`
Expected: 2 test baru FAIL — guest & parsial masih menampilkan `verified`/`check_circle` tanpa syarat (count guest = 1, profil lengkap = 2 karena NIM masih `check_circle`); test lama tetap PASS.

### Task 2: Kondisionalkan badge di Blade Kartu 1

**Files:**
- Modify: `resources/views/user/checkout/index.blade.php:80-110` (hanya blok Nama, NIM, Prodi)

**Interfaces:**
- Consumes: `$user?: User`, `$profile?: UserProfile` dari `CheckoutController@index`; `old()` session.
- Produces: markup final — tidak ada variabel/route baru untuk task lain.

- [ ] **Step 1: Nama Lengkap — bungkus ikon existing dengan `@if`, tambah `pr-10`**

Pertahankan struktur `div.relative` + input; ubah baris 84–88 menjadi:

```blade
<input class="w-full h-11 px-3.5 pr-10 ..." name="name" type="text" value="{{ old('name', $user?->name) }}">
@if (filled($user?->name) && old('name', $user?->name) === $user?->name)
    <span aria-hidden="true" class="absolute right-3 top-3 material-symbols-outlined text-[17px] text-status-success">verified</span>
@endif
```

- [ ] **Step 2: NIM — syarat yang sama, ikon diseragamkan ke `verified`**

```blade
<input class="w-full h-11 px-3.5 pr-10 ..." name="student_id" type="text" value="{{ old('student_id', $profile?->student_id) }}">
@if (filled($profile?->student_id) && old('student_id', $profile?->student_id) === $profile?->student_id)
    <span aria-hidden="true" class="absolute right-3 top-3 material-symbols-outlined text-[17px] text-status-success">verified</span>
@endif
```

- [ ] **Step 3: Program Studi — tambah ikon sebagai anak flex terakhir**

Parent sudah `flex items-center justify-between` (baris 105–106), jadi ikon cukup jadi flex item setelah `<span>` nilai — tanpa `absolute`/`relative` baru:

```blade
<span class="font-body-md text-text-primary font-medium">{{ $profile?->major ?? 'Teknik Informatika (S1)' }}</span>
@if (filled($profile?->major))
    <span aria-hidden="true" class="material-symbols-outlined text-[17px] text-status-success">verified</span>
@endif
```

- [ ] **Step 4: JS live-sync di `@push('scripts')`**

Tambah `data-expected` + `data-verified-input` pada input nama/NIM dan `data-verified-badge` pada ikonnya (ikon selalu dirender; class awal `hidden` bila kondisi Blade gagal). Di `@push('scripts')`, loop `[data-verified-input]`: cari badge saudara, `syncVerified()` men-toggle `hidden` berdasarkan `expected.trim() !== '' && input.value === expected`; jalankan sekali saat load + pada event `input`.

- [ ] **Step 5: Pastikan tidak menyentuh yang lain**

Diff hanya blok identitas + satu blok JS; atribut `name`, urutan kolom, dan kolom WA/Kelas/sesi tidak berubah.

### Task 3: Verifikasi

- [ ] **Step 1: Test baru + test lama hijau**

Run: `php artisan test tests/Feature/CheckoutViewTest.php`
Expected: semua PASS, termasuk 3 test baru (guest 0, lengkap 3, parsial 1).

- [ ] **Step 2: Suite penuh tidak regresi**

Run: `composer test`
Expected: PASS semua (`CheckoutOrderTest` dll. tidak terpengaruh karena kontrak form sama).

- [ ] **Step 3: Lint file yang berubah**

Run: `vendor/bin/pint --test resources/views/user/checkout/index.blade.php tests/Feature/CheckoutViewTest.php`
Expected: bersih; bila flag format lama di luar diff, catat tapi jangan reformat file lain.

- [ ] **Step 4: Cek manual 4 skenario di browser**

`php artisan serve` lalu `/checkout` sebagai: (a) guest — 0 badge; (b) user profil lengkap — 3 badge; (c) user tanpa `student_id`/`major` — hanya nama; (d) submit dengan nama diubah lalu ditolak validasi — badge nama hilang setelah kembali. Khusus (d) adalah satu-satunya jalur `old()` menyimpang yang bisa dilihat user.

---

## Self-Review

- **Spec coverage:** ketiga kolom yang disebut user masing-masing punya kriteria periksa + task (Task 2 Step 1–3); syarat "periksa dulu" dijawab oleh definisi kriteria di atas dan dibuktikan Task 1 & 3.
- **Temuan di luar dugaan:** Prodi selama ini tidak punya ikon dan memakai fallback hardcode — ditangani eksplisit (Step 3 + kriteria 3), bukan sekadar ditambah ikon. NIM memakai `check_circle`, diseragamkan ke `verified` sesuai permintaan.
- **Step scan:** setiap step = satu aksi terverifikasi; tidak ada step yang menulis ulang isi file selain potongan `@if`/ikon yang memang belum ditentukan signature-nya.
- **Type consistency:** variabel `$user`, `$profile`, helper `filled()`/`old()` sudah dipakai view & controller yang sama; tidak ada nama baru.
- **Out of scope (sengaja):** menghilangkan fallback Prodi, mengunci input nama/NIM jadi read-only, JS live-sync (Approach 2), dan validasi format NIM — semua tidak diminta.
