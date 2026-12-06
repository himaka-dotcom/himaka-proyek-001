@extends('layouts.user')
@section('title', 'Riwayat Pesanan')
@section('description', 'Pantau status pesanan kertas praktikum, antrean loket pengambilan, dan verifikasi pembayaran di Sekretariat HIMAKA.')

@section('content')
        <div class="flex flex-col w-full">
            <!-- Content Canvas Area -->
            <div
                class="max-w-[1440px] w-full mx-auto px-margin-mobile md:px-margin py-space-lg flex flex-col gap-space-xl">
                <!-- Breadcrumb & Top Page Header -->
                <div class="flex flex-col gap-space-md">
                    <!-- Breadcrumb -->
                    <nav class="flex items-center gap-space-xs text-text-secondary font-body-sm text-body-sm">
                        <a class="hover:text-primary transition-colors flex items-center gap-1" href="{{ route('home') }}">
                            <span class="material-symbols-outlined text-[16px]">home</span>
                            Beranda
                        </a>
                        <span class="material-symbols-outlined text-[14px] text-text-muted">chevron_right</span>
                        <span class="text-text-primary font-label-md">Riwayat Pesanan</span>
                    </nav>
                    <!-- Title & Search Control Row -->
                    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-lg pt-space-xs">
                        <div class="flex flex-col max-w-2xl">
                            <h1 class="font-headline-lg text-headline-lg text-text-primary tracking-tight">Riwayat
                                Pesanan Kertas Praktikum</h1>
                            <p class="font-body-lg text-body-lg text-text-secondary mt-1 leading-relaxed">
                                Pantau status berkas cetak, nomor antrean loket pengambilan, dan verifikasi bukti
                                pembayaran COD / QRIS di Sekretariat HIMAKA Gedung F Lt. 5 (D.507).
                            </p>
                        </div>
                        <!-- Search Bar Input Capsule -->
                        <div class="w-full lg:w-96 relative">
                            <div class="relative flex items-center bg-surface rounded-full shadow-[0_1px_3px_rgba(17,24,39,0.05)] hover:shadow-md transition-shadow">
                                <span
                                    class="material-symbols-outlined text-[20px] text-text-muted ml-4">search</span>
                                <input
                                    class="w-full bg-transparent py-3 pl-3 pr-10 text-body-md font-body-md text-text-primary placeholder:text-text-muted focus:outline-none"
                                    aria-label="Cari pesanan" placeholder="Cari pesanan Anda" type="text">
                            </div>
                        </div>
                    </div>
                    <!-- Segmented Status Filter Tabs -->
                    <div class="flex items-center gap-space-xs overflow-x-auto pb-1 mt-space-xs">
                        <button
                            class="shrink-0 px-4 py-2 rounded-full font-label-md text-label-md bg-surface-container-low text-text-secondary hover:bg-surface hover:text-text-primary transition-all flex items-center gap-2">
                            <span>Semua Pesanan</span>
                            <span
                                class="px-2 py-0.5 rounded-full bg-surface text-text-secondary text-body-sm font-semibold">4</span>
                        </button>
                        <button
                            class="shrink-0 px-4 py-2 rounded-full font-label-md text-label-md bg-text-primary text-surface shadow-sm flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-status-success"></span>
                            <span>Siap Diambil di Loket</span>
                            <span
                                class="px-2 py-0.5 rounded-full bg-inverse-surface text-primary-fixed-dim text-body-sm font-bold">1</span>
                        </button>
                        <button
                            class="shrink-0 px-4 py-2 rounded-full font-label-md text-label-md bg-surface-container-low text-text-secondary hover:bg-surface hover:text-text-primary transition-all flex items-center gap-2">
                            <span>Sedang Diproses Cetak</span>
                            <span class="px-2 py-0.5 rounded-full bg-surface text-text-secondary text-body-sm">1</span>
                        </button>
                        <button
                            class="shrink-0 px-4 py-2 rounded-full font-label-md text-label-md bg-surface-container-low text-text-secondary hover:bg-surface hover:text-text-primary transition-all flex items-center gap-2">
                            <span>Selesai</span>
                            <span class="px-2 py-0.5 rounded-full bg-surface text-text-secondary text-body-sm">2</span>
                        </button>
                        <button
                            class="shrink-0 px-4 py-2 rounded-full font-label-md text-label-md bg-surface-container-low text-text-muted hover:bg-surface hover:text-text-primary transition-all flex items-center gap-2">
                            <span>Dibatalkan</span>
                            <span class="px-2 py-0.5 rounded-full bg-surface text-text-muted text-body-sm">0</span>
                        </button>
                    </div>
                </div>
                <!-- Active Hero Highlight: Bento Order #1 (Siap Diambil) -->
                <section
                    class="relative overflow-hidden rounded-3xl bg-surface shadow-[0_2px_12px_rgba(17,24,39,0.05)]">
                    <!-- Main Body of Highlighted Order -->
                    <div class="p-space-lg md:p-space-xl grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-start">
                        <!-- Left Column: Order Code & Detailed Bundle Spec (7 cols) -->
                        <div class="lg:col-span-7 flex flex-col gap-space-lg">
                            <!-- Order Metadata Bar -->
                            <div class="flex flex-wrap items-center justify-between gap-space-md">
                                <div>
                                    <span
                                        class="font-body-sm text-body-sm text-text-muted uppercase tracking-wider block">Nomor
                                        Registrasi Pesanan</span>
                                    <div class="flex items-center gap-space-sm mt-0.5">
                                        <span
                                            class="font-headline-lg text-headline-lg font-bold tracking-tight text-text-primary font-mono">HMK-2025-0842</span>
                                        <button
                                            class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-low hover:bg-primary-fixed hover:text-primary text-text-secondary font-body-sm text-body-sm transition-all"
                                            id="btn-copy-code"
                                            onclick="navigator.clipboard.writeText('HMK-2025-0842'); const el = document.getElementById('copy-label'); el.innerText='Tersalin!'; setTimeout(() =&gt; el.innerText='Salin Kode', 1800);">
                                            <span class="material-symbols-outlined text-[16px]">content_copy</span>
                                            <span id="copy-label">Salin Kode</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="flex flex-col items-start sm:items-end">
                                    <span
                                        class="font-body-sm text-body-sm text-text-muted uppercase tracking-wider">Metode
                                        Pembayaran</span>
                                    <span
                                        class="inline-flex items-center gap-1.5 font-label-md text-label-md text-text-primary mt-0.5">
                                        <span
                                            class="material-symbols-outlined text-[18px] text-status-pending">payments</span>
                                        COD / Bayar Tunai di Loket (Rp 50.000)
                                    </span>
                                </div>
                            </div>
                            <!-- Product Details Bento Nested Plate -->
                            <div
                                class="p-space-lg rounded-2xl bg-surface-container-low/70 flex flex-col sm:flex-row gap-space-md items-start">
                                <div
                                    class="w-24 h-24 rounded-xl bg-surface-container shrink-0 overflow-hidden flex items-center justify-center relative shadow-sm">
                                    <img class="w-full h-full object-cover"
                                        data-alt="Flat lay photograph of neatly stacked chemical laboratory report papers, standard grid sheets with blue millimeter graph, official HIMAKA university header watermark, purple document folder with elastic button clamp, clean studio lighting with soft lavender shadows"
                                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuAbZ3zxESNg30Xh9TvysjvvcXltVVnn_NkgIsigEbN7FqmAKYMmB7BTJhp85AWfmj6qlIuE9riebCdMGPi4KVsP-HyaaUWHi14cHqPptNiFsMArAxwRcCJ9mjtABUfAtwt3KxsO5APjX7nlPVWGsrBjF52imc-in_7dT71zACLmEYr2MR8_462qFDas6zcnw1HkzPixK-HpihP_xsoYZTx3nfgjLsw2VHfXyq4IVfOk">
                                    <span
                                        class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-primary text-surface font-body-sm text-[10px] font-bold">1x
                                        Pkt</span>
                                </div>
                                <div class="flex flex-col justify-between flex-1 min-w-0">
                                    <div>
                                        <h2
                                            class="font-headline-sm text-headline-sm text-text-primary mt-1 font-semibold leading-snug">
                                            Paket A — Bundel Lengkap Kertas Laporan Praktikum
                                        </h2>
                                        <p class="font-body-md text-body-md text-text-secondary mt-1 line-clamp-2">
                                            50 lembar Kertas Graf Presisi A4, 1 Rim Kertas Kop Lab Berseri, 1 Lembar
                                            Kartu Kendali Buffalo + Bonus Map Kancing Eksklusif Dof.
                                        </p>
                                    </div>
                                    <div class="flex items-center justify-between pt-3 mt-2">
                                        <span class="font-body-sm text-body-sm text-text-secondary">Subtotal
                                            Item:</span>
                                        <span class="font-headline-sm text-headline-sm text-text-primary font-bold">Rp
                                            50.000</span>
                                    </div>
                                </div>
                            </div>
                            <!-- Counter Pickup Instructions Note -->
                            <div
                                class="flex items-start gap-space-md p-space-md rounded-2xl bg-status-pending-bg/50 text-text-primary">
                                <span
                                    class="material-symbols-outlined text-[24px] text-status-pending shrink-0 mt-0.5">info</span>
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md font-semibold text-text-primary">Instruksi
                                        Penting Pengambilan di Loket:</span>
                                    <p class="font-body-md text-body-md text-text-secondary mt-0.5">
                                        Tunjukkan QR barcode di samping atau sebutkan <strong>NIM (2110512034)</strong>
                                        kepada petugas piket loket. Pastikan menyiapkan uang pas sejumlah Rp 50.000 jika
                                        membayar tunai, atau scan QRIS statis di meja piket.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <!-- Right Column: Verification QR & Quick Dispatch Station (5 cols) -->
                        <div class="lg:col-span-5 flex flex-col gap-space-md bg-surface-canvas p-space-lg rounded-2xl">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                                    <span class="material-symbols-outlined text-[18px]">verified_user</span>
                                </div>
                                <span class="font-label-md text-label-md text-text-primary font-semibold">E-Tiket
                                    Pengambilan</span>
                            </div>
                            <!-- Digital Barcode Graphic Panel -->
                            <div
                                class="flex flex-col items-center justify-center p-space-lg bg-surface rounded-2xl shadow-sm text-center">
                                <!-- Simulated QR Code with Lab Theme -->
                                <div
                                    class="relative w-40 h-40 bg-surface rounded-xl p-2.5 shadow-inner flex items-center justify-center">
                                    <!-- Inline High Detail QR SVG representation -->
                                    <svg class="w-full h-full text-text-primary" fill="currentColor"
                                        viewBox="0 0 100 100">
                                        <!-- Outer Corners -->
                                        <path d="M5,5 h26 v26 h-26 z M10,10 h16 v16 h-16 z M15,15 h6 v6 h-6 z"></path>
                                        <path d="M69,5 h26 v26 h-26 z M74,10 h16 v16 h-16 z M79,15 h6 v6 h-6 z"></path>
                                        <path d="M5,69 h26 v26 h-26 z M10,74 h16 v16 h-16 z M15,79 h6 v6 h-6 z"></path>
                                        <!-- Center Lab Flask Emblem -->
                                        <rect class="text-primary fill-current" height="16" rx="4" width="16" x="42"
                                            y="42"></rect>
                                        <circle cx="50" cy="50" fill="#ffffff" r="4"></circle>
                                        <!-- Random Data Dots pattern -->
                                        <rect height="5" width="5" x="36" y="8"></rect>
                                        <rect height="5" width="6" x="46" y="12"></rect>
                                        <rect height="6" width="7" x="56" y="8"></rect>
                                        <rect height="6" width="8" x="36" y="24"></rect>
                                        <rect height="6" width="6" x="48" y="26"></rect>
                                        <rect height="6" width="6" x="12" y="38"></rect>
                                        <rect height="5" width="8" x="22" y="44"></rect>
                                        <rect height="7" width="7" x="8" y="52"></rect>
                                        <rect height="6" width="5" x="24" y="55"></rect>
                                        <rect height="6" width="6" x="68" y="38"></rect>
                                        <rect height="6" width="8" x="78" y="44"></rect>
                                        <rect height="6" width="7" x="88" y="52"></rect>
                                        <rect height="6" width="6" x="68" y="54"></rect>
                                        <rect height="6" width="6" x="38" y="68"></rect>
                                        <rect height="6" width="6" x="48" y="74"></rect>
                                        <rect height="6" width="7" x="40" y="84"></rect>
                                        <rect height="6" width="8" x="58" y="86"></rect>
                                        <rect height="6" width="7" x="72" y="70"></rect>
                                        <rect height="6" width="6" x="84" y="74"></rect>
                                        <rect height="6" width="8" x="74" y="84"></rect>
                                        <rect height="6" width="6" x="86" y="88"></rect>
                                    </svg>
                                </div>
                                <span
                                    class="font-body-sm text-body-sm font-mono text-text-primary tracking-wider mt-3">TOKEN:
                                    HMK-0842-SEC</span>
                                <span class="font-body-sm text-body-sm text-text-secondary mt-0.5">Scan langsung di meja
                                    resepsionis piket</span>
                            </div>
                            <!-- Pickup Desk Specs info -->
                            <div class="flex flex-col gap-2 pt-1 font-body-sm text-body-sm text-text-secondary">
                                <div class="flex items-center justify-between py-1">
                                    <span class="flex items-center gap-1.5">
                                        <span
                                            class="material-symbols-outlined text-[16px] text-text-muted">location_on</span>
                                        Titik Ambil:
                                    </span>
                                    <span class="font-label-md text-label-md text-text-primary text-right">Sekre HIMAKA
                                        (Gedung F Lt. 5 D.507)</span>
                                </div>

                            </div>
                            <!-- Actions Capsule Buttons -->
                            <div class="flex flex-col gap-2.5 pt-2">
                                <button
                                    class="w-full h-11 px-6 rounded-full bg-text-primary hover:bg-inverse-surface text-surface font-label-md text-label-md font-semibold transition-all flex items-center justify-center gap-2 shadow-sm">
                                    <span>Lihat QR Slip Pengambilan</span>
                                    <span class="material-symbols-outlined text-[18px]">north_east</span>
                                </button>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        class="h-10 px-3 rounded-full bg-surface hover:bg-surface-container-high text-text-primary font-body-sm text-body-sm transition-all flex items-center justify-center gap-1.5 shadow-sm">
                                        <span class="material-symbols-outlined text-[16px]">download</span>
                                        <span>Unduh PDF</span>
                                    </button>
                                    <a class="h-10 px-3 rounded-full bg-surface hover:bg-primary-fixed text-text-primary hover:text-primary font-body-sm text-body-sm transition-all flex items-center justify-center gap-1.5 shadow-sm"
                                        data-path="helpdesk-wa" href="#">
                                        <span
                                            class="material-symbols-outlined text-[16px] text-status-success">chat</span>
                                        <span>Bantuan WA</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                <!-- Main 12-Column Content Grid: Older Orders (8 cols) & Information Rail (4 cols) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter items-start">
                    <!-- Primary Column: Order History List (8 cols) -->
                    <div class="lg:col-span-8 flex flex-col gap-space-lg">
                        <h3 class="font-headline-md text-headline-md text-text-primary tracking-tight">Pesanan
                            Sebelumnya</h3>
                        <!-- Order Card #2: Sedang Diproses Cetak -->
                        <article
                            class="p-space-lg md:p-space-xl rounded-3xl bg-surface shadow-[0_1px_4px_rgba(17,24,39,0.04)] hover:shadow-md transition-shadow flex flex-col gap-space-md">
                            <!-- Card Header -->
                            <div class="flex flex-wrap items-center justify-between gap-space-sm pb-space-sm">
                                <div class="flex items-center gap-space-sm">
                                    <div
                                        class="w-10 h-10 rounded-2xl bg-status-pending-bg flex items-center justify-center text-status-pending">
                                        <span class="material-symbols-outlined text-[20px]">print</span>
                                    </div>
                                    <div>
                                        <span
                                            class="font-headline-sm text-headline-sm font-bold text-text-primary font-mono">HMK-2025-0839</span>
                                        <span class="block font-body-sm text-body-sm text-text-secondary">Kamis, 23
                                            Mei 2025 • Sesi Siang (13:00 - 15:00 WIB)</span>
                                    </div>
                                </div>
                                <!-- Status Badge -->
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-pending-bg text-text-primary font-body-sm text-body-sm font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-status-pending animate-pulse"></span>
                                    Dalam Antrean Cetak &amp; Bundling
                                </span>
                            </div>
                            <!-- Item Row -->
                            <div class="flex items-center justify-between gap-space-md py-space-xs">
                                <div class="flex items-center gap-space-md min-w-0">
                                    <div class="w-12 h-12 rounded-xl bg-surface-container-low shrink-0 overflow-hidden">
                                        <img class="w-full h-full object-cover"
                                            data-alt="Packaged ream of chemistry lab format writing papers on table with watermark logo and stamped approval mark, soft daylight photography"
                                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuBqewzm3wwCm4xlNvzLW-WVS6_HWfNDabr1474bffjBNdpXPdd-vFX6d0ZfAlQABE3dHyQsFIClcPFhRZgmYINLByrWAQCcXUcMMIpnfKN4mHLuqnqF61JFlEYNmX8cjqmO9MxB-gaSSQi_vqpDIqW1hfpSNdr9fOIkS-tVps3EnAITAWZgd8tdn8WIeGTZPa3bQUOYYMraB3KNYdgX1DJiL-4ejxSQXz9ekP9M24RI">
                                    </div>
                                    <div class="min-w-0">
                                        <h4
                                            class="font-label-lg text-label-lg font-semibold text-text-primary truncate">
                                            Paket A — Bundel Lengkap Kertas Laporan Praktikum</h4>
                                        <p class="font-body-sm text-body-sm text-text-secondary">1 Paket Lengkap • Cap
                                            Basah Himpunan Aktif</p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-headline-sm text-headline-sm font-bold text-text-primary">Rp
                                        50.000</span>
                                    <span class="block font-body-sm text-body-sm text-text-secondary">Metode: QRIS
                                        Statis</span>
                                </div>
                            </div>
                            <!-- Pipeline Progress Track -->
                            <div class="p-space-md rounded-2xl bg-surface-container-low flex flex-col gap-2">
                                <div
                                    class="flex items-center justify-between text-body-sm font-body-sm text-text-secondary">
                                    <span class="flex items-center gap-1 text-primary font-semibold">
                                        <span class="material-symbols-outlined text-[14px]">autorenew</span>
                                        Petugas sedang menyiapkan cap basah resmi himpunan &amp; nomor seri modul.
                                    </span>
                                    <span class="font-mono">Est. Siap: 12:45 WIB</span>
                                </div>
                                <div class="w-full bg-surface-container-high h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-primary h-full rounded-full w-2/3 transition-all"></div>
                                </div>
                            </div>
                            <!-- Bottom Card Buttons -->
                            <div class="flex items-center justify-end gap-2 pt-space-xs">
                                <a class="px-4 py-2 rounded-full font-body-sm text-body-sm text-text-secondary hover:bg-surface-container-low transition-colors"
                                    data-path="helpdesk-wa" href="#">
                                    Hubungi Petugas Cetak
                                </a>
                                <button
                                    class="px-5 py-2 rounded-full font-body-sm text-body-sm bg-surface-container-low hover:bg-surface-container-high text-text-primary font-semibold transition-colors">
                                    Detail Pesanan
                                </button>
                            </div>
                        </article>
                        <!-- Order Card #3: Selesai Diambil (14 Maret 2025) -->
                        <article
                            class="p-space-lg md:p-space-xl rounded-3xl bg-surface shadow-[0_1px_4px_rgba(17,24,39,0.04)] hover:shadow-md transition-shadow flex flex-col gap-space-md">
                            <!-- Card Header -->
                            <div class="flex flex-wrap items-center justify-between gap-space-sm pb-space-sm">
                                <div class="flex items-center gap-space-sm">
                                    <div
                                        class="w-10 h-10 rounded-2xl bg-primary-fixed flex items-center justify-center text-primary">
                                        <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                                    </div>
                                    <div>
                                        <span
                                            class="font-headline-sm text-headline-sm font-bold text-text-primary font-mono">HMK-2025-0712</span>
                                        <span class="block font-body-sm text-body-sm text-text-secondary">Jumat, 14
                                            Maret 2025 • Semester Ganjil</span>
                                    </div>
                                </div>
                                <!-- Status Badge -->
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success-bg text-text-primary font-body-sm text-body-sm font-semibold">
                                    <span class="material-symbols-outlined text-[14px] text-status-success">check_circle</span>
                                    Selesai Diambil (Lunas COD)
                                </span>
                            </div>
                            <!-- Items Row -->
                            <div class="flex items-center justify-between gap-space-md py-space-xs">
                                <div class="flex items-center gap-space-md min-w-0">
                                    <div class="w-12 h-12 rounded-xl bg-surface-container-low shrink-0 overflow-hidden">
                                        <img class="w-full h-full object-cover"
                                            data-alt="Pack of graph paper pads for organic chemistry structure drawings alongside durable plastic document envelopes on white surface, minimalist academic photography"
                                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuCSotBkewG4ElRT-bchrUmgDUlfA7ujsn61w9bZKDUMPJZJPwN3SIIMK1sIgHsSkEQuuAeqdvNPnY1z17oySGdaBnB4dVMlILVkQ5PjuCng1eVXGzGTgfME2vzCSHbm1HMYZh7lHc4NS9HZoAsk7kRRS_FtkHAOU-1NIs_yjcTI3uBFmXz980S1nnB1gGfyoI14t_icv6ODLHfU_1Wbx2SsqfWKzmdSKCfZqseQFgGb">
                                    </div>
                                    <div class="min-w-0">
                                        <h4
                                            class="font-label-lg text-label-lg font-semibold text-text-primary truncate">
                                            Kertas Graf Presisi A4 (50 Lbr) + Map Kancing Dof (2x)</h4>
                                        <p class="font-body-sm text-body-sm text-text-secondary">Diambil oleh:
                                            <strong>Ghani Pratama</strong> (NIM 21081020)</p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-headline-sm text-headline-sm font-bold text-text-primary">Rp
                                        24.500</span>
                                    <span
                                        class="block font-body-sm text-body-sm text-status-success font-medium">Terverifikasi
                                        di Meja D.507</span>
                                </div>
                            </div>
                            <!-- Bottom Card Buttons -->
                            <div class="flex items-center justify-end gap-2 pt-space-xs">
                                <button
                                    class="px-4 py-2 rounded-full font-body-sm text-body-sm text-text-secondary hover:bg-surface-container-low transition-colors flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                                    <span>Lihat Invoice</span>
                                </button>
                                <button
                                    class="px-5 py-2 rounded-full font-body-sm text-body-sm bg-text-primary hover:bg-inverse-surface text-surface font-semibold transition-colors flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px]">shopping_cart_checkout</span>
                                    <span>Pesan Ulang Paket Ini</span>
                                </button>
                            </div>
                        </article>
                        <!-- Order Card #4: Selesai Diambil (10 Okt 2024) -->
                        <article
                            class="p-space-lg md:p-space-xl rounded-3xl bg-surface shadow-[0_1px_4px_rgba(17,24,39,0.04)] hover:shadow-md transition-shadow flex flex-col gap-space-md opacity-90">
                            <!-- Card Header -->
                            <div class="flex flex-wrap items-center justify-between gap-space-sm pb-space-sm">
                                <div class="flex items-center gap-space-sm">
                                    <div
                                        class="w-10 h-10 rounded-2xl bg-surface-container-low flex items-center justify-center text-text-secondary">
                                        <span class="material-symbols-outlined text-[20px]">task_alt</span>
                                    </div>
                                    <div>
                                        <span
                                            class="font-headline-sm text-headline-sm font-bold text-text-primary font-mono">HMK-2024-0520</span>
                                        <span class="block font-body-sm text-body-sm text-text-secondary">Kamis, 10
                                            Oktober 2024 • Arsip Tahun Lalu</span>
                                    </div>
                                </div>
                                <!-- Status Badge -->
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-low text-text-secondary font-body-sm text-body-sm font-medium">
                                    <span class="material-symbols-outlined text-[14px]">archive</span>
                                    Selesai Diambil (Lunas QRIS)
                                </span>
                            </div>
                            <!-- Items Row -->
                            <div class="flex items-center justify-between gap-space-md py-space-xs">
                                <div class="flex items-center gap-space-md min-w-0">
                                    <div
                                        class="w-12 h-12 rounded-xl bg-surface-container-low shrink-0 flex items-center justify-center text-text-muted">
                                        <span class="material-symbols-outlined text-[24px]">description</span>
                                    </div>
                                    <div class="min-w-0">
                                        <h4
                                            class="font-label-lg text-label-lg font-semibold text-text-primary truncate">
                                            Kertas Kop Resmi HIMAKA 75gsm (1 Rim / 250 Lbr)</h4>
                                        <p class="font-body-sm text-body-sm text-text-secondary">Watermark Khusus
                                            Laboratorium Kimia Fisik &amp; Organik</p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-headline-sm text-headline-sm font-bold text-text-primary">Rp
                                        35.000</span>
                                    <span class="block font-body-sm text-body-sm text-text-muted">QRIS Kas
                                        Himpunan</span>
                                </div>
                            </div>
                            <!-- Bottom Card Buttons -->
                            <div class="flex items-center justify-end gap-2 pt-space-xs">
                                <button
                                    class="px-4 py-2 rounded-full font-body-sm text-body-sm text-text-secondary hover:bg-surface-container-low transition-colors">
                                    Lihat Invoice
                                </button>
                                <button
                                    class="px-5 py-2 rounded-full font-body-sm text-body-sm bg-surface-container-low hover:bg-surface-container-high text-text-primary font-semibold transition-colors flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px]">refresh</span>
                                    <span>Pesan Ulang Paket Ini</span>
                                </button>
                            </div>
                        </article>
                    </div>
                    <!-- Secondary Column: Right Bento Operational Rail (4 cols) -->
                    <aside class="lg:col-span-4 flex flex-col gap-space-lg">
                        <!-- Live Desk Schedule Bento Card -->
                        <div
                            class="p-space-lg rounded-3xl bg-surface shadow-[0_1px_4px_rgba(17,24,39,0.04)] flex flex-col gap-space-md">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center text-primary">
                                    <span class="material-symbols-outlined text-[18px]">door_front</span>
                                </div>
                                <h3 class="font-headline-sm text-headline-sm text-text-primary">Lokasi</h3>
                            </div>
                            <!-- Timetable Details -->
                            <div class="flex flex-col gap-space-xs bg-surface-container-low p-space-md rounded-2xl">
                                <div class="flex items-center justify-between text-body-sm font-body-sm">
                                    <span class="text-text-secondary">Jam Layanan Hari Ini:</span>
                                    <span class="font-label-md text-label-md text-text-primary font-bold">08:30 – 16:00
                                        WIB</span>
                                </div>
                                <div class="flex items-center justify-between text-body-sm font-body-sm">
                                    <span class="text-text-secondary">Jeda Istirahat / Sholat:</span>
                                    <span class="text-status-pending font-body-sm text-body-sm font-medium">11:30 –
                                        13:00 WIB</span>
                                </div>
                                <div class="flex items-center justify-between text-body-sm font-body-sm pt-1">
                                    <span class="text-text-secondary">Ruang Lokasi:</span>
                                    <span class="font-label-md text-label-md text-text-primary">Gedung F, Lantai 5
                                        (D.507)</span>
                                </div>
                            </div>
                        </div>
                        <!-- Helpdesk Quick Assist Bento -->
                        <div
                            class="p-space-lg rounded-3xl bg-surface shadow-[0_1px_4px_rgba(17,24,39,0.04)] flex flex-col gap-space-sm">
                            <h4 class="font-label-lg text-label-lg font-semibold text-text-primary">Kendala Nomor Seri
                                Cetak?</h4>
                            <p class="font-body-md text-body-md text-text-secondary leading-relaxed">
                                Jika asisten lab mewajibkan nomor seri khusus praktikan atau lembar kuis susulan,
                                hubungi narahubung logistik HIMAKA.
                            </p>
                            <div class="pt-2">
                                <a class="w-full py-2.5 px-4 rounded-full bg-surface-container-low hover:bg-primary-fixed hover:text-primary text-text-primary font-label-md text-label-md font-semibold transition-all flex items-center justify-center gap-2"
                                    data-path="helpdesk-wa" href="#">
                                    <span
                                        class="material-symbols-outlined text-[18px] text-status-success">support_agent</span>
                                    <span>Hubungi Hotline WA Store</span>
                                </a>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
@endsection
