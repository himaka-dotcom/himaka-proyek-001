@extends('layouts.dashboard')

@section('title', 'Stok Barang — HIMAKA Logistik')

@section('content')
    @php($canManage = auth()->user()->role->canManageOperations())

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
                    @if ($canManage)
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
                    <ul class="list-disc pl-5 flex flex-col gap-1">
                        @foreach ($errors->messages() as $field => $messages)
                            @php($rowPaper = preg_match('/^rows\.(\d+)\./', $field, $match) ? $paperTypes->get((int) $match[1]) : null)
                            @foreach ($messages as $message)
                                <li>
                                    @if ($rowPaper)
                                        <span class="font-semibold">Baris {{ (int) $match[1] + 1 }} ({{ $rowPaper->name }}):</span>
                                    @endif
                                    {{ $message }}
                                </li>
                            @endforeach
                        @endforeach
                    </ul>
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
                @if ($canManage)
                    <form id="stockBatchForm" method="POST" action="{{ route('stok.paper-types.batch-update') }}"
                        enctype="multipart/form-data">
                        @csrf
                @endif
                <!-- Responsive Table Container -->
                <div class="overflow-x-auto bg-surface">
                    <table class="w-full min-w-[1100px] border-collapse">
                        <thead>
                            <tr
                                class="bg-surface-container-low text-text-secondary font-label-md text-label-md h-11 align-middle">
                                <th
                                    class="max-w-[320px] px-4 font-semibold text-text-secondary text-left align-middle whitespace-nowrap">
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
                                @if ($canManage)
                                    <th
                                        class="px-4 font-semibold text-text-secondary text-center align-middle whitespace-nowrap">
                                        Aksi
                                    </th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle font-body-lg text-body-lg">
                            @forelse ($paperTypes as $paperType)
                                <tr
                                    class="hover:bg-surface-container-low/40 transition-colors align-middle {{ $paperType->is_active ? '' : 'opacity-75' }}">
                                    <td class="max-w-[320px] px-4 py-3 text-left align-top">
                                        <div class="flex items-start gap-3">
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
                                            <div class="flex flex-col gap-1 min-w-0 flex-1">
                                                <input name="rows[{{ $loop->index }}][id]" type="hidden"
                                                    value="{{ old("rows.{$loop->index}.id", $paperType->id) }}">
                                                <input
                                                    class="w-full h-9 px-space-sm rounded-lg bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner disabled:bg-transparent disabled:shadow-none disabled:ring-0 disabled:opacity-100"
                                                    maxlength="255" name="rows[{{ $loop->index }}][name]"
                                                    placeholder="Nama produk" required type="text"
                                                    value="{{ old("rows.{$loop->index}.name", $paperType->name) }}" @disabled(! $canManage)>
                                                <input
                                                    class="w-full h-8 px-space-sm rounded-lg bg-surface-container-low font-body-sm text-body-sm text-text-tertiary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner disabled:bg-transparent disabled:shadow-none disabled:ring-0 disabled:opacity-100"
                                                    maxlength="255" name="rows[{{ $loop->index }}][specification]"
                                                    placeholder="Spesifikasi (opsional)" type="text"
                                                    value="{{ old("rows.{$loop->index}.specification", $paperType->specification) }}" @disabled(! $canManage)>
                                                @if ($canManage)
                                                    <input accept="image/jpeg,image/png,image/webp"
                                                        aria-label="Ganti gambar {{ $paperType->name }}"
                                                        class="w-full font-label-xs text-label-xs text-text-secondary file:mr-2 file:px-2 file:py-1 file:rounded-full file:border-0 file:bg-surface-container-high file:text-text-primary file:font-label-xs file:text-label-xs hover:file:bg-surface-container-highest"
                                                        name="rows[{{ $loop->index }}][image]" type="file">
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-center align-middle">
                                        <input
                                            class="w-full min-w-[120px] h-9 px-space-sm rounded-lg bg-surface-container-low font-body-sm text-body-sm text-text-primary text-center focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner disabled:bg-transparent disabled:shadow-none disabled:ring-0 disabled:opacity-100"
                                            maxlength="255" name="rows[{{ $loop->index }}][course]" required
                                            type="text" value="{{ old("rows.{$loop->index}.course", $paperType->course) }}" @disabled(! $canManage)>
                                    </td>
                                    <td class="px-3 py-3 text-center align-middle whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1">
                                            <span class="font-label-xs text-label-xs text-text-tertiary">Rp</span>
                                            <input
                                                class="w-24 h-9 px-space-sm rounded-lg bg-surface-container-low font-body-sm text-body-sm text-text-primary text-right tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner disabled:bg-transparent disabled:shadow-none disabled:ring-0 disabled:opacity-100"
                                                max="99999999.99" min="0" name="rows[{{ $loop->index }}][price]"
                                                required step="0.01" type="number"
                                                value="{{ old("rows.{$loop->index}.price", $paperType->price) }}" @disabled(! $canManage)>
                                        </div>
                                        <div class="mt-1 flex items-center justify-center gap-1">
                                            <span class="font-label-xs text-label-xs text-text-tertiary">/</span>
                                            <input
                                                class="w-16 h-7 px-1 rounded-lg bg-surface-container-low font-label-xs text-label-xs text-text-secondary text-center focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner disabled:bg-transparent disabled:shadow-none disabled:ring-0 disabled:opacity-100"
                                                maxlength="20" name="rows[{{ $loop->index }}][unit]" required
                                                type="text" value="{{ old("rows.{$loop->index}.unit", $paperType->unit) }}" @disabled(! $canManage)>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-center align-middle whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1">
                                            <input
                                                class="w-20 h-9 px-space-sm rounded-lg bg-surface-container-low font-body-sm text-body-sm font-bold text-text-primary text-center tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner disabled:bg-transparent disabled:shadow-none disabled:ring-0 disabled:opacity-100"
                                                max="4294967295" min="0" name="rows[{{ $loop->index }}][stock]"
                                                required type="number"
                                                value="{{ old("rows.{$loop->index}.stock", $paperType->stock) }}" @disabled(! $canManage)>
                                            <span class="font-label-xs text-label-xs text-text-tertiary">{{ $paperType->unit }}</span>
                                        </div>
                                        <input name="rows[{{ $loop->index }}][stock_before]" type="hidden"
                                            value="{{ old("rows.{$loop->index}.stock_before", $paperType->stock) }}">
                                        @if ($paperType->is_low_stock)
                                            <span class="font-label-xs text-label-xs font-semibold text-status-danger">(Menipis)</span>
                                        @endif
                                    </td>
                                    <td
                                        class="px-3 py-3 text-center align-middle font-semibold text-text-primary tabular-nums whitespace-nowrap">
                                        {{ (int) $paperType->needed }} {{ $paperType->unit }}
                                    </td>
                                    <td class="px-3 py-3 text-center align-middle whitespace-nowrap">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input name="rows[{{ $loop->index }}][is_active]" type="hidden" value="0" @disabled(! $canManage)>
                                            <input
                                                class="w-4 h-4 rounded accent-brand-accent cursor-pointer disabled:cursor-default"
                                                name="rows[{{ $loop->index }}][is_active]" type="checkbox" value="1"
                                                @checked(old("rows.{$loop->index}.is_active", $paperType->is_active)) @disabled(! $canManage)>
                                            <span class="font-label-xs text-label-xs text-text-secondary">Aktif</span>
                                        </label>
                                    </td>
                                    @if ($canManage)
                                        <td class="px-4 py-3 text-center align-middle whitespace-nowrap">
                                            <button
                                                aria-label="Hapus produk {{ $paperType->name }}"
                                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-full text-status-danger hover:bg-surface-container-high transition-colors"
                                                form="delete-paper-type-{{ $paperType->id }}" title="Hapus Produk"
                                                type="submit">
                                                <span aria-hidden="true"
                                                    class="material-symbols-outlined text-[18px]">delete</span>
                                                <span class="font-label-xs text-label-xs">Hapus</span>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-4 py-6 text-center align-middle text-text-secondary"
                                        colspan="{{ $canManage ? 7 : 6 }}">
                                        Belum ada jenis kertas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canManage)
                    <!-- Save Bar: satu aksi untuk semua baris -->
                    <div
                        class="px-space-lg py-space-md border-t border-border-subtle bg-surface flex flex-col sm:flex-row sm:items-end justify-between gap-space-md">
                        <div class="flex flex-col gap-space-xs flex-1">
                            <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="stockNote">
                                Catatan Mutasi Stok
                            </label>
                            <input
                                class="w-full h-10 px-space-md rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                                id="stockNote" maxlength="255" name="stock_note"
                                placeholder="Opsional. Dipakai untuk riwayat perubahan stok." type="text"
                                value="{{ old('stock_note') }}">
                        </div>
                        <button
                            class="inline-flex items-center justify-center gap-space-xs px-space-xl h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm shadow-text-primary/20 shrink-0"
                            type="submit">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                    </form>
                @endif
                <!-- Table Footer Summary -->
                <div
                    class="px-space-lg py-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-sm text-label-sm text-text-secondary">
                    <span>Menampilkan {{ $paperTypes->count() }} dari {{ $kpi['totalTypes'] }} master kertas
                        praktikum</span>
                </div>
                @if ($canManage)
                    {{-- Form hapus di luar form batch: tombol di tabel submit lewat atribut form. --}}
                    @foreach ($paperTypes as $paperType)
                        <div>
                            <form
                                action="{{ route('stok.paper-types.destroy', $paperType) }}"
                                data-confirm="{{ 'Hapus produk '.$paperType->name.'? Jika memiliki riwayat pesanan/stok atau stok tersisa, sistem akan menolak.' }}"
                                id="delete-paper-type-{{ $paperType->id }}" method="POST"
                                onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                @method('DELETE')
                            </form>
                        </div>
                    @endforeach
                @endif
            </section>
        </div>
        @include('admin.stok.modals')

    @endsection

    @push('scripts')
        <script>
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

            @if (session()->exists('_old_input.name'))
                openAddPaperTypeModal(false);
            @endif
        </script>
    @endpush
