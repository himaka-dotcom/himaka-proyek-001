@extends('layouts.dashboard')

@section('title', 'Manajemen Pesanan — HIMAKA Logistik')

@section('content')
    <div class="flex flex-col w-full">
        <div class="px-space-xl py-space-xl flex flex-col gap-space-xl max-w-[1440px] mx-auto w-full">
            <!-- Top Action / Title Header -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-lg">
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center gap-space-md flex-wrap">
                        <h1 class="font-headline-lg text-headline-lg text-text-primary tracking-tight">
                            Pemesanan
                        </h1>
                    </div>
                    <p class="font-body-md text-body-md text-text-secondary max-w-2xl">
                        Kelola proses antrean cetak, serah terima
                        berkas praktikum, dan verifikasi pelunasan
                        COD secara real-time saat mahasiswa
                        mengambil pesanan.
                    </p>
                </div>
                <div class="flex items-center gap-space-sm flex-wrap">
                    <button
                        class="inline-flex items-center gap-space-xs h-10 px-space-lg rounded-full bg-surface text-text-primary font-label-md text-label-md shadow-sm hover:bg-surface-container-low transition-all"
                        type="button">
                        <span class="material-symbols-outlined text-[18px] text-text-secondary">file_download</span>
                        <span>Ekspor CSV/Excel</span>
                    </button>
                    <button
                        class="inline-flex items-center gap-space-xs h-10 px-space-lg rounded-full bg-text-primary text-surface font-label-md text-label-md shadow-sm hover:bg-ink-hover transition-all"
                        type="button">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                        <span>Buat Pesanan Manual</span>
                    </button>
                </div>
            </div>
            <!-- Metric Bento Strip -->
            <div class="grid grid-cols-4 gap-space-lg">
                <div class="p-space-lg rounded-2xl bg-surface flex flex-col justify-between shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total
                            Antrean</span>
                        <div
                            class="w-8 h-8 rounded-full bg-surface-container-low flex items-center justify-center text-text-primary">
                            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span class="font-display-kpi text-display-kpi text-text-primary tracking-tight">48</span>
                        <span class="font-label-xs text-label-xs text-status-success inline-flex items-center gap-0.5">
                            <span class="material-symbols-outlined text-[14px]">trending_up</span>
                            +12% vs kmrn
                        </span>
                    </div>
                </div>
                <div class="p-space-lg rounded-2xl bg-accent-cream flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span
                            class="font-label-sm text-label-sm text-text-primary font-semibold uppercase tracking-wider">Perlu
                            Dicetak</span>
                        <div
                            class="w-8 h-8 rounded-full bg-surface/70 flex items-center justify-center text-status-warning">
                            <span class="material-symbols-outlined text-[18px]">print</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span class="font-display-kpi text-display-kpi text-text-primary tracking-tight">18</span>
                        <span
                            class="font-label-xs text-label-xs bg-surface/80 text-status-warning px-2 py-0.5 rounded-full font-semibold">Prioritas
                            Lab</span>
                    </div>
                </div>
                <div class="p-space-lg rounded-2xl bg-accent-sky flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span
                            class="font-label-sm text-label-sm text-text-primary font-semibold uppercase tracking-wider">Siap
                            Diambil</span>
                        <div class="w-8 h-8 rounded-full bg-surface/70 flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span class="font-display-kpi text-display-kpi text-text-primary tracking-tight">24</span>
                        <span
                            class="font-label-xs text-label-xs bg-surface/80 text-primary px-2 py-0.5 rounded-full font-semibold">Rak
                            Antrean A-D</span>
                    </div>
                </div>
                <div class="p-space-lg rounded-2xl bg-surface flex flex-col justify-between shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Pesanan
                            Selesai</span>
                        <div
                            class="w-8 h-8 rounded-full bg-status-success/10 flex items-center justify-center text-status-success">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span class="font-display-kpi text-display-kpi text-text-primary tracking-tight">186</span>
                        <span
                            class="font-label-xs text-label-xs bg-status-success/10 text-status-success px-2 py-0.5 rounded-full font-semibold">+24
                            hari ini</span>
                    </div>
                </div>
            </div>
            <!-- Main Workspace with Split Table and Slide-Over Drawer -->
            <div class="relative gap-space-xl items-start flex flex-col w-full">
                <!-- Primary Data Table Column (8 or 12 Cols depending on Detail Overlay) -->
                <div class="flex flex-col gap-space-lg min-w-0 w-full">
                    <!-- Control Bar & Filters -->
                    <div class="p-space-lg bg-surface rounded-2xl shadow-sm flex flex-col gap-space-md">
                        <div class="flex flex-col md:flex-row items-stretch md:items-center gap-space-md justify-between">
                            <!-- Search Bar -->
                            <div class="relative flex-1">
                                <span
                                    class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-tertiary text-[18px]">search</span>
                                <input
                                    class="w-full h-11 pl-10 pr-16 bg-surface-container-low rounded-xl font-body-sm text-body-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface-container-lowest transition-all"
                                    placeholder="Cari Kode Pesanan, Nama Mahasiswa, atau NIM..." type="text"
                                    value="" />
                                <div
                                    class="absolute right-3 top-1/2 -translate-y-1/2 flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-surface text-text-tertiary font-label-xs text-label-xs shadow-xs">
                                    <span>⌘</span><span>K</span>
                                </div>
                            </div>
                            <!-- Filter Dropdowns -->
                            <div class="flex items-center gap-space-xs flex-wrap">
                                <!-- Dropdown Status Pesanan -->
                                <div class="relative">
                                    <button
                                        class="h-11 px-space-md bg-surface-container-low rounded-xl font-label-md text-label-md text-text-primary hover:bg-surface-container flex items-center gap-space-xs transition-colors"
                                        type="button">
                                        <span class="text-text-secondary text-label-xs">Status:</span>
                                        <span class="font-semibold">Semua</span>
                                        <span
                                            class="material-symbols-outlined text-[16px] text-text-tertiary">expand_more</span>
                                    </button>
                                </div>
                                <!-- Dropdown Status Bayar -->
                                <div class="relative">
                                    <button
                                        class="h-11 px-space-md bg-surface-container-low rounded-xl font-label-md text-label-md text-text-primary hover:bg-surface-container flex items-center gap-space-xs transition-colors"
                                        type="button">
                                        <span class="text-text-secondary text-label-xs">Bayar:</span>
                                        <span class="font-semibold">Semua</span>
                                        <span
                                            class="material-symbols-outlined text-[16px] text-text-tertiary">expand_more</span>
                                    </button>
                                </div>
                                <!-- Date Picker Pill -->
                                <button
                                    class="h-11 px-space-md bg-surface-container-low rounded-xl font-label-md text-label-md text-text-primary hover:bg-surface-container flex items-center gap-space-xs transition-colors"
                                    type="button">
                                    <span
                                        class="material-symbols-outlined text-[16px] text-text-secondary">calendar_today</span>
                                    <span class="font-semibold">Jumat, 24 Mei 2025</span>
                                </button>
                            </div>
                        </div>
                        <!-- Quick Filter Segmented Strip -->
                        <div class="flex items-center justify-between pt-space-xs flex-wrap gap-space-sm">
                            <div
                                class="flex items-center gap-1.5 p-1 bg-surface-container-low rounded-full overflow-x-auto max-w-full">
                                <button
                                    class="px-space-md py-1.5 rounded-full bg-surface text-text-primary font-label-sm text-label-sm font-semibold shadow-xs">
                                    Semua (48)
                                </button>
                                <button
                                    class="px-space-md py-1.5 rounded-full text-text-secondary hover:text-text-primary font-label-sm text-label-sm transition-colors">
                                    Perlu Dicetak (18)
                                </button>
                                <button
                                    class="px-space-md py-1.5 rounded-full text-text-secondary hover:text-text-primary font-label-sm text-label-sm transition-colors">
                                    Siap Diambil (24)
                                </button>
                                <button
                                    class="px-space-md py-1.5 rounded-full text-text-secondary hover:text-text-primary font-label-sm text-label-sm transition-colors">
                                    Sudah Diambil (6)
                                </button>
                            </div>
                            <button
                                class="inline-flex items-center gap-1 text-text-tertiary hover:text-text-primary font-label-xs text-label-xs transition-colors">
                                <span class="material-symbols-outlined text-[14px]">filter_alt_off</span>
                                <span>Reset Filter</span>
                            </button>
                        </div>
                    </div>
                    <!-- Table Container -->
                    <div class="bg-surface rounded-2xl shadow-sm overflow-hidden flex flex-col">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr
                                        class="bg-surface-container-low text-text-secondary font-label-sm text-label-sm h-11">
                                        <th class="pl-space-lg pr-space-sm w-10">
                                            <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </th>
                                        <th class="px-space-md font-semibold">
                                            Kode Pesanan
                                        </th>
                                        <th class="px-space-md font-semibold">
                                            Mahasiswa
                                        </th>
                                        <th class="px-space-md font-semibold">
                                            Item &amp; Paket
                                        </th>
                                        <th class="px-space-md font-semibold">
                                            Jadwal Ambil
                                        </th>
                                        <th class="px-space-md font-semibold">
                                            Status Pesanan
                                        </th>
                                        <th class="px-space-md font-semibold">
                                            Status Bayar
                                        </th>
                                        <th class="pr-space-lg pl-space-md text-right font-semibold">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="divide-y divide-surface-container-low font-body-sm text-body-sm text-text-primary">
                                    <!-- Row 1: Selected / Highlighted Row (Active Drawer Reference) -->
                                    <tr
                                        class="bg-brand-subtle/40 hover:bg-brand-subtle/60 transition-colors cursor-pointer group">
                                        <td class="pl-space-lg pr-space-sm py-3.5">
                                            <input checked=""
                                                class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="font-label-md text-label-md font-bold text-brand-accent">HMK-2025-0842</span>
                                                <button
                                                    class="text-text-tertiary hover:text-brand-accent transition-colors"
                                                    title="Salin Kode" type="button">
                                                    <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                                </button>
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">08:15 WIB</span>
                                        </td>
                                        <td class="px-space-md py-3.5">
                                            <div class="flex flex-col">
                                                <div
                                                    class="flex items-center gap-1.5 font-label-md text-label-md font-semibold text-text-primary">
                                                    <span>Muhammad
                                                        Raditya</span>
                                                    <a class="text-status-success hover:opacity-80 transition-opacity"
                                                        href="https://wa.me/6281289123456" target="_blank">
                                                        <span class="material-symbols-outlined text-[15px]">chat</span>
                                                    </a>
                                                </div>
                                                <span class="font-label-xs text-label-xs text-text-secondary">NIM
                                                    2110512034
                                                    • TI '23</span>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 max-w-[200px]">
                                            <div class="truncate font-medium text-text-primary">
                                                1x Paket A Praktikum
                                                Fisdas
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">+ Map Berkas
                                                Lab</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="font-medium text-text-primary">
                                                Hari Ini, 09:00 -
                                                11:30
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Kloter Pagi • Rak
                                                A-04</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                                Siap Diambil
                                            </span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">
                                                Belum Bayar (COD Rp
                                                50k)
                                            </span>
                                        </td>
                                        <td class="pr-space-lg pl-space-md py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="px-3 py-1 bg-text-primary text-surface font-label-xs text-label-xs rounded-full hover:bg-ink-hover shadow-xs transition-all"
                                                    type="button">
                                                    Serahkan
                                                </button>
                                                <button
                                                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-surface-container text-text-secondary"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[18px]">more_vert</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 2: Ordered / Needs Print -->
                                    <tr class="hover:bg-surface-bright transition-colors cursor-pointer group">
                                        <td class="pl-space-lg pr-space-sm py-3.5">
                                            <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="font-label-md text-label-md font-semibold text-text-primary">HMK-2025-0841</span>
                                                <button
                                                    class="text-text-tertiary hover:text-text-primary transition-colors"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                                </button>
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">08:02 WIB</span>
                                        </td>
                                        <td class="px-space-md py-3.5">
                                            <div class="flex flex-col">
                                                <div
                                                    class="flex items-center gap-1.5 font-label-md text-label-md font-semibold text-text-primary">
                                                    <span>Aisyah Nur
                                                        Fathia</span>
                                                    <a class="text-status-success hover:opacity-80 transition-opacity"
                                                        href="#">
                                                        <span class="material-symbols-outlined text-[15px]">chat</span>
                                                    </a>
                                                </div>
                                                <span class="font-label-xs text-label-xs text-text-secondary">NIM
                                                    2210511019
                                                    • SI '22</span>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 max-w-[200px]">
                                            <div class="truncate font-medium text-text-primary">
                                                2x Modul Praktikum
                                                Jarkom
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">HVS 80gsm Spiral
                                                Kawat</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="font-medium text-text-primary">
                                                Hari Ini, 13:00 -
                                                15:30
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Kloter
                                                Siang</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span>
                                                Perlu Dicetak
                                            </span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">
                                                Lunas (QRIS)
                                            </span>
                                        </td>
                                        <td class="pr-space-lg pl-space-md py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="px-3 py-1 bg-surface-container-low text-text-primary font-label-xs text-label-xs rounded-full hover:bg-surface-container transition-all"
                                                    type="button">
                                                    Cetak Sekarang
                                                </button>
                                                <button
                                                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-surface-container text-text-secondary"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[18px]">more_vert</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 3: Printed / Waiting Shelf Sort -->
                                    <tr class="hover:bg-surface-bright transition-colors cursor-pointer group">
                                        <td class="pl-space-lg pr-space-sm py-3.5">
                                            <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="font-label-md text-label-md font-semibold text-text-primary">HMK-2025-0840</span>
                                                <button
                                                    class="text-text-tertiary hover:text-text-primary transition-colors"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                                </button>
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">07:44 WIB</span>
                                        </td>
                                        <td class="px-space-md py-3.5">
                                            <div class="flex flex-col">
                                                <div
                                                    class="flex items-center gap-1.5 font-label-md text-label-md font-semibold text-text-primary">
                                                    <span>Bagas
                                                        Pratama</span>
                                                    <a class="text-status-success hover:opacity-80 transition-opacity"
                                                        href="#">
                                                        <span class="material-symbols-outlined text-[15px]">chat</span>
                                                    </a>
                                                </div>
                                                <span class="font-label-xs text-label-xs text-text-secondary">NIM
                                                    2010501004
                                                    • TE '20</span>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 max-w-[200px]">
                                            <div class="truncate font-medium text-text-primary">
                                                1x Paket Skripsi
                                                Softcover
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Bookpaper 72gsm +
                                                Laminasi Doff</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="font-medium text-text-primary">
                                                Hari Ini, 10:00 -
                                                12:00
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Kloter Pagi •
                                                Meja
                                                Antrean 2</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-accent-lavender text-brand-accent font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                                                Sudah Dicetak
                                            </span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">
                                                Lunas (QRIS)
                                            </span>
                                        </td>
                                        <td class="pr-space-lg pl-space-md py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="px-3 py-1 bg-surface-container-low text-text-primary font-label-xs text-label-xs rounded-full hover:bg-surface-container transition-all"
                                                    type="button">
                                                    Siapkan Rak
                                                </button>
                                                <button
                                                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-surface-container text-text-secondary"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[18px]">more_vert</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 4: Picked Up / Completed -->
                                    <tr class="hover:bg-surface-bright transition-colors cursor-pointer opacity-75 group">
                                        <td class="pl-space-lg pr-space-sm py-3.5">
                                            <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="font-label-md text-label-md font-semibold text-text-primary">HMK-2025-0839</span>
                                                <button
                                                    class="text-text-tertiary hover:text-text-primary transition-colors"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                                </button>
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">07:20 WIB</span>
                                        </td>
                                        <td class="px-space-md py-3.5">
                                            <div class="flex flex-col">
                                                <div
                                                    class="flex items-center gap-1.5 font-label-md text-label-md font-semibold text-text-primary">
                                                    <span>Clarissa
                                                        Aurelia</span>
                                                    <a class="text-status-success hover:opacity-80 transition-opacity"
                                                        href="#">
                                                        <span class="material-symbols-outlined text-[15px]">chat</span>
                                                    </a>
                                                </div>
                                                <span class="font-label-xs text-label-xs text-text-secondary">NIM
                                                    2310512089
                                                    • TI '23</span>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 max-w-[200px]">
                                            <div class="truncate font-medium text-text-primary">
                                                1x Paket Bundel B
                                                Kimdas
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Laporan Mingguan
                                                +
                                                Jurnal</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="font-medium text-text-primary">
                                                Selesai 08:30 WIB
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Diambil
                                                Mahasiswa</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-high text-text-secondary font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-text-secondary"></span>
                                                Sudah Diambil
                                            </span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">
                                                Lunas (Tunai)
                                            </span>
                                        </td>
                                        <td class="pr-space-lg pl-space-md py-3.5 text-right whitespace-nowrap">
                                            <button
                                                class="w-8 h-8 rounded-full inline-flex items-center justify-center hover:bg-surface-container text-text-secondary"
                                                type="button">
                                                <span class="material-symbols-outlined text-[18px]">receipt</span>
                                            </button>
                                        </td>
                                    </tr>
                                    <!-- Row 5: Ready / Pick Up pending COD -->
                                    <tr class="hover:bg-surface-bright transition-colors cursor-pointer group">
                                        <td class="pl-space-lg pr-space-sm py-3.5">
                                            <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="font-label-md text-label-md font-semibold text-text-primary">HMK-2025-0838</span>
                                                <button
                                                    class="text-text-tertiary hover:text-text-primary transition-colors"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                                </button>
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">06:55 WIB</span>
                                        </td>
                                        <td class="px-space-md py-3.5">
                                            <div class="flex flex-col">
                                                <div
                                                    class="flex items-center gap-1.5 font-label-md text-label-md font-semibold text-text-primary">
                                                    <span>Dimas
                                                        Hendrawan</span>
                                                    <a class="text-status-success hover:opacity-80 transition-opacity"
                                                        href="#">
                                                        <span class="material-symbols-outlined text-[15px]">chat</span>
                                                    </a>
                                                </div>
                                                <span class="font-label-xs text-label-xs text-text-secondary">NIM
                                                    2110502011
                                                    • MS '21</span>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 max-w-[200px]">
                                            <div class="truncate font-medium text-text-primary">
                                                3x Jilid Laporan
                                                Kerja Praktek
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Hardcover Navy
                                                Emboss Gold</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="font-medium text-text-primary">
                                                Hari Ini, 11:00 -
                                                13:00
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Kloter Siang •
                                                Rak
                                                B-02</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                                Siap Diambil
                                            </span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">
                                                Belum Bayar (COD Rp
                                                105k)
                                            </span>
                                        </td>
                                        <td class="pr-space-lg pl-space-md py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="px-3 py-1 bg-text-primary text-surface font-label-xs text-label-xs rounded-full hover:bg-ink-hover shadow-xs transition-all"
                                                    type="button">
                                                    Serahkan
                                                </button>
                                                <button
                                                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-surface-container text-text-secondary"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[18px]">more_vert</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 6: Cancelled -->
                                    <tr class="hover:bg-surface-bright transition-colors cursor-pointer opacity-60 group">
                                        <td class="pl-space-lg pr-space-sm py-3.5">
                                            <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="font-label-md text-label-md font-semibold text-text-primary">HMK-2025-0835</span>
                                                <button
                                                    class="text-text-tertiary hover:text-text-primary transition-colors"
                                                    type="button">
                                                    <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                                </button>
                                            </div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Kemarin, 16:40
                                                WIB</span>
                                        </td>
                                        <td class="px-space-md py-3.5">
                                            <div class="flex flex-col">
                                                <div
                                                    class="flex items-center gap-1.5 font-label-md text-label-md font-semibold text-text-primary">
                                                    <span>Fajar
                                                        Ramadhan</span>
                                                </div>
                                                <span class="font-label-xs text-label-xs text-text-secondary">NIM
                                                    2210512055
                                                    • TI '22</span>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 max-w-[200px]">
                                            <div class="truncate font-medium line-through text-text-secondary">
                                                1x Lembar Kerja
                                                Lapangan
                                            </div>
                                            <span class="font-label-xs text-label-xs text-status-danger">Salah unggah file
                                                PDF</span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <div class="font-medium text-text-secondary">
                                                -
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-danger/10 text-status-danger font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-danger"></span>
                                                Dibatalkan
                                            </span>
                                        </td>
                                        <td class="px-space-md py-3.5 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-high text-text-secondary font-label-xs text-label-xs font-semibold">
                                                Refund / Nihil
                                            </span>
                                        </td>
                                        <td class="pr-space-lg pl-space-md py-3.5 text-right whitespace-nowrap">
                                            <button
                                                class="w-8 h-8 rounded-full inline-flex items-center justify-center hover:bg-surface-container text-text-secondary"
                                                type="button">
                                                <span class="material-symbols-outlined text-[18px]">info</span>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Table Pagination Footer -->
                        <div
                            class="px-space-lg py-space-md bg-surface border-t-0 flex items-center justify-between flex-wrap gap-space-md">
                            <span class="font-label-xs text-label-xs text-text-secondary">
                                Menampilkan
                                <span class="font-semibold text-text-primary">1 - 6</span>
                                dari
                                <span class="font-semibold text-text-primary">48</span>
                                pesanan antrean
                            </span>
                            <div class="flex items-center gap-space-xs">
                                <button
                                    class="h-8 px-3 rounded-full bg-surface-container-low text-text-tertiary font-label-xs text-label-xs cursor-not-allowed">
                                    Sebelumnya
                                </button>
                                <button
                                    class="w-8 h-8 rounded-full bg-text-primary text-surface font-label-xs text-label-xs font-semibold flex items-center justify-center shadow-xs">
                                    1
                                </button>
                                <button
                                    class="w-8 h-8 rounded-full bg-surface-container-low hover:bg-surface-container text-text-primary font-label-xs text-label-xs font-semibold flex items-center justify-center transition-colors">
                                    2
                                </button>
                                <button
                                    class="w-8 h-8 rounded-full bg-surface-container-low hover:bg-surface-container text-text-primary font-label-xs text-label-xs font-semibold flex items-center justify-center transition-colors">
                                    3
                                </button>
                                <button
                                    class="h-8 px-3 rounded-full bg-surface-container-low hover:bg-surface-container text-text-primary font-label-xs text-label-xs transition-colors">
                                    Selanjutnya
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Slide-Over / Modal Detail Pesanan Column (High Fidelity Expanded Panel) -->
            </div>
        </div>
    </div>
@endsection
