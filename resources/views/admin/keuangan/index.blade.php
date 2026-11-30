@extends('layouts.dashboard')

@section('title', 'Rekap Keuangan & Kas COD — HIMAKA Logistik')

@section('content')
    <div class="max-w-[1440px] w-full mx-auto px-space-xl py-space-xl flex flex-col gap-space-xl">
        <!-- Page Header -->
        <header class="flex flex-col md:flex-row md:items-end justify-between gap-space-lg">
            <div class="flex flex-col gap-space-xs max-w-2xl">
                <div class="flex items-center gap-space-xs text-brand-accent">
                    <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider">Administrasi Kas Lab &amp; Sekretariat</span>
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Rekap Keuangan &amp; Kas COD</h1>
                <p class="font-body-lg text-body-lg text-text-secondary leading-relaxed">
                    Monitoring arus kas masuk, piutang pesanan belum lunas, dan rekonsiliasi pembayaran loket sekretariat D.507 secara real-time.
                </p>
            </div>
            <div class="flex items-center gap-space-sm flex-wrap shrink-0">
                <div class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-low transition-all duration-150 shadow-sm shadow-text-primary/5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] text-text-secondary">calendar_today</span>
                    <span>Hari Ini (Jumat, 24 Mei 2025)</span>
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
                    <span class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp 2.400.000</span>
                    <span class="font-body-sm text-body-sm text-text-secondary">Akumulasi 48 pesanan semester genap</span>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-subtle/70 text-brand-accent font-label-xs text-label-xs font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                        100% Target Sesi
                    </span>
                </div>
            </div>

            <div class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-start justify-between">
                    <div class="flex flex-col gap-space-xs">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Kas Diterima (Lunas)</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                            +62.5% Terkumpul
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-status-success/10 flex items-center justify-center text-status-success">
                        <span class="material-symbols-outlined text-[24px]">payments</span>
                    </div>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp 1.500.000</span>
                    <span class="font-body-sm text-body-sm text-text-secondary">30 pesanan dilunasi</span>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between font-label-xs text-label-xs text-text-secondary">
                        <span class="text-status-success font-semibold">Tunai: Rp 900.000</span>
                        <span class="text-brand-accent font-semibold">QRIS: Rp 600.000</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-surface-container overflow-hidden flex">
                        <div class="bg-status-success h-full transition-all duration-500" style="width: 60%;" title="Tunai Fisik"></div>
                        <div class="bg-brand-accent h-full transition-all duration-500" style="width: 40%;" title="QRIS Loket"></div>
                    </div>
                </div>
            </div>

            <div class="bg-surface rounded-2xl p-space-xl shadow-sm flex flex-col justify-between gap-space-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="flex items-start justify-between">
                    <div class="flex flex-col gap-space-xs">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Piutang / Belum Bayar</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">
                            18 Pesanan COD
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-status-warning/10 flex items-center justify-center text-status-warning">
                        <span class="material-symbols-outlined text-[24px]">pending_actions</span>
                    </div>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp 900.000</span>
                    <span class="font-body-sm text-body-sm text-text-secondary">18 pesanan menunggu pelunasan saat ambil di sekre</span>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-status-warning bg-status-warning/10 px-2.5 py-1 rounded-full">37.5% Tertunda</span>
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
                        <p class="font-body-sm text-body-sm text-text-secondary mt-0.5">Pengelompokan omset praktikum dan perlengkapan lab. <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container-low text-text-secondary font-label-xs text-label-xs ml-1">5 Item</span></p>
                    </div>
                </div>
                <div class="inline-flex p-1 bg-surface-container-high rounded-full self-start sm:self-auto shadow-inner">
                    <button class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm bg-surface text-text-primary shadow-sm transition-all duration-150" type="button">Semua Modul</button>
                    <button class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm text-text-secondary hover:text-text-primary transition-all duration-150" type="button">Fisika Dasar</button>
                    <button class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm text-text-secondary hover:text-text-primary transition-all duration-150" type="button">Kimia Dasar</button>
                    <button class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm text-text-secondary hover:text-text-primary transition-all duration-150" type="button">Perlengkapan</button>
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
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <div class="flex items-center gap-space-md">
                                    <div class="w-10 h-10 rounded-xl bg-accent-lavender flex items-center justify-center text-brand-accent shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">inventory</span>
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">Paket A - Bundel Praktikum Fisdas</span>
                                        <span class="font-body-sm text-body-sm text-text-tertiary">Kertas Graf + Kop + Kartu Kendali + Map</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md text-right font-medium text-text-secondary tabular-nums">Rp 50.000</td>
                            <td class="px-space-lg py-space-md text-right font-semibold text-text-primary tabular-nums">36 pkt</td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-success">Rp 1.200.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">24 paket</div>
                            </td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-warning">Rp 600.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">12 paket</div>
                            </td>
                            <td class="px-space-xl py-space-md text-right font-extrabold text-headline-sm text-text-primary tabular-nums">Rp 1.800.000</td>
                        </tr>
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <div class="flex items-center gap-space-md">
                                    <div class="w-10 h-10 rounded-xl bg-accent-sky flex items-center justify-center text-blue-600 shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">grid_4x4</span>
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">Kertas Graf A4 Presisi</span>
                                        <span class="font-body-sm text-body-sm text-text-tertiary">Eceran Tambahan Laboratorium</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md text-right font-medium text-text-secondary tabular-nums">Rp 500 / lbr</td>
                            <td class="px-space-lg py-space-md text-right font-semibold text-text-primary tabular-nums">300 lbr</td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-success">Rp 100.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">200 lembar</div>
                            </td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-warning">Rp 50.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">100 lembar</div>
                            </td>
                            <td class="px-space-xl py-space-md text-right font-extrabold text-headline-sm text-text-primary tabular-nums">Rp 150.000</td>
                        </tr>
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <div class="flex items-center gap-space-md">
                                    <div class="w-10 h-10 rounded-xl bg-accent-cream flex items-center justify-center text-amber-700 shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">description</span>
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">Kertas Kop Himpunan A4 Resmi</span>
                                        <span class="font-body-sm text-body-sm text-text-tertiary">Modul &amp; Laporan Teori</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md text-right font-medium text-text-secondary tabular-nums">Rp 300 / lbr</td>
                            <td class="px-space-lg py-space-md text-right font-semibold text-text-primary tabular-nums">500 lbr</td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-success">Rp 105.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">350 lembar</div>
                            </td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-warning">Rp 45.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">150 lembar</div>
                            </td>
                            <td class="px-space-xl py-space-md text-right font-extrabold text-headline-sm text-text-primary tabular-nums">Rp 150.000</td>
                        </tr>
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <div class="flex items-center gap-space-md">
                                    <div class="w-10 h-10 rounded-xl bg-status-warning/10 flex items-center justify-center text-amber-600 shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">badge</span>
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">Kartu Kendali &amp; Asistensi Kuning</span>
                                        <span class="font-body-sm text-body-sm text-text-tertiary">Briefing &amp; Absensi Fisik</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md text-right font-medium text-text-secondary tabular-nums">Rp 1.000 / lbr</td>
                            <td class="px-space-lg py-space-md text-right font-semibold text-text-primary tabular-nums">100 lbr</td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-success">Rp 80.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">80 lembar</div>
                            </td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-warning">Rp 20.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">20 lembar</div>
                            </td>
                            <td class="px-space-xl py-space-md text-right font-extrabold text-headline-sm text-text-primary tabular-nums">Rp 100.000</td>
                        </tr>
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-space-xl py-space-md">
                                <div class="flex items-center gap-space-md">
                                    <div class="w-10 h-10 rounded-xl bg-brand-subtle flex items-center justify-center text-brand-accent shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">folder_special</span>
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">Map Kancing Plastik Lab Himpunan</span>
                                        <span class="font-body-sm text-body-sm text-text-tertiary">Pelindung Berkas Biru</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-space-lg py-space-md text-right font-medium text-text-secondary tabular-nums">Rp 5.000 / pcs</td>
                            <td class="px-space-lg py-space-md text-right font-semibold text-text-primary tabular-nums">40 pcs</td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-success">Rp 115.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">23 pcs</div>
                            </td>
                            <td class="px-space-lg py-space-md text-right tabular-nums">
                                <div class="font-semibold text-status-warning">Rp 85.000</div>
                                <div class="font-body-sm text-body-sm text-text-tertiary">17 pcs</div>
                            </td>
                            <td class="px-space-xl py-space-md text-right font-extrabold text-headline-sm text-text-primary tabular-nums">Rp 200.000</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-surface-container-low border-t-2 border-border-default">
                            <td class="px-space-xl py-space-md font-extrabold text-label-md uppercase tracking-wider text-text-primary text-right" colspan="3">Total Keseluruhan (Sesi Aktif)</td>
                            <td class="px-space-lg py-space-md text-right font-extrabold text-headline-sm text-status-success tabular-nums">Rp 1.500.000</td>
                            <td class="px-space-lg py-space-md text-right font-extrabold text-headline-sm text-status-warning tabular-nums">Rp 900.000</td>
                            <td class="px-space-xl py-space-md text-right font-extrabold text-headline-md text-text-primary tabular-nums">Rp 2.400.000</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="p-space-lg bg-surface-container-low/40 flex items-center justify-between">
                <span class="font-body-sm text-body-sm text-text-secondary">Menampilkan 5 kategori dari total 5 item</span>
            </div>
        </section>
    </div>
@endsection