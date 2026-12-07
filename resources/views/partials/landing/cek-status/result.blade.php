                @if ($order)
                    <!-- Real Order Ticket -->
                    <section class="w-full py-10 px-6 lg:px-12 max-w-6xl mx-auto -mt-6 z-20" id="result-section">
                        <div class="bg-surface-card rounded-2xl p-6 md:p-10 shadow-xl space-y-6">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="flex items-start gap-4">
                                    <div
                                        class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-primary-container shrink-0">
                                        <span class="material-symbols-outlined text-[26px]">inventory</span>
                                    </div>
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2.5">
                                            <span
                                                class="font-code-num text-headline-md text-text-primary tracking-tight">{{ $order->code }}</span>
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success-bg text-status-success font-label-md text-label-md">
                                                <span class="w-2 h-2 rounded-full bg-status-success"></span>
                                                {{ $order->status->label() }}
                                            </span>
                                        </div>
                                        <p class="font-body-md text-body-md text-text-secondary">
                                            Pemesan:
                                            <strong class="text-text-primary font-semibold">{{ $order->name }}</strong>
                                            • NIM: <span class="font-code-num">{{ $order->student_id }}</span>
                                        </p>
                                    </div>
                                </div>
                                <span class="font-label-md text-label-md text-text-muted">
                                    Dibuat: {{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </span>
                            </div>

                            <div class="rounded-xl bg-surface-container-low p-4 divide-y divide-border-subtle">
                                @foreach ($order->items as $item)
                                    <div class="flex items-start justify-between gap-4 py-2">
                                        <div>
                                            <p class="font-headline-sm text-text-primary font-bold">{{ $item->paper_name }}
                                            </p>
                                            <p class="font-body-sm text-text-secondary">
                                                {{ $item->paper_specification ?? $item->course }}</p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <p class="font-label-md text-text-primary font-semibold">{{ $item->quantity }}x
                                                Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</p>
                                            <p class="font-body-sm text-text-secondary">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="rounded-xl bg-surface-container-low p-4">
                                    <span
                                        class="font-label-md text-label-md text-text-muted uppercase tracking-wider">Jadwal
                                        Ambil</span>
                                    <p class="font-headline-sm text-text-primary font-bold mt-1">
                                        {{ $order->pickup_date->format('d M Y') }}</p>
                                    <p class="font-body-sm text-text-secondary">
                                        {{ $order->pickupSession?->time_range ?? strtoupper($order->pickup_session ?? '-') }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-surface-container-low p-4">
                                    <span class="font-label-md text-label-md text-text-muted uppercase tracking-wider">Total
                                        Tagihan (COD)</span>
                                    <p class="font-headline-sm text-text-primary font-bold mt-1">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                                    <p class="font-body-sm text-text-secondary">{{ $order->payment_status->label() }}</p>
                                </div>
                                <div class="rounded-xl bg-surface-container-low p-4">
                                    <span class="font-label-md text-label-md text-text-muted uppercase tracking-wider">Lokasi
                                        Ambil</span>
                                    <p class="font-headline-sm text-text-primary font-bold mt-1">Sekretariat HIMAKA</p>
                                    <p class="font-body-sm text-text-secondary">Gedung F Lt. 5, D.507</p>
                                </div>
                            </div>

                            <p class="font-body-sm text-text-secondary">Tunjukkan halaman ini atau sebutkan kode pesanan
                                &amp; NIM ke petugas loket.</p>

                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <button
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-blue-700 active:scale-95 transition-all shadow-md"
                                    onclick="toggleQRModal(true)"
                                    type="button"
                                >
                                    <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                                    <span>Tampilkan QR Pengambilan</span>
                                </button>
                                <button
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-card text-text-primary font-label-lg text-label-lg hover:bg-surface-container transition-all"
                                    onclick="triggerDownloadSimulation()"
                                    type="button"
                                >
                                    <span class="material-symbols-outlined text-[18px]">download</span>
                                    <span>Unduh E-Tiket (.PNG)</span>
                                </button>
                            </div>
                        </div>
                    </section>
                @else
                    <!-- Interactive Result Card Section (Live Simulation) -->
                <section
                    class="w-full py-10 px-6 lg:px-12 max-w-6xl mx-auto -mt-6 z-20"
                    id="result-section"
                >
                    <div
                        class="bg-surface-card rounded-2xl p-6 md:p-10 shadow-xl transition-all duration-300"
                    >
                        <!-- Top Order Bar & Quick Status -->
                        <div
                            class="flex flex-col md:flex-row md:items-center justify-between pb-8 gap-4"
                        >
                            <div class="flex items-start gap-4">
                                <div
                                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-primary-container shrink-0"
                                >
                                    <span
                                        class="material-symbols-outlined text-[26px]"
                                        >inventory</span
                                    >
                                </div>
                                <div class="space-y-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2.5"
                                    >
                                        <span
                                            class="font-code-num text-headline-md text-text-primary tracking-tight"
                                            >#PRK-2024-0039</span
                                        >
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success-bg text-status-success font-label-md text-label-md"
                                        >
                                            <span
                                                class="w-2 h-2 rounded-full bg-status-success"
                                            ></span>
                                            SIAP DIAMBIL DI LOKET
                                        </span>
                                    </div>
                                    <p
                                        class="font-body-md text-body-md text-text-secondary"
                                    >
                                        Pemesan:
                                        <strong
                                            class="text-text-primary font-semibold"
                                            >Faris Rizky Ramadhan</strong
                                        >
                                        • NIM:
                                        <span class="font-code-num"
                                            >22081010190</span
                                        >
                                        (Informatika '22)
                                    </p>
                                </div>
                            </div>
                            <!-- Rapid Actions Dropdown / Pin -->
                            <div
                                class="flex items-center gap-2 self-start md:self-auto"
                            >
                                <span
                                    class="font-label-md text-label-md text-text-muted"
                                    >Order Dibuat: Hari ini, 09.22 WIB</span
                                >
                            </div>
                        </div>
                        <!-- 4-Stage Progress Tracker (Horizontal) -->
                        <div class="my-8">
                            <div
                                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 relative"
                            >
                                <!-- Step 1: Completed -->
                                <div
                                    class="flex items-start gap-3 p-4 rounded-xl bg-surface-container-low transition-all"
                                >
                                    <div
                                        class="w-8 h-8 rounded-full bg-status-success text-surface flex items-center justify-center shrink-0"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[18px]"
                                            >check</span
                                        >
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="font-label-md text-label-md text-status-success uppercase tracking-wider"
                                                >Tahap 1</span
                                            >
                                            <span
                                                class="text-text-muted text-[11px]"
                                                >• 09.25 WIB</span
                                            >
                                        </div>
                                        <h4
                                            class="font-headline-sm text-headline-sm text-text-primary font-bold"
                                        >
                                            Pesanan Masuk
                                        </h4>
                                        <p
                                            class="font-body-sm text-body-sm text-text-secondary mt-0.5"
                                        >
                                            Tervalidasi di sistem antrean cetak
                                        </p>
                                    </div>
                                </div>
                                <!-- Step 2: Completed -->
                                <div
                                    class="flex items-start gap-3 p-4 rounded-xl bg-surface-container-low transition-all"
                                >
                                    <div
                                        class="w-8 h-8 rounded-full bg-status-success text-surface flex items-center justify-center shrink-0"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[18px]"
                                            >check</span
                                        >
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="font-label-md text-label-md text-status-success uppercase tracking-wider"
                                                >Tahap 2</span
                                            >
                                            <span
                                                class="text-text-muted text-[11px]"
                                                >• 10.15 WIB</span
                                            >
                                        </div>
                                        <h4
                                            class="font-headline-sm text-headline-sm text-text-primary font-bold"
                                        >
                                            Cetak &amp; Jilid
                                        </h4>
                                        <p
                                            class="font-body-sm text-body-sm text-text-secondary mt-0.5"
                                        >
                                            Selesai jilid spiral doff
                                        </p>
                                    </div>
                                </div>
                                <!-- Step 3: Completed -->
                                <div
                                    class="flex items-start gap-3 p-4 rounded-xl bg-surface-container-low transition-all"
                                >
                                    <div
                                        class="w-8 h-8 rounded-full bg-status-success text-surface flex items-center justify-center shrink-0"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[18px]"
                                            >check</span
                                        >
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="font-label-md text-label-md text-status-success uppercase tracking-wider"
                                                >Tahap 3</span
                                            >
                                            <span
                                                class="text-text-muted text-[11px]"
                                                >• 11.02 WIB</span
                                            >
                                        </div>
                                        <h4
                                            class="font-headline-sm text-headline-sm text-text-primary font-bold"
                                        >
                                            Alokasi Baki
                                        </h4>
                                        <p
                                            class="font-body-sm text-body-sm text-text-secondary mt-0.5"
                                        >
                                            Disimpan di Baki A-04
                                        </p>
                                    </div>
                                </div>
                                <!-- Step 4: Current Stage Active Pulse -->
                                <div
                                    class="flex items-start gap-3 p-4 rounded-xl bg-primary-container text-on-primary-container shadow-md relative overflow-hidden transition-all"
                                >
                                    <div
                                        class="absolute -right-2 -bottom-2 opacity-10"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[72px]"
                                            >point_of_sale</span
                                        >
                                    </div>
                                    <div
                                        class="w-8 h-8 rounded-full bg-surface text-primary-container flex items-center justify-center shrink-0 shadow-sm animate-pulse"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[18px]"
                                            >storefront</span
                                        >
                                    </div>
                                    <div class="relative z-10">
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="font-label-md text-label-md text-surface/90 uppercase tracking-wider"
                                                >Tahap 4 • Saat Ini</span
                                            >
                                        </div>
                                        <h4
                                            class="font-headline-sm text-headline-sm text-surface font-bold"
                                        >
                                            Siap di Loket
                                        </h4>
                                        <p
                                            class="font-body-sm text-body-sm text-surface/80 mt-0.5"
                                        >
                                            Menunggu penyerahan &amp; bayar
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Bento-style Detailed Information Grid -->
                        <div
                            class="grid grid-cols-1 md:grid-cols-12 gap-5 mt-6"
                        >
                            <!-- Left Bento: Specification & Module Detail (7 cols) -->
                            <div
                                class="md:col-span-7 bg-surface-container-low rounded-xl p-6 flex flex-col justify-between space-y-6"
                            >
                                <div>
                                    <div class="flex items-center gap-2 mb-3">
                                        <span
                                            class="material-symbols-outlined text-primary text-[20px]"
                                            >menu_book</span
                                        >
                                        <h3
                                            class="font-headline-sm text-headline-sm text-text-primary font-bold"
                                        >
                                            Rincian Dokumen &amp; Spesifikasi
                                        </h3>
                                    </div>
                                    <div
                                        class="space-y-3 font-body-md text-body-md"
                                    >
                                        <div
                                            class="flex items-start justify-between py-2 bg-surface/60 px-3.5 rounded-lg"
                                        >
                                            <span class="text-text-secondary"
                                                >Mata Kuliah:</span
                                            >
                                            <span
                                                class="font-semibold text-text-primary text-right"
                                                >Praktikum Jaringan Komputer
                                                (Modul 1-4)</span
                                            >
                                        </div>
                                        <div
                                            class="flex items-start justify-between py-2 bg-surface/60 px-3.5 rounded-lg"
                                        >
                                            <span class="text-text-secondary"
                                                >Tipe Kertas &amp; Jilid:</span
                                            >
                                            <span
                                                class="font-semibold text-text-primary text-right"
                                                >HVS 80 GSM Putih + Mika Doff
                                                Spiral Kawat</span
                                            >
                                        </div>
                                        <div
                                            class="flex items-start justify-between py-2 bg-surface/60 px-3.5 rounded-lg"
                                        >
                                            <span class="text-text-secondary"
                                                >Jumlah Halaman:</span
                                            >
                                            <span
                                                class="font-semibold text-text-primary text-right"
                                                >58 Halaman Bolak-balik (Full
                                                Color Cover)</span
                                            >
                                        </div>
                                        <div
                                            class="flex items-start justify-between py-2 bg-surface/60 px-3.5 rounded-lg"
                                        >
                                            <span class="text-text-secondary"
                                                >Waktu Pemesanan:</span
                                            >
                                            <span
                                                class="font-semibold text-text-primary text-right"
                                                >Kamis, 24 Okt 2024 (Shift Cetak
                                                Pagi)</span
                                            >
                                        </div>
                                    </div>
                                </div>
                                <!-- Storage Expiry Notice -->
                                <div
                                    class="flex items-center gap-3 p-3.5 bg-status-pending-bg/60 rounded-xl text-status-pending"
                                >
                                    <span
                                        class="material-symbols-outlined text-[20px]"
                                        style="
                                            font-variation-settings: &quot;FILL&quot;
                                                1;
                                        "
                                        >timer</span
                                    >
                                    <div
                                        class="text-left font-body-sm text-body-sm text-text-primary"
                                    >
                                        <span class="font-bold"
                                            >Masa Simpan Berkas:</span
                                        >
                                        Tersisa
                                        <span
                                            class="font-code-num font-bold text-text-primary"
                                            >38 Jam</span
                                        >
                                        dari batas maksimal 2x24 Jam sebelum
                                        dire-alokasi.
                                    </div>
                                </div>
                            </div>
                            <!-- Right Bento: Physical Shelf Location & Cashier Summary (5 cols) -->
                            <div class="md:col-span-5 flex flex-col gap-4">
                                <!-- Shelf Location Card with High Visual Contrast -->
                                <div
                                    class="p-6 bg-surface-canvas rounded-xl shadow-sm relative overflow-hidden"
                                >
                                    <div
                                        class="flex items-center justify-between mb-2"
                                    >
                                        <span
                                            class="font-label-md text-label-md text-text-muted uppercase tracking-wider"
                                            >Lokasi Fisik Berkas</span
                                        >
                                        <span
                                            class="material-symbols-outlined text-primary text-[20px]"
                                            >shelves</span
                                        >
                                    </div>
                                    <div class="flex items-baseline gap-2 mb-1">
                                        <span
                                            class="font-code-num text-display-hero text-text-primary font-extrabold tracking-tight"
                                            >BAKI A-04</span
                                        >
                                    </div>
                                    <div
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-100 text-amber-800 font-label-md text-label-md mb-3"
                                    >
                                        <span
                                            class="w-2 h-2 rounded-full bg-amber-500"
                                        ></span>
                                        Slot Baki Kuning • Rak Atas
                                    </div>
                                    <p
                                        class="font-body-sm text-body-sm text-text-secondary"
                                    >
                                        Loket Pengambilan:
                                        <strong class="text-text-primary"
                                            >Ruang Sekretariat HIMAKA</strong
                                        >, Lantai 5 Gedung Pusat Kegiatan
                                        Mahasiswa (PKM).
                                    </p>
                                </div>
                                <!-- Total Bill & Payment Instruction -->
                                <div
                                    class="p-6 bg-surface-container rounded-xl flex items-center justify-between"
                                >
                                    <div>
                                        <span
                                            class="font-label-md text-label-md text-text-secondary block"
                                            >Total Tagihan Bayar di Tempat
                                            (COD):</span
                                        >
                                        <span
                                            class="font-code-num text-headline-lg text-text-primary font-bold"
                                            >Rp 24.000</span
                                        >
                                        <span
                                            class="font-body-sm text-body-sm text-text-muted block mt-0.5"
                                            >Mohon siapkan uang tunai pas</span
                                        >
                                    </div>
                                    <div
                                        class="w-11 h-11 rounded-full bg-surface-card flex items-center justify-center text-primary-container shadow-sm"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[24px]"
                                            >payments</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Action Buttons Row -->
                        <div
                            class="flex flex-wrap items-center justify-between gap-4 pt-8 mt-6"
                        >
                            <div class="flex flex-wrap items-center gap-3">
                                <button
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-blue-700 active:scale-95 transition-all shadow-md"
                                    onclick="toggleQRModal(true)"
                                >
                                    <span
                                        class="material-symbols-outlined text-[18px]"
                                        >qr_code_2</span
                                    >
                                    <span>Tampilkan QR Code Fullscreen</span>
                                </button>
                                <button
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-card text-text-primary font-label-lg text-label-lg hover:bg-surface-container transition-all"
                                    onclick="triggerDownloadSimulation()"
                                >
                                    <span
                                        class="material-symbols-outlined text-[18px]"
                                        >download</span
                                    >
                                    <span>Unduh E-Tiket (.PNG)</span>
                                </button>
                            </div>
                            <a
                                class="inline-flex items-center gap-1.5 font-label-lg text-label-lg text-primary hover:text-blue-700 transition-colors"
                                href="#lokasi-detail"
                            >
                                <span
                                    class="material-symbols-outlined text-[18px]"
                                    >navigation</span
                                >
                                <span
                                    >Petunjuk Arah &amp; Jam Piket Loket
                                    PKM</span
                                >
                            </a>
                        </div>
                    </div>
                </section>
                @endif
