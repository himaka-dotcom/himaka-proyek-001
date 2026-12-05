# Laporan Implementasi: Halaman Manajemen Pesanan

Tanggal: 5 Desember 2026
Cakupan: `resources/views/admin/pesanan/index.blade.php` dan pendukungnya.

## Ringkasan

Halaman Manajemen Pesanan sebelumnya masih berupa markup statis dengan data dummy.
Sekarang halaman terhubung ke data asli dari tabel `orders` beserta relasinya,
aksi baris berfungsi, panel detail terisi, dan ekspor CSV tersedia.

Skema database **tidak diubah**: struktur tabel `orders` di MySQL sudah sesuai
dengan seluruh migrasi (semua migrasi berstatus `Ran`), dan enum database sudah
sama dengan `App\Enums\OrderStatus` / `App\Enums\PaymentStatus`.

## Langkah 1 - Wiring halaman ke data asli

File: `resources/views/admin/pesanan/index.blade.php`

- Baris tabel di-loop dari `$orders` (kode, jam WIB, nama, NIM, kontak WA, item,
  jadwal ambil, status, status bayar, total) dengan empty state.
- KPI strip dan chip filter cepat dihitung dari `$counts` / `$orders->total()`.
- Filter dibungkus `<form method="GET">`: `q`, `status`, `payment_status`,
  `pickup_date`, tombol Terapkan; chip cepat menjadi link; "Reset Filter"
  kembali ke daftar bersih.
- Footer pagination memakai `firstItem()`, `lastItem()`, `total()`, tombol
  prev/next dan nomor halaman dari paginator.

Perbaikan pendukung di `app/Services/OrderAdmin.php`: filter tanggal memakai
`whereBetween` rentang sehari (`Y-m-d 00:00:00` - `Y-m-d 23:59:59`). Sebelumnya
perbandingan persis dengan `Y-m-d` tidak pernah cocok di sqlite (kolom date
menyimpan `Y-m-d H:i:s`), dan tetap memakai index di MySQL (bukan `whereDate`).

## Langkah 2 - Aksi baris

File: `resources/views/admin/pesanan/index.blade.php`

Form kecil ke route yang sudah ada, mengikuti aturan transisi `OrderAdmin`:

| Status pesanan | Aksi |
|---|---|
| `ordered` | Cetak (`PATCH status` -> `printed`), Batalkan (`PATCH status` -> `cancelled`, dengan konfirmasi) |
| `printed` | Siapkan Rak (`PATCH status` -> `ready`) |
| `ready` | Serahkan (`POST handover`, `collect_cash=0`) atau Serahkan & COD (`collect_cash=1` bila belum lunas) |
| `picked_up` / `cancelled` | tidak ada form aksi |

Tombol **Lunasi** (`PATCH payment`) hanya muncul saat belum bayar dan status
masih `ordered`/`printed`/`ready`, sesuai aturan `OrderAdmin::markPaid()`.

Banner notifikasi `session('status')` dan error validasi ditambahkan di atas
halaman karena sebelumnya redirect aksi tidak menampilkan feedback apa pun.

## Langkah 3 - Panel detail

File: `app/Http/Controllers/PesananController.php`,
`resources/views/admin/pesanan/index.blade.php`

- `?detail={id}` memuat order dengan relasi `items.paperType`,
  `payments.receivedBy`, `files.uploadedBy`, `statusHistories.changedBy`
  (menghindari N+1). ID tidak dikenal -> 404.
- Tombol menu per baris menjadi link yang membawa filter aktif.
- Panel slide-over berisi: ringkasan status/bayar/total, jadwal ambil, kloter,
  rak, NIM, kontak, catatan, item pesanan (subtotal), pembayaran (metode,
  status, nominal, waktu, referensi, penerima), berkas (nama, jenis, ukuran,
  verifikasi), dan riwayat status (dari -> ke, catatan, waktu, petugas).
- Tombol tutup/backdrop mengembalikan ke daftar dengan filter yang sama.

## Langkah 4 - Ekspor CSV

File: `routes/web.php`, `app/Http/Controllers/PesananController.php`,
`resources/views/admin/pesanan/index.blade.php`, `app/Services/OrderReport.php`

- Route `GET /pesanan/export` (`orders.export`) di grup admin, memanggil
  `OrderReport::exportOrders()` (streamed CSV).
- Tombol "Ekspor CSV/Excel" menjadi link ke route tersebut.
- Dua bug di `exportOrders()` diperbaiki:
  1. Baris CSV berisi 11 kolom padahal header 10 (total tercetak dua kali dan
     tanggal ambil bergeser ke kolom status).
  2. Total dipotong ke integer `(int)` sehingga desimal rupiah hilang
     (5000.75 x 2 -> 10001, seharusnya 10001.50).

"Buat Pesanan Manual" belum dikerjakan: bukan bagian dari `OrderReport` dan
butuh route, form, request, serta validasi sendiri.

## Test dan verifikasi

Semua dikerjakan dengan TDD (test gagal dulu, lalu implementasi).

File test:
- `tests/Feature/PesananPageTest.php` (15 test): render data asli, ringkasan
  status, filter q/status/bayar/tanggal, pagination, form GET, aksi per status,
  tombol lunasi, banner notifikasi, isi panel detail, link detail, 404 detail,
  tombol ekspor, unduh CSV, dan 403 untuk mahasiswa.
- `tests/Feature/OrderReportTest.php` (+1 test): kolom CSV sejajar header dan
  desimal total utuh.

Hasil akhir:
- `php artisan test`: **70 test, 245 assertion, semua lulus**.
- `vendor/bin/pint --test`: bersih.

## Belum dikerjakan / risiko

- Buat Pesanan Manual belum ada.
- Ekspor belum mengikuti filter aktif (selalu semua pesanan); belum ada
  pilihan rekap per jenis kertas di UI (service `exportRecap()` sudah ada).
- Panel detail dibuka dengan reload halaman (server-rendered, tanpa animasi JS).
- Aksi baris langsung mengubah data saat diklik; hanya Batalkan yang meminta
  konfirmasi.
- `database/database.sqlite` basi (tidak punya tabel `orders`); aplikasi harus
  dijalankan dengan koneksi MySQL sesuai `.env`.
