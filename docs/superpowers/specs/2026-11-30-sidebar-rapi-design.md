# Sidebar Rapi Design

## Intent

Buat `resources/views/partials/dashboard-admin/sidebar.blade.php` lebih rapi di kode dan lebih enak dilihat tanpa mengubah fitur, route, copy navigasi, atau perilaku logout.

## Approved Approach

**A. Rapikan Blade + polish kecil.**

- Satu partial existing; tidak membuat komponen baru, CSS file baru, nav array, atau dependency.
- Format markup konsisten, quoting konsisten, class dasar/aktif/nonaktif disatukan.
- Tetap empat menu existing: Dashboard, Pesanan, Stok & Jenis Kertas, Keuangan.
- Route tetap `dashboard`, `pesanan`, `stok`, `keuangan`.
- State aktif konsisten dengan `request()->routeIs(...)` dan `aria-current="page"`.
- Hapus `data-path` yang tidak dipakai project JS.
- Perbaiki brand typo `HIMACHA <>` menjadi `HIMAKA`.
- Visual kecil: border kanan, spacing konsisten, nav bisa scroll, footer tetap di bawah, focus-visible, transition hanya warna, icon tidak menyusut, teks panjang truncate.
- Logout tetap `href="#"`; tidak menambah auth/route.
- Tidak mengubah `layouts.dashboard`, `portal.css`, mobile responsiveness, dark mode, atau komponen lain.

## Success Criteria

- Blade lebih mudah discan dan tidak ada baris anchor raksasa.
- Tampilan sidebar lebih tertib tanpa perubahan layout halaman.
- Rendered HTML tetap memuat semua route dan `aria-current="page"` pada menu aktif yang benar.
- `npm run build`, `composer test`, dan `vendor/bin/pint --test` lolos.
- Browser/render check menunjukkan footer tidak tertimpa nav, focus keyboard terlihat, dan teks panjang tidak memecah layout.
