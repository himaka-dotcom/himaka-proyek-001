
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
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="addPaperTypeDescription">Deskripsi</label>
                        <textarea
                            class="w-full min-h-20 px-space-md py-2 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="addPaperTypeDescription" maxlength="2000" name="description"
                            placeholder="Opsional. Tampil di halaman detail produk." rows="3">{{ old('description') }}</textarea>
                        @error('description')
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

    @php($editingPaperType = $paperTypes->firstWhere('id', (int) old('rows.0.id')))

    <!-- Modal Edit Produk -->
    <div aria-labelledby="editPaperTypeModalTitle" aria-modal="true"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4"
        id="editPaperTypeModal" onclick="if (event.target === this) closeEditPaperTypeModal()" role="dialog">
        <form class="w-full max-w-2xl max-h-[90vh] bg-surface rounded-3xl shadow-2xl flex flex-col overflow-hidden"
            enctype="multipart/form-data" id="editPaperTypeForm" method="POST"
            action="{{ route('stok.paper-types.batch-update') }}">
            @csrf
            <input name="rows[0][id]" type="hidden" value="{{ old('rows.0.id') }}">
            <input name="rows[0][stock_before]" type="hidden" value="{{ old('rows.0.stock_before') }}">

            <div class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between">
                <div class="flex items-center gap-space-sm">
                    <div class="w-9 h-9 rounded-full bg-text-primary text-surface flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">edit</span>
                    </div>
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-text-primary" id="editPaperTypeModalTitle">
                            Edit Produk</h3>
                        <p class="font-label-xs text-label-xs text-text-secondary">Ubah master stok barang / jenis kertas
                        </p>
                    </div>
                </div>
                <button aria-label="Tutup dialog"
                    class="w-8 h-8 rounded-full bg-surface hover:bg-surface-container-high flex items-center justify-center text-text-secondary transition-colors"
                    onclick="closeEditPaperTypeModal()" type="button">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="px-space-xl py-space-lg flex-1 overflow-y-auto flex flex-col gap-space-lg">
                @if (session()->exists('_old_input.rows') && $errors->any())
                    <div
                        class="px-space-md py-space-sm rounded-xl bg-status-danger/10 text-status-danger font-label-sm text-label-sm">
                        <ul class="list-disc pl-4 flex flex-col gap-1">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeName">Nama Produk</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editPaperTypeName" maxlength="255" name="rows[0][name]" required type="text"
                            value="{{ old('rows.0.name') }}">
                        @error('rows.0.name')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeCourse">Jenis / Mata Praktikum</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editPaperTypeCourse" maxlength="255" name="rows[0][course]" required type="text"
                            value="{{ old('rows.0.course') }}">
                        @error('rows.0.course')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeUnit">Satuan</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editPaperTypeUnit" maxlength="20" name="rows[0][unit]" required type="text"
                            value="{{ old('rows.0.unit') }}">
                        @error('rows.0.unit')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeSpecification">Spesifikasi</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editPaperTypeSpecification" maxlength="255" name="rows[0][specification]"
                            placeholder="Opsional" type="text" value="{{ old('rows.0.specification') }}">
                        @error('rows.0.specification')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeDescription">Deskripsi</label>
                        <textarea
                            class="w-full min-h-20 px-space-md py-2 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editPaperTypeDescription" maxlength="2000" name="rows[0][description]"
                            placeholder="Opsional. Tampil di halaman detail produk." rows="3">{{ old('rows.0.description') }}</textarea>
                        @error('rows.0.description')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeImage">Gambar Produk</label>
                        <div class="flex items-center gap-space-sm">
                            <img alt=""
                                class="w-10 h-10 rounded-xl object-cover {{ $editingPaperType?->image_path ? '' : 'hidden' }}"
                                id="editPaperTypeImagePreview"
                                src="{{ $editingPaperType?->image_path ? Storage::disk('public')->url($editingPaperType->image_path) : '' }}">
                            <div class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-text-primary {{ $editingPaperType?->image_path ? 'hidden' : '' }}"
                                id="editPaperTypeImageFallback">
                                <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                            </div>
                            <input accept="image/jpeg,image/png,image/webp"
                                class="h-11 flex-1 cursor-pointer rounded-xl bg-surface-container-low px-2 py-1.5 font-label-md text-label-md text-text-secondary shadow-inner transition-colors file:mr-3 file:h-full file:cursor-pointer file:rounded-lg file:border-0 file:bg-text-primary file:px-4 file:font-label-sm file:text-label-sm file:font-medium file:text-surface hover:file:bg-inverse-surface focus:bg-surface focus:outline-none focus:ring-2 focus:ring-brand-accent/30"
                                id="editPaperTypeImage" name="rows[0][image]" type="file">
                        </div>
                        <span class="font-label-xs text-label-xs text-text-tertiary">Opsional. Format JPG, PNG, atau WebP
                            (maksimal 2 MB).</span>
                        @error('rows.0.image')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypePrice">Harga</label>
                        <div class="relative">
                            <span
                                class="absolute left-4 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-tertiary">Rp</span>
                            <input
                                class="w-full h-11 pl-10 pr-4 rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                                id="editPaperTypePrice" inputmode="decimal" max="99999999.99" min="0"
                                name="rows[0][price]" required step="0.01" type="number"
                                value="{{ old('rows.0.price') }}">
                        </div>
                        @error('rows.0.price')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeStock">Stok Fisik</label>
                        <input
                            class="w-full h-11 px-space-md rounded-xl bg-surface-container-low font-headline-sm text-headline-sm text-text-primary tabular-nums focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editPaperTypeStock" max="4294967295" min="0" name="rows[0][stock]"
                            required type="number" value="{{ old('rows.0.stock') }}">
                        @error('rows.0.stock')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex items-center gap-space-sm sm:col-span-2">
                        <input name="rows[0][is_active]" type="hidden" value="0">
                        <input
                            class="w-4 h-4 rounded accent-brand-accent cursor-pointer" id="editPaperTypeActive"
                            name="rows[0][is_active]" type="checkbox" value="1"
                            @checked(old('rows.0.is_active', $editingPaperType?->is_active))>
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editPaperTypeActive">Aktif di formulir online</label>
                    </div>

                    <div class="flex flex-col gap-space-xs sm:col-span-2">
                        <label class="font-label-sm text-label-sm text-text-primary font-semibold"
                            for="editStockNote">Catatan Mutasi Stok</label>
                        <input
                            class="w-full h-10 px-space-md rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 shadow-inner"
                            id="editStockNote" maxlength="255" name="stock_note"
                            placeholder="Opsional. Dipakai untuk riwayat perubahan stok." type="text"
                            value="{{ old('stock_note') }}">
                    </div>
                </div>
            </div>

            <div
                class="px-space-xl py-space-lg bg-surface-container-low flex flex-wrap items-center justify-end gap-space-sm sm:gap-space-md">
                <button
                    class="inline-flex items-center justify-center px-space-lg h-11 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
                    onclick="closeEditPaperTypeModal()" type="button">
                    Batal
                </button>
                <button
                    class="inline-flex items-center justify-center gap-space-xs px-space-lg h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm shadow-text-primary/20"
                    type="submit">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
@endif
