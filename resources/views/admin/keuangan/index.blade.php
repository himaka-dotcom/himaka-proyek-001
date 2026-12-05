@extends('layouts.dashboard')
@section('title', 'Rekap Keuangan & Kas COD — HIMAKA Logistik')
@section('content')
    @php
        $methodStyles = [
            'cash' => ['label' => 'Tunai', 'text' => 'text-status-success', 'bar' => 'bg-status-success'],
            'qris' => ['label' => 'QRIS', 'text' => 'text-brand-accent', 'bar' => 'bg-brand-accent'],
            'transfer' => ['label' => 'Transfer', 'text' => 'text-blue-600', 'bar' => 'bg-blue-500'],
            'lainnya' => ['label' => 'Lainnya', 'text' => 'text-text-tertiary', 'bar' => 'bg-text-tertiary'],
        ];
    @endphp
    <div class="max-w-[1440px] w-full mx-auto px-space-xl py-space-xl flex flex-col gap-space-xl">
        <!-- Page Header -->
        <header class="flex flex-col md:flex-row md:items-end justify-between gap-space-lg">
            <div class="flex flex-col gap-space-xs max-w-2xl">
                <div class="flex items-center gap-space-xs text-brand-accent">
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Keuangan </h1>
                <p class="font-body-lg text-body-lg text-text-secondary leading-relaxed">
                    Monitoring arus kas masuk, piutang pesanan belum lunas, dan rekonsiliasi pembayaran loket sekretariat D.507 secara real-time.
                </p>
            </div>
            <div class="flex items-center gap-space-sm flex-wrap shrink-0">
                <div class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-low transition-all duration-150 shadow-sm shadow-text-primary/5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] text-text-secondary">calendar_today</span>
                    <span>Hari Ini ({{ now()->locale('id')->translatedFormat('l, d F Y') }})</span>
                    <span class="material-symbols-outlined text-[16px] text-text-tertiary">expand_more</span>
                </div>
                <button class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-low transition-all duration-150 shadow-sm shadow-text-primary/5" type="button">
                    <span class="material-symbols-outlined text-[18px] text-status-success">check_circle</span>
                    <span>Rekonsiliasi Kas Fisik</span>
                </button>
                <button class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-all duration-150 shadow-sm shadow-text-primary/20" type="button">
                    <span class="material-symbols-outlined text-[18px]">file_download</span>
                    <span>Ekspor Laporan (CSV/Excel)</span>
                </button>
            </div>
        </header>

        <!-- 3 Financial Summary KPI Cards -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-space-lg">
            <div class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-start justify-between">
                    <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total Potensi Pemasukan</span>
                    <div class="w-11 h-11 rounded-2xl bg-brand-subtle flex items-center justify-center text-brand-accent">
                        <span class="material-symbols-outlined text-[24px]">savings</span>
                    </div>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp {{ number_format($kpi['potential'], 0, ',', '.') }}</span>
                    <span class="font-body-sm text-body-sm text-text-secondary">{{ $kpi['orders'] }} pesanan tercatat</span>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-subtle/70 text-brand-accent font-label-xs text-label-xs font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                        {{ $kpi['paidPct'] }}% Terkumpul
                    </span>
                </div>
            </div>

            <div class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-start justify-between">
                    <div class="flex flex-col gap-space-xs">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Kas Diterima (Lunas)</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                            {{ $kpi['paidPct'] }}% Terkumpul
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-status-success/10 flex items-center justify-center text-status-success">
                        <span class="material-symbols-outlined text-[24px]">payments</span>
                    </div>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp {{ number_format($kpi['received'], 0, ',', '.') }}</span>
                    <span class="font-body-sm text-body-sm text-text-secondary">{{ $kpi['paidOrders'] }} pesanan dilunasi</span>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex flex-wrap items-center justify-between gap-space-xs font-label-xs text-label-xs text-text-secondary">
                        @foreach ($methodStyles as $method => $style)
                            @php($amount = (float) ($methods[$method] ?? 0))
                            @if ($amount > 0)
                                <span class="{{ $style['text'] }} font-semibold">{{ $style['label'] }}: Rp {{ number_format($amount, 0, ',', '.') }}</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-surface-container overflow-hidden flex">
                        @foreach ($methodStyles as $method => $style)
                            @php($amount = (float) ($methods[$method] ?? 0))
                            @if ($amount > 0)
                                <div class="{{ $style['bar'] }} h-full transition-all duration-500" style="width: {{ $kpi['received'] > 0 ? $amount / $kpi['received'] * 100 : 0 }}%;" title="{{ $style['label'] }}"></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-start justify-between">
                    <div class="flex flex-col gap-space-xs">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Piutang / Belum Bayar</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">
                            {{ $kpi['unpaidOrders'] }} Pesanan Belum Lunas
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-status-warning/10 flex items-center justify-center text-status-warning">
                        <span class="material-symbols-outlined text-[24px]">pending_actions</span>
                    </div>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp {{ number_format($kpi['receivable'], 0, ',', '.') }}</span>
                    <span class="font-body-sm text-body-sm text-text-secondary">{{ $kpi['unpaidOrders'] }} pesanan menunggu pelunasan</span>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-status-warning bg-status-warning/10 px-2.5 py-1 rounded-full">{{ $kpi['unpaidPct'] }}% Tertunda</span>
                </div>
            </div>
        </section>

        <!-- Rincian Pemasukan per Kategori & Modul Praktikum -->
        <section class="bg-surface rounded-2xl shadow-[0_1px_2px_rgba(17,24,39,0.04),0_2px_8px_rgba(17,24,39,0.04)] overflow-hidden flex flex-col">
            <div class="p-space-lg flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
                <div class="flex items-center gap-space-sm">
                    <div class="w-2.5 h-6 rounded-full bg-brand-accent"></div>
                    <div>
                        <h2 class="font-headline-md text-headline-md text-text-primary tracking-tight">Rincian Pemasukan per Kategori &amp; Modul Praktikum</h2>
                        <p class="font-body-sm text-body-sm text-text-secondary mt-0.5">Pengelompokan omset praktikum dan perlengkapan lab. <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container-low text-text-secondary font-label-xs text-label-xs ml-1">{{ $items->count() }} Item</span></p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-surface-container-low text-text-secondary font-label-md text-label-md h-11">
                            <th class="px-space-xl py-space-xs font-semibold">Jenis Item / Praktikum</th>
                            <th class="px-space-lg py-space-xs font-semibold text-right">Tarif Satuan</th>
                            <th class="px-space-lg py-space-xs font-semibold text-right">Terjual</th>
                            <th class="px-space-lg py-space-xs font-semibold text-right">Lunas (Paid)</th>
                            <th class="px-space-lg py-space-xs font-semibold text-right">Belum Lunas</th>
                            <th class="px-space-xl py-space-xs font-semibold text-right">Subtotal Potensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle font-body-md text-body-md">
                        @forelse ($items as $item)
                            <tr class="hover:bg-surface-container-low/50 transition-colors">
                                <td class="px-space-xl py-space-md">
                                    <div class="flex items-center gap-space-md">
                                        <div class="w-10 h-10 rounded-xl bg-accent-lavender flex items-center justify-center text-brand-accent shrink-0">
                                            <span class="material-symbols-outlined text-[20px]">inventory</span>
                                        </div>
                                        <div class="flex flex-col min-w-0">
                                            <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">{{ $item->paper_name ?: 'Tanpa nama' }}</span>
                                            <span class="font-body-sm text-body-sm text-text-tertiary">{{ $item->unit ?: 'unit' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-space-lg py-space-md text-right font-medium text-text-secondary tabular-nums">Rp {{ number_format($item->unit_price, 0, ',', '.') }} / {{ $item->unit ?: 'unit' }}</td>
                                <td class="px-space-lg py-space-md text-right font-semibold text-text-primary tabular-nums">{{ $item->sold }} {{ $item->unit ?: 'unit' }}</td>
                                <td class="px-space-lg py-space-md text-right tabular-nums">
                                    <div class="font-semibold text-status-success">Rp {{ number_format($item->paid_amount, 0, ',', '.') }}</div>
                                    <div class="font-body-sm text-body-sm text-text-tertiary">{{ $item->paid_qty }} {{ $item->unit ?: 'unit' }}</div>
                                </td>
                                <td class="px-space-lg py-space-md text-right tabular-nums">
                                    <div class="font-semibold text-status-warning">Rp {{ number_format($item->unpaid_amount, 0, ',', '.') }}</div>
                                    <div class="font-body-sm text-body-sm text-text-tertiary">{{ $item->unpaid_qty }} {{ $item->unit ?: 'unit' }}</div>
                                </td>
                                <td class="px-space-xl py-space-md text-right font-extrabold text-headline-sm text-text-primary tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-space-xl py-space-lg text-center text-text-secondary">Belum ada transaksi</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-surface-container-low border-t-2 border-border-default">
                            <td class="px-space-xl py-space-md font-extrabold text-label-md uppercase tracking-wider text-text-primary text-right" colspan="3">Total Keseluruhan</td>
                            <td class="px-space-lg py-space-md text-right font-extrabold text-headline-sm text-status-success tabular-nums">Rp {{ number_format($items->sum('paid_amount'), 0, ',', '.') }}</td>
                            <td class="px-space-lg py-space-md text-right font-extrabold text-headline-sm text-status-warning tabular-nums">Rp {{ number_format($items->sum('unpaid_amount'), 0, ',', '.') }}</td>
                            <td class="px-space-xl py-space-md text-right font-extrabold text-headline-md text-text-primary tabular-nums">Rp {{ number_format($items->sum('subtotal'), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="p-space-lg bg-surface-container-low/40 flex items-center justify-between">
                <span class="font-body-sm text-body-sm text-text-secondary">Menampilkan {{ $items->count() }} jenis kertas</span>
            </div>
        </section>
    </div>
@endsection
