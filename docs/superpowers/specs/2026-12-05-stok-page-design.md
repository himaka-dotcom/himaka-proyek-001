# Halaman Stok Admin: Data Nyata + Penyesuaian Stok

Tanggal: 2026-12-05
Status: disetujui pengguna

## Intent

Halaman `/stok` sekarang 100% statis: 6 baris hardcoded, KPI angka karangan, dan modal penyesuaian hanya memanggil `alert()`. Padahal skemanya sudah tersedia: `paper_types.stock/min_stock/unit/price/is_active`, `stock_movements` (riwayat mutasi), dan `order_items.quantity` (kebutuhan cetak). Yang dibutuhkan: halaman menampilkan data nyata dan modal benar-benar menyimpan mutasi stok.

## Goals

- Tabel dan KPI membaca database.
- Penyesuaian stok tersimpan atomik: update `paper_types.stock` + catat `stock_movements` dalam satu transaksi.

## Non-goals

- Tambah/edit jenis kertas, filter/pencarian, ekspor XLS, halaman riwayat mutasi.
- Pengurangan stok otomatis saat pesanan dicetak.
- Tipe stok keluar (`out`) di UI.

## Anti-goals

- Kontrol yang terlihat berfungsi tetapi tidak menyimpan apa pun.

## Constraints

- Laravel 13 / PHP 8.3. Pola proyek: logika di `app/Services`, validasi di `FormRequest`, enum `StockMovementType` (`in/out/adjustment`).
- Tanpa migrasi atau dependency baru.
- Format angka Indonesia (`number_format($n, 0, ',', '.')`).

## Approaches

1. **Tampilan saja (read-only)** — diff kecil, tetapi tombol simpan tetap bohong.
2. **Tampilan + simpan penyesuaian** (dipilih) — menutup alur inti dengan kode paling sedikit.
3. **Penuh** (CRUD master, filter, ekspor) — sebagian tombolnya sekarang belum punya backend.

## Keputusan desain

- Kebutuhan cetak = Σ `order_items.quantity` untuk order berstatus `ordered` + `printed`; `ready`, `picked_up`, `cancelled` tidak dihitung.
- Badge stok: `stock <= min_stock` merah "(Menipis)", selain itu hijau "(Aman)".
- Restock aditif (`type = in`); opname = hitungan fisik persis (`type = adjustment`, `quantity` = sesudah − sebelum, bertanda).
- `created_by` = user yang login; `note` dari textarea "Keterangan / Sumber Dokumen".
- KPI mencampur satuan (lembar/pcs/set), jadi labelnya "unit", bukan "Lembar".
- Filter, toggle `is_active`, ekspor, dan tambah/edit kertas dinonaktifkan atau dihapus sampai dikerjakan; tabel menampilkan status aktif sebagai badge.

## Yang diserahkan ke builder

Penamaan helper JS/CSS, susunan tepat markup modal, dan apakah badge memakai ikon tambahan.
