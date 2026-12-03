# LAPORAN AUDIT DATABASE HIMAKA

**Tanggal audit:** 2 Desember 2026  
**Lingkungan:** Laravel 13.44.1, PHP 8.4.26, MySQL `kertas_praktikum`  
**Batasan:** Tidak ada file proyek yang diubah atau dihapus. Pengujian mutasi dilakukan pada database SQLite sementara di luar repository; MySQL hanya dibaca dan diverifikasi.

**Metode yang dilakukan:**
- Membaca seluruh migration, model, enum, seeder, factory, service, Form Request, controller, route, dan view admin/user yang relevan.
- Menjalankan `php artisan migrate:fresh --seed` pada SQLite sementara.
- Memeriksa schema MySQL aktual dengan `php artisan db:table`.
- Menjalankan probe runtime untuk `CreateOrder`, `OrderAdmin`, `OrderReport`, model, dan factory.
- Menjalankan `php artisan test`, `php artisan route:list`, dan `vendor/bin/pint --test`.

**Bukti eksekusi kunci:**

```text
created_status_raw: NULL
update_status_fresh_error: Attempt to read property "value" on null

OrderAdmin::countByStatus:
{"ordered":0,"printed":0,"ready":0,"picked_up":0,"cancelled":0,"total_antrean":0}
(diuji saat ada 2 order)

picked_up_while_unpaid: picked_up/unpaid
decimal_price_db_raw: 7500.5 -> decimal_price_cast: 7500
paper_type_factory_error: Class "Database\Factories\PaperTypeFactory" not found
factory_user_role: admin
invalid_status_filter_total: 2   (status filter tidak valid diabaikan)
perPage=-1: QueryException

lazy list + totals: 6 queries untuk 5 order
eager-loaded list + totals: 4 queries
```

**Data MySQL aktual saat audit:**

```text
users: 4
paper_types: 2
orders: 0
order_items: 0
```

Paper type yang ada masih dummy: `Kertas Praktikum A` dan `Kertas Praktikum B`.

---

## A. RINGKASAN AUDIT

Fondasi database **sudah ada**, tetapi **belum selesai dan belum siap diintegrasikan secara penuh**.

| Area | Status | Ringkasan |
|---|---|---|
| Skema inti | ⚠️ Sebagian | Tabel `users`, `paper_types`, `orders`, `order_items` sudah ada; FK, unique, dan index dasar baik. Banyak field bisnis belum tersedia. |
| Model & relasi | ⚠️ Sebagian | Relasi inti benar, tetapi cast harga salah dan accessor `total` bertabrakan dengan query agregat. |
| Query | ⚠️ Sebagian | Search/report dasar ada; `countByStatus()` rusak; query harian, detail, history, stok, dan user belum ada. |
| Validasi | ❌ Kurang | Hanya `StoreOrderRequest`; belum dipakai controller; request status/payment/search belum ada. |
| Integrasi | ❌ Belum | Controller dan view masih statis; tidak ada route order, status, payment, report, atau lookup. |
| Seeder/Factory | ⚠️ Sebagian | Seeder berjalan, tetapi data dummy; `PaperTypeFactory` dan `OrderSeeder` belum ada. |
| Test/Quality | ❌ Kurang | Tidak ada test database; 1 test view gagal; Pint gagal pada 21 file. |

**Temuan paling kritis:**
1. `OrderAdmin::countByStatus()` selalu menghasilkan 0 karena accessor `Order::getTotalAttribute()` menimpa alias `total`.
2. Order yang baru dibuat memiliki `status` dan `payment_status` bernilai `null` di model, sehingga `updateStatus()` fatal.
3. Aturan COD tidak ditegakkan: order bisa menjadi `picked_up` walaupun belum lunas.
4. Cast harga `integer` memotong nilai desimal dari kolom `decimal(10,2)`.
5. Semua user baru otomatis mendapat role `admin`.
6. Belum ada satu pun controller/route yang memakai service database.

`AGENTS.md` juga masih menyebut proyek ini sebagai frontend-only. Ini konsisten dengan temuan bahwa layer database belum terhubung ke aplikasi.

---

## B. PEKERJAAN YANG SUDAH SELESAI

| No | Komponen | Status | Bukti/Kondisi |
|---|---|---|---|
| 1 | Migration domain | ✅ | `paper_types`, `orders`, `order_items`, dan `add_role_to_users` berhasil dijalankan di MySQL dan SQLite. |
| 2 | Primary key & foreign key | ✅ | Semua tabel domain memakai `id`; `order_items.order_id` cascade delete; `paper_type_id` restrict delete. |
| 3 | Unique constraint | ✅ | `orders.code` unik; kombinasi `order_id + paper_type_id` unik. |
| 4 | Index dasar | ✅ | Index pada `student_id`, `pickup_date`, `status`, `payment_status`; FK `paper_type_id` terindeks di MySQL. |
| 5 | Model & relasi inti | ✅ | `Order hasMany OrderItem`; `OrderItem belongsTo Order` dan `PaperType`; `PaperType hasMany OrderItem`. |
| 6 | Enum status | ✅ | `OrderStatus` dan `PaymentStatus` sesuai nilai enum migration dan memiliki `label()`. |
| 7 | `CreateOrder` | ⚠️ | Transaksi, harga dari database, merge item ganda, validasi paper type aktif, dan retry kode unik sudah ada. Masih ada bug status `null`. |
| 8 | `OrderAdmin::search()` | ⚠️ | Pencarian kode/nama/NIM, filter status/payment/tanggal, pagination, dan eager loading `items.paperType` sudah ada. Validasi input belum ada. |
| 9 | Matriks transisi status | ⚠️ | `ordered → printed → ready → picked_up`; pembatalan hanya dari `ordered`. Berfungsi setelah order di-refresh. |
| 10 | `markPaid()` | ⚠️ | Sudah ada dan menolak order `cancelled`, tetapi terlalu permisif. |
| 11 | `OrderReport` | ⚠️ | `perPaperType()`, `money()`, `exportOrders()`, dan `exportRecap()` berfungsi; belum ada filter tanggal dan split paid/unpaid per jenis. |
| 12 | `StoreOrderRequest` | ⚠️ | Rule dasar selaras dengan kolom migration; belum dipakai controller. |
| 13 | Seeder | ⚠️ | `AdminSeeder` dan `PaperTypeSeeder` berjalan dan terdaftar di `DatabaseSeeder`. Data masih dummy. |
| 14 | Factory | ⚠️ | `UserFactory`, `OrderFactory`, `OrderItemFactory` ada; `PaperTypeFactory` tidak ada. |
| 15 | `scopeLookup` | ✅ | Pencarian kode + NIM berfungsi, termasuk kode huruf kecil karena di-uppercase. |
| 16 | Schema MySQL aktual | ✅ | Semua migration berstatus `Ran`; tipe enum, decimal, FK, dan index terverifikasi. |

---

## C. PEKERJAAN YANG BELUM SELESAI

### C.1 Kebutuhan skema yang belum tersedia

| Kebutuhan | Kondisi saat ini | Bukti |
|---|---|---|
| Sesi/jam pengambilan | Hanya `pickup_date` (date), tidak ada sesi/jam | View `detail-produk` memakai `pickup_session` Pagi/Siang; view admin menampilkan jam dan kloter |
| File cetak yang diunggah | Tidak ada `file_path`, `original_filename`, atau metadata file | View admin menyebut “Salah unggah file PDF”; FAQ menyebut salah upload file |
| Rak/queue number | Tidak ada `rack_number` atau `queue_number` | View pesanan menampilkan “Rak A-04”, “Meja Antrean 2” |
| Stok fisik | Tidak ada `stock`, `min_stock`, `unit`, atau tabel mutasi stok | Halaman `/stok` menampilkan stok, defisit, restok, dan mutasi gudang |
| Detail pembayaran | Hanya enum `payment_status` | Halaman keuangan menampilkan Tunai/QRIS, tanggal, dan rekonsiliasi |
| Riwayat status | Tidak ada tabel `order_status_histories` | Tidak ada query/relasi riwayat perubahan status |
| Alasan pembatalan | Tidak ada `cancelled_reason`, `cancelled_at` | View menampilkan alasan “Salah unggah file PDF” |
| Timestamp proses | Tidak ada `printed_at`, `ready_at`, `picked_up_at`, `paid_at` | Hanya `created_at`/`updated_at`; UI menampilkan waktu selesai/ambil |
| Profil user | Tidak ada NIM, telepon, shift, status aktif, `last_login_at` | Halaman user menampilkan NIM, kontak, shift, status, terakhir aktif |
| Unit & kategori kertas | Tidak ada `unit`, `category`, `sheets_per_unit` | UI membedakan lembar/paket/pcs dan kategori praktikum/perlengkapan |
| Komposisi paket | Tidak ada tabel paket/komposisi paket | UI menampilkan “Paket A” yang berisi beberapa jenis kertas |
| Audit admin | Tidak ada `created_by`/`updated_by` | Tidak ada jejak petugas yang membuat/mengubah order |
| Total tersimpan | Total hanya dihitung di accessor | Tidak ada kolom `total_amount`; rawan berubah jika item diedit |
| Snapshot nama kertas | Hanya `unit_price` yang disimpan | Jika nama/jenis kertas diubah, riwayat order ikut berubah |
| Relasi order ke user | Tidak ada `user_id` di `orders` | Orders hanya menyimpan nama/NIM; perlu konfirmasi apakah checkout guest atau login |
| Idempotency order | Tidak ada token unik/idempotency key | Double-submit dapat membuat dua order berbeda |

### C.2 Service/query yang belum ditemukan

| Service/Query | Status | Catatan |
|---|---|---|
| Query detail order | ❌ | Hanya ada `scopeLookup`; belum ada service yang mengembalikan order + items + paper type. |
| Lookup kode + NIM untuk halaman cek status | ⚠️ | Scope ada, tetapi tidak ada controller/route yang memakainya. |
| Query daftar pesanan | ⚠️ | `OrderAdmin::search()` ada. |
| Pencarian pesanan | ⚠️ | Ada, tetapi input belum divalidasi. |
| Filter status | ⚠️ | Ada; status tidak valid diabaikan diam-diam. |
| Filter pembayaran | ⚠️ | Ada; payment status tidak valid diabaikan diam-diam. |
| Filter tanggal | ⚠️ | Hanya exact `pickup_date`; belum ada rentang tanggal/created_at. |
| Hitungan pesanan per status | ❌ | `countByStatus()` ada, tetapi hasilnya selalu 0. |
| Rekap jumlah kertas per jenis | ⚠️ | `perPaperType()` ada; belum ada split paid/unpaid dan unit. |
| Rekap total pesanan | ⚠️ | `money()` ada; hanya all-time, belum per tanggal. |
| Query perubahan status | ⚠️ | `updateStatus()` ada; belum ada riwayat dan atomic locking. |
| Query penandaan lunas | ⚠️ | `markPaid()` ada; belum ketat aturan COD. |
| Handover atomic (picked_up + paid) | ❌ | Tidak ditemukan. |
| Pembatalan dengan alasan | ❌ | Tidak ditemukan. |
| Mark unpaid/refund | ❌ | Tidak ditemukan. |
| Dashboard metrics harian | ❌ | Tidak ditemukan. |
| Query stok dan mutasi stok | ❌ | Tidak ditemukan. |
| Query master paper type | ❌ | Tidak ditemukan CRUD/search service. |
| Query user management | ❌ | Tidak ditemukan CRUD/search/role service. |
| Query riwayat status | ❌ | Tidak ditemukan. |
| Export dengan filter | ⚠️ | Export ada, tetapi tanpa filter dan tanpa route. |

### C.3 Validasi yang belum tersedia

Belum ditemukan:
- `UpdateOrderStatusRequest`
- `UpdatePaymentRequest`
- `SearchOrderRequest`
- `CancelOrderRequest`
- `StorePaperTypeRequest`
- `UpdatePaperTypeRequest`
- `StoreUserRequest`
- `UpdateUserRequest`

Validasi yang belum ada di service:
- Batas maksimal quantity 50 di `CreateOrder` (hanya ada di Form Request).
- Validasi `pickup_date` di service.
- Validasi `perPage` (negatif menyebabkan QueryException).
- Validasi enum status/payment pada filter.
- Validasi format tanggal.
- Validasi role user.
- Validasi alasan pembatalan.
- Validasi transisi status yang menghasilkan exception domain, bukan 500.

### C.4 Integrasi yang belum selesai

- `DashboardController`, `PesananController`, `StokController`, `KeuanganController`, `UserController`, dan `DetailProduk` hanya mengembalikan view statis tanpa data.
- `resources/views/admin/*` masih berisi angka dan baris hardcoded.
- `resources/views/user/checkout/index.blade.php` kosong.
- `resources/views/pages/cek-status-tiket.blade.php` masih statis; tidak ada lookup kode + NIM.
- `routes/web.php` hanya memiliki 13 route; tidak ada route POST untuk membuat order, mengubah status, menandai pembayaran, atau export.
- `php artisan route:list -v` menunjukkan route admin hanya memakai middleware `web`; belum ada `auth` atau role middleware.
- `StoreOrderRequest`, `CreateOrder`, `OrderAdmin`, dan `OrderReport` tidak dipanggil oleh controller mana pun.
- Belum ada API route/resource/controller untuk Backend Developer.
- `OrderAdmin.php` masih berstatus untracked di Git.

### C.5 Seeder dan factory yang belum lengkap

- `PaperTypeFactory` tidak ada; `PaperType::factory()` menghasilkan error.
- Tidak ada `OrderSeeder`; database aktual berisi 0 order.
- `PaperTypeSeeder` memakai data dummy yang tidak sesuai katalog UI.
- `UserFactory` tidak mengisi role; role jatuh ke default database `admin`.
- `OrderFactory` dapat menghasilkan kombinasi `picked_up + unpaid`.
- `OrderFactory::withItems()` dapat menghasilkan order tanpa item jika tidak ada paper type aktif.
- `AdminSeeder` memakai password hardcoded dan me-reset password setiap kali dijalankan.
- Tidak ada factory/seeder untuk payment, status history, stok, atau user profile.

### C.6 Kualitas dan operasional

- `php artisan test`: 5 test, 4 lulus, 1 gagal. Kegagalan ada di `UserLayoutTest` karena teks “Sesi Pagi” tidak ditemukan; bukan bug database, tetapi suite belum hijau.
- Tidak ada test yang memakai `RefreshDatabase` untuk migration/model/service.
- `vendor/bin/pint --test` gagal pada 21 file, termasuk hampir semua file database/model/service.
- Ada file artefak `.$r[table]...$r[to]` di root repository.
- `OrderAdmin.php` belum di-commit.

---

## D. PEKERJAAN YANG PERLU DIPERBAIKI

### D.1 PRIORITAS 1 — Wajib diperbaiki

| ID | Lokasi | Temuan & bukti | Dampak | Perbaikan |
|---|---|---|---|---|
| D1 | `app/Models/Order.php:48-53`, `app/Services/OrderAdmin.php:25-28` | `selectRaw('COUNT(*) as total')` bertabrakan dengan accessor `getTotalAttribute()`. Hasil `countByStatus()` selalu 0. | Dashboard hitungan status salah total. | Ganti alias agregat menjadi `aggregate`/`jumlah`, atau rename accessor menjadi `total_amount`. |
| D2 | `app/Services/CreateOrder.php:28-35,46`, `app/Services/OrderAdmin.php:71` | Order baru memiliki `status` dan `payment_status` `NULL` di model karena default hanya ada di database. `updateStatus()` error “Attempt to read property value on null”. | Order baru tidak bisa langsung diproses; fatal error. | Set `status => OrderStatus::Ordered`, `payment_status => PaymentStatus::Unpaid` saat create, lalu `refresh()`/`load()`. |
| D3 | `app/Services/OrderAdmin.php:69-93` | `ready → picked_up` diizinkan saat `unpaid`; `markPaid()` diizinkan saat `ordered`/`printed`. | Alur COD tidak konsisten; pesanan bisa diserahkan tanpa lunas. | Buat service handover transaksional: wajib lunas atau tandai lunas bersamaan; batasi `markPaid()` ke tahap yang sesuai; tambah `paid_at`. |
| D4 | `app/Models/PaperType.php:20-26`, `app/Models/OrderItem.php:19-25` | Cast `price`/`unit_price` adalah `integer`, sedangkan kolom `decimal(10,2)`. Nilai `7500.50` menjadi `7500`. | Total dan laporan bisa berbeda/truncated. | Gunakan cast `decimal:2` dan tipe hitungan yang sesuai, atau ubah kolom menjadi integer jika harga selalu rupiah bulat. |
| D5 | `database/migrations/2026_11_27_144141_add_role_to_users_table.php:12`, `database/factories/UserFactory.php` | Default role `admin`; factory user otomatis `admin`. | Setiap user baru mendapat akses admin. | Default least privilege, role enum/konstanta, validasi role, dan jangan default admin. |
| D6 | `app/Services/OrderAdmin.php:45-67` | `perPage` tidak divalidasi; `perPage=-1` menghasilkan QueryException. Status/payment tidak valid diabaikan. Tanggal tidak divalidasi. | 500 error dan filter menyesatkan. | Buat `SearchOrderRequest`; clamp `perPage` 1–100; gunakan `Rule::enum`; validasi tanggal. |
| D7 | `app/Http/Controllers/*`, `routes/web.php`, `resources/views/admin/*`, `resources/views/user/checkout/*` | Tidak ada controller/route yang memakai service database; semua view statis. | Database tidak terintegrasi dengan aplikasi. | Wire controller, route, request, dan view; sediakan kontrak service untuk Backend Developer. |
| D8 | `tests/*` | Tidak ada test migration/model/service/constraint. | Bug kritis tidak terdeteksi. | Tambah test `RefreshDatabase` untuk create order, transisi status, payment, count, search, report, dan constraint. |
| D9 | `routes/web.php:42-49`, `bootstrap/app.php:14-16` | Route admin tidak memakai `auth`/role middleware. | Siapa pun bisa membuka dashboard/pesanan/keuangan/user. | Tambah middleware auth + role/policy; hubungkan dengan tabel `users.role`. |

### D.2 PRIORITAS 2 — Penting untuk integrasi

| ID | Lokasi | Temuan | Perbaikan |
|---|---|---|---|
| D10 | `app/Services/OrderAdmin.php:38` | `total_antrean` menjumlahkan semua status selain `cancelled`, termasuk `picked_up`. | Definisikan ulang: antrean aktif = `ordered + printed + ready`; kecualikan `picked_up`. |
| D11 | `app/Models/Order.php:50` | Accessor `total` lazy-load `items`; 5 order tanpa eager loading menghasilkan 6 query. | Gunakan `withSum`/`loadMissing` atau akses total hanya dari relasi yang sudah di-eager-load. |
| D12 | `app/Services/OrderAdmin.php:63` | `whereDate('pickup_date', $date)` menghasilkan `date(pickup_date) = ?`; index tidak optimal. Hanya exact date. | Gunakan `where('pickup_date', $date)` atau range; tambah filter `created_at` dan index. |
| D13 | `app/Services/OrderReport.php` | `money()`, `perPaperType()`, dan export hanya all-time; UI meminta “Hari Ini”. | Tambah parameter rentang tanggal dan index `created_at`/`pickup_date`. |
| D14 | `app/Services/OrderReport.php:14-30` | Belum ada split paid/unpaid per jenis kertas; UI keuangan membutuhkannya. | Tambah agregasi kondisional `SUM(CASE WHEN payment_status='paid' ...)`. |
| D15 | Skema `orders` | Hanya `payment_status`; tidak ada `paid_at`, `payment_method`, `received_by`, refund. | Tambah kolom/tabel payment; dukung COD, rekonsiliasi, dan refund. |
| D16 | Skema order | Tidak ada riwayat status dan tidak ada locking. | Tambah `order_status_histories`; gunakan transaksi + `lockForUpdate`/conditional update. |
| D17 | `OrderAdmin` | Belum ada handover atomic dan pembatalan dengan alasan. | Buat `handover()` dan `cancel()` transaksional; simpan `picked_up_at`, `cancelled_at`, `cancelled_reason`. |
| D18 | `database/factories` | `PaperTypeFactory` tidak ada; `PaperType::factory()` error. | Tambah `PaperTypeFactory`. |
| D19 | `database/factories/OrderFactory.php:26-28,50-69` | Status random bisa `picked_up` dengan payment `unpaid`; `withItems()` bisa menghasilkan order kosong. | Default payment mengikuti status; pastikan minimal satu item atau lempar exception. |
| D20 | `database/seeders/PaperTypeSeeder.php:18-26` | `updateOrInsert` menimpa `created_at`; tidak ada unique `name+course`; data dummy. | Gunakan `updateOrCreate`; tambah unique constraint; isi katalog nyata. |
| D21 | `database/seeders/AdminSeeder.php:13-38` | Password hardcoded dan di-reset setiap seed. | Gunakan env/secret untuk production; jangan reset password existing. |
| D22 | `app/Services/CreateOrder.php:50` | Pengecekan `orders_code_unique` spesifik MySQL; di SQLite/PostgreSQL retry tidak jalan. | Deteksi constraint secara portabel atau gunakan pengecekan kode sebelum insert. |
| D23 | `app/Services/CreateOrder.php`, `app/Http/Requests/StoreOrderRequest.php` | Service tidak membatasi quantity max 50 dan tidak memvalidasi tanggal; request menolak duplikat padahal service menggabungkannya. | Samakan aturan validasi; pindahkan aturan domain ke service/request secara konsisten. |
| D24 | Migration `orders` | Belum ada composite index untuk kombinasi filter umum; pencarian `name` memakai leading wildcard. | Tambah index `(status, pickup_date)`, `(payment_status, status)`, dan pertimbangkan full-text search. |
| D25 | Skema order | Tidak ada snapshot nama kertas dan total tersimpan. | Pertimbangkan `paper_name`, `course`, `unit`, dan `total_amount` jika laporan harus immutable. |
| D26 | Git | `app/Services/OrderAdmin.php` untracked; ada file artefak. | Commit service dan bersihkan artefak sebelum kerja lanjutan. |
| D27 | `app/Services/CreateOrder.php` | Belum ada idempotency/double-submit protection. | Tambah idempotency key atau cek duplikat berdasarkan student + tanggal + item. |
| D28 | Skema `orders` | Tidak ada relasi ke `users`. | Konfirmasi apakah checkout guest; jika login mahasiswa, tambah `user_id` dan relasi. |

### D.3 PRIORITAS 3 — Penyempurnaan

| ID | Temuan | Perbaikan |
|---|---|---|
| D29 | Format kode service `HMK-XXXXXX` berbeda dari contoh UI `HMK-2025-0842`. | Sepakati format kode final dan samakan factory, service, UI, serta validasi lookup. |
| D30 | Tidak ada `created_by`/`updated_by`. | Tambah kolom audit dan isi dari user yang login. |
| D31 | Tidak ada check constraint `quantity > 0`, `price >= 0`. | Tambah validasi DB jika MySQL versi mendukung. |
| D32 | Export memakai `chunk()` bukan `chunkById()`. | Gunakan `chunkById()` agar aman saat data berubah. |
| D33 | Nilai enum diduplikasi di migration, enum PHP, dan `OrderAdmin::NEXT`. | Jadikan enum PHP sebagai sumber utama; kurangi string hardcoded. |
| D34 | `perPaperType(OrderStatus::Cancelled)` menghasilkan kosong karena filter `!= cancelled`. | Dokumentasikan atau tangani khusus. |
| D35 | Agregat report mengembalikan string dari DB. | Cast ke int/float sebelum dikirim ke frontend/API. |
| D36 | Pint gagal 21 file dan suite test belum hijau. | Jalankan Pint, perbaiki test view, tambah CI. |

---

## E. KEBUTUHAN DATABASE SERVICES

| Service/Query | Status | Lokasi | Yang masih kurang |
|---|---|---|---|
| `CreateOrder::handle()` | ⚠️ | `app/Services/CreateOrder.php` | Set status/payment default, refresh model, validasi quantity/tanggal, idempotency. |
| `OrderAdmin::search()` | ⚠️ | `app/Services/OrderAdmin.php` | Request validation, perPage clamp, date range, filter created_at. |
| `OrderAdmin::countByStatus()` | ❌ | `app/Services/OrderAdmin.php` | Alias agregat, definisi antrean, filter tanggal. |
| Detail order/lookup | ❌ | Belum ada | Service `findByCodeAndStudent()` dengan `items.paperType`. |
| `OrderAdmin::updateStatus()` | ⚠️ | `app/Services/OrderAdmin.php` | Fresh model, history, locking, validasi request. |
| Handover `picked_up + paid` | ❌ | Belum ada | Transaksi atomic, `picked_up_at`, `paid_at`, validasi COD. |
| `OrderAdmin::markPaid()` | ⚠️ | `app/Services/OrderAdmin.php` | Batasi status, `paid_at`, `payment_method`, audit. |
| Mark unpaid/refund | ❌ | Belum ada | Service koreksi dan refund. |
| Dashboard metrics | ❌ | Belum ada | Count hari ini, recent orders, kas, stok kritis. |
| `OrderReport::perPaperType()` | ⚠️ | `app/Services/OrderReport.php` | Filter tanggal, split paid/unpaid, unit, category. |
| `OrderReport::money()` | ⚠️ | `app/Services/OrderReport.php` | Filter tanggal/rentang, breakdown metode bayar. |
| Export order/rekap | ⚠️ | `app/Services/OrderReport.php` | Filter, route/controller, `chunkById`. |
| PaperType service | ❌ | Belum ada | List/search/CRUD, aktif/nonaktif, validasi harga. |
| Stock service | ❌ | Belum ada | Stok masuk/keluar, minimum, mutasi, low stock. |
| User service | ❌ | Belum ada | List/search/CRUD, role, status aktif, last login. |
| Status history service | ❌ | Belum ada | Tabel dan query riwayat. |
| Cancel order service | ❌ | Belum ada | Alasan, timestamp, validasi transisi. |
| Validation requests | ❌ | Hanya `StoreOrderRequest` | Status, payment, search, paper type, user, cancel. |
| Seeder/factory/test | ⚠️ | Sebagian | `PaperTypeFactory`, `OrderSeeder`, DB tests. |

---

## F. PRIORITAS PEKERJAAN

### PRIORITAS 1 — Wajib diselesaikan

1. Perbaiki `countByStatus()` (D1).
2. Perbaiki status/payment order baru (D2).
3. Tegakkan aturan COD dan handover atomic (D3, D17).
4. Perbaiki cast harga desimal (D4).
5. Perbaiki default role dan authorization (D5, D9).
6. Validasi search/perPage/status/payment/tanggal (D6).
7. Hubungkan minimal alur order: create, detail/lookup, status, payment (D7).
8. Tambah test database untuk alur kritis (D8).

### PRIORITAS 2 — Penting untuk integrasi

1. Tambah skema: `pickup_session`, `file_path`, `paid_at`, `payment_method`, `picked_up_at`, `cancelled_reason`, `stock`, `unit`, profil user.
2. Tambah `order_status_histories`, payment/refund, dan audit admin.
3. Lengkapi service detail, dashboard, report harian, split paid/unpaid, stok, user, paper type.
4. Lengkapi request validation.
5. Perbaiki seeder/factory (`PaperTypeFactory`, `OrderSeeder`, data katalog nyata).
6. Perbaiki N+1, index tanggal, dan composite index.
7. Tambah middleware auth/role/policy.

### PRIORITAS 3 — Penyempurnaan

1. Snapshot nama kertas/unit/total.
2. `created_by`/`updated_by`.
3. Check constraint database.
4. Format kode final.
5. `chunkById`, cast agregat, dokumentasi enum.
6. Pint, test suite hijau, CI.
7. API resource/contract untuk Backend Developer.

---

## G. ROADMAP PEKERJAAN SAYA

### Fase 0 — Stabilisasi
- Commit `OrderAdmin.php`, bersihkan artefak, backup database.
- Pastikan `php artisan migrate:status` dan `php artisan test` menjadi baseline.
- **Acceptance:** tidak ada file untracked penting; baseline test terdokumentasi.

### Fase 1 — Perbaikan P1
- Perbaiki D1–D9.
- Tambah test untuk `CreateOrder`, `OrderAdmin`, `OrderReport`, dan constraint.
- **Acceptance:** count status benar; order baru bisa langsung diubah status; COD tidak bisa dilanggar; test kritis lulus.

### Fase 2 — Kelengkapan skema
- Migration baru: status history, payment detail, pickup session, file upload, stock, user profile, unit/category.
- Update model, cast, relasi, dan seeder.
- **Acceptance:** semua field yang dipakai UI tersedia; migration naik/turun bersih.

### Fase 3 — Service dan validasi
- Lengkapi detail/lookup, handover, cancel, dashboard, report harian, split paid/unpaid, stok, user, paper type.
- Tambah seluruh Form Request.
- **Acceptance:** setiap service punya test dan tidak ada exception domain yang bocor sebagai 500.

### Fase 4 — Integrasi backend
- Wire controller, route, request, dan view.
- Sediakan kontrak service/API untuk Backend Developer.
- Tambah auth/role middleware/policy.
- **Acceptance:** alur pesan → cetak → siap → ambil → lunas berjalan end-to-end.

### Fase 5 — Data dan kualitas
- Isi katalog paper type nyata, `OrderSeeder`, factory lengkap.
- Perbaiki N+1, index, dan query report.
- Jalankan Pint dan test suite.
- **Acceptance:** data demo realistis; query report efisien; CI hijau.

### Fase 6 — Production readiness
- Dry-run migration di staging, siapkan rollback, backup.
- Audit index dan EXPLAIN query utama.
- Dokumentasikan status, payment, dan service contract.
- **Acceptance:** migration aman, performa terukur, dokumentasi lengkap.

---

## H. KESIMPULAN

1. **Apakah database sudah selesai?**  
   **Belum.** Fondasi skema inti sudah ada dan migration berjalan, tetapi banyak kebutuhan bisnis belum tersedia dan integrasi belum dilakukan.

2. **Apakah model dan relasi sudah benar?**  
   **Sebagian benar, belum final.** Relasi `Order ↔ OrderItem ↔ PaperType` benar, tetapi cast harga salah, accessor `total` bertabrakan dengan query agregat, dan belum ada relasi payment/status history/user-order.

3. **Apakah query sudah lengkap?**  
   **Belum.** Query daftar/cari/filter dasar ada, tetapi `countByStatus()` rusak; query detail, riwayat status, laporan harian, split paid/unpaid, stok, dan user belum tersedia.

4. **Apakah database services masih kurang?**  
   **Ya, masih banyak.** Yang paling mendesak: perbaikan count/status/payment, detail order, handover atomic, laporan harian, stok, user, dan validasi request.

5. **Apa saja tanggung jawab saya yang belum selesai?**
   - Memperbaiki bug P1 pada model/service.
   - Melengkapi skema untuk pickup session, file, pembayaran, stok, user profile, dan audit.
   - Menambah service/query yang belum ada.
   - Menyediakan Form Request dan aturan validasi.
   - Memperbaiki seeder/factory dan menambah test database.
   - Menyediakan kontrak service yang siap dipakai Backend Developer.

6. **Apakah database sudah siap diintegrasikan dengan Backend Developer?**  
   **Belum untuk integrasi penuh.** Backend Developer bisa mulai setelah P1 selesai dan kontrak service disepakati. Integrasi end-to-end sebaiknya menunggu P2 (kelengkapan skema dan service) selesai. Jika dipaksakan sekarang, risiko utamanya adalah dashboard count salah, update status fatal, COD tidak konsisten, harga terpotong, dan role admin yang terlalu terbuka.
