@extends('layouts.dashboard')

@section('title', 'Stok Barang — HIMAKA Logistik')

@section('content')
            <div class="flex flex-col w-full">
                <!-- Main Container -->
                <div class="max-w-[1440px] mx-auto w-full px-space-xl py-space-xl flex flex-col gap-space-xl">
                    <!-- Page Header Section -->
                    <header class="flex flex-col md:flex-row md:items-end justify-between gap-space-lg">
                        <div class="flex flex-col gap-space-xs max-w-2xl">

                            <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Stok Barang
                            </h1>
                            <p class="font-body-lg text-body-lg text-text-secondary leading-relaxed">
                                Pantau akumulasi lembar praktikum yang wajib dicetak terhadap ketersediaan fisik di
                                lemari sekre, serta kelola master katalog jenis kertas.
                            </p>
                        </div>
                        <!-- Action Buttons -->
                        <div class="flex items-center gap-space-sm flex-wrap shrink-0">
                            <button
                                class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-low transition-all duration-150 shadow-sm shadow-text-primary/5"
                                type="button">
                                <span
                                    class="material-symbols-outlined text-[18px] text-text-secondary">file_download</span>
                                <span>Ekspor Laporan Stok (XLS)</span>
                            </button>
                            <button
                                class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-surface-container-highest text-text-primary font-label-md text-label-md hover:bg-surface-dim transition-all duration-150"
                                onclick="openStockModal('Kertas Graf A4 Presisi', 200, 650)" type="button">
                                <span class="material-symbols-outlined text-[18px]">tune</span>
                                <span>Sesuaikan Stok Fisik</span>
                            </button>
                            <button
                                class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-all duration-150 shadow-sm shadow-text-primary/20"
                                type="button">
                                <span class="material-symbols-outlined text-[18px]">add</span>
                                <span>Tambah Jenis Kertas</span>
                            </button>
                        </div>
                    </header>
                    <!-- Top KPI Bento Row -->
                    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
                        <!-- KPI 1: Kebutuhan Cetak (Pastel Cream) -->
                        <div
                            class="bg-accent-cream rounded-2xl p-space-xl flex flex-col justify-between relative overflow-hidden group">
                            <div class="flex items-start justify-between">
                                <span
                                    class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total
                                    Kebutuhan Cetak</span>
                                <div
                                    class="w-9 h-9 rounded-full bg-surface/70 flex items-center justify-center text-text-primary">
                                    <span class="material-symbols-outlined text-[20px]">print</span>
                                </div>
                            </div>
                            <div class="my-space-md">
                                <div class="flex items-baseline gap-space-xs">
                                    <span
                                        class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">850</span>
                                    <span class="font-label-md text-label-md text-text-secondary">Lembar</span>
                                </div>
                                <span class="font-body-sm text-body-sm text-text-secondary">Dari 48 pesanan aktif
                                    praktikum</span>
                            </div>
                            <div>
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-warning/15 text-text-primary font-label-xs text-label-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span>
                                    18 Antrean Belum Cetak
                                </span>
                            </div>
                        </div>
                        <!-- KPI 2: Defisit Kritis (Pastel Sky) -->
                        <div
                            class="bg-accent-sky rounded-2xl p-space-xl flex flex-col justify-between relative overflow-hidden group">
                            <div class="flex items-start justify-between">
                                <span
                                    class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Defisit
                                    Kertas Kritis</span>
                                <div
                                    class="w-9 h-9 rounded-full bg-surface/70 flex items-center justify-center text-status-danger">
                                    <span class="material-symbols-outlined text-[20px]">warning</span>
                                </div>
                            </div>
                            <div class="my-space-md">
                                <div class="flex items-baseline gap-space-xs">
                                    <span
                                        class="font-display-kpi text-display-kpi text-status-danger tabular-nums tracking-tight">-450</span>
                                    <span class="font-label-md text-label-md text-status-danger">Lembar</span>
                                </div>
                                <span class="font-body-sm text-body-sm text-text-secondary">Berdampak pada 2 jenis
                                    kertas</span>
                            </div>
                            <div>
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/15 text-status-danger font-label-xs text-label-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-status-danger animate-ping"></span>
                                    Perlu Restok Segera
                                </span>
                            </div>
                        </div>
                        <!-- KPI 3: Total Master Kertas (Pastel Lavender) -->
                        <div
                            class="bg-accent-lavender rounded-2xl p-space-xl flex flex-col justify-between relative overflow-hidden group">
                            <div class="flex items-start justify-between">
                                <span
                                    class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total
                                    Master Kertas</span>
                                <div
                                    class="w-9 h-9 rounded-full bg-surface/70 flex items-center justify-center text-brand-accent">
                                    <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                                </div>
                            </div>
                            <div class="my-space-md">
                                <div class="flex items-baseline gap-space-xs">
                                    <span
                                        class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">6</span>
                                    <span class="font-label-md text-label-md text-text-secondary">Katalog Kertas</span>
                                </div>
                                <span class="font-body-sm text-body-sm text-text-secondary">5 Aktif di formulir online
                                    mahasiswa</span>
                            </div>
                            <div>
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface/80 text-text-primary font-label-xs text-label-xs font-medium">
                                    <span
                                        class="material-symbols-outlined text-[14px] text-status-success">check_circle</span>
                                    Form Sinkron Otomatis
                                </span>
                            </div>
                        </div>
                        <!-- KPI 4: Nilai Inventaris Sekre (White Bento with Accent Ring) -->
                        <div
                            class="bg-surface rounded-2xl p-space-xl flex flex-col justify-between shadow-[0_1px_2px_rgba(17,24,39,0.04),0_2px_8px_rgba(17,24,39,0.04)]">
                            <div class="flex items-start justify-between">
                                <span
                                    class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Nilai
                                    Inventaris Sekre</span>
                                <div
                                    class="w-9 h-9 rounded-full bg-surface-container-low flex items-center justify-center text-text-primary">
                                    <span class="material-symbols-outlined text-[20px]">payments</span>
                                </div>
                            </div>
                            <div class="my-space-md">
                                <div class="flex items-baseline gap-space-xs">
                                    <span
                                        class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp
                                        1,84 M</span>
                                </div>
                                <span class="font-body-sm text-body-sm text-text-secondary">Estimasi modal kertas &amp;
                                    map aktif</span>
                            </div>
                            <div>
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-low text-text-secondary font-label-xs text-label-xs font-medium">
                                    <span class="material-symbols-outlined text-[14px]">history</span>
                                    Audit: Kemarin 17:30 WIB
                                </span>
                            </div>
                        </div>
                    </section>
                    <!-- Section 1: Rekap Kebutuhan Cetak Hari Ini (Print Queue vs Inventory) -->
                    <section class="flex flex-col gap-space-lg">
                        <!-- Section Header & Filter Controls -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                            <div class="flex items-center gap-space-sm">
                                <div class="w-2.5 h-6 rounded-full bg-brand-accent"></div>
                                <div>
                                    <h2 class="font-headline-md text-headline-md text-text-primary tracking-tight">Rekap
                                        Kebutuhan Cetak Hari Ini</h2>
                                    <p class="font-body-sm text-body-sm text-text-secondary">Komparasi langsung antara
                                        antrean cetak mahasiswa vs ketersediaan fisik lemari</p>
                                </div>
                            </div>
                            <!-- Segmented Filter Pills -->
                            <div
                                class="inline-flex p-1 bg-surface-container-high rounded-full self-start sm:self-auto shadow-inner">
                                <button
                                    class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm bg-surface text-text-primary shadow-sm transition-all duration-150"
                                    type="button">
                                    Ordered Saja (Prioritas Segera)
                                </button>
                                <button
                                    class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm text-text-secondary hover:text-text-primary transition-all duration-150"
                                    type="button">
                                    Ordered + Printed (Total Beban)
                                </button>
                            </div>
                        </div>
                        <!-- Live Inventory Balance Bento Cards (3 Columns) -->

                    </section>
                    <!-- Section 2: Tabel Manajemen Master Jenis Kertas & Stok -->
                    <section
                        class="bg-surface rounded-2xl shadow-[0_1px_2px_rgba(17,24,39,0.04),0_2px_8px_rgba(17,24,39,0.04)] overflow-hidden flex flex-col">
                        <!-- Table Header Bar / Filter Strip -->
                        <div class="p-space-lg flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
                            <div class="flex items-center gap-space-sm">
                                <div
                                    class="w-8 h-8 rounded-full bg-surface-container-low flex items-center justify-center text-text-primary">
                                    <span class="material-symbols-outlined text-[18px]">table_rows</span>
                                </div>
                                <div>
                                    <h3 class="font-headline-sm text-headline-sm text-text-primary">Master Katalog Jenis
                                        Kertas</h3>
                                    <p class="font-body-sm text-body-sm text-text-secondary">Konfigurasi tarif
                                        mahasiswa, pantauan stok opname, dan visibilitas formulir</p>
                                </div>
                            </div>
                            <!-- Filter Controls -->
                            <div class="flex flex-wrap items-center gap-space-sm">
                                <!-- Search Input -->
                                <div class="relative min-w-[260px] flex-1 sm:flex-initial">
                                    <span
                                        class="material-symbols-outlined text-[18px] text-text-tertiary absolute left-3 top-1/2 -translate-y-1/2">search</span>
                                    <input
                                        class="w-full h-10 pl-9 pr-4 rounded-full bg-surface-container-low font-body-md text-body-md text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface shadow-inner"
                                        placeholder="Cari jenis kertas, modul, atau matkul..." type="text">
                                </div>
                                <!-- Kategori Dropdown -->
                                <div class="relative">
                                    <select
                                        class="appearance-none h-10 pl-4 pr-9 rounded-full bg-surface-container-low font-label-sm text-label-sm text-text-primary focus:outline-none cursor-pointer">
                                        <option value="all">Semua Praktikum</option>
                                        <option value="fisika">Fisika Dasar</option>
                                        <option value="kimia">Kimia Dasar</option>
                                        <option value="mesin">Gambar Teknik Mesin</option>
                                        <option value="jarkom">Jaringan Komputer</option>
                                    </select>
                                    <span
                                        class="material-symbols-outlined text-[16px] text-text-tertiary absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
                                </div>
                                <!-- Status Dropdown -->
                                <div class="relative">
                                    <select
                                        class="appearance-none h-10 pl-4 pr-9 rounded-full bg-surface-container-low font-label-sm text-label-sm text-text-primary focus:outline-none cursor-pointer">
                                        <option value="all">Semua Status Form</option>
                                        <option value="active">Aktif di Form</option>
                                        <option value="inactive">Non-aktif (Disembunyikan)</option>
                                    </select>
                                    <span
                                        class="material-symbols-outlined text-[16px] text-text-tertiary absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
                                </div>
                            </div>
                        </div>
                        <!-- Responsive Table Container -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead>
                                    <tr
                                        class="bg-surface-container-low text-text-secondary font-label-md text-label-md h-11">
                                        <th class="w-12 px-space-md text-center">
                                            <input
                                                class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent"
                                                type="checkbox">
                                        </th>
                                        <th class="px-space-md font-semibold text-text-secondary">Nama Kertas &amp;
                                            Spesifikasi</th>
                                        <th class="px-space-md font-semibold text-text-secondary">Mata Kuliah / Modul
                                        </th>
                                        <th class="px-space-md font-semibold text-text-secondary text-right">Tarif
                                            Mahasiswa</th>
                                        <th class="px-space-md font-semibold text-text-secondary text-center">Stok Fisik
                                        </th>
                                        <th class="px-space-md font-semibold text-text-secondary text-center">Kebutuhan
                                            Cetak</th>
                                        <th class="px-space-md font-semibold text-text-secondary text-center">Formulir
                                            Mahasiswa</th>
                                        <th class="px-space-lg font-semibold text-text-secondary text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border-subtle font-body-lg text-body-lg">
                                    <!-- Row 1: Kertas Graf -->
                                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                                        <td class="px-space-md text-center">
                                            <input
                                                class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent"
                                                type="checkbox">
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <div class="flex items-center gap-space-md">
                                                <div
                                                    class="w-10 h-10 rounded-xl bg-accent-cream flex items-center justify-center text-text-primary shrink-0">
                                                    <span class="material-symbols-outlined text-[20px]">grid_4x4</span>
                                                </div>
                                                <div class="flex flex-col min-w-0">
                                                    <span
                                                        class="font-headline-sm text-headline-sm text-text-primary leading-snug">Kertas
                                                        Graf A4 Presisi</span>
                                                    <span class="font-body-sm text-body-sm text-text-tertiary">HVS 80gsm
                                                        Grid Milimeter Hijau (50 lbr/bdl)</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-primary font-label-xs text-label-xs">
                                                Praktikum Fisika Dasar (Fisdas)
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
                                            Rp 500 <span class="font-label-xs text-label-xs text-text-tertiary">/
                                                lbr</span>
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/10 text-status-danger font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-danger"></span>
                                                200 lbr (Kritis)
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-center font-semibold text-text-primary tabular-nums">
                                            650 lbr
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input checked="" class="sr-only peer" type="checkbox">
                                                <div
                                                    class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-text-primary">
                                                </div>
                                                <span
                                                    class="ml-2 font-label-xs text-label-xs text-text-primary hidden sm:inline">Aktif</span>
                                            </label>
                                        </td>
                                        <td class="px-space-lg py-space-md text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    onclick="openStockModal('Kertas Graf A4 Presisi', 200, 650)"
                                                    title="Sesuaikan Stok" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">tune</span>
                                                </button>
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    title="Edit Master" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 2: Kertas Kop -->
                                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                                        <td class="px-space-md text-center">
                                            <input
                                                class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent"
                                                type="checkbox">
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <div class="flex items-center gap-space-md">
                                                <div
                                                    class="w-10 h-10 rounded-xl bg-accent-sky flex items-center justify-center text-text-primary shrink-0">
                                                    <span
                                                        class="material-symbols-outlined text-[20px]">description</span>
                                                </div>
                                                <div class="flex flex-col min-w-0">
                                                    <span
                                                        class="font-headline-sm text-headline-sm text-text-primary leading-snug">Kertas
                                                        Kop Himpunan A4</span>
                                                    <span class="font-body-sm text-body-sm text-text-tertiary">HVS 80gsm
                                                        Logo HIMAKA Presisi Full Color</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-primary font-label-xs text-label-xs">
                                                Semua Praktikum / Modul
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
                                            Rp 300 <span class="font-label-xs text-label-xs text-text-tertiary">/
                                                lbr</span>
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                                800 lbr (Aman)
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-center font-semibold text-text-primary tabular-nums">
                                            480 lbr
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input checked="" class="sr-only peer" type="checkbox">
                                                <div
                                                    class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-text-primary">
                                                </div>
                                                <span
                                                    class="ml-2 font-label-xs text-label-xs text-text-primary hidden sm:inline">Aktif</span>
                                            </label>
                                        </td>
                                        <td class="px-space-lg py-space-md text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    onclick="openStockModal('Kertas Kop Himpunan A4', 800, 480)"
                                                    title="Sesuaikan Stok" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">tune</span>
                                                </button>
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    title="Edit Master" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 3: Kartu Kendali -->
                                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                                        <td class="px-space-md text-center">
                                            <input
                                                class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent"
                                                type="checkbox">
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <div class="flex items-center gap-space-md">
                                                <div
                                                    class="w-10 h-10 rounded-xl bg-accent-lavender flex items-center justify-center text-brand-accent shrink-0">
                                                    <span class="material-symbols-outlined text-[20px]">badge</span>
                                                </div>
                                                <div class="flex flex-col min-w-0">
                                                    <span
                                                        class="font-headline-sm text-headline-sm text-text-primary leading-snug">Kartu
                                                        Kendali &amp; Lembar Asistensi</span>
                                                    <span class="font-body-sm text-body-sm text-text-tertiary">Karton
                                                        Buffalo Kuning 160gsm Lipat Dua</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-primary font-label-xs text-label-xs">
                                                Praktikum Kimia Dasar
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
                                            Rp 1.000 <span class="font-label-xs text-label-xs text-text-tertiary">/
                                                lbr</span>
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-warning/20 text-status-warning font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span>
                                                100 lbr (Menipis)
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-center font-semibold text-text-primary tabular-nums">
                                            120 lbr
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input checked="" class="sr-only peer" type="checkbox">
                                                <div
                                                    class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-text-primary">
                                                </div>
                                                <span
                                                    class="ml-2 font-label-xs text-label-xs text-text-primary hidden sm:inline">Aktif</span>
                                            </label>
                                        </td>
                                        <td class="px-space-lg py-space-md text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    onclick="openStockModal('Kartu Kendali &amp; Lembar Asistensi', 100, 120)"
                                                    title="Sesuaikan Stok" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">tune</span>
                                                </button>
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    title="Edit Master" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 4: Map Kancing Lab -->
                                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                                        <td class="px-space-md text-center">
                                            <input
                                                class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent"
                                                type="checkbox">
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <div class="flex items-center gap-space-md">
                                                <div
                                                    class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-text-secondary shrink-0">
                                                    <span class="material-symbols-outlined text-[20px]">folder</span>
                                                </div>
                                                <div class="flex flex-col min-w-0">
                                                    <span
                                                        class="font-headline-sm text-headline-sm text-text-primary leading-snug">Map
                                                        Kancing Plastik Lab (Biru)</span>
                                                    <span class="font-body-sm text-body-sm text-text-tertiary">Folio F4
                                                        Waterproof Emboss Logo Lab</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-primary font-label-xs text-label-xs">
                                                Perlengkapan Wajib Lab
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
                                            Rp 5.000 <span class="font-label-xs text-label-xs text-text-tertiary">/
                                                pcs</span>
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-highest text-text-secondary font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-text-secondary"></span>
                                                80 pcs (Perhatian)
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-center font-semibold text-text-primary tabular-nums">
                                            48 pcs
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input checked="" class="sr-only peer" type="checkbox">
                                                <div
                                                    class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-text-primary">
                                                </div>
                                                <span
                                                    class="ml-2 font-label-xs text-label-xs text-text-primary hidden sm:inline">Aktif</span>
                                            </label>
                                        </td>
                                        <td class="px-space-lg py-space-md text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    onclick="openStockModal('Map Kancing Plastik Lab (Biru)', 80, 48)"
                                                    title="Sesuaikan Stok" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">tune</span>
                                                </button>
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    title="Edit Master" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 5: Kertas Kalkir A3 (Non-aktif di form) -->
                                    <tr class="hover:bg-surface-container-low/40 transition-colors opacity-75">
                                        <td class="px-space-md text-center">
                                            <input
                                                class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent"
                                                type="checkbox">
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <div class="flex items-center gap-space-md">
                                                <div
                                                    class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-text-tertiary shrink-0">
                                                    <span class="material-symbols-outlined text-[20px]">layers</span>
                                                </div>
                                                <div class="flex flex-col min-w-0">
                                                    <span
                                                        class="font-headline-sm text-headline-sm text-text-primary leading-snug">Kertas
                                                        Kalkir Presisi A3</span>
                                                    <span
                                                        class="font-body-sm text-body-sm text-text-tertiary">Transparan
                                                        90gsm Drawing Roll Sheet</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-secondary font-label-xs text-label-xs">
                                                Gambar Teknik Mesin
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
                                            Rp 2.500 <span class="font-label-xs text-label-xs text-text-tertiary">/
                                                lbr</span>
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                                150 lbr (Aman)
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-center font-semibold text-text-tertiary tabular-nums">
                                            0 lbr
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input class="sr-only peer" type="checkbox">
                                                <div
                                                    class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-text-primary">
                                                </div>
                                                <span
                                                    class="ml-2 font-label-xs text-label-xs text-text-tertiary hidden sm:inline">Non-aktif</span>
                                            </label>
                                        </td>
                                        <td class="px-space-lg py-space-md text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    onclick="openStockModal('Kertas Kalkir Presisi A3', 150, 0)"
                                                    title="Sesuaikan Stok" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">tune</span>
                                                </button>
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    title="Edit Master" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Row 6: Jilid Spiral -->
                                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                                        <td class="px-space-md text-center">
                                            <input
                                                class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent"
                                                type="checkbox">
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <div class="flex items-center gap-space-md">
                                                <div
                                                    class="w-10 h-10 rounded-xl bg-accent-cream flex items-center justify-center text-text-primary shrink-0">
                                                    <span
                                                        class="material-symbols-outlined text-[20px]">auto_stories</span>
                                                </div>
                                                <div class="flex flex-col min-w-0">
                                                    <span
                                                        class="font-headline-sm text-headline-sm text-text-primary leading-snug">Jilid
                                                        Spiral Kawat &amp; Mika Bening</span>
                                                    <span class="font-body-sm text-body-sm text-text-tertiary">Ring
                                                        Kawat 1/2 inch + Mika 0.15 Cover Depan Belakang</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-space-md">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-primary font-label-xs text-label-xs">
                                                Bundel Akhir Jarkom
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
                                            Rp 10.000 <span class="font-label-xs text-label-xs text-text-tertiary">/
                                                bdl</span>
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                                45 set (Aman)
                                            </span>
                                        </td>
                                        <td
                                            class="px-space-md py-space-md text-center font-semibold text-text-primary tabular-nums">
                                            18 set
                                        </td>
                                        <td class="px-space-md py-space-md text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input checked="" class="sr-only peer" type="checkbox">
                                                <div
                                                    class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-text-primary">
                                                </div>
                                                <span
                                                    class="ml-2 font-label-xs text-label-xs text-text-primary hidden sm:inline">Aktif</span>
                                            </label>
                                        </td>
                                        <td class="px-space-lg py-space-md text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    onclick="openStockModal('Jilid Spiral Kawat &amp; Mika Bening', 45, 18)"
                                                    title="Sesuaikan Stok" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">tune</span>
                                                </button>
                                                <button
                                                    class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                    title="Edit Master" type="button">
                                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Table Pagination / Footer Summary -->
                        <div
                            class="px-space-lg py-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-sm text-label-sm text-text-secondary">
                            <div class="flex items-center gap-space-xs">
                                <span>Menampilkan <strong class="text-text-primary">6</strong> dari <strong
                                        class="text-text-primary">6</strong> master kertas praktikum</span>
                            </div>
                            <div class="flex items-center gap-space-xs">
                                <button
                                    class="px-3 py-1.5 rounded-full bg-surface text-text-tertiary cursor-not-allowed"
                                    disabled="" type="button">Sebelumnya</button>
                                <span
                                    class="px-3 py-1.5 rounded-full bg-text-primary text-surface font-semibold">1</span>
                                <button
                                    class="px-3 py-1.5 rounded-full bg-surface text-text-tertiary cursor-not-allowed"
                                    disabled="" type="button">Selanjutnya</button>
                            </div>
                        </div>
                    </section>
                </div>
                <!-- Slide-Over Modal Penyesuaian Stok Manual -->
                <div aria-labelledby="slide-over-title" aria-modal="true"
                    class="fixed inset-0 z-50 overflow-hidden hidden" id="stockModal" role="dialog">
                    <!-- Backdrop Blur -->
                    <div class="fixed inset-0 bg-text-primary/40 backdrop-blur-sm transition-opacity"
                        onclick="closeStockModal()"></div>
                    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
                        <div class="w-screen max-w-md bg-surface shadow-2xl flex flex-col justify-between">
                            <!-- Modal Top Bar -->
                            <div
                                class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between">
                                <div class="flex items-center gap-space-sm">
                                    <div
                                        class="w-9 h-9 rounded-full bg-text-primary text-surface flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[18px]">tune</span>
                                    </div>
                                    <div>
                                        <h3 class="font-headline-sm text-headline-sm text-text-primary"
                                            id="slide-over-title">Penyesuaian Stok Manual</h3>
                                        <p class="font-label-xs text-label-xs text-text-secondary">Pencatatan mutasi
                                            fisik gudang sekre</p>
                                    </div>
                                </div>
                                <button
                                    class="w-8 h-8 rounded-full bg-surface hover:bg-surface-container-high flex items-center justify-center text-text-secondary transition-colors"
                                    onclick="closeStockModal()" type="button">
                                    <span class="material-symbols-outlined text-[18px]">close</span>
                                </button>
                            </div>
                            <!-- Modal Body Content -->
                            <div class="px-space-xl py-space-lg flex-1 overflow-y-auto flex flex-col gap-space-lg">
                                <!-- Current Selected Item Card -->
                                <div class="p-space-md bg-surface-container-low rounded-xl flex flex-col gap-space-xs">
                                    <span class="font-label-xs text-label-xs text-text-tertiary uppercase">Item
                                        Terpilih</span>
                                    <span class="font-headline-sm text-headline-sm text-text-primary"
                                        id="modalItemName">Kertas Graf A4 Presisi</span>
                                    <div class="flex items-center gap-space-lg mt-space-xs font-body-sm text-body-sm">
                                        <span>Stok Saat Ini: <strong
                                                class="text-text-primary font-semibold tabular-nums"
                                                id="modalCurrentStock">200</strong> lbr</span>
                                        <span>Beban Cetak: <strong class="text-status-danger font-semibold tabular-nums"
                                                id="modalNeededStock">650</strong> lbr</span>
                                    </div>
                                </div>
                                <!-- Radio Tipe Perubahan -->
                                <div class="flex flex-col gap-space-xs">
                                    <label class="font-label-sm text-label-sm text-text-primary font-semibold">Tipe
                                        Penyesuaian</label>
                                    <div class="grid grid-cols-1 gap-space-sm">
                                        <label
                                            class="flex items-start gap-space-sm p-space-md rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high transition-colors">
                                            <input checked=""
                                                class="mt-0.5 text-brand-accent focus:ring-0 accent-text-primary"
                                                name="adjustment_type" onchange="calculatePreview()" type="radio"
                                                value="restock">
                                            <div class="flex flex-col">
                                                <span
                                                    class="font-label-md text-label-md text-text-primary font-semibold">Tambah
                                                    Stok Masuk (Restok Baru)</span>
                                                <span class="font-body-sm text-body-sm text-text-secondary">Barang baru
                                                    datang dari percetakan kampus atau vendor luar.</span>
                                            </div>
                                        </label>
                                        <label
                                            class="flex items-start gap-space-sm p-space-md rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high transition-colors">
                                            <input class="mt-0.5 text-brand-accent focus:ring-0 accent-text-primary"
                                                name="adjustment_type" onchange="calculatePreview()" type="radio"
                                                value="opname">
                                            <div class="flex flex-col">
                                                <span
                                                    class="font-label-md text-label-md text-text-primary font-semibold">Koreksi
                                                    Stok Opname (Hitung Ulang)</span>
                                                <span class="font-body-sm text-body-sm text-text-secondary">Koreksi
                                                    fisik langsung akibat rusak, tercecer, atau selisih hitung.</span>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <!-- Input Jumlah -->
                                <div class="flex flex-col gap-space-xs">
                                    <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                                        for="adjustmentAmount">Jumlah Lembar / Unit</label>
                                    <div class="relative">
                                        <input
                                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface shadow-inner"
                                            id="adjustmentAmount" oninput="calculatePreview()" placeholder="0"
                                            type="number" value="500">
                                        <span
                                            class="absolute right-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">Lembar
                                            (+1 Rim)</span>
                                    </div>
                                </div>
                                <!-- Keterangan / Sumber Restok -->
                                <div class="flex flex-col gap-space-xs">
                                    <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                                        for="adjustmentNotes">Keterangan / Sumber Dokumen</label>
                                    <textarea
                                        class="w-full p-space-md rounded-xl bg-surface-container-low font-body-md text-body-md text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface shadow-inner"
                                        id="adjustmentNotes"
                                        placeholder="Contoh: Pembelian baru dari percetakan kampus D.102 (Nota #7781)"
                                        rows="3"></textarea>
                                </div>
                                <!-- Real-Time Calculation Preview Card -->
                                <div class="p-space-lg rounded-2xl bg-accent-lavender/60 flex flex-col gap-space-sm">
                                    <div class="flex items-center gap-space-xs text-brand-accent">
                                        <span class="material-symbols-outlined text-[18px]">calculate</span>
                                        <span
                                            class="font-label-sm text-label-sm font-semibold uppercase tracking-wider">Pratinjau
                                            Dampak Stok</span>
                                    </div>
                                    <div class="flex items-center justify-between pt-space-xs">
                                        <div class="flex flex-col">
                                            <span class="font-label-xs text-label-xs text-text-secondary">Stok
                                                Sebelum</span>
                                            <span
                                                class="font-headline-sm text-headline-sm text-text-primary tabular-nums"
                                                id="previewBefore">200 lbr</span>
                                        </div>
                                        <span
                                            class="material-symbols-outlined text-[20px] text-brand-accent">arrow_forward</span>
                                        <div class="flex flex-col text-right">
                                            <span class="font-label-xs text-label-xs text-text-secondary">Stok
                                                Sesudah</span>
                                            <span
                                                class="font-headline-sm text-headline-sm text-status-success font-bold tabular-nums"
                                                id="previewAfter">700 lbr</span>
                                        </div>
                                    </div>
                                    <div class="mt-space-xs pt-space-xs">
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold"
                                            id="previewStatus">
                                            <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                            Kebutuhan cetak 650 lbr terpenuhi (Surplus +50 lbr)
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Modal Bottom Actions -->
                            <div
                                class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-end gap-space-md">
                                <button
                                    class="px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
                                    onclick="closeStockModal()" type="button">
                                    Batal
                                </button>
                                <button
                                    class="inline-flex items-center gap-space-xs px-space-xl h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm shadow-text-primary/20"
                                    onclick="saveStockAdjustment()" type="button">
                                    <span class="material-symbols-outlined text-[18px]">save</span>
                                    <span>Simpan Perubahan Stok</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
@endsection

@push('scripts')
                <script>
                    let activeCurrentStock = 200;
                    let activeNeededStock = 650;

                    function openStockModal(itemName, currentStock, neededStock) {
                        activeCurrentStock = currentStock;
                        activeNeededStock = neededStock;

                        document.getElementById('modalItemName').innerText = itemName;
                        document.getElementById('modalCurrentStock').innerText = currentStock;
                        document.getElementById('modalNeededStock').innerText = neededStock;
                        document.getElementById('previewBefore').innerText = currentStock + ' lbr';

                        calculatePreview();

                        const modal = document.getElementById('stockModal');
                        modal.classList.remove('hidden');
                    }

                    function closeStockModal() {
                        const modal = document.getElementById('stockModal');
                        modal.classList.add('hidden');
                    }

                    function calculatePreview() {
                        const typeElem = document.querySelector('input[name="adjustment_type"]:checked');
                        const type = typeElem ? typeElem.value : 'restock';
                        const amount = parseInt(document.getElementById('adjustmentAmount').value) || 0;

                        let afterStock = activeCurrentStock;
                        if (type === 'restock') {
                            afterStock = activeCurrentStock + amount;
                        } else {
                            afterStock = amount; // Opname exact count
                        }

                        document.getElementById('previewAfter').innerText = afterStock + ' lbr';

                        const statusBox = document.getElementById('previewStatus');
                        const diff = afterStock - activeNeededStock;

                        if (diff >= 0) {
                            statusBox.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold';
                            statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">check_circle</span> Kebutuhan ' + activeNeededStock + ' lbr terpenuhi (Surplus +' + diff + ' lbr)';
                        } else {
                            statusBox.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/15 text-status-danger font-label-xs text-label-xs font-semibold';
                            statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">warning</span> Masih defisit ' + Math.abs(diff) + ' lbr terhadap antrean cetak';
                        }
                    }

                    function saveStockAdjustment() {
                        const notes = document.getElementById('adjustmentNotes').value;
                        const amount = document.getElementById('adjustmentAmount').value;

                        // Feedback toast simulation
                        alert('Berhasil menyimpan penyesuaian stok (' + amount + ' lbr). Data mutasi gudang diperbarui.');
                        closeStockModal();
                    }
                </script>
@endpush
