                <!-- Hero & Primary Search Header Section -->
                <section
                    class="relative w-full py-12 md:py-16 px-6 lg:px-12 bg-gradient-to-b from-surface to-surface-container-low/40 overflow-hidden"
                >
                    <!-- Subtle Ambient Graphic Accents -->
                    <div
                        class="absolute -top-32 left-1/2 -translate-x-1/2 w-[720px] h-[360px] bg-primary/5 rounded-full blur-3xl pointer-events-none"
                    ></div>
                    <div
                        class="max-w-5xl mx-auto flex flex-col items-center text-center relative z-10"
                    >
                        <!-- Real-Time Badge Indicator -->
                        <div
                            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-surface-card shadow-sm mb-6"
                        >
                            <span class="relative flex h-2 w-2">
                                <span
                                    class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"
                                ></span>
                                <span
                                    class="relative inline-flex rounded-full h-2 w-2 bg-primary-container"
                                ></span>
                            </span>
                            <span
                                class="font-label-md text-label-md text-text-secondary"
                                >Pusat Pengecekan Mandiri • Pelacakan Mesin
                                Cetak Real-Time</span
                            >
                        </div>
                        <!-- Headline & Subtitle -->
                        <h1
                            class="font-display-hero text-display-hero text-text-primary tracking-tight max-w-3xl mb-4"
                        >
                            Cek Status Pesanan &amp; Tiket COD Praktikum
                        </h1>
                        <p
                            class="font-body-lg text-body-lg text-text-secondary max-w-2xl mb-10 leading-relaxed"
                        >
                            Pantau kesiapan berkas praktikum, nomor baki rak di
                            loket, dan unduh e-tiket pembayaran langsung tanpa
                            perlu login akun.
                        </p>
                        @if (session('status') && ! session('order_created'))
                            <div
                                class="w-full max-w-2xl mb-4 rounded-xl bg-status-success-bg px-4 py-3 text-left font-body-sm text-status-success">
                                {{ session('status') }}
                            </div>
                        @endif
                        <!-- Search Card Form -->
                        <div
                            class="w-full max-w-2xl bg-surface-card rounded-2xl p-4 md:p-6 shadow-xl relative"
                        >
                            <form
                                class="space-y-4"
                                id="tracking-form"
                                method="GET"
                                action="{{ route('orders.lookup') }}"
                            >
                                <div
                                    class="grid grid-cols-1 md:grid-cols-12 gap-3 text-left"
                                >
                                    <!-- Booking Code Input -->
                                    <div
                                        class="md:col-span-7 flex flex-col space-y-1.5"
                                    >
                                        <label
                                            class="font-label-md text-label-md text-text-secondary flex items-center justify-between"
                                            for="bookingCode"
                                        >
                                            <span>Kode Booking / Tiket</span>
                                            <span
                                                class="text-text-muted font-normal"
                                                >Contoh: HMK-A2B3C4</span
                                            >
                                        </label>
                                        <div class="relative flex items-center">
                                            <span
                                                class="material-symbols-outlined absolute left-3.5 text-text-muted text-[18px]"
                                                >receipt_long</span
                                            >
                                            <input
                                                class="w-full pl-10 pr-4 py-3 bg-surface rounded-xl font-code-num text-code-num text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all"
                                                id="bookingCode"
                                                name="code"
                                                placeholder="Ketik kode pemesanan..."
                                                type="text"
                                                value="{{ request('code') }}"
                                            />
                                        </div>
                                    </div>
                                    <!-- Alternative NIM Input -->
                                    <div
                                        class="md:col-span-5 flex flex-col space-y-1.5"
                                    >
                                        <label
                                            class="font-label-md text-label-md text-text-secondary"
                                            for="nimCode"
                                        >
                                            NIM Pemesan
                                        </label>
                                        <div class="relative flex items-center">
                                            <span
                                                class="material-symbols-outlined absolute left-3.5 text-text-muted text-[18px]"
                                                >badge</span
                                            >
                                            <input
                                                class="w-full pl-10 pr-4 py-3 bg-surface rounded-xl font-code-num text-code-num text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all"
                                                id="nimCode"
                                                name="student_id"
                                                placeholder="22081010..."
                                                type="text"
                                                value="{{ request('student_id') }}"
                                            />
                                        </div>
                                    </div>
                                </div>
                                <!-- Action Button Row -->
                                <div
                                    class="flex flex-col sm:flex-row items-center justify-between pt-2 gap-3"
                                >
                                    <div
                                        class="flex items-center gap-2 text-left"
                                    >
                                        <span
                                            class="material-symbols-outlined text-primary text-[18px]"
                                            >info</span
                                        >
                                        <p
                                            class="font-body-sm text-body-sm text-text-secondary"
                                        >
                                            Masukkan
                                            <span
                                                class="font-semibold text-text-primary"
                                                >kode pesanan</span
                                            >
                                            dan NIM yang dipakai saat checkout.
                                        </p>
                                    </div>
                                    <button
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3 rounded-full bg-text-primary text-surface font-label-lg text-label-lg hover:bg-neutral-800 active:scale-95 transition-all shadow-md group shrink-0"
                                        id="search-btn"
                                        type="submit"
                                    >
                                        <span>Lacak Pesanan</span>
                                        <span
                                            class="material-symbols-outlined text-[18px] group-hover:translate-x-0.5 transition-transform"
                                            >arrow_forward</span
                                        >
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>
