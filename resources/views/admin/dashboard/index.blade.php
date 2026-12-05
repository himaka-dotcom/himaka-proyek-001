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
                    <span class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Rp {{ number_format($cash['total'], 0, ',', '.') }}</span>
                </div>
                <div class="flex flex-col gap-space-xs pt-space-xs">
                    <!-- Progress bar kas -->
                    <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden flex">
                        <div class="bg-status-success h-full transition-all duration-500" style="width: {{ $cash['receivedPct'] }}%;"></div>
                        <div class="bg-status-warning h-full transition-all duration-500" style="width: {{ $cash['pendingPct'] }}%;"></div>
                    </div>
                    <div class="flex items-center justify-between font-label-xs text-label-xs">
                        <span class="text-status-success font-semibold">Rp {{ number_format($cash['received'], 0, ',', '.') }} ({{ $cash['receivedCount'] }} Masuk)</span>
                        <span class="text-text-secondary">Rp {{ number_format($cash['pending'], 0, ',', '.') }} ({{ $cash['pendingCount'] }} COD)</span>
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
                            <p class="font-body-sm text-body-sm text-text-secondary mt-0.5">{{ $lowStock->count() }} jenis kertas di bawah batas minimum.</p>
                        </div>
                    </div><a
                        class="inline-flex items-center gap-space-xs px-space-lg py-space-xs h-10 rounded-full bg-text-primary text-surface font-label-sm text-label-sm hover:bg-ink-hover transition-colors shadow-sm self-start sm:self-auto flex-shrink-0"
                        href="{{ route('stok') }}"><span>Tambah Stok Fisik</span><span
                            class="material-symbols-outlined text-[16px]">arrow_outward</span></a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md w-full pt-space-xs">
                    @forelse ($lowStock->take(3) as $type)
                        @php
                            $min = (int) $type->min_stock;
                            $stock = (int) $type->stock;
                            $pct = $min > 0 ? min(100, (int) round($stock / $min * 100)) : 0;
                            $deficit = max(0, $min - $stock);
                        @endphp
                        <div
                            class="p-space-md rounded-2xl bg-surface-container-low border border-border-subtle flex flex-col justify-between gap-space-md shadow-xs">
                            <div class="flex items-start justify-between gap-space-xs"><span
                                    class="font-label-md text-label-md text-text-primary font-semibold leading-snug">{{ $type->name }}</span><span
                                    class="px-2 py-0.5 rounded-full {{ $pct <= 50 ? 'bg-error-container text-on-error-container' : 'bg-accent-cream text-status-warning' }} font-label-xs text-label-xs font-semibold whitespace-nowrap">{{ $pct <= 50 ? 'Kritis' : 'Menipis' }}@if ($deficit > 0) (-{{ $deficit }} {{ $type->unit }})@endif</span>
                            </div>
                            <div class="flex items-baseline justify-between pt-space-xs"><span
                                    class="font-body-sm text-body-sm text-text-secondary">Sisa: <strong
                                        class="text-text-primary font-headline-sm">{{ $stock }} {{ $type->unit }}</strong></span><span
                                    class="font-label-xs text-label-xs text-text-tertiary">Minimum: {{ $min }} {{ $type->unit }}</span></div>
                            <div class="w-full bg-surface-container h-1.5 rounded-full overflow-hidden">
                                <div class="{{ $pct <= 50 ? 'bg-status-danger' : 'bg-status-warning' }} h-full"
                                    style="width: {{ $pct }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <p class="md:col-span-3 font-body-sm text-body-sm text-text-secondary">Semua stok di atas batas minimum.</p>
                    @endforelse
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
                        href="{{ route('pesanan') }}">
                        <div class="flex items-center gap-space-md">
                            <div
                                class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center text-text-primary shadow-xs">
                                <span class="material-symbols-outlined text-[20px]">queue</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-label-md text-label-md text-text-primary font-semibold">Pesanan Perlu
                                    Cetak</span>
                                <span class="font-body-sm text-body-sm text-text-secondary">{{ $counts['queue'] }} berkas dalam antrean</span>
                            </div>
                        </div>
                        <span
                            class="w-7 h-7 rounded-full bg-text-primary text-surface flex items-center justify-center group-hover:translate-x-0.5 transition-transform">
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </span>
                    </a>
                    <!-- Aksi 2 -->
                    <a class="p-space-md rounded-2xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between group"
                        href="{{ route('orders.export') }}">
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
                        href="{{ route('stok') }}">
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
                            Semua ({{ $orderTotal }})
                        </button>
                        <button
                            class="tab-btn px-space-md py-1 rounded-full text-text-secondary hover:text-text-primary font-label-sm text-label-sm transition-all duration-150"
                            data-filter="ordered" type="button">
                            Perlu Diproses ({{ $counts['queue'] }})
                        </button>
                        <button
                            class="tab-btn px-space-md py-1 rounded-full text-text-secondary hover:text-text-primary font-label-sm text-label-sm transition-all duration-150"
                            data-filter="ready" type="button">
                            Siap Diambil ({{ $counts['ready'] }})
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
                        @forelse ($orders as $order)
                            @php
                                [$statusClass, $dotClass] = match ($order->status) {
                                    \App\Enums\OrderStatus::Ordered => ['bg-status-warning/15 text-status-warning', 'bg-status-warning'],
                                    \App\Enums\OrderStatus::Printed => ['bg-accent-lavender text-brand-accent', 'bg-brand-accent'],
                                    \App\Enums\OrderStatus::Ready => ['bg-status-success/10 text-status-success', 'bg-status-success'],
                                    \App\Enums\OrderStatus::PickedUp => ['bg-surface-container-high text-text-secondary', 'bg-text-secondary'],
                                    \App\Enums\OrderStatus::Cancelled => ['bg-status-danger/10 text-status-danger', 'bg-status-danger'],
                                };
                                $firstItem = $order->items->first();
                            @endphp
                            <tr class="h-16 hover:bg-surface-container-low/50 transition-colors">
                                <td class="px-space-xl py-space-md">
                                    <span
                                        class="font-label-md text-label-md font-semibold text-text-primary font-mono tracking-tight">{{ $order->code }}</span>
                                </td>
                                <td class="px-space-lg py-space-md">
                                    <div class="flex flex-col">
                                        <span class="font-label-md text-label-md text-text-primary font-semibold">{{ $order->name }}</span>
                                        <span class="font-body-sm text-body-sm text-text-secondary">NIM: {{ $order->student_id }}</span>
                                    </div>
                                </td>
                                <td class="px-space-lg py-space-md">
                                    @if ($firstItem)
                                        <div
                                            class="inline-flex items-center gap-space-xs px-2.5 py-1 rounded-md bg-surface-container-low font-label-xs text-label-xs text-text-primary">
                                            <span class="font-semibold">{{ $firstItem->paper_name ?: 'Tanpa nama' }}</span>
                                            <span class="text-text-secondary">• {{ $firstItem->quantity }}x {{ $firstItem->unit ?: 'unit' }}</span>
                                            @if ($order->items->count() > 1)
                                                <span class="text-text-secondary">+{{ $order->items->count() - 1 }} item</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="font-label-xs text-label-xs text-text-tertiary">Tanpa item</span>
                                    @endif
                                </td>
                                <td class="px-space-lg py-space-md">
                                    <div class="flex flex-col">
                                        <span class="font-label-md text-label-md font-semibold text-text-primary">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                                        @if ($order->payment_status === \App\Enums\PaymentStatus::Paid)
                                            <span class="font-label-xs text-label-xs text-status-success font-medium">Lunas ({{ $order->payment_method?->label() ?? 'Lainnya' }})</span>
                                        @else
                                            <span class="font-label-xs text-label-xs text-status-warning font-medium">COD (Belum Bayar)</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-space-lg py-space-md">
                                    <div class="flex items-center gap-space-xs text-text-primary">
                                        <span class="material-symbols-outlined text-[16px] text-text-secondary">schedule</span>
                                        <span class="font-body-sm text-body-sm font-medium">
                                            {{ $order->pickup_date?->format('d M Y') ?? '-' }} • {{ $order->pickupSession?->time_range ?? strtoupper($order->pickup_session ?? '-') }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-space-lg py-space-md">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $statusClass }} font-label-xs text-label-xs font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                                <td class="px-space-xl py-space-md text-right">
                                    <a class="inline-flex px-3 py-1.5 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container font-label-sm text-label-sm transition-colors"
                                        href="{{ route('pesanan', ['detail' => $order->id]) }}">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-space-xl py-space-lg text-center text-text-secondary" colspan="7">Belum ada pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <!-- Table Footer -->
            <div class="p-space-lg bg-surface-container-low/40 flex items-center justify-between">
                <span class="font-body-sm text-body-sm text-text-secondary">Menampilkan {{ $orders->count() }} pesanan terkini dari total {{ $orderTotal }} pesanan</span>
                <a class="inline-flex items-center gap-space-xs font-label-md text-label-md text-text-primary hover:text-primary transition-colors font-semibold group"
                    href="{{ route('pesanan') }}">
                    <span>Lihat Semua {{ $orderTotal }} Pesanan di Menu Pesanan</span>
                    <span
                        class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>

@endsection
