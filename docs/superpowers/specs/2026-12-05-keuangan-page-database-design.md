# Desain: Halaman Keuangan Disambungkan ke Database

Tanggal: 2026-12-05
Status: Disetujui

## Intent

Halaman admin Keuangan (`/keuangan`) saat ini menampilkan KPI dan tabel yang
hardcoded di Blade. Seluruh halaman harus menampilkan data nyata dari database.

## Kenapa

Angka statis menyesatkan: halaman menampilkan Rp 2.400.000 walau database
kosong, footer tidak konsisten dengan isi tabel (baris Lunas berjumlah
Rp 1.600.000, footer Rp 1.500.000), dan satu baris ("Paket A") tidak ada di
database. `KeuanganController::index()` hanya mengembalikan view tanpa data.

## Goals

- KPI card, tabel rincian, footer total, jumlah item, dan tanggal "Hari Ini"
  berasal dari database atau waktu nyata.
- Semua angka di halaman konsisten satu sama lain (KPI = jumlah baris tabel =
  footer).

## Non-goals

- Ekspor CSV/Excel dan rekonsiliasi kas fisik (tombolnya tetap tidak berfungsi).
- Filter per modul/kategori (chip filter dihapus, bukan diimplementasikan).
- Perubahan skema database.

## Anti-goals

- Menambah tabel atau kolom baru.
- Menampilkan angka yang tidak bisa ditelusuri ke satu query.

## Constraints

- Ekstensi `intl` tidak terpasang di mesin ini, jadi `Number::currency()`
  tidak bisa dipakai. Format Rupiah memakai `number_format($n, 0, ',', '.')`
  seperti halaman Stok.
- Ikuti pola yang ada: `layouts.dashboard`, token Tailwind, test feature
  dengan `RefreshDatabase` + factory.

## Approaches

1. **Agregasi di `KeuanganController` + Blade loop** (dipilih). Diff paling
   kecil: satu controller, satu view, satu test. Halaman read-only tidak butuh
   service.
2. Service `KeuanganOverview` seperti `StockAdmin`. Lebih konsisten dengan
   halaman Stok, tetapi menambah satu file untuk satu halaman tanpa aksi tulis.
   Bisa dipecah nanti kalau halaman tumbuh.

## Keputusan

- Pesanan berstatus `cancelled` dikecualikan dari semua angka uang.
- Tanpa filter sesi pengambilan; label footer "Sesi Aktif" diganti
  "Total Keseluruhan" karena database tidak punya konsep sesi aktif.
- Status lunas/belum lunas memakai `orders.payment_status`; pecahan metode
  bayar memakai `orders.payment_method` (pesanan lunas tanpa metode masuk
  "Lainnya" bila ada).
- Tabel per jenis kertas memakai snapshot `order_items` (`paper_name`, `unit`,
  `unit_price`), sehingga riwayat tetap benar walau master berubah.
- Chip filter modul dihapus; tombol "Rekonsiliasi" dan "Ekspor" dibiarkan.
- Baris kosong ditampilkan bila belum ada transaksi.

## Data (contoh saat ini)

- 20 pesanan: 10 lunas, 10 belum; 3 cancelled.
- Total potensi non-cancelled Rp 288.000; diterima Rp 144.500; piutang
  Rp 143.500.
- Metode (pesanan lunas): cash Rp 25.900, qris Rp 15.500, transfer Rp 102.200,
  tanpa metode Rp 900.

## Yang diserahkan ke builder

- Bentuk query agregasi dan nama variabel.
- Isi test (angka agregat tampil, cancelled tidak ikut, akses tamu/mahasiswa).
