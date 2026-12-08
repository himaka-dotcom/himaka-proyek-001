# Alur Data Pembuatan Pesanan — Pelanggan/User

Dokumen ini menjelaskan alur data ketika pelanggan/user membuat pesanan Paket A
(`PKT-A01`) sampai pesanan tersimpan di database dan pelanggan menerima kode
pesanan untuk mengecek statusnya. Ditulis berdasarkan kode aktual di proyek ini.

> Jalur pesanan manual oleh admin (`POST /pesanan/manual`) berada di luar
> dokumen ini.

## Diagram Alur

```mermaid
flowchart TD
    A["Pelanggan membuka Beranda atau langsung /detail-produk"] --> B["GET /detail-produk<br/>DetailProdukController"]
    B --> C["JS detail-produk: pilih sesi + qty (clamp 1–50)<br/>subtotal hanya untuk tampilan"]
    C --> D["GET /checkout?qty=&session="]
    D --> E["CheckoutController@index<br/>clamp qty, prefill profil user"]
    E --> F["Form checkout diisi pelanggan"]
    F --> G["POST /pesanan<br/>orders.store · throttle 10/menit · CSRF"]
    G --> H{"StoreOrderRequest valid?"}
    H -- "tidak" --> I["Kembali ke checkout<br/>+ errors + old input"]
    H -- "ya" --> J["OrderController@store"]
    J --> K["CreateOrder@handle"]
    K --> L{"Idempotency key<br/>sudah pernah dipakai?"}
    L -- "ya" --> M["Pakai order yang sudah ada<br/>(tidak membuat duplikat)"]
    L -- "tidak" --> N["DB::transaction<br/>orders + order_items (snapshot)<br/>kode HMK-XXXXXX · total dari harga DB"]
    N --> O["Retry maks. 5× hanya jika kode bentrok"]
    M --> P["Redirect ke /cek-status-tiket<br/>?code=&student_id= + flash message"]
    N --> P
    P --> Q["Pelanggan menyimpan kode + NIM<br/>dan dapat mengecek status kapan saja"]
    Q --> R["Admin mengolah: printed → ready → handover (picked_up + paid)"]
```

## Tahapan

### 1. Melihat produk — `GET /detail-produk`

- Pelanggan membuka Beranda (`/`, `/beranda`) atau langsung ke `/detail-produk`.
- `DetailProdukController@index()` memuat dari database:
  - Paket `PaperType` aktif dengan kode `PKT-A01` (harga & spesifikasi dari DB).
  - Semua `PickupSession` aktif, terurut.
- Halaman menampilkan nama paket, harga satuan, pilihan sesi pengambilan,
  dan pengatur kuantitas.

### 2. Memilih sesi & kuantitas (sisi browser)

- Script `resources/js/user/detail-produk.js` membatasi kuantitas
  (`clampQuantity`, 1–50) dan menghitung subtotal **hanya untuk tampilan**
  (`lineTotal = harga satuan × qty`). Harga di sini tidak dipercaya server.
- Tombol "Pesan Sekarang" adalah tautan ke
  `GET /checkout?qty=<n>&session=<id>` (`checkoutUrl()` menulis ulang
  query parameter `qty` dan `session` setiap kali pilihan berubah).

### 3. Membuka checkout — `GET /checkout?qty=&session=`

`CheckoutController@index()`:

- `qty` dibatasi `max(1, min(50, ...))`.
- `session` yang diberikan hanya diterima bila sesi aktif; bila tidak ada,
  checkout memilihkan sesi pertama sebagai radio terpilih.
- Memuat paket `PKT-A01`, daftar sesi aktif, user yang sedang login, dan
  profilnya (`major`, `student_id`, `phone`, `class_name`) untuk prefill.

### 4. Mengisi form checkout

Form (`resources/views/user/checkout/index.blade.php`) mengirim
`POST` ke route `orders.store` (`/pesanan`). Data yang dikirim:

| Field | Sumber nilai | Keterangan |
|---|---|---|
| `name` | Profil user login (readonly) | Nama lengkap; badge "verified" tampil bila cocok dengan profil |
| `student_id` | Profil user login (readonly) | NIM; sekaligus kunci lookup status |
| `contact` | Input pelanggan (prefill nomor profil) | Nomor WhatsApp, contoh `08xxxxxxxxxx` |
| `class_name` | Input pelanggan, opsional (prefill profil) | Contoh `D7` |
| `pickup_date` | Hidden, `now('Asia/Jakarta')` saat form dirender | Selalu tanggal hari ini, bukan pilihan pelanggan |
| `pickup_session_id` | Pilihan sesi (dari detail-produk, atau radio checkout; default sesi pertama) | ID sesi pengambilan |
| `payment_method` | Radio checkout | Di UI checkout hanya ada `cash` (COD); enum backend juga mendukung `qris` dan `transfer` |
| `notes` | Textarea opsional | Catatan pengambilan, contoh titip serah terima ke teman |
| `items[0][paper_type_id]` | Hidden dari paket | ID `PaperType` `PKT-A01` |
| `items[0][quantity]` | Hidden dari `qty` tahap 2 | Jumlah paket |
| `idempotency_key` | Hidden, UUID baru per render form | Mencegah pesanan ganda saat submit ulang |

Ringkasan pesanan di sisi kanan form menampilkan paket, qty, subtotal, dan
total bayar. Tombol "Konfirmasi & Selesaikan Pesanan" menonaktifkan dirinya
saat submit ("Memproses Pesanan...") untuk mencegah klik ganda.

### 5. Validasi server — `StoreOrderRequest`

Endpoint `POST /pesanan` bersifat publik (tanpa login) dengan
`throttle:10,1` (10 kali/menit). `StoreOrderRequest` memeriksa:

- `name` wajib, maks. 255; `student_id` wajib, maks. 30.
- `contact` opsional (maks. 30); `class_name` opsional (maks. 50).
- `pickup_date` wajib, tanggal, `after_or_equal:today`.
- `pickup_session_id` wajib dan harus ada di `pickup_sessions` yang aktif.
- `payment_method` wajib, harus salah satu enum `PaymentMethod`
  (`cash`, `qris`, `transfer`).
- `idempotency_key` opsional, format UUID.
- `notes` opsional, maks. 1000 karakter.
- `items` wajib minimal 1; tiap `paper_type_id` harus aktif di
  `paper_types` dan tidak duplikat (`distinct`); `quantity` bilangan bulat
  **1–10**.

Bila validasi gagal, pelanggan kembali ke form checkout membawa daftar error
dan input lama (`old()`), termasuk `idempotency_key` yang sama.

> ⚠️ Ketidaksesuaian yang harus diketahui: UI detail-produk dan
> `CheckoutController` mengizinkan qty sampai 50, tetapi `StoreOrderRequest`
> membatasi `quantity` maks. 10 per item. Pesanan dengan qty 11–50 akan
> ditolak validasi.

### 6. Penyimpanan — `OrderController@store` → `CreateOrder@handle`

Controller menambahkan `user_id` dari sesi login (atau `null` untuk guest),
lalu meneruskan data tervalidasi ke service `CreateOrder`:

1. **Cek idempotency.** Jika `idempotency_key` sudah ada di tabel `orders`,
   order lama dikembalikan langsung — tidak dibuat pesanan duplikat.
2. **Resolusi sesi.** `PickupSession` dicari berdasarkan `pickup_session_id`;
   slug sesi disimpan ke kolom `pickup_session` dan ID-nya ke
   `pickup_session_id`. Kapasitas/antrean per sesi **belum dicek**
   (ada komentar `shortcut:` di `CreateOrder`).
3. **Normalisasi item.** Baris item digabung per `paper_type_id` (qty
   dijumlahkan); semua jenis kertas wajib ada dan aktif di `paper_types`,
   bila tidak, proses berhenti dengan `OrderRuleViolation`.
4. **Transaksi database** (maks. 5 percobaan):
   - Buat baris `orders` dengan kode unik `HMK-XXXXXX` (6 karakter acak dari
     set tanpa `0/O` dan `1/I` agar tidak salah baca di loket),
     `status = ordered`, `payment_status = unpaid`.
   - Buat baris `order_items` berisi **snapshot** dari master data:
     `paper_name`, `course`, `paper_specification`, `unit`, dan `unit_price`
     selalu diambil dari database, bukan dari input pelanggan.
   - Hitung `total_amount = Σ quantity × unit_price` (dibulatkan 2 desimal)
     dan simpan di `orders` agar laporan tidak bergantung pada item yang
     bisa berubah kelak.
   - Bila terjadi bentrok unik: pemenang balapan idempotency dikembalikan;
     bila yang bentrok adalah `code`, pembuatan kode diulang (maks. 5×).

### 7. Konfirmasi ke pelanggan

Setelah tersimpan, pelanggan di-redirect ke
`GET /cek-status-tiket?code=<kode>&student_id=<NIM>` (route
`orders.lookup`) dengan pesan flash
"Pesanan `<kode>` berhasil dibuat."

Kode `HMK-XXXXXX` dan NIM adalah bukti pesanan. Halaman cek status
(`OrderController@lookup`, scope `Order::lookup`) mencocokkan **kode dan
NIM sekaligus** (kode tidak bisa ditebak sendiri), memuat
`items.paperType` dan `pickupSession`, dan mengembalikan 404 bila tidak
ditemukan. User yang login juga dapat melihat pesanan ini (kolom `user_id`)
di `/riwayat-pesanan`.

## Data yang Tersimpan

### Tabel `orders` (satu baris per pesanan)

| Kelompok | Kolom | Asal data |
|---|---|---|
| Identitas | `code` | Digenerate server: `HMK-XXXXXX` |
| Identitas | `user_id` | Sesi login, atau `null` untuk guest |
| Mahasiswa | `name`, `student_id`, `contact`, `class_name` | Profil login / input pelanggan |
| Pengambilan | `pickup_date`, `pickup_session` (slug), `pickup_session_id` | Form checkout + master `pickup_sessions` |
| Pembayaran | `payment_method`, `payment_status` | Pilihan pelanggan; status awal `unpaid` |
| Status | `status` | Awal: `ordered` |
| Total | `total_amount` | Dihitung server dari harga DB × qty |
| Lainnya | `notes`, `idempotency_key`, `created_by` | Input pelanggan / server |

### Tabel `order_items` (satu baris per jenis kertas dalam pesanan)

`order_id`, `paper_type_id`, snapshot `paper_name`, `course`,
`paper_specification`, `unit`, `quantity`, dan `unit_price` (harga master
saat pesanan dibuat). Kombinasi `(order_id, paper_type_id)` unik di database.

## Lanjutan Setelah Pesanan Dibuat (Sisi Admin)

Pelanggan selesai di tahap 7; pesanan kemudian diolah admin (route
terproteksi `auth` + role) lewat `OrderAdmin`:

| Transisi | Syarat |
|---|---|
| `ordered → printed → ready` | Berurutan via `PATCH /pesanan/{order}/status`; `cancelled` hanya dari `ordered` |
| `→ picked_up` lewat ubah status | Harus sudah `paid` |
| Tandai lunas (`PATCH /pesanan/{order}/payment`) | Status `ordered`/`printed`/`ready` dan belum dibatalkan |
| Serah terima (`POST /pesanan/{order}/handover`) | Hanya dari `ready`; bila belum lunas wajib `collect_cash` (bayar tunai saat serah terima), hasilnya `picked_up` + `paid` |

Selama proses itu, pelanggan memantau perubahan lewat halaman cek status
(kode + NIM) atau, bila login dengan akun yang sama, halaman riwayat
pesanan.

## Peta File Terkait

| File | Peran dalam alur |
|---|---|
| `routes/web.php` | Definisi route: detail-produk, checkout, `POST /pesanan`, `orders.lookup` |
| `app/Http/Controllers/DetailProdukController.php` | Memuat paket `PKT-A01` + sesi aktif |
| `resources/js/user/detail-produk.js` | Clamp qty, subtotal tampilan, rakit URL checkout |
| `app/Http/Controllers/CheckoutController.php` | Clamp qty, prefill user/profil, paket & sesi |
| `resources/views/user/checkout/index.blade.php` | Form checkout (field, hidden qty/sesi/idempotency) |
| `app/Http/Requests/StoreOrderRequest.php` | Validasi semua field pesanan |
| `app/Http/Controllers/OrderController.php` | `store` (redirect ke lookup), `lookup`, aksi admin |
| `app/Services/CreateOrder.php` | Idempotency, generate kode, transaksi `orders` + `order_items`, hitung total |
| `app/Models/Order.php`, `app/Models/OrderItem.php` | Model, relasi, scope `lookup` |
| `app/Enums/OrderStatus.php`, `PaymentStatus.php`, `PaymentMethod.php` | Nilai status awal & metode bayar |
| `app/Services/OrderAdmin.php` | Transisi status, pelunasan, serah terima setelah pesanan dibuat |
| `database/migrations/*create_orders_table*`, `*create_order_items_table*` | Skema `orders` & `order_items` |

## Catatan Penting

- **Harga tidak pernah dari pelanggan.** Harga satuan dan total selalu
  dihitung server dari `paper_types`; angka di browser murni tampilan.
- **`pickup_date` selalu hari ini** (hidden field saat form dirender) —
  pelanggan hanya memilih sesi jamnya, bukan tanggal.
- **Belum ada cek kapasitas sesi.** Sesi yang penuh masih bisa dipilih;
  ini disengaja untuk sekarang (komentar `shortcut:` di `CreateOrder`).
- **Form checkout efektif untuk user login.** Nama dan NIM readonly dari
  profil; untuk guest kolom tersebut kosong sehingga validasi
  `name`/`student_id` akan gagal. Endpoint `POST /pesanan` sendiri publik.
- **Route `/detail-produk` dan `/checkout` terdaftar dua kali** di
  `routes/web.php` (di dalam grup `auth` dan di luar grup); definisi
  terakhir yang berlaku.
- **Tidak ada ongkir.** `total_amount` murni subtotal produk, dibayar COD
  (`cash`) di loket Sekretariat HIMAKA D.507.
