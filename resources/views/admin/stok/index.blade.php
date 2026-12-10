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
                        type="button">
                        <span class="material-symbols-outlined text-[18px] text-text-secondary">file_download</span>
                        <span>Ekspor Laporan Stok (XLS)</span>
                    </button>
                    @if (auth()->user()->role->canManageOperations())
                        <button
                            aria-controls="addPaperTypeModal"
                            class="inline-flex items-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md transition-all duration-150 shadow-sm shadow-text-primary/20"
                            onclick="openAddPaperTypeModal()" type="button">
                            <span class="material-symbols-outlined text-[18px]">add</span>
                            <span>Tambah Produk</span>
                        </button>
                    @endif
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
                        <span class="font-body-sm text-body-sm text-text-secondary">Dari {{ $kpi['activeOrders'] }} pesanan
                            aktif praktikum</span>
                    </div>
                    <div>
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
                        <span class="font-body-sm text-body-sm text-text-secondary">Berdampak pada
                            {{ $kpi['deficitTypes'] }} jenis kertas</span>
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
                        <span class="font-body-sm text-body-sm text-text-secondary">Estimasi modal kertas &amp; map
                            aktif</span>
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
                            <h3 class="font-headline-sm text-headline-sm text-text-primary">Master Stok Barang</h3>
                        </div>
                    </div>
                </div>
                <!-- Responsive Table Container -->
                <div class="overflow-x-auto bg-surface">
                    <table class="w-full min-w-[820px] border-collapse">
                        <thead>
                            <tr
                                class="bg-surface-container-low text-text-secondary font-label-md text-label-md h-11 align-middle">
                                <th class="w-12 px-3 text-center align-middle whitespace-nowrap">
                                    <input
                                        class="w-4 h-4 rounded text-brand-accent focus:ring-0 cursor-pointer accent-brand-accent align-middle"
                                        type="checkbox">
                                </th>
                                <th
                                    class="max-w-[260px] px-4 font-semibold text-text-secondary text-left align-middle whitespace-nowrap">
                                    Nama Kertas &amp; Spesifikasi
                                </th>
                                <th
                                    class="px-3 font-semibold text-text-secondary text-center align-middle whitespace-nowrap">
                                    Jenis
                                </th>
                                <th
                                    class="px-3 font-semibold text-text-secondary text-center align-middle whitespace-nowrap">
                                    Harga
                                </th>
                                <th
                                    class="px-3 font-semibold text-text-secondary text-center align-middle whitespace-nowrap">
                                    Stok
                                </th>
                                <th
                                    class="px-3 font-semibold text-text-secondary text-center align-middle whitespace-nowrap">
                                    Perlu Di Cetak
                                </th>
                                <th
                                    class="px-3 font-semibold text-text-secondary text-center align-middle whitespace-nowrap">
                                    Status
                                </th>
                                <th
                                    class="px-4 font-semibold text-text-secondary text-center align-middle whitespace-nowrap">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle font-body-lg text-body-lg">
                            @forelse ($paperTypes as $paperType)
                                <tr
                                    class="hover:bg-surface-container-low/40 transition-colors align-middle {{ $paperType->is_active ? '' : 'opacity-75' }}">
                                    <td class="w-12 px-3 py-3 text-center align-middle whitespace-nowrap">
                                        <input class="w-4 h-4 rounded accent-brand-accent align-middle" type="checkbox"
                                            disabled>
                                    </td>
                                    <td class="max-w-[260px] px-4 py-3 text-left align-middle">
                                        <div class="flex items-center gap-3">
                                            @if ($paperType->image_path)
                                                <img alt="Foto {{ $paperType->name }}"
                                                    class="w-10 h-10 rounded-xl object-cover shrink-0"
                                                    src="{{ Storage::disk('public')->url($paperType->image_path) }}">
                                            @else
                                                <div
                                                    class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-text-primary shrink-0">
                                                    <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                                                </div>
                                            @endif
                                            <div class="flex flex-col">
                                                <span
                                                    class="font-headline-sm text-headline-sm text-text-primary leading-snug break-words">{{ $paperType->name }}</span>
                                                <span
                                                    class="font-body-sm text-body-sm text-text-tertiary break-words">{{ $paperType->specification ?? $paperType->code }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-center align-middle text-text-primary">
                                        {{ $paperType->course }}
                                    </td>
                                    <td
                                        class="px-3 py-3 text-center align-middle font-medium text-text-primary tabular-nums whitespace-nowrap">
                                        Rp {{ number_format((float) $paperType->price, 0, ',', '.') }}
                                        <span class="font-label-xs text-label-xs text-text-tertiary">/
                                            {{ $paperType->unit }}</span>
                                    </td>
                                    <td
                                        class="px-3 py-3 text-center align-middle font-bold text-text-primary tabular-nums whitespace-nowrap">
                                        {{ $paperType->stock }} {{ $paperType->unit }}{{ $paperType->is_low_stock ? ' (Menipis)' : '' }}
                                    </td>
                                    <td
                                        class="px-3 py-3 text-center align-middle font-semibold text-text-primary tabular-nums whitespace-nowrap">
                                        {{ (int) $paperType->needed }} {{ $paperType->unit }}
                                    </td>
                                    <td class="px-3 py-3 text-center align-middle whitespace-nowrap">
                                        @if ($paperType->is_active)
                                            <span
                                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold whitespace-nowrap">Aktif</span>
                                        @else
                                            <span
                                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-highest text-text-secondary font-label-xs text-label-xs font-semibold whitespace-nowrap">Non-aktif</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center align-middle whitespace-nowrap">
                                        @if (auth()->user()->role->canManageOperations())
                                            <button
                                                class="inline-flex items-center justify-center p-2 rounded-full text-text-secondary hover:text-text-primary hover:bg-surface-container-high transition-colors"
                                                data-stock-action data-id="{{ $paperType->id }}"
                                                data-name="{{ $paperType->name }}" data-stock="{{ $paperType->stock }}"
                                                data-needed="{{ (int) $paperType->needed }}"
                                                data-price="{{ $paperType->price }}"
                                                data-active="{{ $paperType->is_active ? '1' : '0' }}"
                                                data-image="{{ $paperType->image_path ? Storage::disk('public')->url($paperType->image_path) : '' }}"
                                                title="Sesuaikan Stok" type="button">
                                                <span class="material-symbols-outlined text-[18px]">tune</span>
                                            </button>
                                            <form
                                                action="{{ route('stok.paper-types.destroy', $paperType) }}"
                                                class="inline-flex"
                                                data-confirm="{{ 'Hapus produk '.$paperType->name.'? Jika memiliki riwayat pesanan/stok atau stok tersisa, sistem akan menolak.' }}"
                                                method="POST"
                                                onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    aria-label="Hapus produk {{ $paperType->name }}"
                                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-full text-status-danger hover:bg-surface-container-high transition-colors"
                                                    title="Hapus Produk"
                                                    type="submit">
                                                    <span aria-hidden="true"
                                                        class="material-symbols-outlined text-[18px]">delete</span>
                                                    <span class="font-label-xs text-label-xs">Hapus</span>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-4 py-6 text-center align-middle text-text-secondary" colspan="8">
                                        Belum ada jenis kertas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <!-- Table Footer Summary -->
                <div
                    class="px-space-lg py-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-sm text-label-sm text-text-secondary">
                    <span>Menampilkan {{ $paperTypes->count() }} dari {{ $kpi['totalTypes'] }} master kertas
                        praktikum</span>
                </div>
            </section>
        </div>
        @include('admin.stok.modals')

    @endsection

    @push('scripts')
        <script>
            const stockModal = document.getElementById('stockModal');
            const amountInput = document.getElementById('adjustmentAmount');
            const priceInput = document.getElementById('paperTypePrice');
            let activeCurrentStock = 0;
            let activeNeededStock = 0;

            // Harga ditampilkan dengan pemisah ribuan (titik); desimal wajib koma saat mengetik,
            // dikirim ulang sebagai angka biasa ("15000.50") karena validasi server numeric.
            function priceToDisplay(raw) {
                const [int, dec] = String(raw).split('.');
                const fraction = dec ? dec.replace(/0+$/, '') : '';
                return int.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (fraction ? ',' + fraction : '');
            }

            function formatPrice(input) {
                const [int, ...dec] = input.value.replace(/[^\d,]/g, '').split(',');
                input.value = int.replace(/\B(?=(\d{3})+(?!\d))/g, '.') +
                    (dec.length ? ',' + dec.join('').slice(0, 2) : '');
            }

            // Shortcut: kursor selalu lompat ke akhir saat mengetik di tengah; naikkan ke
            // masked-input library bila user sering mengedit bagian tengah angka.
            document.getElementById('stockAdjustForm').addEventListener('submit', function() {
                priceInput.value = priceInput.value.replace(/\./g, '').replace(',', '.');
            });

            function openStockModal(data) {
                activeCurrentStock = Number(data.stock) || 0;
                activeNeededStock = Number(data.needed) || 0;

                document.getElementById('modalPaperTypeId').value = data.id;
                document.getElementById('modalItemName').innerText = data.name;
                document.getElementById('modalCurrentStock').innerText = activeCurrentStock;
                document.getElementById('modalNeededStock').innerText = activeNeededStock;
                document.getElementById('previewBefore').innerText = activeCurrentStock + ' unit';
                priceInput.value = priceToDisplay(data.price ?? '');
                document.getElementById('paperTypeActive').checked =
                    String(data.active ?? '1') === '1' || data.active === true;

                const paperTypeImage = document.getElementById('paperTypeImage');
                if (paperTypeImage) paperTypeImage.value = '';

                const currentImage = document.getElementById('paperTypeImageCurrent');
                if (currentImage) {
                    currentImage.src = data.image ?? '';
                    currentImage.alt = data.name ?? '';
                    currentImage.classList.toggle('hidden', !data.image);
                }

                amountInput.value = '';
                calculatePreview();
                stockModal.classList.remove('hidden');
                stockModal.classList.add('flex');
            }

            function closeStockModal() {
                stockModal.classList.add('hidden');
                stockModal.classList.remove('flex');
            }

            function openAddPaperTypeModal(reset = true) {
                const addPaperTypeModal = document.getElementById('addPaperTypeModal');
                const addPaperTypeForm = document.getElementById('addPaperTypeForm');

                if (reset) {
                    addPaperTypeForm.reset();
                }

                addPaperTypeModal.classList.remove('hidden');
                addPaperTypeModal.classList.add('flex');
            }

            function closeAddPaperTypeModal() {
                const addPaperTypeModal = document.getElementById('addPaperTypeModal');

                addPaperTypeModal.classList.add('hidden');
                addPaperTypeModal.classList.remove('flex');
            }

            function calculatePreview() {
                const type = document.querySelector('input[name="type"]:checked')?.value ?? 'restock';
                const amount = parseInt(amountInput.value, 10) || 0;
                const afterStock = type === 'restock' ? activeCurrentStock + amount : amount;
                const diff = afterStock - activeNeededStock;

                document.getElementById('previewAfter').innerText = afterStock + ' unit';

                const statusBox = document.getElementById('previewStatus');

                if (diff >= 0) {
                    statusBox.className =
                        'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success/15 text-status-success font-label-xs text-label-xs font-semibold';
                    statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">check_circle</span> Kebutuhan ' +
                        activeNeededStock + ' unit terpenuhi (Surplus +' + diff + ' unit)';
                } else {
                    statusBox.className =
                        'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-danger/15 text-status-danger font-label-xs text-label-xs font-semibold';
                    statusBox.innerHTML = '<span class="material-symbols-outlined text-[14px]">warning</span> Masih defisit ' +
                        Math.abs(diff) + ' unit terhadap antrean cetak';
                }
            }

            document.querySelectorAll('[data-stock-action]').forEach((button) => {
                button.addEventListener('click', () => openStockModal(button.dataset));
            });

            @if (session()->has('_old_input.paper_type_id'))
                @php($oldPaper = $paperTypes->firstWhere('id', (int) old('paper_type_id')))
                openStockModal({
                    id: @js((string) old('paper_type_id')),
                    name: @js($oldPaper?->name ?? ''),
                    stock: @js((string) ($oldPaper?->stock ?? 0)),
                    needed: @js((string) ($oldPaper?->needed ?? 0)),
                    price: @js(old('price', $oldPaper?->price ?? '')),
                    active: @js(old('is_active', $oldPaper?->is_active ? '1' : '0') ? '1' : '0'),
                });
                amountInput.value = @js(old('amount', ''));
                document.getElementById('adjustmentNotes').value = @js(old('note', ''));
                calculatePreview();
            @endif

            @if (session()->exists('_old_input.name'))
                openAddPaperTypeModal(false);
            @endif
        </script>
    @endpush
