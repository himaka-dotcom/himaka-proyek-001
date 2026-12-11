# CRUD di Projek ini

Projek ini memakai **Laravel 13**, Blade, dan Eloquent. Satu fitur CRUD biasanya melibatkan:

- **Migration**: membuat/ubah tabel di `database/migrations`.
- **Model**: mendefinisikan data, `$fillable`/`#[Fillable]`, cast, dan relasi di `app/Models`.
- **Controller**: menerima request dan mengembalikan view/redirect di `app/Http/Controllers`.
- **Route**: mendaftarkan URL + HTTP method + middleware di `routes/web.php`.
- **Validation**: aturan input, idealnya `app/Http/Requests` (Form Request).
- **View**: form + daftar data di `resources/views`, projek ini memakai layout `layouts.dashboard`.
- **Test**: feature test di `tests/Feature`.

**Aturan singkat:** kalau CRUD untuk resource sudah ada, perluas resource itu; jangan buat controller/model/service baru. Validasi input di trust boundary, batasi mass assignment, dan pasang `auth` + `role`/policy sesuai hak akses. View yang menyembunyikan tombol **bukan** pengganti authorization server-side.

---

## 1. Contoh full CRUD yang sudah ada: Kelola User

Contoh paling lengkap untuk projek ini ada di **Manajemen user**, hanya untuk role `super_admin`.

### Route

Bagian relevan di `routes/web.php`:

```php
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/user', [UserController::class, 'index'])->name('user');
    Route::post('/user', [UserController::class, 'store'])->name('user.store');
    Route::patch('/user/{user}', [UserController::class, 'update'])->name('user.update');
    Route::delete('/user/{user}', [UserController::class, 'destroy'])->name('user.destroy');
});
```

Kode aslinya perlu `use App\Http\Controllers\UserController;`.

| Operasi | HTTP + URL | Controller | Blade/aksi |
|---|---|---|---|
| **Create** | `POST /user` | `UserController@store` | form “Tambah User Baru” di `admin.user.index` |
| **Read** | `GET /user` | `UserController@index` | daftar, pencarian, filter, pagination di `admin.user.index` |
| **Update** | `PATCH /user/{user}` | `UserController@update` | form “Ubah Data User” di `admin.user.index` |
| **Delete** | `DELETE /user/{user}` | `UserController@destroy` | konfirmasi hapus di `admin.user.index` |

Nama route untuk `/user` adalah `user`, bukan `user.index`. Create + edit tidak memakai halaman `create`/`edit` terpisah; keduanya memakai modal pada halaman index.

### Data Create/Update

Minimal wajib:

- `name`: `required`, `string`, `max:255`.
- `email`: `required`, `email`, `max:255`, unique di `users`; saat update, email milik user yang sedang diedit di-ignore.
- `password`: `required` minimal 8 karakter saat create; saat update `nullable`, kosongkan kalau tidak ingin mengganti password.
- `role`: `required`, enum `App\Enums\UserRole`. Nilai di projek ini: `super_admin`, `admin`, `secretary`, `treasurer`, `student`.

Field profil opsional: `student_id`, `phone`, `shift`, `division`, `position`, `is_active`. `student_id` unique di `user_profiles`, dengan id profil milik user yang sedang diedit di-ignore.

Detail implementasi `app/Http/Controllers/UserController.php`:

- `validateUser()` berisi rule; `Rule::unique(...)->ignore(...)`, `Rule::enum(UserRole::class)`.
- `store()` memakai `DB::transaction`, membuat `User`, lalu membuat `profile`.
- `update()` memakai `DB::transaction`, `$user->update(...)`, `profile()->updateOrCreate(...)`; password hanya diisi kalau tidak kosong.
- `User` model casts `password` ke `hashed`, jadi jangan hash manual lalu mengisi lewat `User::create`/`update`. Cast `role` ke `UserRole`.
- `destroy()` menolak penghapusan akun sendiri. `user_profiles.user_id` di migration memakai `cascadeOnDelete`. Periksa relasi lain (mis. pesanan/stok) sebelum menghapus user pada skenario nyata.
- Flash berhasil memakai `back()->with('status', ...)`; error validasi otomatis tersedia di `$errors`; Blade memakai `@error(...)`, `old(...)`, `session('status')`.

### Blade Create/Update/Delete

```blade
{{-- Create --}}
<form method="POST" action="{{ route('user.store') }}">
    @csrf
    {{-- input name/email/password/role + field lainnya --}}
    <button type="submit">Simpan User</button>
</form>

{{-- Update: kirim semua field wajib, password boleh kosong --}}
<form method="POST" action="{{ route('user.update', $user) }}">
    @csrf
    @method('PATCH')
    {{-- input name/email/role + field lainnya; password kosongkan kalau tidak diubah --}}
    <button type="submit">Simpan Perubahan</button>
</form>

{{-- Delete --}}
<form method="POST" action="{{ route('user.destroy', $user) }}">
    @csrf
    @method('DELETE')
    <button type="submit" onclick="return confirm('Hapus user ini?')">Hapus User</button>
</form>
```

HTML form browser hanya mengirim `GET`/`POST`. `@method('PATCH')` / `@method('DELETE')` menulis hidden `_method`, dan `@csrf` menulis hidden `_token`. Semua form `POST`/`PATCH`/`PUT`/`DELETE` di `routes/web.php` wajib `@csrf`. Field error + old input contohnya:

```blade
<input name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="255">

@error('name')
    <span>{{ $message }}</span>
@enderror
```

View halaman user memakai:

```blade
@extends('layouts.dashboard')

@section('title', 'Kelola Pengguna - HIMAKA Admin Portal')

@section('content')
    {{-- daftar + form --}}
@endsection
```

### Test contoh yang sudah ada

```bash
php artisan test tests/Feature/AdminUserPageTest.php
```

Test menutup create, read/filter, update tanpa ganti password, update + ganti password, delete, delete diri sendiri, validasi, dan authorization. Contoh test CRUD lain: `StokPageTest`, `DeletePaperTypeTest`, `PaperTypeSeederTest`, `ProfileController`/feature test terkait profile.

---

## 2. Resep minimal untuk CRUD resource baru

Contoh hipotetis model `Book`, tabel `books`, satu kolom `name`. Sesuaikan nama + rule dengan kebutuhan; jangan tambah field “untuk nanti”.

### Langkah 1 — Scaffold + migration

```bash
php artisan make:model Book -mcrR
php artisan migrate
```

`-mcrR` membuat migration, controller resource, dan Form Request Store/Update. `-mcrR` adalah shortcut untuk `--migration --controller --resource --requests`. **Jangan** memakai `migrate:fresh` pada database berisi data. Kalau perlu test di database kosong/terpisah, baru reset di environment test.

Ubah migration `create_books_table`. Bentuk minimal:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
```

Kalau sudah `migrate`, perubahan kolom baru sebaiknya ditambahkan dengan migration baru, bukan mengubah migration lama yang sudah dijalankan.

### Langkah 2 — Model

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name'])]
class Book extends Model
{
    //
}
```

Projek ini juga memakai `protected $fillable = [...]`; contohnya `PaperType`. Pilih salah satu, **jangan kirim `$request->all()` tanpa `validated()` + `$fillable`**. Field yang boleh diisi user harus sempit.

### Langkah 3 — Form Request

`app/Http/Requests/StoreBookRequest.php` + `UpdateBookRequest.php`:

```php
public function authorize(): bool
{
    // Sudah diproteksi auth/role/policy di route?
    return true;
}

/** @return array<string, array<int, string>> */
public function rules(): array
{
    return [
        'name' => ['required', 'string', 'max:255'],
    ];
}
```

`authorize()` yang mengembalikan `true` hanya berarti tidak ada pemeriksaan tambahan di Form Request. **Proteksi akses tetap harus ada** di route/middleware atau policy. Jangan menaruh `$request->all()`. Baca `$request->validated()`.

Rule berguna lainnya: `nullable`, `integer`, `numeric`, `boolean`, `date`, `email`, `min`, `max`, `exists`, `unique`, `Rule::enum`, `Rule::unique(...)->ignore(...)`. Untuk update, pakai `required` atau `sometimes` sesuai apakah field dikirim penuh atau partial. Route model binding `{book}` + rule `exists` harus sesuai konteks; Laravel sudah resolve `Book $book` / `findOrFail` di controller resource.

### Langkah 4 — Controller

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(): View
    {
        return view('books.index', [
            'books' => Book::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('books.create');
    }

    public function store(StoreBookRequest $request): RedirectResponse
    {
        Book::query()->create($request->validated());

        return redirect()->route('books.index')->with('status', 'Data berhasil ditambahkan.');
    }

    public function show(Book $book): View
    {
        return view('books.show', ['book' => $book]);
    }

    public function edit(Book $book): View
    {
        return view('books.edit', ['book' => $book]);
    }

    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $book->update($request->validated());

        return redirect()->route('books.show', $book)->with('status', 'Data berhasil diperbarui.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $book->delete();

        return redirect()->route('books.index')->with('status', 'Data berhasil dihapus.');
    }
}
```

Baca versi generated `BookController` lebih dulu; scaffold hanya memberi skeleton. Untuk write lebih dari satu tabel, pakai `DB::transaction(...)`. Jangan menambah service layer kalau controller sudah sederhana; projek ini baru memakai service untuk logic order/stock/dashboard yang kompleks.

### Langkah 5 — Route

```php
use App\Http\Controllers\BookController;

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::resource('books', BookController::class);
});
```

Sesuaikan `role:...`; bila halaman memang publik, hapus middleware, tapi **tetap pasang authorization untuk create/update/delete**. Projek ini route permission memakai alias `role`; per-record permission lebih cocok memakai policy.

`Route::resource('books', BookController::class)` mendaftarkan:

| HTTP | URL | Nama route | Controller |
|---|---|---|---|
| `GET` | `/books` | `books.index` | `index` |
| `GET` | `/books/create` | `books.create` | `create` |
| `POST` | `/books` | `books.store` | `store` |
| `GET` | `/books/{book}` | `books.show` | `show` |
| `GET` | `/books/{book}/edit` | `books.edit` | `edit` |
| `PUT` / `PATCH` | `/books/{book}` | `books.update` | `update` |
| `DELETE` | `/books/{book}` | `books.destroy` | `destroy` |

Cek dengan `php artisan route:list --path=books`. Karena `routes/web.php` projek ini memakai route eksplisit, ikuti style resource yang sudah ada; `Route::resource` tidak wajib kalau route sengaja ditulis satu per satu.

### Langkah 6 — Blade

View baru di `resources/views/books`. Partial form:

```blade
{{-- resources/views/books/_form.blade.php --}}
<label for="name">Nama</label>
<input
    id="name"
    name="name"
    value="{{ old('name', $book->name ?? '') }}"
    required
    maxlength="255">

@error('name')
    <span>{{ $message }}</span>
@enderror
```

Create:

```blade
{{-- resources/views/books/create.blade.php --}}
@extends('layouts.dashboard')

@section('title', 'Tambah Book')

@section('content')
    <form method="POST" action="{{ route('books.store') }}">
        @csrf
        @include('books._form')
        <button type="submit">Simpan</button>
    </form>
@endsection
```

Edit:

```blade
{{-- resources/views/books/edit.blade.php --}}
@extends('layouts.dashboard')

@section('title', 'Ubah Book')

@section('content')
    <form method="POST" action="{{ route('books.update', $book) }}">
        @csrf
        @method('PATCH')
        @include('books._form', ['book' => $book])
        <button type="submit">Simpan Perubahan</button>
    </form>
@endsection
```

Delete (bisa dipanggil dari index/show/edit):

```blade
<form method="POST" action="{{ route('books.destroy', $book) }}">
    @csrf
    @method('DELETE')
    <button type="submit" onclick="return confirm('Hapus data ini?')">Hapus</button>
</form>
```

Index read + flash:

```blade
@extends('layouts.dashboard')

@section('title', 'Daftar Book')

@section('content')
    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <p>Periksa kembali isian yang salah.</p>
    @endif

    <a href="{{ route('books.create') }}">Tambah</a>

    <ul>
        @forelse ($books as $book)
            <li>
                <a href="{{ route('books.show', $book) }}">{{ $book->name }}</a>
                <a href="{{ route('books.edit', $book) }}">Ubah</a>
            </li>
        @empty
            <li>Belum ada data.</li>
        @endforelse
    </ul>
@endsection
```

Semua output `{{ ... }}` di-escape. `old()` mengembalikan input sebelumnya setelah validation error; `@error` menampilkan pesan per field. Gunakan `@checked`, `@selected`, `@js` hanya kalau perlu; pastikan value aman.

---

## 3. Contoh lain di projek ini — jangan anggap semua resource full CRUD

- **`PaperType` + `StokController` + `StokPageTest` + `DeletePaperTypeTest`**
  - Create `PaperType` di `StokController@store`, memakai `StorePaperTypeRequest`; read lewat `StokController@index`; create fields `name`, `course`, `specification`, `price`, `unit`, `image`; `stock` + `min_stock` dibuat `0`, `is_active` `true`.
  - Update `StokController@updatePaperType`, memakai `UpdatePaperTypeRequest`, **hanya** `price` + `is_active`. Route `POST /stok/paper-type/update`, nama `stok.paper-types.update`, bukan `PATCH`; proteksi `super_admin,admin,secretary`.
  - Store/destroy proteksi `super_admin,admin,secretary`; `stok` read proteksi `super_admin,admin,secretary,treasurer`.
  - `store` menyimpan image opsional ke disk `public`, path `products`; image update/delete terpisah. Failure store menghapus image baru kalau DB create gagal.
  - Delete `StokController@destroy`, route `DELETE /stok/paper-type/{paperType}`, nama `stok.paper-types.destroy`, **hanya kalau aman**: produk `PKT-A01` ditolak; ada `orderItems`, `stockMovements`, `stock != 0`, atau history muncul ditolak; image terkait dihapus kalau aman. **Nonaktifkan (`is_active=false`) lebih baik** kalau punya riwayat. Store route `POST /stok/paper-type`, nama `stok.paper-types.store`.
  - Karena update/destroy tidak memakai shape full CRUD, **reuse pattern existing**, jangan paksa `Route::resource`.
- **`PaperCategory`**
  - Model + migration + fillable/cast + `paperTypes()` relation tersedia, `PaperCategorySeeder` ada; **tidak ada controller CRUD** di `routes/web.php`. Untuk CRUD kategori, ikuti resep `Book`, atau perluas `StokController` kalau scope memang itu.
- **`ProfileController`**
  - `GET /profile`, `profile`, read profil user login + `PATCH /profile`, `profile.update`, update `phone`, `class_name`, `faculty`, bukan create/delete full CRUD. `profile()->updateOrCreate([], $data)`.
- **`OrderController` + `PesananController` + `CreateOrder`**
  - Order create `POST /pesanan` `orders.store`, read admin `GET /pesanan`, user `riwayat-pesanan`, create manual admin `orders.manual.store`, update status `orders.status`, payment `orders.payment`, handover `orders.handover`, dll. Bukan CRUD sederhana; jangan `$order->update($request->all())`. Ikuti service + `OrderStatus`, `OrderRuleViolation`, history, stock, payment rules. Update/delete tidak sembarang.
- **`UserProfile`**
  - Model profil terpisah `hasOne(UserProfile::class)`, dibuat/diupdate oleh `UserController`; untuk user sendiri `ProfileController` hanya update sebagian field. Cascade delete dari `user_profiles` hanya menghapus profil, periksa relasi lain.
- **`BerandaController`**
  - Controller ada tetapi belum dipakai untuk route CRUD; halaman `/`, `/beranda`, `/alur-pemesanan` memakai `Route::view`. (Catatan `AGENTS.md` yang menyebut projek frontend-only sudah tidak cocok dengan kode aktual.)

---

## 4. Checklist praktis

1. **Scope:** CRUD hanya field + relasi + hak akses yang diminta. Jangan tambah audit, soft delete, export, search, API, event, policy, repository, DTO, atau cache kalau tidak perlu.
2. **Migration:** kolom + type + nullable/default + unique/index + FK; `up()`/`down()`; jalankan `php artisan migrate`. Simpan migration baru; jangan edit migration shared yang sudah dijalankan. Jangan pakai `migrate:fresh` pada data penting.
3. **Model:** `$fillable`/`#[Fillable]` hanya field validated; cast (`boolean`, `integer`, `decimal`, `date`, enum); relation `hasOne`/`hasMany`/`belongsTo`; `foreignId()->constrained()` + `cascadeOnDelete` hanya kalau menghapus relasi memang diinginkan. Periksa apa yang terhapus/terekspos. `password` di `User` sudah `hashed`.
4. **Route:** method + URL + name + parameter + middleware. `POST` form untuk PATCH/PUT/DELETE + `@method`. `Route::resource` hanya kalau semua/tidak menghalangi route yang tidak perlu. **Authorization selalu server-side** (`auth`, `role`, policy); pisahkan role read/create/update/delete sesuai projek.
5. **Validation:** `FormRequest` atau `$request->validate`; `required`/`nullable`; max; format; `exists`; `unique` + ignore current; `validated()`, bukan `all()`. Re-validate di boundary, jangan percaya hidden field/UI. Kirim old input + `@error`.
6. **Controller:** route model binding / `findOrFail`; `create`, `update`, `delete`; `redirect()->route(...)` + flash `status`; `back()->withErrors(...)` kalau perlu. `DB::transaction` untuk perubahan multi-table. Hapus uploaded file/terkait hanya kalau tidak dipakai + history aman. Untuk delete, cari relasi + constraint `QueryException` + objek yang dihapus, seperti `StokController@destroy`. Sediakan `catch`/conflict + `lockForUpdate` kalau race condition relevan.
7. **View Blade:** `@extends('layouts.dashboard')`, `@section('content')`; `@csrf`; `@method`; `route()`; `old()`; `@error`; `$errors`; `session('status')`; `@forelse/@empty`; `{{ }}` escape; confirm untuk aksi destructive. Field disabled/readonly **tidak aman**; validasi ulang server + whitelist.
8. **Test:** create valid/invalid; read list/detail + ownership; update + old relation; delete + relation protection; unauthenticated `assertRedirect(route('login'))`, `assertForbidden`, `assertNotFound`, `assertSessionHasErrors`, `assertDatabaseHas`, `assertDatabaseMissing`, `assertSoftDeleted` hanya kalau soft delete. Contoh existing `AdminUserPageTest`. Jangan hapus test lama agar lulus; kalau test salah, perbaiki secara terbuka.
9. **Jalankan verifikasi:**

```bash
php artisan route:list --path=books   # ganti path sesuai resource
php artisan test                      # atau php artisan test tests/Feature/BookTest.php
vendor/bin/pint                        # format PHP; vendor/bin/pint --test untuk check
```

Perintah projek: `composer test`; single test `php artisan test tests/Feature/AdminUserPageTest.php`; filter `php artisan test --filter=Name`. Frontend `npm run build` hanya perlu kalau CSS/JS diubah. Build frontend tidak membuktikan CRUD DB.

---

## Snippet Eloquent ringkas

```php
// Create
$book = Book::query()->create(['name' => $name]);

// Read
$books = Book::query()->orderBy('name')->paginate(10);
$book = Book::query()->findOrFail($id); // atau route model binding

// Update — pilih salah satu:
$book->update(['name' => $name]);       // mass assignment
$book->fill(['name' => $name])->save(); // fill + save

// Delete
$book->delete(); // DELETE row + periksa relasi/cascade dulu
```

Untuk create/update, `$fillable` + `validated()` tetap diperlukan; `fill()` + `save()` maupun `create()`/`update()` **tidak menggantikan validation**. `findOrFail` + `create`/`update`/`delete` tidak perlu `DB::transaction` kalau hanya satu tabel; pakai transaction kalau perlu atomicity.
