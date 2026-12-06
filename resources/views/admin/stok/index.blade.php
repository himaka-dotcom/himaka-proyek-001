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
                        class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md transition-all duration-150 shadow-sm shadow-text-primary/5 cursor-not-allowed opacity-60"
                        disabled type="button">
                        <span class="material-symbols-outlined text-[18px] text-text-secondary">file_download</span>
                        <span>Ekspor Laporan Stok (XLS)</span>
                    </button>
                    <button
                        class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md transition-all duration-150 shadow-sm shadow-text-primary/20 cursor-not-allowed opacity-60"
                        disabled type="button">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                        <span>Tambah Jenis Kertas</span>
                    </button>
                </div>
            </header>
            <!-- Notifikasi hasil aksi -->
            @if (session('status'))
                <div
                    class="px-space-lg py-space-md rounded-2xl bg-status-success/10 text-status-success font-label-md text-label-md">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div
                    class="px-space-lg py-space-md rounded-2xl bg-status-danger/10 text-status-danger font-label-md text-label-md">
                    {{ $errors->first() }}
                </div>
            @endif
            <!-- Top KPI Bento Row -->
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
                <!-- KPI 1: Kebutuhan Cetak (Pastel Cream) -->
                <div
                    class="bg-accent-cream rounded-2xl p-space-xl flex flex-col justify-between relative overflow-hidden group">
                    <div class="flex items-start justify-between">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total
                            Kebutuhan Cetak</span>
                        <div class="w-9 h-9 rounded-full bg-surface/70 flex items-center justify-center text-text-primary">
                            <span class="material-symbols-outlined text-[20px]">print</span>
                        </div>
                    </div>
                    <div class="my-space-md">
                        <div class="flex items-baseline gap-space-xs">
                            <span
                                class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">{{ number_format($kpi['needed'], 0, ',', '.') }}</span>
                            <span class="font-label-md text-label-md text-text-secondary">unit</span>
                        </div>
                        <span class="font-body-sm text-body-sm text-text-secondary">Dari {{ $kpi['activeOrders'] }} pesanan aktif praktikum</span>
                    </div>
                    <div>
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-warning/15 text-text-primary font-label-xs text-label-xs font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span>
                            {{ $kpi['queueOrders'] }} Antrean Belum Cetak
                        </span>
                    </div>
                </div>
                <!-- KPI 2: Defisit Kritis (Pastel Sky) -->
                <div
                    class="bg-accent-sky rounded-2xl p-space-xl flex flex-col justify-between relative overflow-hidden group">
                    <div class="flex items-start justify-between">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Defisit
                            Kertas Kritis</span>
                        <div class="w-9 h-9 rounded-full bg-surface/70 flex items-center justify-center text-status-danger">
                            <span class="material-symbols-outlined text-[20px]">warning</span>
                        </div>
                    </div>
                    <div class="my-space-md">
                        <div class="flex items-baseline gap-space-xs">
                            <span
                                class="font-display-kpi text-display-kpi text-status-danger tabular-nums tracking-tight">-{{ number_format($kpi['deficit'], 0, ',', '.') }}</span>
                            <span class="font-label-md text-label-md text-status-danger">unit</span>
                        </div>
                        <span class="font-body-sm text-body-sm text-text-secondary">Berdampak pada {{ $kpi['deficitTypes'] }} jenis kertas</span>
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
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total
                            Master Kertas</span>
                        <div class="w-9 h-9 rounded-full bg-surface/70 flex items-center justify-center text-brand-accent">
                            <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                        </div>
                    </div>
                    <div class="my-space-md">
                        <div class="flex items-baseline gap-space-xs">
                            <span
                                class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">{{ $kpi['totalTypes'] }}</span>
                            <span class="font-label-md text-label-md text-text-secondary">Katalog Kertas</span>
                        </div>
                        <span class="font-body-sm text-body-sm text-text-secondary">{{ $kpi['activeTypes'] }} Aktif di formulir online mahasiswa</span>
                    </div>
                    <div>
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface/80 text-text-primary font-label-xs text-label-xs font-medium">
                            <span class="material-symbols-outlined text-[14px] text-status-success">check_circle</span>
                            Form Sinkron Otomatis
                        </span>
                    </div>
                </div>
                <!-- KPI 4: Nilai Inventaris Sekre (White Bento with Accent Ring) -->
                <div
                    class="bg-surface rounded-2xl p-space-xl flex flex-col justify-between shadow-[0_1px_2px_rgba(17,24,39,0.04),0_2px_8px_rgba(17,24,39,0.04)]">
                    <div class="flex items-start justify-between">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Nilai
                            Inventaris Sekre</span>
                        <div
                            class="w-9 h-9 rounded-full bg-surface-container-low flex items-center justify-center text-text-primary">
                            <span class="material-symbols-outlined text-[20px]">payments</span>
                        </div>
                    </div>
                    <div class="my-space-md">
                        <div class="flex items-baseline gap-space-xs">
                            <span class="font-display-kpi text-display-kpi text-text-primary tabular-nums tracking-tight">Rp {{ number_format($kpi['inventoryValue'], 0, ',', '.') }}</span>
                        </div>
                        <span class="font-body-sm text-body-sm text-text-secondary">Estimasi modal kertas &amp; map aktif</span>
                    </div>
                    <div>
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-low text-text-secondary font-label-xs text-label-xs font-medium">
                            <span class="material-symbols-outlined text-[14px]">history</span>
                            Audit: {{ $kpi['lastAudit'] }}
                        </span>
                    </div>
                </div>
            </section>
            <!-- Tabel Manajemen Master Jenis Kertas & Stok -->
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
                </div>
                <!-- Responsive Table Container -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-surface-container-low text-text-secondary font-label-md text-label-md h-11">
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
                            @forelse ($paperTypes as $paperType)
                                <tr class="hover:bg-surface-container-low/40 transition-colors {{ $paperType->is_active ? '' : 'opacity-75' }}">
                                    <td class="px-space-md text-center">
                                        <input class="w-4 h-4 rounded accent-brand-accent" type="checkbox" disabled>
                                    </td>
                                    <td class="px-space-md py-space-md">
                                        <div class="flex items-center gap-space-md">
                                            <div class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-text-primary shrink-0">
                                                <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                                            </div>
                                            <div class="flex flex-col min-w-0">
                                                <span class="font-headline-sm text-headline-sm text-text-primary leading-snug">{{ $paperType->name }}</span>
                                                <span class="font-body-sm text-body-sm text-text-tertiary">{{ $paperType->specification ?? $paperType->code }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-space-md py-space-md">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-text-primary font-label-xs text-label-xs">{{ $paperType->course }}</span>
                                    </td>
                                    <td class="px-space-md py-space-md text-right font-medium text-text-primary tabular-nums">
                                        Rp {{ number_format((float) $paperType->price, 0, ',', '.') }}
                                        <span class="font-label-xs text-label-xs text-text-tertiary">/ {{ $paperType->unit }}</span>
                                    </td>
                                    <td class="px-space-md py-space-md text-center">
                                        @if ($paperType->is_low_stock)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/10 text-status-danger font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-danger"></span>
                                                {{ $paperType->stock }} {{ $paperType->unit }} (Menipis)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                                {{ $paperType->stock }} {{ $paperType->unit }} (Aman)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-space-md py-space-md text-center font-semibold text-text-primary tabular-nums">
                                        {{ (int) $paperType->needed }} {{ $paperType->unit }}
                                    </td>
                                    <td class="px-space-md py-space-md text-center">
                                        @if ($paperType->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-highest text-text-secondary font-label-xs text-label-xs font-semibold">Non-aktif</span>
                                        @endif
                                    </td>
                                    <td class="px-space-lg py-space-md text-right">
                                        @if (auth()->user()->role->canManageOperations())
                                            <button class="p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                data-stock-action data-id="{{ $paperType->id }}" data-name="{{ $paperType->name }}"
                                                data-stock="{{ $paperType->stock }}" data-needed="{{ (int) $paperType->needed }}"
                                                title="Sesuaikan Stok" type="button">
                                                <span class="material-symbols-outlined text-[18px]">tune</span>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-space-lg py-space-lg text-center text-text-secondary" colspan="8">Belum ada jenis kertas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <!-- Table Footer Summary -->
                <div
                    class="px-space-lg py-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-sm text-label-sm text-text-secondary">
                    <span>Menampilkan {{ $paperTypes->count() }} dari {{ $kpi['totalTypes'] }} master kertas praktikum</span>
                </div>
            </section>
        </div>
        <!-- Slide-Over Modal Penyesuaian Stok Manual -->
        <div aria-labelledby="slide-over-title" aria-modal="true" class="fixed inset-0 z-50 overflow-hidden hidden"
            id="stockModal" role="dialog">
            <!-- Backdrop Blur -->
            <div class="fixed inset-0 bg-text-primary/40 backdrop-blur-sm transition-opacity" onclick="closeStockModal()">
            </div>
            <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
                <form class="w-screen max-w-md bg-surface shadow-2xl flex flex-col justify-between" id="stockAdjustForm"
                    method="POST" action="{{ route('stok.adjust') }}">
                    @csrf
                    <input id="modalPaperTypeId" name="paper_type_id" type="hidden" value="{{ old('paper_type_id') }}">
                    <!-- Modal Top Bar -->
                    <div class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between">
                        <div class="flex items-center gap-space-sm">
                            <div
                                class="w-9 h-9 rounded-full bg-text-primary text-surface flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">tune</span>
                            </div>
                            <div>
                                <h3 class="font-headline-sm text-headline-sm text-text-primary" id="slide-over-title">
                                    Penyesuaian Stok Manual</h3>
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
                            <span class="font-headline-sm text-headline-sm text-text-primary" id="modalItemName">Pilih item dari tabel</span>
                            <div class="flex items-center gap-space-lg mt-space-xs font-body-sm text-body-sm">
                                <span>Stok Saat Ini: <strong class="text-text-primary font-semibold tabular-nums"
                                        id="modalCurrentStock">0</strong> unit</span>
                                <span>Beban Cetak: <strong class="text-status-danger font-semibold tabular-nums"
                                        id="modalNeededStock">0</strong> unit</span>
                            </div>
                        </div>
                        <!-- Radio Tipe Perubahan -->
                        <div class="flex flex-col gap-space-xs">
                            <label class="font-label-sm text-label-sm text-text-primary font-semibold">Tipe
                                Penyesuaian</label>
                            <div class="grid grid-cols-1 gap-space-sm">
                                <label
                                    class="flex items-start gap-space-sm p-space-md rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high transition-colors">
                                    <input @checked(old('type', 'restock') === 'restock')
                                        class="mt-0.5 text-brand-accent focus:ring-0 accent-text-primary"
                                        name="type" value="restock" onchange="calculatePreview()" type="radio">
                                    <div class="flex flex-col">
                                        <span class="font-label-md text-label-md text-text-primary font-semibold">Tambah
                                            Stok Masuk (Restok Baru)</span>
                                        <span class="font-body-sm text-body-sm text-text-secondary">Barang baru
                                            datang dari percetakan kampus atau vendor luar.</span>
                                    </div>
                                </label>
                                <label
                                    class="flex items-start gap-space-sm p-space-md rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high transition-colors">
                                    <input @checked(old('type') === 'opname')
                                        class="mt-0.5 text-brand-accent focus:ring-0 accent-text-primary"
                                        name="type" value="opname" onchange="calculatePreview()" type="radio">
                                    <div class="flex flex-col">
                                        <span class="font-label-md text-label-md text-text-primary font-semibold">Koreksi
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
                                    id="adjustmentAmount" min="0" name="amount" oninput="calculatePreview()"
                                    placeholder="0" type="number" value="{{ old('amount') }}">
                                <span
                                    class="absolute right-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">unit</span>
                            </div>
                        </div>
                        <!-- Keterangan / Sumber Restok -->
                        <div class="flex flex-col gap-space-xs">
                            <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                                for="adjustmentNotes">Keterangan / Sumber Dokumen</label>
                            <textarea
                                class="w-full p-space-md rounded-xl bg-surface-container-low font-body-md text-body-md text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface shadow-inner"
                                id="adjustmentNotes" maxlength="255" name="note" placeholder="Contoh: Pembelian baru dari percetakan kampus D.102 (Nota #7781)"
                                rows="3">{{ old('note') }}</textarea>
                        </div>
                        <!-- Real-Time Calculation Preview Card -->
                        <div class="p-space-lg rounded-2xl bg-accent-lavender/60 flex flex-col gap-space-sm">
                            <div class="flex items-center gap-space-xs text-brand-accent">
                                <span class="material-symbols-outlined text-[18px]">calculate</span>
                                <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider">Pratinjau
                                    Dampak Stok</span>
                            </div>
                            <div class="flex items-center justify-between pt-space-xs">
                                <div class="flex flex-col">
                                    <span class="font-label-xs text-label-xs text-text-secondary">Stok
                                        Sebelum</span>
                                    <span class="font-headline-sm text-headline-sm text-text-primary tabular-nums"
                                        id="previewBefore">0 unit</span>
                                </div>
                                <span class="material-symbols-outlined text-[20px] text-brand-accent">arrow_forward</span>
                                <div class="flex flex-col text-right">
                                    <span class="font-label-xs text-label-xs text-text-secondary">Stok
                                        Sesudah</span>
                                    <span
                                        class="font-headline-sm text-headline-sm text-status-success font-bold tabular-nums"
                                        id="previewAfter">0 unit</span>
                                </div>
                            </div>
                            <div class="mt-space-xs pt-space-xs">
                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold"
                                    id="previewStatus">
                                    <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                    Menunggu perhitungan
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
                            type="submit">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            <span>Simpan Perubahan Stok</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endsection

    @push('scripts')
        <script>
            const stockModal = document.getElementById('stockModal');
            const amountInput = document.getElementById('adjustmentAmount');
            let activeCurrentStock = 0;
            let activeNeededStock = 0;

            function openStockModal(data) {
                activeCurrentStock = Number(data.stock) || 0;
                activeNeededStock = Number(data.needed) || 0;

                document.getElementById('modalPaperTypeId').value = data.id;
                document.getElementById('modalItemName').innerText = data.name;
                document.getElementById('modalCurrentStock').innerText = activeCurrentStock;
                document.getElementById('modalNeededStock').innerText = activeNeededStock;
                document.getElementById('previewBefore').innerText = activeCurrentStock + ' unit';

                amountInput.value = '';
                calculatePreview();
                stockModal.classList.remove('hidden');
            }

            function closeStockModal() {
                stockModal.classList.add('hidden');
            }

            function calculatePreview() {
                const type = document.querySelector('input[name="type"]:checked')?.value ?? 'restock';
                const amount = parseInt(amountInput.value, 10) || 0;
                const afterStock = type === 'restock' ? activeCurrentStock + amount : amount;
                const diff = afterStock - activeNeededStock;

                document.getElementById('previewAfter').innerText = afterStock + ' unit';

                const statusBox = document.getElementById('previewStatus');

                if (diff >= 0) {
                    statusBox.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold';
                    statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">check_circle</span> Kebutuhan ' +
                        activeNeededStock + ' unit terpenuhi (Surplus +' + diff + ' unit)';
                } else {
                    statusBox.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/15 text-status-danger font-label-xs text-label-xs font-semibold';
                    statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">warning</span> Masih defisit ' +
                        Math.abs(diff) + ' unit terhadap antrean cetak';
                }
            }

            document.querySelectorAll('[data-stock-action]').forEach((button) => {
                button.addEventListener('click', () => openStockModal(button.dataset));
            });

            @if ($errors->any() && old('paper_type_id'))
                @php($oldPaper = $paperTypes->firstWhere('id', (int) old('paper_type_id')))
                openStockModal({
                    id: @js((string) old('paper_type_id')),
                    name: @js($oldPaper?->name ?? ''),
                    stock: @js((string) ($oldPaper?->stock ?? 0)),
                    needed: @js((string) ($oldPaper?->needed ?? 0)),
                });
                amountInput.value = @js(old('amount', ''));
                document.getElementById('adjustmentNotes').value = @js(old('note', ''));
                calculatePreview();
            @endif
        </script>
    @endpush
