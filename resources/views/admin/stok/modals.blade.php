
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
