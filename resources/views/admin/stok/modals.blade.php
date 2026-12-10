<!-- Modal Pop-up Penyesuaian Stok Manual -->
<div aria-labelledby="stockModalTitle" aria-modal="true"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4" id="stockModal"
    onclick="if (event.target === this) closeStockModal()" role="dialog">
    <form class="w-full max-w-xl max-h-[90vh] bg-surface rounded-3xl shadow-2xl flex flex-col overflow-hidden"
        id="stockAdjustForm" method="POST" action="{{ route('stok.adjust') }}" enctype="multipart/form-data">
        @csrf
        <input id="modalPaperTypeId" name="paper_type_id" type="hidden" value="{{ old('paper_type_id') }}">
        <!-- Modal Top Bar -->
        <div class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
                <div class="w-9 h-9 rounded-full bg-text-primary text-surface flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">tune</span>
                </div>
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-text-primary" id="stockModalTitle">
                        Penyesuaian Stok Manual</h3>
                    <p class="font-label-xs text-label-xs text-text-secondary">Pencatatan mutasi
                        fisik gudang sekre</p>
                </div>
            </div>
            <button aria-label="Tutup dialog"
                class="w-8 h-8 rounded-full bg-surface hover:bg-surface-container-high flex items-center justify-center text-text-secondary transition-colors"
                onclick="closeStockModal()" type="button">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
        <!-- Modal Body Content -->
        <div class="px-space-xl py-space-lg flex-1 overflow-y-auto flex flex-col gap-space-lg">
            <!-- Current Selected Item Card -->
            <div
                class="flex flex-col gap-1.5 rounded-2xl border border-border-subtle bg-surface-container-low px-5 py-4">
                <span class="font-label-xs text-label-xs font-semibold tracking-wider text-text-tertiary uppercase">
                    Item Terpilih
                </span>
                <span class="font-headline-sm text-headline-sm font-bold text-text-primary" id="modalItemName">
                    Pilih item dari tabel
                </span>
                <div
                    class="mt-1 flex flex-wrap items-center gap-x-6 gap-y-1 font-body-sm text-body-sm text-text-secondary">
                    <span>
                        Stok Saat Ini:
                        <strong class="font-semibold text-text-primary tabular-nums" id="modalCurrentStock">0</strong>
                        unit
                    </span>
                    <span>
                        Beban Cetak:
                        <strong class="font-semibold text-status-danger tabular-nums" id="modalNeededStock">0</strong>
                        unit
                    </span>
                </div>
            </div>
            <!-- Edit Harga & Status -->
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <!-- Kolom Harga -->
                <div class="flex flex-col gap-space-xs">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="paperTypePrice">
                        Harga
                    </label>
                    <div class="relative">
                        <span
                            class="absolute left-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">Rp</span>
                        <input
                            class="w-full h-11 pl-10 pr-4 rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="paperTypePrice" inputmode="decimal" name="price" oninput="formatPrice(this)"
                            placeholder="0" type="text" value="{{ old('price') }}">
                    </div>
                    @error('price')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Kolom Status Aktif -->
                <div class="flex flex-col gap-space-xs">
                    <span class="font-label-sm text-label-sm text-text-primary font-semibold">
                        Status
                    </span>
                    <label
                        class="flex items-center justify-between w-full h-11 px-4 rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high transition-colors"
                        for="paperTypeActive">
                        <span class="font-label-sm text-label-sm text-text-primary font-medium">Aktif</span>
                        <input name="is_active" type="hidden" value="0">
                        <input @checked(old('is_active', true)) class="w-4 h-4 rounded accent-brand-accent cursor-pointer"
                            id="paperTypeActive" name="is_active" type="checkbox" value="1">
                    </label>
                    @error('is_active')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            @if (auth()->user()->role->canManageOperations())
                <!-- Gambar Produk -->
                <div class="flex flex-col gap-space-xs rounded-xl bg-surface-container-low p-space-md">
                    <label class="font-label-sm text-label-sm text-text-primary font-semibold" for="paperTypeImage">
                        Gambar Produk</label>
                    <img alt="" class="hidden mt-space-xs h-24 w-24 rounded-xl object-cover bg-surface"
                        id="paperTypeImageCurrent">
                    <input accept="image/jpeg,image/png,image/webp"
                        class="w-full h-11 px-space-md py-space-xs rounded-xl bg-surface font-label-md text-label-md text-text-primary focus:outline-none focus:ring-2 focus:ring-brand-accent/30"
                        id="paperTypeImage" name="image" type="file">
                    <span class="font-label-xs text-label-xs text-text-tertiary">Opsional. JPG, PNG, atau WebP; maksimal
                        2 MB. Kosongkan untuk mempertahankan gambar.</span>
                    @error('image')
                        <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                    @enderror
                    <button
                        class="inline-flex items-center justify-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm shadow-text-primary/20"
                        formaction="{{ route('stok.paper-types.image.update') }}" formmethod="post" formnovalidate
                        type="submit">
                        <span class="material-symbols-outlined text-[18px]">image</span>
                        <span>Simpan Gambar</span>
                    </button>
                </div>
            @endif
            <!-- Radio Tipe Perubahan -->
            <div class="flex flex-col gap-space-xs">
                <span class="font-label-sm text-label-sm text-text-primary font-semibold">Tipe
                    Penyesuaian</span>
                <div class="grid grid-cols-1 gap-space-sm">
                    <label
                        class="flex items-start gap-space-sm p-space-md rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high has-[:checked]:bg-accent-lavender has-[:checked]:ring-2 has-[:checked]:ring-brand-accent/40 transition-colors">
                        <input @checked(old('type', 'restock') === 'restock') class="mt-0.5 accent-brand-accent focus:ring-0"
                            name="type" value="restock" onchange="calculatePreview()" type="radio">
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-text-primary font-semibold">Tambah
                                Stok Masuk (Restok Baru)</span>
                            <span class="font-body-sm text-body-sm text-text-secondary">Barang baru
                                datang dari percetakan kampus atau vendor luar.</span>
                        </div>
                    </label>
                    <label
                        class="flex items-start gap-space-sm p-space-md rounded-xl bg-surface-container-low cursor-pointer hover:bg-surface-container-high has-[:checked]:bg-accent-lavender has-[:checked]:ring-2 has-[:checked]:ring-brand-accent/40 transition-colors">
                        <input @checked(old('type') === 'opname') class="mt-0.5 accent-brand-accent focus:ring-0"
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
                    for="adjustmentAmount">Jumlah
                    Lembar / Unit</label>
                <div class="relative">
                    <input
                        class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                        id="adjustmentAmount" inputmode="numeric" min="0" name="amount"
                        oninput="calculatePreview()" placeholder="0" type="number" value="{{ old('amount') }}">
                    <span
                        class="absolute right-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">unit</span>
                </div>
            </div>
            <!-- Keterangan / Sumber Restok -->
            <div class="flex flex-col gap-space-xs">
                <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                    for="adjustmentNotes">Keterangan / Sumber Dokumen</label>
                <textarea
                    class="w-full p-space-md rounded-xl bg-surface-container-low font-body-md text-body-md text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                    id="adjustmentNotes" maxlength="255" name="note"
                    placeholder="Contoh: Pembelian baru dari percetakan kampus D.102 (Nota #7781)" rows="3">{{ old('note') }}</textarea>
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
                        <span class="font-headline-sm text-headline-sm text-status-success font-bold tabular-nums"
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
            class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between gap-space-sm sm:gap-space-md">
            <button
                class="inline-flex items-center justify-center px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md whitespace-nowrap hover:bg-surface-container-high transition-colors"
                onclick="closeStockModal()" type="button">
                Batal
            </button>
            <div class="flex items-center gap-space-sm sm:gap-space-md">
                <button
                    class="inline-flex items-center justify-center gap-space-xs px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md whitespace-nowrap hover:bg-surface-container-high transition-colors"
                    formaction="{{ route('stok.paper-types.update') }}" formmethod="post" formnovalidate
                    type="submit">
                    <span class="material-symbols-outlined text-[18px]">payments</span>
                    <span>Simpan Harga &amp; Status</span>
                </button>
                <button
                    class="inline-flex items-center justify-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md whitespace-nowrap hover:bg-ink-hover transition-colors shadow-sm shadow-text-primary/20"
                    formnovalidate type="submit">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Simpan Perubahan Stok</span>
                </button>
            </div>
        </div>

    </form>
</div>

@if (auth()->user()->role->canManageOperations())
    <!-- Modal Tambah Produk -->
    <div aria-labelledby="addPaperTypeModalTitle" aria-modal="true"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4"
        id="addPaperTypeModal" onclick="if (event.target === this) closeAddPaperTypeModal()" role="dialog">
        <form class="w-full max-w-2xl max-h-[90vh] bg-surface rounded-3xl shadow-2xl flex flex-col overflow-hidden"
            id="addPaperTypeForm" method="POST" action="{{ route('stok.paper-types.store') }}"
            enctype="multipart/form-data">
            @csrf
            <!-- Modal Top Bar -->
            <div class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between">
                <div class="flex items-center gap-space-sm">
                    <div class="w-9 h-9 rounded-full bg-text-primary text-surface flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                    </div>
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-text-primary" id="addPaperTypeModalTitle">
                            Tambah Produk</h3>
                        <p class="font-label-xs text-label-xs text-text-secondary">Master stok barang / jenis kertas
                        </p>
                    </div>
                </div>
                <button aria-label="Tutup dialog"
                    class="w-8 h-8 rounded-full bg-surface hover:bg-surface-container-high flex items-center justify-center text-text-secondary transition-colors"
                    onclick="closeAddPaperTypeModal()" type="button">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
            <!-- Modal Body Content -->
            <div class="px-space-xl py-space-lg flex-1 overflow-y-auto flex flex-col gap-space-lg">
                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="addPaperTypeName">
                            Nama Produk</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="addPaperTypeName" maxlength="255" name="name"
                            placeholder="Contoh: Kertas Graf A4" required type="text"
                            value="{{ old('name') }}">
                        @error('name')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="addPaperTypeCourse">
                            Jenis / Mata Praktikum</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="addPaperTypeCourse" maxlength="255" name="course" placeholder="Contoh: Praktikum B"
                            required type="text" value="{{ old('course') }}">
                        @error('course')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="addPaperTypeUnit">
                            Satuan</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="addPaperTypeUnit" maxlength="20" name="unit" required type="text"
                            value="{{ old('unit', 'lembar') }}">
                        @error('unit')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="addPaperTypeSpecification">Spesifikasi</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="addPaperTypeSpecification" maxlength="255" name="specification"
                            placeholder="Opsional" type="text" value="{{ old('specification') }}">
                        @error('specification')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm font-semibold text-text-primary"
                            for="addPaperTypeImage">
                            Gambar Produk
                        </label>

                        <input accept="image/jpeg,image/png,image/webp"
                            class="h-11 w-full cursor-pointer rounded-xl bg-surface-container-low px-2 py-1.5 font-label-md text-label-md text-text-secondary shadow-inner transition-colors file:mr-3 file:h-full file:cursor-pointer file:rounded-lg file:border-0 file:bg-text-primary file:px-4 file:font-label-sm file:text-label-sm file:font-medium file:text-surface hover:file:bg-inverse-surface focus:bg-surface focus:outline-none focus:ring-2 focus:ring-brand-accent/30"
                            id="addPaperTypeImage" name="image" type="file">

                        <span class="font-label-xs text-label-xs text-text-tertiary">
                            Opsional. Format JPG, PNG, atau WebP (maksimal 2 MB).
                        </span>

                        @error('image')
                            <span
                                class="font-label-xs text-label-xs font-medium text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="addPaperTypePrice">
                            Harga</label>
                        <div class="relative">
                            <span
                                class="absolute left-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">Rp</span>
                            <input
                                class="w-full h-11 pl-10 pr-4 rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                                id="addPaperTypePrice" inputmode="decimal" max="99999999.99" min="0"
                                name="price" placeholder="0" required step="0.01" type="number"
                                value="{{ old('price') }}">
                        </div>
                        @error('price')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
            <!-- Modal Bottom Actions -->
            <div
                class="px-space-xl py-space-lg bg-surface-container-low flex flex-wrap items-center justify-end gap-space-sm sm:gap-space-md">
                <button
                    class="inline-flex items-center justify-center px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
                    onclick="closeAddPaperTypeModal()" type="button">
                    Batal
                </button>
                <button
                    class="inline-flex items-center justify-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm shadow-text-primary/20"
                    type="submit">
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    <span>Tambah Produk</span>
                </button>
            </div>
        </form>
    </div>
@endif
