# Struktur Database (Himaka Logistik)

Sumber: `database/migrations/`. Koneksi default: SQLite (lihat `.env`).

## Relasi

```
users ─┐
       │ (login admin)
paper_types ──< order_items >── orders
```

- `order_items.order_id` → `orders.id` (**cascadeOnDelete** — ikut terhapus)
- `order_items.paper_type_id` → `paper_types.id` (**restrictOnDelete** — gagal hapus jika masih dipakai)
- Total pesanan **tidak disimpan** di DB, dihitung dari `order_items` (lihat `Order::getTotalAttribute()`).

## Tabel bisnis

### `orders`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `code` | string, unique | Kode pesanan (mis. untuk cek status) |
| `name` | string | Nama mahasiswa |
| `student_id` | string(30), index | NIM |
| `contact` | string(30), nullable | Kontak mahasiswa |
| `pickup_date` | date, index | Tanggal pengambilan |
| `status` | enum, index, default `ordered` | `ordered`, `printed`, `ready`, `picked_up`, `cancelled` |
| `payment_status` | enum, index, default `unpaid` | `unpaid`, `paid` |
| `notes` | text, nullable | Catatan tambahan |
| `created_at` / `updated_at` | timestamp | |

Lookup cek status pakai **kode + NIM** (`Order::scopeLookup`) supaya kode tidak bisa ditebak.

### `order_items`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `order_id` | FK → `orders`, cascade delete | |
| `paper_type_id` | FK → `paper_types`, restrict delete | |
| `quantity` | unsigned integer | Jumlah kertas |
| `unit_price` | decimal(10,2) | Harga **saat pesanan dibuat** (snapshot) |
| `created_at` / `updated_at` | timestamp | |

Unique: `(order_id, paper_type_id)` — satu jenis kertas tidak boleh doang tercatat dua kali dalam satu pesanan.

### `paper_types`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `name` | string | Jenis kertas |
| `course` | string | Mata kuliah |
| `price` | decimal(10,2) | Harga satuan |
| `is_active` | boolean, default `true` | Form pesanan hanya tampilkan yang aktif (`PaperType::scopeActive`) |
| `created_at` / `updated_at` | timestamp | |

## Tabel bawaan Laravel

### `users`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `name` | string | |
| `email` | string, unique | |
| `email_verified_at` | timestamp, nullable | |
| `password` | string | |
| `role` | string(30), default `admin` | Ditambahkan migration `add_role_to_users_table` |
| `remember_token` | string | |
| `created_at` / `updated_at` | timestamp | |

### Infrastruktur

- **`password_reset_tokens`** — `email` (PK), `token`, `created_at`
- **`sessions`** — `id` (PK), `user_id` (FK, nullable, index), `ip_address`, `user_agent`, `payload` (longText), `last_activity` (int, index)
- **`cache`** / **`cache_locks`** — key/value store bawaan Laravel (`0001_..._create_cache_table`)
- **`jobs`** / **`job_batches`** / **`failed_jobs`** — queue bawaan Laravel (`0001_..._create_jobs_table`)

## Catatan

- Enum di DB di-cast ke `App\Enums\OrderStatus` dan `App\Enums\PaymentStatus` (model `Order`).
- `.env.example` menulis `DB_CONNECTION=Mysql` (huruf besar) — tidak valid; pakai `mysql` atau `sqlite`.
