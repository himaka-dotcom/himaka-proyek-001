# Halaman Stok: Edit Inline Semua Field + Satu Aksi Simpan

Tanggal: 2026-12-11
Status: disetujui pengguna

## Intent

Tabel `/stok` saat ini hanya menampilkan data. Edit dilakukan lewat modal per baris dengan tiga tombol simpan terpisah: `Simpan Gambar`, `Simpan Harga & Status`, dan `Simpan Perubahan Stok`. Pengguna ingin semua field yang tampil bisa diedit langsung di tabel dan disimpan sekaligus dengan satu tombol `Simpan Perubahan`.

## Goals

- Semua field yang tampil di tabel bisa diedit inline: nama, spesifikasi, jenis/course, harga, satuan, stok, status aktif, dan gambar.
- Satu tombol menyimpan perubahan semua baris sekaligus.
- Perubahan stok tetap tercatat di `stock_movements` (audit), bukan update langsung.
- Hak akses tidak berubah: `super_admin`, `admin`, `sekretaris` boleh mengubah; `bendahara` hanya melihat.

## Non-goals

- Mengedit kolom `Perlu Dicetak` (dihitung dari pesanan aktif).
- Mengedit field yang tidak tampil: `code`, `paper_category_id`, `min_stock`, `sheets_per_unit`, `description`.
- Mengubah KPI, modal tambah produk, alur hapus, atau endpoint `stok.adjust`.
- Pencarian, filter, pagination, atau ekspor XLS.

## Anti-goals

- Tombol simpan yang terlihat berfungsi tetapi tidak menyimpan semua field.
- Perubahan stok tanpa riwayat mutasi.
- Form bersarang yang membuat tombol hapus atau simpan berhenti bekerja.

## Constraints

- Laravel 13 / PHP 8.3, Blade, Tailwind v4, `layouts.dashboard`.
- Logika stok tetap lewat `App\Services\StockAdmin::adjust`.
- Tanpa migrasi baru dan tanpa dependency baru.
- Gambar disimpan di disk `public` folder `products/`; database menyimpan path relatif.
- HTML tidak boleh punya form bersarang.

## Approaches

1. **Inline batch, satu simpan** (dipilih) - semua sel jadi input, satu tombol di bawah tabel. Paling sesuai permintaan dan menghapus tiga tombol simpan yang tersebar.
2. **Satu modal per baris berisi semua field** - lebih kecil diff-nya, tetapi tetap menyimpan per baris dan tidak memenuhi "satu aksi".
3. **Dua-duanya** - paling lengkap, tetapi menggandakan jalur edit dan test untuk manfaat yang sama.

## Keputusan desain

- Form batch membungkus tabel; form hapus dipindah ke luar form batch dan tombol hapus memakai atribut `form="delete-paper-type-{id}"`.
- Payload: `rows[<index>][id|name|course|specification|price|unit|stock|is_active|image]` + `stock_note`.
- Harga memakai `input type="number"` (`step="0.01"`) agar tidak ambigu antara pemisah ribuan dan desimal.
- Status aktif memakai hidden `0` + checkbox `1` (pola yang sudah ada di modal).
- Stok yang berubah disimpan lewat `StockAdmin::adjust(..., StockMovementType::Adjustment, ...)` dengan catatan `stock_note`; stok yang tidak berubah tidak membuat mutasi.
- Form mengirim snapshot `stock_before`. Stok hanya ditulis bila nilainya berbeda dari snapshot; bila snapshot tidak sama dengan stok terkini saat simpan, seluruh simpan ditolak dengan error per baris. Ini mencegah simpan harga menimpa stok yang berubah oleh pesanan lain.
- Semua baris disimpan dalam satu `DB::transaction`, baris dikunci urut id untuk menghindari deadlock.
- Gambar baru disimpan saat transaksi; gambar lama dihapus setelah commit. Jika transaksi gagal, gambar baru dibersihkan.
- Modal penyesuaian stok lama dan JS-nya dihapus karena semua field-nya sudah inline. Endpoint `stok.adjust` dan service-nya tetap ada.

## Yang diserahkan ke builder

Susunan markup sel, kelas Tailwind, pesan error, dan daftar test final.
