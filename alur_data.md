# Alur Data CRUD — Halaman Detail Produk

Dokumen ini memetakan kode aktual proyek pada **2026-12-11**. Fokusnya adalah data produk pada halaman detail produk; perbedaan antara **yang sudah ada** dan **yang belum ada** ditandai secara eksplisit. Tidak ada kode aplikasi yang diubah.

## Kesimpulan singkat

- Halaman `GET /detail-produk/{id?}` adalah halaman **baca produk (Read)**. Halaman ini tidak memiliki form Create, Update, atau Delete produk.
- Produk yang ditampilkan berasal dari tabel `paper_types`, model `App\Models\PaperType`. `id` pada URL adalah `paper_types.id`, bukan `code`, `name`, atau `slug`.
- Hanya produk `is_active = true` yang boleh ditampilkan. ID tidak ditemukan, nonaktif, atau bukan angka menghasilkan **404**. `id` kosong memakai fallback legacy `code = 'PKT-A01'`, bukan produk pertama atau produk acak.
- CRUD produk sesungguhnya ada di **Admin Stok** `/stok`, bukan di halaman detail produk. Role `super_admin`, `admin`, `secretary` dapat mengelola produk; `treasurer` hanya dapat melihat halaman Stok; `student`, guest, dan role lain ditolak.
- Produk dibuat dengan `stock = 0`, `min_stock = 0`, `is_active = true`, dan `stock_movements` **tidak** dibuat saat produk dibuat. Stok awal harus lewat restok/opname. Produk baru aktif muncul di katalog + detail, tetapi checkout saat ini masih memilih `PKT-A01`, bukan produk baru.
- **Celah penting:** halaman detail produk mana pun memakai tombol checkout yang hanya mengirim `qty` dan `session`, tanpa `id` produk. `CheckoutController@index()` masih hardcode `PaperType::query()->where('code', 'PKT-A01')->firstOrFail()`. Jadi membuka `/detail-produk/{id}` untuk produk lain tidak berarti checkout akan memesan produk itu.

---

## 1. Sumber kebenaran dan peta kode

| Keperluan | Lokasi |
|---|---|
| Route halaman detail, katalog, checkout, Stok, pesanan | `routes/web.php` |
| Controller halaman detail produk | `app/Http/Controllers/DetailProdukController.php` |
| Controller katalog produk | `app/Http/Controllers/KatalogProdukController.php` |
| Controller checkout | `app/Http/Controllers/CheckoutController.php` |
| Controller admin Stok CRUD produk | `app/Http/Controllers/StokController.php` |
| Controller order | `app/Http/Controllers/OrderController.php` |
| Model produk | `app/Models/PaperType.php` |
| Model order dan item | `app/Models/Order.php`, `app/Models/OrderItem.php` |
| Model mutasi stok | `app/Models/StockMovement.php` |
| Service admin stok | `app/Services/StockAdmin.php` |
| Service pembuatan order | `app/Services/CreateOrder.php` |
| Service transisi order | `app/Services/OrderAdmin.php` |
| View halaman detail | `resources/views/user/detail-produk/index.blade.php` |
| View katalog | `resources/views/user/katalog-produk/index.blade.php` |
| View checkout | `resources/views/user/checkout/index.blade.php` |
| View admin Stok | `resources/views/admin/stok/index.blade.php`, `resources/views/admin/stok/modals.blade.php` |
| JS halaman detail | `resources/js/user/detail-produk.js` |
| Validasi tambah produk | `app/Http/Requests/StorePaperTypeRequest.php` |
| Validasi update harga/status | `app/Http/Requests/UpdatePaperTypeRequest.php` |
| Validasi replace gambar | `app/Http/Requests/UpdateProductImageRequest.php` |
| Validasi mutasi stok | `app/Http/Requests/AdjustStockRequest.php` |
| Validasi order | `app/Http/Requests/StoreOrderRequest.php` |
| Permission | `app/Enums/UserRole.php`, `app/Http/Middleware/EnsureRole.php`, `routes/web.php` |
| Migration produk | `database/migrations/2026_11_27_142454_create_paper_types_table.php`, `database/migrations/2026_12_03_000002_add_catalog_fields_to_paper_types_table.php`, `database/migrations/2026_12_10_000001_add_image_path_to_paper_types_table.php` |
| Migration order/stok | `database/migrations/2026_11_27_142517_create_order_items_table.php`, `database/migrations/2026_12_03_000006_add_snapshot_fields_to_order_items_table.php`, `database/migrations/2026_12_03_000010_create_stock_movements_table.php` |

---

## 2. Route CRUD aktual

### Produk `paper_types`

| Operasi | Route | Method | Middleware | Handler | Catatan |
|---|---|---|---|---|---|
| Buka halaman detail produk | `/detail-produk/{id?}` name `detail-produk` | GET | tidak ada `auth` pada registrasi route terakhir | `DetailProdukController@index` | `id` numeric optional; produk aktif; `whereNumber('id')`. |
| Buka katalog produk | `/katalog-produk` name `katalog-produk` | GET | `auth` | `KatalogProdukController@index` | Produk aktif + `category`, urut `name`. |
| Buka admin Stok | `/stok` name `stok` | GET | `auth` + `super_admin,admin,secretary,treasurer` | `StokController@index` | `StockAdmin::overview()`; indikator CRUD hanya `canManageOperations`. |
| **Create** produk | `/stok/paper-type` name `stok.paper-types.store` | POST | `auth` + `super_admin,admin,secretary` | `StokController@store` | `multipart/form-data`, `@csrf`, field produk + optional `image`. |
| **Update** harga + status | `/stok/paper-type/update` name `stok.paper-types.update` | POST | `auth` + `super_admin,admin,secretary` | `StokController@updatePaperType` | Hanya `price`, `is_active`. |
| **Update** gambar | `/stok/paper-type/image/update` name `stok.paper-types.image.update` | POST | `auth` + `super_admin,admin,secretary` | `StokController@updateImage` | Replace `image_path`; required upload; optional hanya berarti optional saat membuat produk. |
| **Update** stok masuk | `/stok/adjust` name `stok.adjust`, `type=restock` | POST | `auth` + `super_admin,admin,secretary` | `StokController@adjust` → `StockAdmin::adjust(..., StockMovementType::In, ...)` | `amount >= 1`, `note` optional, stok bertambah. |
| **Update** stok opname | `/stok/adjust` name `stok.adjust`, `type=opname` | POST | `auth` + `super_admin,admin,secretary` | `StokController@adjust` → `StockAdmin::adjust(..., StockMovementType::Adjustment, ...)` | `amount >= 0`, stok menjadi nilai fisik `amount`, `note` optional. |
| **Delete** produk | `/stok/paper-type/{paperType}` name `stok.paper-types.destroy` | DELETE | `auth` + `super_admin,admin,secretary` | `StokController@destroy` | Safe hard delete untuk produk bersih; `@csrf`, `@method('DELETE')`, confirmation; bukan halaman detail produk. |
| Nonaktifkan produk | `/stok/paper-type/update` | POST | `auth` + `super_admin,admin,secretary` | `StokController@updatePaperType` | `is_active=0`, `price` current atau harga valid; `paper_type_id`. Untuk produk berriwayat/stok tidak selalu bisa hard delete. |

Form admin menyatukan harga/status, gambar, restok/opname, dan tambah produk. Tombol:

- **Tambah Produk** → `stok.paper-types.store`
- **Simpan Harga & Status** → `stok.paper-types.update`
- **Simpan Gambar** → `stok.paper-types.image.update`
- **Simpan Perubahan Stok** → `stok.adjust`
- **Hapus** → `stok.paper-types.destroy`

### Sumber-kebenaran harga dan order

`POST /pesanan` name `orders.store` publik dengan `throttle:10,1` + CSRF, menerima `items`, `pickup_session_id`, `payment_method`, `name`, `student_id`, `contact`, `class_name`, `pickup_date`, `notes`, `idempotency_key`, dan `user_id` ditambahkan server dari session. `CreateOrder` **tidak menerima harga dari browser**; `unit_price`, snapshot produk, dan `total_amount` diambil/dihitung dari database. `quantity` per item integer **1–50** di `StoreOrderRequest`; UI detail produk clamp 1–50; `CheckoutController` juga clamp query `qty` 1–50. Produk `is_active` harus true; `PaperType::id` harus exists. Urutan halaman detail hanya mengatur `paper_type_id`, belum sebenarnya mengirim id produk.

---

## 3. READ — Alur halaman detail produk

### Request → controller → query → view

```mermaid
flowchart TD
    A["Katalog / link /detail-produk/{id}"] --> B["GET /detail-produk/{id?}"]
    B --> C{"id kosong?"}
    C -- "ya" --> D["PaperType::active + code = PKT-A01"]
    C -- "tidak" --> E["PaperType::active + whereKey(id)"]
    D --> F{"firstOrFail() menemukan produk aktif?"}
    E --> F
    F -- "tidak" --> G["404"]
    F -- "ya" --> H["view user.detail-produk.index<br/>package + sessions"]
    H --> I["Render name, price, description/specification,<br/>image_path/fallback, pickup sessions, quantity"]
    I --> J["Pilih qty 1–50 + pickup_session"]
    J --> K["GET /checkout?qty={qty}&session={pickup_session_id}"]
    K --> L["CheckoutController<br/>saat ini package = PKT-A01<br/>(bukan id produk)"]
```

Di katalog, tombol **Pesan Sekarang** per produk memakai `onclick="window.location.href='{{ route('detail-produk', ['id' => $package->id]) }}'"`, bukan `<a href="...">`; `id` produk dikirim ke halaman detail, belum ke checkout.

### Query aktual

```php
$packageQuery = PaperType::active();

if ($id !== null) {
    $packageQuery->whereKey($id);
} else {
    $packageQuery->where('code', 'PKT-A01');
}

$package = $packageQuery->firstOrFail();
$sessions = PickupSession::active()->ordered()->get();
```

### Data `PaperType` yang relevan di DB

| Field | Tipe konsepual | Keterangan |
|---|---|---|
| `id` | integer PK autoincrement | Identitas produk; dipakai route `/detail-produk/{id}` dan `items[0][paper_type_id]`, jika checkout memang memakai produk ini. |
| `paper_category_id` | nullable FK → `paper_categories.id`, `nullOnDelete` | Kategori; tidak wajib dan tidak dirender di halaman detail. Tidak diisi form Add Produk. |
| `name` | string, wajib | Nama produk; `max:255`; dirender sebagai title/H1/alt. Tidak unik. |
| `code` | nullable string(30), unique | Kode produk; tidak diinput form Add Produk; `PKT-A01` fallback checkout + no-id detail + protected delete; `PKT-A01` image fallback legacy. Tidak diedit admin Stok. |
| `course` | string, wajib | Jenis / mata praktikum; `max:255`; snapshot `order_items.course`; tidak diedit admin Stok. |
| `specification` | nullable string, `max:255` | Spesifikasi; fallback `description` bila `description` kosong; dipecah koma di katalog. Snapshot `order_items.paper_specification`. Tidak diedit admin Stok. |
| `price` | decimal(10,2), wajib | Harga satuan. Min `0`, max `99999999.99`, maksimal 2 desimal. **Update** hanya `price`. Harga baru berlaku untuk order baru; order lama snapshot tidak berubah. |
| `unit` | string, wajib, max 20 | Satuan jual; default `lembar`; diisi form create; snapshot `order_items.unit`; tidak diedit admin Stok. |
| `sheets_per_unit` | nullable integer | Field model/DB; tidak diinput admin Add Produk dan tidak dipakai halaman detail. |
| `stock` | integer default 0 | Stok fisik. **Update** lewat `StockAdmin`, bukan `price`/status. Order memakai `quantity`, stok keluar terjadi `printed → ready`. |
| `min_stock` | integer default 0 | Batas minimum untuk indikator `is_low_stock`; tidak diedit admin Stok; tidak memblok order. |
| `description` | nullable text | Deskripsi panjang; dirender `description ?: specification`. Tidak diinput admin Add Produk; tidak diedit admin Stok. |
| `image_path` | nullable string, relative path | Path generated di disk `public`, biasanya `products/{generated-name}`; DB tidak menyimpan binary. **Create** optional `image`; **Update** replace `image_path`. |
| `is_active` | boolean default true | `PaperType::active`; hanya produk aktif tampil/order baru. **Update** `is_active`. Nonaktif tidak menghapus riwayat. |
| `created_at` / `updated_at` | timestamps | Timestamp Laravel; `updated_at` berubah saat update produk. |

### Yang benar-benar dirender di halaman detail

- `name`, `price`, `description ?: specification`, `specification` fallback, dan `code` untuk cek fallback image legacy `PKT-A01`.
- Gambar `Storage::disk('public')->url($package->image_path)` bila `image_path` terisi. Bila kosong:
  - `PKT-A01` memakai image hardcoded legacy, atau
  - produk lain menampilkan ikon `inventory_2`.
- Pilihan sesi pengambilan dari `PickupSession`, `name`, `time_range`, `id`, `slug`; halaman menampilkan lokasi, tetapi lokasi pengambilan statis.
- `qty`, `session`, total tampilan, tombol **Pesan Sekarang**, tombol placeholder yang tidak terhubung CRUD produk.
- Kuantitas `readonly`, dikontrol tombol +/−; `clampQuantity(value, 1, 50)`, `NaN → 1`, `formatRupiah`, `lineTotal`, `checkoutUrl`. Subtotal hanya tampilan; harga checkout/order tetap dari server.
- `checkoutUrl(base, quantity, sessionId)` menghapus query `session`, set `qty`, dan set `session` bila `sessionId` terisi. **Tidak** set `id`, `paper_type_id`, `product`, atau `product_id`.
- `title`, meta description, `image alt`, nama produk di-render Blade `{{ }}` / `@section`, bukan raw HTML.

---

## 4. CREATE — Tambah produk

### Aktor dan lokasi

Role `super_admin`, `admin`, `secretary`. Form `addPaperTypeForm`, `POST /stok/paper-type`, `enctype="multipart/form-data"`, `@csrf`. Tombol dan form hanya dirender jika `auth()->user()->role->canManageOperations()`. `treasurer`, `student`, guest tidak bisa; server-side route tetap melakukan otorisasi.

### Input aktual

| Field | Wajib? | Validasi / transformasi | Disimpan ke |
|---|---|---|---|
| `name` | wajib | string max 255; `trim`. | `paper_types.name`. |
| `course` | wajib | string max 255; `trim`. | `paper_types.course`. |
| `specification` | optional | string max 255; `trim`; string kosong → `null`. | `paper_types.specification`. |
| `price` | wajib | numeric min `0`, max `99999999.99`, `decimal:0,2`. | `paper_types.price`. |
| `unit` | wajib | string max 20; `trim`; kosong/absen → `lembar`. | `paper_types.unit`. |
| `image` | optional | `image`, `mimes:jpg,jpeg,png,webp`, `max:2048` KB; `getimagesize`; `''`/`null` diterima; original filename tidak dipakai; no remote URL. | File di disk `public` `products/`; relative generated path di `paper_types.image_path`. |
| `image_path` | tidak diterima dari client | Diisi server hanya setelah `$image->store('products', 'public')`. | `paper_types.image_path`. |

### Field yang **tidak** diinput form Add Produk

- `id` generated DB.
- `code`, `paper_category_id`, `sheets_per_unit`, `description`, `min_stock` tidak diset; `code`/`paper_category_id`/`sheets_per_unit`/`description` kosong, `min_stock=0`.
- `stock=0`; `stock` awal tidak diinput; `stock_movements` tidak dibuat.
- `is_active=true`.
- `image_path` diisi server hanya setelah `$image->store('products', 'public')`, bukan dari input `image_path` client; nilai `image_path=null` bila `image` kosong.
- `created_at`, `updated_at`, dan field profile/order lain bukan field produk.

### Proses

```mermaid
flowchart TD
    A["Admin kirim Add Produk"] --> B["StorePaperTypeRequest::authorize + prepareForValidation + rules"]
    B -- "invalid" --> X["back + errors + old input; tidak ada DB row/file baru"]
    B -- "valid" --> C{"image ada?"}
    C -- "tidak" --> E["image_path=null"]
    C -- "ya" --> D["simpan upload ke disk public/products dengan nama generated"]
    D -- "store=false" --> X2["RuntimeException; tidak ada produk"]
    D --> E2["image_path=relative generated path"]
    E --> F["PaperType::create(..., stock=0, min_stock=0, is_active=true)"]
    E2 --> F
    F -- "DB error" --> Y["hapus file upload baru jika ada; rethrow"]
    F --> Z["back + status: Produk {name} ditambahkan."]
    Z --> R["Produk aktif muncul di katalog/detail bila query active; checkout product tidak otomatis diarahkan ke id ini"]
```

Image store terjadi sebelum insert DB. Jika insert DB gagal, file upload baru dihapus. Validasi yang gagal terjadi sebelum file disimpan. Tidak ada `StockAdmin::adjust`, `StockMovement`, perubahan stok produk lain, perubahan order, perubahan `total_amount`, atau perubahan harga order lama.

---

## 5. UPDATE — Perubahan produk

### 5.1 Harga + status aktif

Route `POST /stok/paper-type/update`, `UpdatePaperTypeRequest`, `StokController@updatePaperType`.

Input:

- `paper_type_id`: required integer; `exists:paper_types,id`.
- `price`: required numeric min `0`, max `99999999.99`, `decimal:0,2`.
- `is_active`: required boolean; form kirim hidden `is_active=0` + checkbox `is_active=1`.

Satu-satunya kolom produk yang diupdate:

```php
$paperType->update([
    'price' => $data['price'],
    'is_active' => $request->boolean('is_active'),
]);
```

Output `back()->with('status', "Harga dan status {$paperType->name} diperbarui.")`. Jika validasi gagal, Laravel `back()->withErrors(...)->withInput()`; view memberi error + `old()`. Admin Stok menampilkan error pertama global; form menampilkan error per field bila ada.

**Tidak diupdate:** `name`, `course`, `specification`, `unit`, `description`, `code`, `paper_category_id`, `stock`, `min_stock`, `sheets_per_unit`, `image_path`, `created_at`. **Tidak dibuat `stock_movements`.** Harga/status perubahan tidak mengubah `order_items.unit_price`, `order_items.paper_name`, `order_items.course`, `order_items.paper_specification`, `order_items.unit`, `orders.total_amount`, `order_payments`, `stock_movements`, atau order lama. Menonaktifkan produk tidak menghapus order item/stok; menonaktifkan produk tidak memblokir proses order lama asal stok dan aturan lifecycle terpenuhi. Mengubah harga hanya memengaruhi order baru.

### 5.2 Replace gambar produk

Route `POST /stok/paper-type/image/update`, `UpdateProductImageRequest`, `StokController@updateImage`. Form mengirim `paper_type_id`, `image`, `_token`, `formaction`, `formmethod="post"`, `formnovalidate`, submit `Simpan Gambar`; form shared `multipart/form-data`. Input image **required**, `jpg/jpeg/png/webp`, max `2048` KB, content valid; `paper_type_id` required integer exists. Form says kosongkan untuk mempertahankan gambar hanya jika tidak menekan **Simpan Gambar**; menekan **Simpan Gambar** tanpa file ditolak validation.

Proses aktual:

1. Ambil `paper_types` berdasarkan `paper_type_id`.
2. Simpan `$oldPath = image_path`.
3. Simpan upload baru ke disk `public`, folder `products`, nama generated; original client filename tidak dipercaya.
4. Jika `$newPath === false` atau `''`, `RuntimeException`.
5. Update hanya `paper_types.image_path` menjadi `$newPath`. Harga, stok, status, order, order item, stock movement tidak berubah.
6. Jika DB update melempar exception, hapus file baru `$newPath`, lalu rethrow; DB `image_path` lama dan file lama tetap.
7. Setelah DB update sukses, jika `$oldPath` string nonempty, berbeda dari `$newPath`, dan `isProductImagePath($oldPath)`, coba hapus file lama.

Guard `isProductImagePath` menerima hanya path relative `products/`, menolak `..`, NUL; tidak menerima `public/x`, `x`, `/tmp`, `products/../x`, URL, `products-safe`, dll. Folder `products/`. Tidak menghapus image di luar `products/`. **Tidak ada shared-path check pada `updateImage`.** Penghapusan file lama tidak di-rollback jika `Storage::disk('public')->delete()` mengembalikan `false` atau melempar; produk di DB sudah mengarah ke file baru. Tidak ada `stock_movements`, snapshot image di order, atau transaksi DB + filesystem atomic.

### 5.3 Stok

Route `POST /stok/adjust`, `AdjustStockRequest`, `StokController@adjust` → `StockAdmin::adjust`. Input `paper_type_id`, `type=restock|opname`, `amount`, `note` (max 255; optional), `_token`. Amount integer; `restock` min `1`; `opname` min `0`. Stok `unsigned`, setelah perubahan tidak boleh `< 0`. `note`. `paper_type_id`. Output `Stok {name} diperbarui.`

Stok **tidak** diubah lewat halaman detail produk. Stok juga bukan `description`/`name`/`price` update. `StockAdmin::adjust` memakai `DB::transaction`, `PaperType::query()->lockForUpdate()->findOrFail`, membaca `$before`, `$after`, dan membuat `stock_movements`. Halaman admin mengirim `restock`/`opname`; service menerima `StockMovementType::In`/`Adjustment`. `StockMovementType::Out` juga ada di service untuk pengurangan, tetapi route admin ini tidak menerima `out` dan tidak mengekspos manual `out`.

| Mode | `paper_types.stock` | `stock_movements.type` | `stock_movements.quantity` | `stock_before → stock_after` |
|---|---|---|---|---|
| `restock` | `$before + $amount` | `in` | `+$amount` | `$before → $before + $amount`. |
| `opname` | `$amount` | `adjustment` | `$amount - $before`, bisa + / − / `0` | `$before → $amount`. |
| Konsumsi order `printed → ready` | `$before - $qty` | `out` | `-$qty` | `$before → $before - $qty`. |

Stok `reference`, `note`, `created_by`. Untuk `StockAdmin::adjust`, `created_by` user admin; `note` opsional. Untuk `consumeForOrder`, `reference = order.code`, `note = Pengurangan stok untuk pesanan {code}.`, `created_by` actor. `StockAdmin::adjust` `restock`/`opname` tidak mengisi `reference`. `StockMovement` snapshot stok integer. Kegagalan `after < 0` rollback transaksi + `stock_movements`. `StockAdmin::overview()` `needed`, `deficit`, `totalTypes`, `activeTypes`, `inventoryValue`, `queueOrders`, `activeOrders`, `lastAudit`. `needed` hanya menghitung `order_items` untuk order `ordered` + `printed`, bukan `ready`, `picked_up`, `cancelled`. Stok `min_stock` hanya memberi indikator, tidak auto restock.

### 5.4 Field yang tidak punya CRUD di halaman ini

Belum ada edit produk untuk `name`, `course`, `specification`, `unit`, `description`, `code`, `paper_category_id`, `sheets_per_unit`, `min_stock`, `stock` langsung, atau update parsial selain harga/status/gambar/stok di atas. Belum ada CRUD kategori dari halaman detail. `PaperType::$fillable` lebih luas dari form admin; itu tidak berarti route update tersedia.

---

## 6. DELETE — Hapus produk

Route `DELETE /stok/paper-type/{paperType}` name `stok.paper-types.destroy`; `PaperType` route-model binding; `StokController@destroy`. Role `super_admin`, `admin`, `secretary`; `auth`. Guest redirect login; `treasurer`, `student`, role lain `403`. Blade confirmation bukan pengaman data; server checks tetap wajib. Tidak ada `force`, `forceDelete`, raw delete, bulk delete, `SoftDeletes`, `deleted_at`, migration, atau cascade delete produk. **Bukan** aksi di halaman detail produk.

### Syarat safe hard delete

Dalam `DB::transaction`, ambil row `PaperType::query()->lockForUpdate()->findOrFail(...)`. Delete hanya bila **semua** syarat berikut:

1. `code !== 'PKT-A01'`; `PKT-A01` dilindungi karena checkout + no-id detail hardcode `PKT-A01`, `PaperTypeSeeder` memilih `PKT-A01`, katalog punya fallback image legacy `PKT-A01`, dan checkout `firstOrFail`; saran `is_active=false`.
2. `! $fresh->orderItems()->exists()`; tidak ada `order_items` untuk semua status order (`ordered`, `printed`, `ready`, `picked_up`, `cancelled`, order lama, order baru).
3. `! $fresh->stockMovements()->exists()`; tidak ada `stock_movements` jenis `in`, `out`, `adjustment`, positif/negatif/nol history. Karena `stock_movements.paper_type_id` `cascadeOnDelete`, check ini mencegah audit stok ikut terhapus.
4. `(int) $fresh->stock === 0`.
5. Produk tidak harus `is_active=true`; produk `is_active=true` atau `is_active=false` boleh dihapus bila syarat di atas bersih.

Jika syarat gagal, return error key `paper_type`, produk + riwayat + stok + file tidak berubah. Pesan yang digunakan meliputi:

- `Produk PKT-A01 masih dipakai checkout. Nonaktifkan produk.`
- `Produk tidak dapat dihapus karena memiliki riwayat pesanan. Nonaktifkan produk.`
- `Produk tidak dapat dihapus karena memiliki riwayat mutasi stok. Nonaktifkan produk.`
- `Stok produk masih tersisa. Nonaktifkan produk.`
- `Produk tidak dapat dihapus karena mulai memiliki riwayat. Nonaktifkan produk.`

Race `QueryException` dengan SQL state `23000` / `23503` ditangkap menjadi error `paper_type`, bukan silent success; DB lain di-rethrow. `order_items.paper_type_id` `restrictOnDelete` tetap pengaman terakhir. Karena `order_items` tidak boleh ada, `orders` order lama tidak terhapus. Snapshot `order_items`, `orders.total_amount`, `order_items.unit_price`, `stock_movements`, `paper_name`, `course`, `paper_specification`, `unit`, `payment`, `status`, `payment_status` tidak perlu dan tidak akan diubah. Produk tidak bisa dihapus sekadar karena stok di-set `0` setelah ada mutasi; **Nonaktif** (`is_active=false`) adalah fallback untuk produk berriwayat/stok.

### Image pada hard delete

Cleanup gambar **setelah DB commit**, best-effort, hanya jika:

- `image_path` string nonempty,
- `isProductImagePath($imagePath)` (`products/`, no `..`, no NUL),
- tidak ada `PaperType` lain dengan `image_path` yang sama.

Kemudian `Storage::disk('public')->delete($imagePath)`. `false` atau `Throwable` hanya `Log::warning`; produk di DB sudah dihapus; tidak rollback; tidak mengklaim file fisik pasti terhapus. Orphan file aman daripada menghapus shared/unsafe data. File di `products/` yang shared, unsafe, missing, `null`, `''`, di luar `products/`, atau sudah dihapus tidak dihapus; produk bersih tetap bisa dihapus. Rejected delete tidak menyentuh file. Tidak ada penghapusan directory atau image order print. Jika produk punya `order_items`, hard delete ditolak; Nonaktif tidak menghapus `image_path`.

### Alternatif Nonaktif

Untuk produk berriwayat, produk stok, produk sistem, atau produk tidak dijual lagi, `is_active=false`. Produk hilang dari katalog + halaman detail aktif + order baru, tetap ada di admin Stok + history + stok + image. Produk `PKT-A01` `is_active=false` menghilangkan produk dari katalog + halaman detail aktif; no-id `/detail-produk` `404`; `/detail-produk/{id}` `404`. Checkout rendering `CheckoutController` tidak memeriksa `is_active`, hanya `where('code','PKT-A01')->firstOrFail()`; jika row `PKT-A01` masih ada, checkout `GET` tetap bisa render saat produk Nonaktif, tetapi checkout submit akan ditolak `CreateOrder`. `PaperTypeSeeder` memilih `PKT-A01`; katalog fallback image `PKT-A01` tidak menjadikan produk `PKT-A01` wajib active. Order lama tidak dihapus. Untuk produk biasa `is_active=false` juga membuat katalog tidak menampilkan, halaman detail `404`, order baru ditolak. Harga/status update tetap memerlukan `price` valid walaupun hanya mengubah status.

---

## 7. Relasi data dan dampak perubahan

```mermaid
erDiagram
    paper_categories ||--o{ paper_types : "paper_category_id nullable nullOnDelete"
    paper_types ||--o{ order_items : "paper_type_id restrictOnDelete"
    paper_types ||--o{ stock_movements : "paper_type_id cascadeOnDelete, but hard delete checked"
    paper_types ||--o{ order_items : "snapshot retained"
    orders ||--o{ order_items : "order_id cascadeOnDelete"
    orders ||--o{ order_status_histories : "history"
    orders ||--o{ order_payments : "payment"
    paper_types {
        int id PK
        string name
        string code UK "nullable"
        string course
        decimal price "actual decimal(10,2)"
        int stock
        boolean is_active
        string image_path "nullable relative"
    }
    order_items {
        int id PK
        int order_id FK
        int paper_type_id FK
        string paper_name "snapshot"
        string course "snapshot"
        string paper_specification "snapshot"
        int quantity
        string unit "snapshot"
        decimal unit_price "snapshot"
    }
    stock_movements {
        int id PK
        int paper_type_id FK
        string type "in out adjustment"
        int quantity
        int stock_before
        int stock_after
        string reference "nullable"
        string note "nullable"
    }
```

*Catatan diagram ringkas:* `price` diagram sederhana; tipe sebenarnya `decimal(10,2)`. `order_items.paper_type_id`, `order_items.order_id`, `stock_movements.paper_type_id`, `paper_category_id` relasi sesuai migration. Tidak ada relasi `image_path` ke `order_files`. Tidak ada soft delete.

### Snapshot `order_items`

Saat order dibuat, `CreateOrder` menyalin dari `PaperType` **nilai saat itu**:

- `paper_name = name`
- `course = course`
- `paper_specification = specification`
- `unit = unit`
- `unit_price = price`
- `quantity`
- `paper_type_id`

`order_items` snapshot `paper_name`, `course`, `paper_specification`, `unit`, `unit_price`, `quantity`, `paper_type_id`. `unit_price` + `quantity`, `OrderItem::subtotal`, `orders.total_amount`, `Order::total`, `OrderReport`, riwayat pesanan, print/payment `orders.total_amount`, `order_payments`, status history **tidak** bergantung pada perubahan master `PaperType`. Mengubah `name`, `course`, `specification`, `unit`, `price`, `image_path`, `is_active`, stok setelah order dibuat tidak retroaktif mengubah order. Product image tidak snapshot di `order_items`; hanya `order_files` untuk berkas cetak per order, terpisah. `paper_type_id` tetap FK, jadi product dengan `order_items` tidak bisa hard delete, tetapi dapat Nonaktif. `CreateOrder` memakai `PaperType::active`, harga server, `UNIQUE(order_id,paper_type_id)`, `quantity`, dan snapshot `unit_price`. `Order` `total_amount` disimpan, juga bisa dihitung dari item saat relasi loaded.

### Lifecycle order dari produk

1. `CreateOrder` membuat `orders` status `ordered`, `payment_status=unpaid`, `total_amount`, `order_items`, `order_status_histories`. Order belum mengurangi stok.
2. `OrderAdmin`: `ordered → printed`, `ordered → cancelled`, `printed → ready`, `ready → picked_up`. `cancelled`, `picked_up`, `printed`, `ordered`, `ready`. Cancel hanya dari `ordered`, `cancelled_reason` wajib; `printed` → `ready` + `ready` → `picked_up` masih lanjut; hanya `picked_up` + `cancelled` terminal. `ordered → printed` tidak mengurangi stok; `printed → ready` memanggil `StockAdmin::consumeForOrder`, memeriksa stok `>= quantity`, mengunci `PaperType`, membuat `stock_movements.type=out`. Stok `stock` `paper_types` dikurangi saat `printed → ready`, bukan saat order `ordered`, `printed`, `ready`, `picked_up`, `cancelled`, atau `ordered → printed`. `ordered` + `printed` `needed`; `ready`, `picked_up`, `cancelled` tidak.
3. `OrderAdmin::markPaid` / `handover`, `PaymentMethod`, `order_payments`, `payment_status`, `paid_at`. Pembayaran produk tidak memengaruhi `paper_types`. `ordered`, `printed`, `ready` payable; `handover` hanya `ready`, `collect_cash`; `markPaid`; `cancelled`. Product price changes tidak mengubah amount order.
4. Order read: `/cek-status-tiket`, `OrderController@lookup`, `Order::lookup(code,student_id)`, `items.paperType`, `pickupSession`; order `items.paperType?->name ?? paper_name`, snapshot fields `paper_name`, `course`, `paper_specification`, `unit`. `GET /riwayat-pesanan` login. Admin `GET /pesanan`. Product `is_active=false` atau nama produk berubah tidak menghapus snapshot. Hard delete product hanya untuk order tidak pernah memakainya.

### Stok `StockMovement`

- `id`, `paper_type_id`, `type`, `quantity`, `stock_before`, `stock_after`, `reference`, `note`, `created_by`, `created_at`, `updated_at`.
- `StockMovementType::In`, `Out`, `Adjustment`; string `in`, `out`, `adjustment`.
- `created_by` nullable FK `users.id`, `nullOnDelete`.
- `stock` integer unsigned; `stock_movements` integer signed `quantity`, `stock_before`, `stock_after`.
- `stock` `min_stock`, `needed`, `is_low_stock`, `inventoryValue`. `StockAdmin::overview` semua produk termasuk Nonaktif, tidak hanya active.
- Order create tidak membuat `StockMovement::Out`; product create tidak membuat `StockMovement::In`. `StockMovement::In` restock + product `stock`; `Adjustment` opname; `Out` order `printed → ready`. `StockAdmin::adjust(...StockMovementType::In...)`, `adjust(...Adjustment...)`, `consumeForOrder`. `Out` `StockAdmin` mendukung `amount` dan check negative; route admin tidak menerima `out`.

---

## 8. Validasi, error, atomicitas, dan permission

### Validasi `PaperType`

**Create:**

- `name`: required string max 255; trim; no uniqueness validation in `StorePaperTypeRequest`; DB `name` tidak unique.
- `course`: required string max 255; trim.
- `specification`: nullable string max 255; trim; empty string → `null`.
- `price`: required numeric min `0`, max `99999999.99`, `decimal:0,2`.
- `unit`: required string max 20; trim; missing → `lembar`.
- `image`: optional; `image`, `mimes:jpg,jpeg,png,webp`, `max:2048` KB; `getimagesize`; rejects PDF/SVG/PHP/spoofed/invalid/oversized; `''`, `null`, missing accepted; no `image_path` injection.
- `is_active`, `stock`, `min_stock`, `code`, `paper_category_id`, `description`, `sheets_per_unit`, `image_path`, `id` not accepted from client for create.

**Update harga/status:** `paper_type_id`, `price`, `is_active`. **Image:** `paper_type_id`, `image`. **Stok:** `paper_type_id`, `type`, `amount`, `note`. **Delete:** only `paperType` route binding + CSRF + `_method=DELETE`; no `force`, `image_path`, `paper_type_id`, `force`, `order`, `stock`, etc.

### Feedback

- Validation failure: `back()->withErrors(...)->withInput`, `@error`, `old()`, session reopen add form/stock form pada admin Stok. Browser file selection tidak dapat di-repopulate; user memilih ulang image. Invalid image tidak mengubah DB + file lama + file baru.
- Create/update/image/stock/delete success: `session('status')`, rendered di admin Stok; return `back`.
- Product read failure: `404`; inactive/unknown/non-numeric id; no silent fallback to `PKT-A01` when `id` dikirim.
- Order rule violation: `OrderRuleViolation` → `back()->withErrors(['order'=>...])->withInput`, atau `422` JSON. Order validation `StoreOrderRequest` back + errors + old input + same `idempotency_key`.
- Admin `$errors->any()`, `$errors->first()`; key `paper_type` untuk delete guards; `paper_type_id`, `price`, `is_active`, `image`, `amount`, `type`, `note`, name/course/specification/unit `@error` pada create/edit form yang memilikinya.
- `@csrf`; shared stock modal `POST` + `formnovalidate` + `formaction` + `formmethod="post"`; `formnovalidate` tidak mengganti validasi server; form **Hapus** terpisah memakai `@method('DELETE')`; no nested form.
- `CreateOrder` retry `code` bentrok max `5`; `idempotency_key` UUID optional; duplicate key returns existing order tanpa order baru; `UNIQUE(orders.code)`; `UNIQUE(order_id,paper_type_id)`; `CreateOrder::normalizeItems` menggabungkan duplicate `paper_type_id`, tetapi `StoreOrderRequest` memvalidasi `distinct`; `quantity`. Stok `ORDER lock`, `PaperType lock`, transaction.

### Role summary

- **Guest:** halaman detail produk boleh dibuka; katalog/checkout admin butuh login; admin Stok redirect login; order publik tidak butuh login server tapi checkout form efektif untuk user login; `POST /pesanan` membutuhkan `name`, `student_id`, dll.
- **Student:** halaman detail + checkout + order; tidak bisa `/stok`, CRUD produk, image, stock, delete.
- **Secretary + Admin + SuperAdmin:** `canManageOperations`; `POST` + `DELETE` existing admin CRUD produk; create/update/image/stock/delete produk.
- **Treasurer:** `/stok` read, `/pesanan`, `/keuangan`, `/dashboard`; tidak create/update/delete produk; `POST /stok/adjust`, `POST /stok/paper-type*`, `DELETE /stok/paper-type/*` `403`; harga/status `price`, `is_active`, `paper_type_id` forbidden server-side. Order payment/handover terpisah `super_admin`, `treasurer`.
- Request `authorize()` di `StorePaperTypeRequest`, `UpdatePaperTypeRequest`, `UpdateProductImageRequest`, `AdjustStockRequest`, `StoreOrderRequest` `true`; proteksi authorization route middleware. Halaman detail tidak require admin; produk CRUD tidak require ownership karena produk tidak dimiliki user.
- `PaperType` tidak punya `user_id`, `owner`, `created_by`; no multi-tenant product ownership. `order_items`/orders punya user fields, tetapi produk CRUD admin bukan CRUD per user.

---

## 9. Peta unit test yang mengunci perilaku

### Halaman detail + katalog

- `tests/Feature/DetailProdukViewTest.php`: price/name/description/specification/session dari DB; `PaperType::id`; active; inactive + unknown + nonnumeric 404; no-id `PKT-A01`; description/specification kosong; escaping; `image_path`; no fallback leakage; `data-base-price`; qty.
- JS aktual test `resources/js/user/detail-produk.test.js`: `clampQuantity`, `formatRupiah`, `lineTotal`, `checkoutUrl`, session, `render`, quantity, checkout link, `qty` clamp.
- `tests/Feature/KatalogProdukPageTest.php`: active `paper_types`, category, price, stock, image, per-product `route('detail-produk',['id'=>$package->id])`, empty, inactive; per-id links. Saat ini katalog memakai `onclick="window.location.href='...'"`, bukan `<a href="...">`. Beberapa test baseline katalog di repo mengharapkan `href` / spacing `Rp` + harga dan perlu diperbaiki terpisah, bukan dari perubahan doc ini.
- `tests/Feature/CheckoutViewTest.php`, `CheckoutOrderTest.php`: checkout currently `PKT-A01`; `items[0]`, `qty`, `session`, `quantity`, `price`, `image_path`, order snapshot; currently `qty`; checkout clamp. `CheckoutOrderTest` + `CreateOrderTest` + `StockDeductionTest`: product `id`, `is_active`, price server, `unit_price`, snapshot, total, stock `printed→ready`, `ordered` no consume, idempotency, validation `1–50`, `distinct`, `pickup`, `payment`, `name`, `student_id`, `ordered`, etc.

### Product CRUD

- `tests/Feature/StokPageTest.php`: `PaperType` create; validation name/course/price/unit/specification; price `0`, `0.01`, `99999999.99`, reject `1.234`, negative, `NaN`, `INF`, > max; price update; `is_active`; invalid `paper_type_id`; stock `restock`/`opname`; `StockMovement`; no order/stock history rewriting; image separation; role `superAdmin`, `admin`, `secretary`, `treasurer`, `student`, guest; rendered fields; `old`.
- `tests/Feature/ProductImageUploadTest.php`: optional create image; `jpg`, `png`, `webp`, `jpeg`; invalid PDF/SVG/PHP/spoofed/oversized; generated name; no client `image_path`; no stock; replace `image_path=null` + old generated + shared? replace test khusus shared pada `DeletePaperTypeTest`, bukan `updateImage`; `order`, `stock`, `total`, `unit_price`, `stock_movements`, `price`, `is_active`, `image_path` existing dipertahankan bila image update terpisah; `storage`; safe old path delete; `old image`; rendering.
- `tests/Feature/StockAdminTest.php`, `StokPageTest.php`, `StockDeductionTest.php`: `In`, `Adjustment`, `Out`, before/after, `quantity`, `stock`, `note`, `created_by`, insufficient stock rollback, restock/opname `0`, `1`, positive, adjustment negative result, lock, order stock.
- `tests/Feature/DeletePaperTypeTest.php`: safe hard delete; order item all status; stock movements; positive stock; `PKT-A01`; `is_active`; `image_path` safe + shared + unsafe + missing + null + `''`; `products/` + no `products/`; rejected leaves file; `Storage::delete` false/throw best effort; no unrelated order/stock rewrite; confirmation; `@csrf`; `@method('DELETE')`; roles; rendered `Hapus`; `PKT-A01`; `order_items` `restrictOnDelete`; `stock_movements` `cascadeOnDelete`.
- `tests/Feature/AdminAuthorizationTest.php`, `StokPageTest`, `ProductImageUploadTest`, `DeletePaperTypeTest`: guest/role checks. `tests/Feature/SchemaCompletenessTest.php`, `PaperTypeSeederTest.php`: schema + `PKT-A01`.
- `tests/Feature/OrderConstraintTest.php`, `OrderLifecycleTest.php`, `OrderAdminTest.php`, `OrderReportTest.php`, `RiwayatPesananPageTest.php`, `PesananPageTest.php`, `CekStatusQrModalTest.php`: order history + reports + snapshots.
- `tests/Feature/DetailProdukViewTest.php`, `ProductImageUploadTest`, `SchemaCompletenessTest`: `image_path`, `description`, `code`, `specification`, no order image snapshot.

---

## 10. Jika tujuan sebenarnya: CRUD produk di halaman detail

Saat ini tidak perlu menambah form baru di `resources/views/user/detail-produk/index.blade.php`. Bila memang ingin memindahkan/memasukkan CRUD produk penuh ke halaman ini, **reuse `StokController`, `PaperType`, `StockAdmin`, request classes, `Stok` views/forms**, jangan membuat CRUD kedua. Syarat minimum agar perilaku actual di atas berubah:

1. **Route/authorization/CSRF:** tambahkan route create/update/delete per produk atau reuse route `/stok`; `auth` + `role:super_admin,admin,secretary`, `@csrf`, `@method`, validasi server; jangan membuka produk edit/delete ke `student`/`treasurer`. Ownership tidak ada; role admin yang menentukan.
2. **Create fields:** pilih field minimal (`name`, `course`, `specification`, `price`, `unit`, optional `image`, `is_active` default true, `stock=0`, `min_stock=0`); field `description`, `code`, kategori, `min_stock`, stok awal, nama kursus editing hanya bila diminta. Stok awal tidak menulis `stock` langsung; pakai `StockAdmin::adjust` transaction. Kode `PKT-A01`, `order_items`, `stock_movements`, order snapshot, image path tidak boleh diinjeksi client.
3. **Update fields:** reuse `UpdatePaperTypeRequest` untuk `price` + `is_active`; reuse `UpdateProductImageRequest` untuk image replace; separate request jika name/course/specification/unit/description/code/min_stock dibuka. `stock` hanya lewat `StockAdmin`, tidak lewat form field biasa. Jika produk detail harus update nama/deskripsi, tambah validasi max, trim, output, snapshot policy; snapshot order lama tetap tidak retroaktif.
4. **Read details:** tampilkan field DB yang dibutuhkan (`id`, `name`, `price`, `description`, `specification`, `course`, `unit`, `stock`, `is_active`, `image_path`, `code`, `category`, `min_stock`, `sheets_per_unit`, `created_at`, `updated_at`) hanya bila memang akan ditampilkan; jangan menganggap field `$fillable` = output.
5. **Delete:** reuse `StokController::destroy`; tampilkan confirmation honest; jangan hard delete produk ber-`order_items`, `stock_movements`, `stock > 0`, `PKT-A01`; `is_active=false` untuk history; `PKT-A01` checkout hardcode harus diselesaikan terpisah jika ingin `PKT-A01` removable.
6. **Checkout produk spesifik (celah actual):** kirim `paper_type_id`/`id` dari halaman detail ke query checkout (mis. `product_id`, `paper_type_id`, `id`, `qty`, `session` konsisten); `CheckoutController@index` hapus hardcode `PKT-A01`, pilih `PaperType::active()->whereKey(...)->firstOrFail()`, render produk ini; checkout hidden `items[0][paper_type_id]` value produk terpilih; test produk A + produk B + invalid/inactive + quantity; `CreateOrder` sudah support `items.*.paper_type_id`, snapshot + `unit_price`; multi-item tidak wajib jika hanya satu produk. Kembalikan `qty`, `session`, `paper_type_id` tidak boleh hilang. Halaman katalog + admin manual + `PesananController::storeManual` terpisah; `PaperTypeSeeder` jangan menonaktifkan produk lain jika produk baru harus tetap aktif.
7. **Stock + snapshot preservation:** order snapshot sudah ada; `StockAdmin::consumeForOrder` memakai `paper_type_id`; `UNIQUE(order_id,paper_type_id)`; test produk baru, `is_active=false`, price change, image change, `name` change, `unit`, `course`, `specification`, delete restrictions. Stok dikurangi saat `printed→ready`; `ordered` memakai `needed`, `stock` check saat `printed→ready`.
8. **Image:** disk `public`, `storage:link`, `Storage::disk('public')->url`, generated name, `products/`, safe delete; replace + create + render + permission; tidak ada image snapshot order.

---

## 11. Non-goals / belum ada

- Tidak ada full CRUD produk di halaman detail produk.
- Tidak ada product-specific checkout untuk produk selain `PKT-A01`; halaman detail per-id hanya memilih produk yang ditampilkan, belum memilih produk checkout.
- Tidak ada multi-item checkout dari halaman detail; `CreateOrder` bisa multi-item, checkout view `items[0]`.
- Tidak ada edit `name`, `course`, `specification`, `unit`, `description`, `code`, kategori, `min_stock`, `sheets_per_unit`; hanya harga, status, gambar, stok.
- Tidak ada soft delete, restore, force delete, bulk delete, permanent delete untuk produk berriwayat; safe hard delete + Nonaktif.
- Tidak ada `stock` output field di form create; restok/opname. Tidak ada manual `StockMovementType::Out` route admin.
- Tidak ada image gallery, image crop/resize, SVG, remote URL, image snapshot order, replace shared check pada `updateImage`, rollback filesystem/DB atomic.
- Tidak ada placeholder **Simpan ke Daftar Kebutuhan**, **Bagikan ke WhatsApp**, katalog demo-cart persistence sebagai CRUD produk.
- Tidak ada perubahan `CheckoutController`, `AdminSeeder`, checkout view user lain; perubahan working tree yang sudah ada harus dipertahankan.
