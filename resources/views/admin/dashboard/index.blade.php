@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="max-w-[1440px] w-full mx-auto px-space-lg py-space-xl flex flex-col gap-space-xl">
        <!-- 1. Header / Page Greeting -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md">
            <div class="flex flex-col gap-space-xs">
                <div class="flex items-center gap-space-xs text-text-tertiary">
                    <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                    <span class="font-label-sm text-label-sm tracking-wide uppercase">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span class="w-1 h-1 rounded-full bg-text-tertiary"></span>
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Dashboard Utama</h1>
                <p class="font-body-md text-body-md text-text-secondary max-w-2xl">
                    Kontrol Pesanan & Operasional Piket
                    Perbarui status antrean cetak, cek jadwal petugas piket aktif, dan konfirmasi pelunasan tunai (COD)
                    secara real-time.
                </p>
            </div>
        </div>
        <!-- 2. 4 Kartu KPI (Bento Grid) -->
        <div
            class="bg-surface rounded-3xl p-space-xl shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-space-md border border-border-subtle relative overflow-hidden">
            <div class="flex items-center gap-space-md relative z-10">
                <div
                    class="w-12 h-12 rounded-2xl bg-brand-subtle flex items-center justify-center text-primary flex-shrink-0">
                    <span class="material-symbols-outlined text-[26px]">waving_hand</span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-headline-md text-headline-md text-text-primary tracking-tight font-semibold">Selamat
                            Datang, {{ $user->name }} 👋</h2>

                    </div>
                    <p class="font-body-sm text-body-sm text-text-secondary">
                        {{ $user->profile?->position ?? $user->role->label() }}
                        @if ($user->profile?->division) • {{ $user->profile->division }} @endif
                        @if ($user->profile?->shift) • Shift {{ $user->profile->shift }} @endif
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-space-sm relative z-10 sm:self-auto self-start">


            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-lg">
            <!-- Card 1: Total Pesanan Aktif -->
            <div
                class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <div
                        class="w-11 h-11 rounded-2xl bg-surface-container-low flex items-center justify-center text-text-primary">
                        <span class="material-symbols-outlined text-[24px]">all_inbox</span>
                    </div>
                    <span
                        class="inline-flex items-center gap-1 font-label-xs text-label-xs text-status-success bg-status-success/10 px-2.5 py-1 rounded-full">
                        <span class="material-symbols-outlined text-[14px]">trending_up</span>
                        Hari ini
                    </span>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total Pesanan
                        Aktif</span>
                    <div class="flex items-baseline gap-space-xs">
                        <span class="font-display-kpi text-display-kpi text-text-primary">{{ $counts['active'] }}</span>
                        <span class="font-headline-sm text-headline-sm text-text-secondary">Pesanan</span>
                    </div>
                </div>
                <div class="pt-space-xs">
                    <p class="font-body-sm text-body-sm text-text-secondary flex items-center gap-1">
                        <span class="font-semibold text-text-primary">{{ $counts['createdToday'] }} pesanan baru</span> masuk sesi hari ini
                    </p>
                </div>
            </div>
            <!-- Card 2: Perlu Diproses -->
            <div
                class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <div class="w-11 h-11 rounded-2xl bg-accent-cream flex items-center justify-center text-on-background">
                        <span class="material-symbols-outlined text-[24px]">print</span>
                    </div>
                    <span
                        class="inline-flex items-center gap-1 font-label-xs text-label-xs text-status-warning bg-status-warning/10 px-2.5 py-1 rounded-full font-semibold">
                        Antrean Cetak
                    </span>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Perlu
                        Diproses</span>
                    <div class="flex items-baseline gap-space-xs">
                        <span class="font-display-kpi text-display-kpi text-text-primary">{{ $counts['queue'] }}</span>
                        <span class="font-headline-sm text-headline-sm text-text-secondary">Pesanan</span>
                    </div>
                </div>
                <div class="pt-space-xs">
                    <p class="font-body-sm text-body-sm text-text-secondary truncate">
                        Menunggu cetak &amp; bundel berkas lab
                    </p>
                </div>
            </div>
            <!-- Card 3: Siap Diambil -->
            <div
                class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <div class="w-11 h-11 rounded-2xl bg-accent-sky flex items-center justify-center text-on-background">
                        <span class="material-symbols-outlined text-[24px]">check_circle</span>
                    </div>
                    <span
                        class="inline-flex items-center font-label-xs text-label-xs text-text-primary bg-surface-container px-2.5 py-1 rounded-full">
                        {{ $counts['pickedUpToday'] }} diambil hari ini
                    </span>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Siap
                        Diambil</span>
                    <div class="flex items-baseline gap-space-xs">
                        <span class="font-display-kpi text-display-kpi text-text-primary">{{ $counts['ready'] }}</span>
                        <span class="font-headline-sm text-headline-sm text-text-secondary">Pesanan</span>
                    </div>
                </div>
                <div class="pt-space-xs">
                    <p class="font-body-sm text-body-sm text-text-secondary truncate">
                        Siap di lemari Sekre HIMAKA D.507
                    </p>
                </div>
            </div>
            <!-- Card 4: Ringkasan Kas COD -->
            <div
                class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <div
                        class="w-11 h-11 rounded-2xl bg-accent-lavender flex items-center justify-center text-on-background">
                        <span class="material-symbols-outlined text-[24px]">payments</span>
                    </div>
                    <span class="font-label-xs text-label-xs text-text-secondary">Target Kas Shift</span>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Ringkasan Kas
                        COD</span>
                    <span class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Rp 2.400.000</span>
                </div>
                <div class="flex flex-col gap-space-xs pt-space-xs">
                    <!-- Progress bar kas -->
                    <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden flex">
                        <div class="bg-status-success h-full transition-all duration-500" style="width: 62.5%;"></div>
                        <div class="bg-status-warning h-full transition-all duration-500" style="width: 37.5%;"></div>
                    </div>
                    <div class="flex items-center justify-between font-label-xs text-label-xs">
                        <span class="text-status-success font-semibold">Rp 1,5 Jt (30 Masuk)</span>
                        <span class="text-text-secondary">Rp 900 Rb (18 COD)</span>
                    </div>
                </div>
            </div>
        </div>
        <!-- 3. Peringatan Stok Menipis & 4. Pintasan Aksi Cepat (Bento Duo) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
            <!-- Peringatan Stok Menipis (8 Cols) -->
            <div
                class="lg:col-span-8 bg-surface rounded-3xl p-space-xl shadow-sm flex flex-col justify-between gap-space-lg relative overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-md pb-space-xs">
                    <div class="flex items-center gap-space-sm">
                        <div
                            class="w-10 h-10 rounded-2xl bg-accent-cream flex items-center justify-center text-status-warning flex-shrink-0 shadow-xs">
                            <span class="material-symbols-outlined text-[22px]">warning</span>
                        </div>
                        <div>
                            <h2 class="font-headline-sm text-headline-sm text-text-primary tracking-tight font-semibold">
                                Peringatan Stok di Bawah Batas Minimum</h2>
                            <p class="font-body-sm text-body-sm text-text-secondary mt-0.5">Kebutuhan cetak sesi praktikum
                                minggu ke-4 memerlukan pasokan fisik segera.</p>
                        </div>
                    </div><button
                        class="inline-flex items-center gap-space-xs px-space-lg py-space-xs h-10 rounded-full bg-text-primary text-surface font-label-sm text-label-sm hover:bg-ink-hover transition-colors shadow-sm self-start sm:self-auto flex-shrink-0"
                        type="button"><span>Tambah Stok Fisik</span><span
                            class="material-symbols-outlined text-[16px]">arrow_outward</span></button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md w-full pt-space-xs">
                    <div
                        class="p-space-md rounded-2xl bg-surface-container-low border border-border-subtle flex flex-col justify-between gap-space-md shadow-xs">
                        <div class="flex items-start justify-between gap-space-xs"><span
                                class="font-label-md text-label-md text-text-primary font-semibold leading-snug">Kertas Graf
                                A4 Presisi</span><span
                                class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-xs text-label-xs font-semibold whitespace-nowrap">Kritis
                                (-4 Rim)</span></div>
                        <div class="flex items-baseline justify-between pt-space-xs"><span
                                class="font-body-sm text-body-sm text-text-secondary">Sisa: <strong
                                    class="text-text-primary font-headline-sm">3</strong> rim</span><span
                                class="font-label-xs text-label-xs text-text-tertiary">Butuh: 7 rim</span></div>
                        <div class="w-full bg-surface-container h-1.5 rounded-full overflow-hidden">
                            <div class="bg-status-danger h-full w-[30%]"></div>
                        </div>
                    </div>
                    <div
                        class="p-space-md rounded-2xl bg-surface-container-low border border-border-subtle flex flex-col justify-between gap-space-md shadow-xs">
                        <div class="flex items-start justify-between gap-space-xs"><span
                                class="font-label-md text-label-md text-text-primary font-semibold leading-snug">Kertas Kop
                                Himpunan A4</span><span
                                class="px-2 py-0.5 rounded-full bg-accent-cream text-status-warning font-label-xs text-label-xs font-semibold whitespace-nowrap">Menipis</span>
                        </div>
                        <div class="flex items-baseline justify-between pt-space-xs"><span
                                class="font-body-sm text-body-sm text-text-secondary">Sisa: <strong
                                    class="text-text-primary font-headline-sm">4</strong> rim</span><span
                                class="font-label-xs text-label-xs text-text-tertiary">Butuh: 5 rim</span></div>
                        <div class="w-full bg-surface-container h-1.5 rounded-full overflow-hidden">
                            <div class="bg-status-warning h-full w-[55%]"></div>
                        </div>
                    </div>
                    <div
                        class="p-space-md rounded-2xl bg-surface-container-low border border-border-subtle flex flex-col justify-between gap-space-md shadow-xs">
                        <div class="flex items-start justify-between gap-space-xs"><span
                                class="font-label-md text-label-md text-text-primary font-semibold leading-snug">Map Berkas
                                Lab Eksklusif</span><span
                                class="px-2 py-0.5 rounded-full bg-surface-container text-text-secondary font-label-xs text-label-xs font-semibold whitespace-nowrap">Perhatian</span>
                        </div>
                        <div class="flex items-baseline justify-between pt-space-xs"><span
                                class="font-body-sm text-body-sm text-text-secondary">Sisa: <strong
                                    class="text-text-primary font-headline-sm">80</strong> pcs</span><span
                                class="font-label-xs text-label-xs text-text-tertiary">Aman: 200 pcs</span></div>
                        <div class="w-full bg-surface-container h-1.5 rounded-full overflow-hidden">
                            <div class="bg-tertiary h-full w-[40%]"></div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Pintasan Aksi Cepat (4 Cols) -->
            <div
                class="lg:col-span-4 bg-surface rounded-3xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-text-primary">Aksi Cepat Petugas</h2>
                    <p class="font-body-sm text-body-sm text-text-secondary">Pintasan operasi cetak dan inventaris shift
                        ini.</p>
                </div>
                <div class="flex flex-col gap-space-sm">
                    <!-- Aksi 1 -->
                    <a class="p-space-md rounded-2xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between group"
                        href="#">
                        <div class="flex items-center gap-space-md">
                            <div
                                class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center text-text-primary shadow-xs">
                                <span class="material-symbols-outlined text-[20px]">queue</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-label-md text-label-md text-text-primary font-semibold">Pesanan Perlu
                                    Cetak</span>
                                <span class="font-body-sm text-body-sm text-text-secondary">18 berkas dalam antrean</span>
                            </div>
                        </div>
                        <span
                            class="w-7 h-7 rounded-full bg-text-primary text-surface flex items-center justify-center group-hover:translate-x-0.5 transition-transform">
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </span>
                    </a>
                    <!-- Aksi 2 -->
                    <a class="p-space-md rounded-2xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between group"
                        href="#">
                        <div class="flex items-center gap-space-md">
                            <div
                                class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center text-text-primary shadow-xs">
                                <span class="material-symbols-outlined text-[20px]">table_view</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-label-md text-label-md text-text-primary font-semibold">Rekap Cetak &amp;
                                    Stok</span>
                                <span class="font-body-sm text-body-sm text-text-secondary">Ekspor cetak harian
                                    (XLS)</span>
                            </div>
                        </div>
                        <span
                            class="w-7 h-7 rounded-full bg-surface-container-high text-text-primary flex items-center justify-center group-hover:translate-x-0.5 transition-transform">
                            <span class="material-symbols-outlined text-[16px]">download</span>
                        </span>
                    </a>
                    <!-- Aksi 3 -->
                    <a class="p-space-md rounded-2xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between group"
                        href="#">
                        <div class="flex items-center gap-space-md">
                            <div
                                class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center text-text-primary shadow-xs">
                                <span class="material-symbols-outlined text-[20px]">post_add</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-label-md text-label-md text-text-primary font-semibold">Tambah Jenis
                                    Kertas</span>
                                <span class="font-body-sm text-body-sm text-text-secondary">Kelola master katalog
                                    kertas</span>
                            </div>
                        </div>
                        <span
                            class="w-7 h-7 rounded-full bg-surface-container-high text-text-primary flex items-center justify-center group-hover:translate-x-0.5 transition-transform">
                            <span class="material-symbols-outlined text-[16px]">add</span>
                        </span>
                    </a>
                </div>
            </div>
        </div>
        <!-- 5. Tabel Aktivitas Terbaru & Jadwal Pengambilan Hari Ini -->
        <div class="bg-surface rounded-3xl shadow-sm flex flex-col overflow-hidden">
            <!-- Table Header & Filter Bar -->
            <div class="p-space-xl flex flex-col md:flex-row md:items-center justify-between gap-space-md">
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline-md text-headline-md text-text-primary">Pesanan Terbaru &amp; Jadwal
                        Pengambilan Hari Ini</h2>
                    <p class="font-body-sm text-body-sm text-text-secondary">Daftar transaksi aktif pada shift Jumat pagi
                        dan sore.</p>
                </div>
                <!-- Filter Segmented Tabs & Search -->
                <div class="flex flex-wrap items-center gap-space-sm">
                    <div class="inline-flex p-1 bg-surface-container-low rounded-full">
                        <button
                            class="tab-btn px-space-md py-1 rounded-full bg-surface text-text-primary font-label-sm text-label-sm shadow-xs transition-all duration-150"
                            data-filter="all" type="button">
                            Semua (48)
                        </button>
                        <button
                            class="tab-btn px-space-md py-1 rounded-full text-text-secondary hover:text-text-primary font-label-sm text-label-sm transition-all duration-150"
                            data-filter="ordered" type="button">
                            Perlu Diproses (18)
                        </button>
                        <button
                            class="tab-btn px-space-md py-1 rounded-full text-text-secondary hover:text-text-primary font-label-sm text-label-sm transition-all duration-150"
                            data-filter="ready" type="button">
                            Siap Diambil (24)
                        </button>
                    </div>
                    <div class="relative">
                        <input
                            class="h-9 pl-9 pr-space-md bg-surface-container-low rounded-full font-body-sm text-body-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-1 focus:ring-primary w-48 transition-all focus:w-60"
                            placeholder="Cari NIM / Nama..." type="text">
                        <span
                            class="material-symbols-outlined absolute left-3 top-2 text-[18px] text-text-tertiary">search</span>
                    </div>
                </div>
            </div>
            <!-- Table Content -->
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container-low h-10 font-label-md text-label-md text-text-secondary">
                            <th class="px-space-xl py-space-xs font-semibold">Kode Pesanan</th>
                            <th class="px-space-lg py-space-xs font-semibold">Mahasiswa</th>
                            <th class="px-space-lg py-space-xs font-semibold">Paket &amp; Item</th>
                            <th class="px-space-lg py-space-xs font-semibold">Total &amp; Pembayaran</th>
                            <th class="px-space-lg py-space-xs font-semibold">Jadwal Sesi COD</th>
                            <th class="px-space-lg py-space-xs font-semibold">Status</th>
                            <th class="px-space-xl py-space-xs font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <!-- Row 1 -->
                        <tr class="h-16 hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <span
                                    class="font-label-md text-label-md font-semibold text-text-primary font-mono tracking-tight">HMK-2025-0842</span>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md text-text-primary font-semibold">Muhammad
                                        Raditya</span>
                                    <span class="font-body-sm text-body-sm text-text-secondary">NIM: 2110512034</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div
                                    class="inline-flex items-center gap-space-xs px-2.5 py-1 rounded-md bg-surface-container-low font-label-xs text-label-xs text-text-primary">
                                    <span class="font-semibold">Paket A</span>
                                    <span class="text-text-secondary">• 1x Map</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md font-semibold text-text-primary">Rp
                                        50.000</span>
                                    <span class="font-label-xs text-label-xs text-status-warning font-medium">COD (Belum
                                        Bayar)</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex items-center gap-space-xs text-text-primary">
                                    <span class="material-symbols-outlined text-[16px] text-text-secondary">schedule</span>
                                    <span class="font-body-sm text-body-sm font-medium">Jumat, 09:00 - 11:30</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-accent-sky text-text-primary font-label-xs text-label-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                    Ready (Siap Diambil)
                                </span>
                            </td>
                            <td class="px-space-xl py-space-md text-right">
                                <div class="inline-flex items-center gap-space-xs justify-end">
                                    <button
                                        class="px-3 py-1.5 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container font-label-sm text-label-sm transition-colors"
                                        type="button">
                                        Detail
                                    </button>
                                    <button
                                        class="px-3 py-1.5 rounded-full bg-text-primary text-surface hover:bg-ink-hover font-label-sm text-label-sm transition-colors shadow-xs"
                                        type="button">
                                        Tandai Diambil
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <!-- Row 2 -->
                        <tr class="h-16 hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <span
                                    class="font-label-md text-label-md font-semibold text-text-primary font-mono tracking-tight">HMK-2025-0841</span>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md text-text-primary font-semibold">Siti
                                        Nurhaliza</span>
                                    <span class="font-body-sm text-body-sm text-text-secondary">NIM: 2110512019</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div
                                    class="inline-flex items-center gap-space-xs px-2.5 py-1 rounded-md bg-surface-container-low font-label-xs text-label-xs text-text-primary">
                                    <span class="font-semibold">Paket A</span>
                                    <span class="text-text-secondary">• 2x Bundel</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md font-semibold text-text-primary">Rp
                                        100.000</span>
                                    <span class="font-label-xs text-label-xs text-status-warning font-medium">COD (Belum
                                        Bayar)</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex items-center gap-space-xs text-text-primary">
                                    <span class="material-symbols-outlined text-[16px] text-text-secondary">schedule</span>
                                    <span class="font-body-sm text-body-sm font-medium">Jumat, 09:00 - 11:30</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-accent-cream text-status-warning font-label-xs text-label-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span>
                                    Ordered (Perlu Cetak)
                                </span>
                            </td>
                            <td class="px-space-xl py-space-md text-right">
                                <div class="inline-flex items-center gap-space-xs justify-end">
                                    <button
                                        class="px-3.5 py-1.5 rounded-full bg-primary text-on-primary hover:bg-brand-accent font-label-sm text-label-sm transition-colors shadow-xs flex items-center gap-1"
                                        type="button">
                                        <span class="material-symbols-outlined text-[16px]">print</span>
                                        Cetak Berkas
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <!-- Row 3 -->
                        <tr class="h-16 hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <span
                                    class="font-label-md text-label-md font-semibold text-text-primary font-mono tracking-tight">HMK-2025-0840</span>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md text-text-primary font-semibold">Dimas
                                        Arya</span>
                                    <span class="font-body-sm text-body-sm text-text-secondary">NIM: 2110512055</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div
                                    class="inline-flex items-center gap-space-xs px-2.5 py-1 rounded-md bg-surface-container-low font-label-xs text-label-xs text-text-primary">
                                    <span class="font-semibold">Paket A</span>
                                    <span class="text-text-secondary">• 1x Map</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md font-semibold text-text-primary">Rp
                                        50.000</span>
                                    <span class="font-label-xs text-label-xs text-status-success font-medium">Lunas
                                        (QRIS)</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex items-center gap-space-xs text-text-primary">
                                    <span class="material-symbols-outlined text-[16px] text-text-secondary">schedule</span>
                                    <span class="font-body-sm text-body-sm font-medium">Jumat, 10:00 - 12:00</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                    Selesai (Sudah Diambil)
                                </span>
                            </td>
                            <td class="px-space-xl py-space-md text-right">
                                <button
                                    class="px-3 py-1.5 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container font-label-sm text-label-sm transition-colors"
                                    type="button">
                                    Rincian
                                </button>
                            </td>
                        </tr>
                        <!-- Row 4 -->
                        <tr class="h-16 hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <span
                                    class="font-label-md text-label-md font-semibold text-text-primary font-mono tracking-tight">HMK-2025-0839</span>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md text-text-primary font-semibold">Anisa
                                        Rahmawati</span>
                                    <span class="font-body-sm text-body-sm text-text-secondary">NIM: 2110512078</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div
                                    class="inline-flex items-center gap-space-xs px-2.5 py-1 rounded-md bg-surface-container-low font-label-xs text-label-xs text-text-primary">
                                    <span class="font-semibold">Paket A</span>
                                    <span class="text-text-secondary">• 1x Map</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md font-semibold text-text-primary">Rp
                                        50.000</span>
                                    <span class="font-label-xs text-label-xs text-status-warning font-medium">COD (Belum
                                        Bayar)</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex items-center gap-space-xs text-text-primary">
                                    <span class="material-symbols-outlined text-[16px] text-text-secondary">schedule</span>
                                    <span class="font-body-sm text-body-sm font-medium">Jumat, 13:00 - 15:00</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-accent-cream text-status-warning font-label-xs text-label-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span>
                                    Ordered (Perlu Cetak)
                                </span>
                            </td>
                            <td class="px-space-xl py-space-md text-right">
                                <button
                                    class="px-3.5 py-1.5 rounded-full bg-primary text-on-primary hover:bg-brand-accent font-label-sm text-label-sm transition-colors shadow-xs flex items-center gap-1 justify-end ml-auto"
                                    type="button">
                                    <span class="material-symbols-outlined text-[16px]">print</span>
                                    Cetak Berkas
                                </button>
                            </td>
                        </tr>
                        <!-- Row 5 -->
                        <tr class="h-16 hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <span
                                    class="font-label-md text-label-md font-semibold text-text-primary font-mono tracking-tight">HMK-2025-0838</span>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md text-text-primary font-semibold">Kevin
                                        Pratama</span>
                                    <span class="font-body-sm text-body-sm text-text-secondary">NIM: 2110512090</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div
                                    class="inline-flex items-center gap-space-xs px-2.5 py-1 rounded-md bg-surface-container-low font-label-xs text-label-xs text-text-primary">
                                    <span class="font-semibold">Paket A</span>
                                    <span class="text-text-secondary">• 1x Map</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex flex-col">
                                    <span class="font-label-md text-label-md font-semibold text-text-primary">Rp
                                        50.000</span>
                                    <span class="font-label-xs text-label-xs text-status-warning font-medium">COD (Belum
                                        Bayar)</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <div class="flex items-center gap-space-xs text-text-primary">
                                    <span class="material-symbols-outlined text-[16px] text-text-secondary">schedule</span>
                                    <span class="font-body-sm text-body-sm font-medium">Jumat, 13:00 - 15:00</span>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-accent-sky text-text-primary font-label-xs text-label-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                    Ready (Siap Diambil)
                                </span>
                            </td>
                            <td class="px-space-xl py-space-md text-right">
                                <div class="inline-flex items-center gap-space-xs justify-end">
                                    <button
                                        class="px-3 py-1.5 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container font-label-sm text-label-sm transition-colors"
                                        type="button">
                                        Detail
                                    </button>
                                    <button
                                        class="px-3 py-1.5 rounded-full bg-text-primary text-surface hover:bg-ink-hover font-label-sm text-label-sm transition-colors shadow-xs"
                                        type="button">
                                        Tandai Diambil
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Table Footer -->
            <div class="p-space-lg bg-surface-container-low/40 flex items-center justify-between">
                <span class="font-body-sm text-body-sm text-text-secondary">Menampilkan 5 pesanan terkini dari total 48
                    transaksi hari ini</span>
                <a class="inline-flex items-center gap-space-xs font-label-md text-label-md text-text-primary hover:text-primary transition-colors font-semibold group"
                    data-path="pesanan" href="#">
                    <span>Lihat Semua 48 Pesanan di Menu Pesanan</span>
                    <span
                        class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>
    </div>

@endsection
