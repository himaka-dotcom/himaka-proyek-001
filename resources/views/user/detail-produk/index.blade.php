@extends('layouts.user')

@section('title', 'Paket A — Bundel Lengkap Kertas Laporan Praktikum')

@section('description',
    'Satu paket lengkap berisi Kertas Graf / Logaritmik Presisi A4, Kertas Kop Resmi HIMAKA, Kartu
    Kendali & Lembar Asistensi Lab, serta Bonus Map Berkas Lab.')

@section('content')
    <div class="mx-auto w-full max-w-7xl px-4 pb-2 pt-6 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-text-muted">
            <a class="transition-colors hover:text-text-primary" href="#">Home</a>
            <span class="text-zinc-300">/</span>
            <a class="transition-colors hover:text-text-primary" href="/detail-produk">Detail Produk</a>
            <span class="text-zinc-300">/</span>
            <span class="max-w-xs truncate font-semibold text-text-primary sm:max-w-none">Paket A — Bundel Lengkap Fisika
                Dasar &amp; Kimia</span>
        </nav>
    </div>

    <div class="mx-auto w-full max-w-7xl flex-grow px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-14">
            <section aria-label="Galeri Produk" class="flex flex-col gap-4 lg:col-span-6">
                <div
                    class="relative flex aspect-[4/3] w-full items-center justify-center overflow-hidden rounded-2xl border border-border-subtle bg-gradient-to-b from-zinc-50 to-zinc-100 p-8 shadow-sm sm:aspect-square">
                    <div class="absolute left-4 top-4 z-10 flex flex-col items-start gap-1.5"></div>
                    <img alt="Paket A Bundel Kertas Laporan Praktikum HIMAKA"
                        class="h-full w-full transform object-contain mix-blend-multiply transition-all duration-300 hover:scale-105"
                        id="mainProductImg"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuB87Cb3hc5eqgx5pPD5nEeJu0eE5YfDZgGtZ-Fxa-IG8voAVFI7KILdecWOicbj9c0og3ewW5qWdqchpx0KbJeEcyasasQA3pLsGZ1sfpzA4sHVb7wtp9baNIqYvttbt8dL7Dk_jirHAejO5Dd2xL2yi0XxQtpkOCA5SppfAN54U2MuLTPWv6ihfJt7P2UzeoYT_F8L1lVwaY7HUism_5No2bdzQ0UHP_WcQqmzZtR0">
                </div>

                <div class="grid grid-cols-4 gap-3">
                    <button
                        class="flex aspect-square items-center justify-center overflow-hidden rounded-xl border-2 border-text-primary bg-white p-2 shadow-sm transition-all focus:outline-none"
                        type="button">
                        <img alt="Thumbnail Semua Isi Bundel" class="h-full w-full object-contain mix-blend-multiply"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAApOT7zKGA23sALXBUGtFaw0o0qInk_22bYER5sz2a33gpLLQDRBusn132WoBQewze4aTHNxzd1O-8pQAeAxJqrkmzTjMnKJbBd8UGofzYKF_usnYRCjpyrArzIEuj33lI4AV2JXZ5nBwr9bpuj0DAhMuyKDoGg_4IkhfV9Hb9GOfk3w0JbFbTl_IHgmG1HyPxGlk6yaesxN--sDmViPBHitpAr_5_niw84P5RCIsB">
                    </button>
                    <button
                        class="flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-border-subtle bg-zinc-50 p-2 transition-all hover:border-zinc-400 focus:outline-none"
                        type="button">
                        <img alt="Thumbnail Kertas Graf A4" class="h-full w-full object-contain mix-blend-multiply"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuCcZqwH3sS1jZS3nnyUpXPgQrv-DrBAyXUGVxBvgHV76uY4kjgXwNaS9hrqTietjzjmPwIMTcBhs2qa4BaxxR5S1ChK1R8Gw2jIrN8LOPb5G3JjFJaTvS46c_DYF0rOD6MZzZzdnMD49U2JSlDbIgN6suooKiyWnt0GQKibiHkA_4LA8cdpf20sE4-VT5YuhW_L-1qV81hjlJlXm5uyOW8uDmbM-7RAqqM73OHxRtNL">
                    </button>
                    <button
                        class="flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-border-subtle bg-zinc-50 p-2 transition-all hover:border-zinc-400 focus:outline-none"
                        type="button">
                        <img alt="Thumbnail Kartu Kendali Asistensi" class="h-full w-full object-contain mix-blend-multiply"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuCLEJRwDBW0SMJsrHu1wq8gh-1Wf5x3oPyEYYGyiIbvAWUVkhw0PnUOPr6QsnQma9stEpWHHJ05f-qQzkeGeZ2QRNPA19I6emkw8n4yAGIB7--1YNq9yH6-g1cQmINwoSCIzaetQiSvTMOvSjHQ7nkYXKFcBlbQYiaxhm7pAZraQ5OlgC0ErRu0PgpImr0E5Ul8IN8lXoqO4z4DavG2g-4SxBO92s9Yi88pSjqt6Jfv">
                    </button>
                    <button
                        class="flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-border-subtle bg-zinc-50 p-2 transition-all hover:border-zinc-400 focus:outline-none"
                        type="button">
                        <img alt="Thumbnail Map Kancing Eksklusif" class="h-full w-full object-contain mix-blend-multiply"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuB_cb9Uhzj4JoCgUOaMB7XAtWV2NWDPR8gKTZZ_tgTwTOKNDNIB4QAe1XNiMU1jfOZ3_PlcXT5kOPXN_lPOyhL1-Uj93_UYaLD84Hx1uj2vzfFjCtLNdZFk0Ip-V0kB50D5fExB5gGCCqcOyQbiPAAGY5iGCmj4UszsqxwMqXB3xH4BLysw2Qb7lS400rt8XnBKdcZlEg8YfGVVHWR8gugaP5H_64YEZ4LNZt-8rV0w">
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2 pt-2">
                    <div class="flex items-center gap-2 rounded-xl border border-border-subtle bg-white p-3">
                        <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                        </svg>
                        <span class="text-[11px] font-semibold text-text-primary">Format Standar 100% Lab</span>
                    </div>
                    <div class="flex items-center gap-2 rounded-xl border border-border-subtle bg-white p-3">
                        <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
                                stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                        </svg>
                        <span class="text-[11px] font-semibold text-text-primary">Bayar COD Saat Ambil</span>
                    </div>
                </div>
            </section>

            <section aria-label="Detail Pemesanan" class="flex flex-col gap-6 lg:col-span-6">
                <div class="space-y-2 border-b border-border-subtle pb-6">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-widest text-text-muted">PAKET BUNDEL RESMI • KODE:
                            PKT-A01</span>
                        <div class="flex items-center gap-1.5 text-xs text-text-muted">
                            <div class="flex text-amber-500"></div>
                        </div>
                    </div>
                    <h1 class="text-2xl font-extrabold leading-snug tracking-tight text-text-primary sm:text-3xl">
                        Paket A
                    </h1>
                    <p class="pt-1 text-sm leading-relaxed text-text-muted">
                        Setiap lembar kertas dilengkapi dengan stempel Basah yang resmi dari HIMAKA sebagai tanda keaslian.
                    </p>
                    <div class="flex items-baseline gap-3 pt-3">
                        <span class="text-3xl font-black tracking-tight text-text-primary sm:text-4xl"
                            data-base-price="{{ (float) $package->price }}" id="unitPriceDisplay">Rp {{ number_format((float) $package->price, 0, ',', '.') }}</span>
                    </div>
                </div>

                <form class="space-y-5" onsubmit="event.preventDefault();">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-text-primary">
                            2. Titik Pengambilan (COD)
                        </label>
                        <div
                            class="flex items-center justify-between rounded-xl border border-border-subtle bg-zinc-50 p-3.5">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-200 text-xs font-bold text-text-primary">
                                    📍</div>
                                <div>
                                    <p class="text-xs font-bold text-text-primary">Sekretariat HIMAKA (Gedung D Lantai 5,
                                        D.507)</p>
                                    <p class="text-[11px] text-text-muted">Tunjukkan QR kode pesanan</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-text-primary">
                            3. Pilih Waktu Pengambilan <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <label
                                class="session-label flex cursor-pointer items-center justify-between rounded-xl border border-border-subtle bg-white p-3 has-[:checked]:border-2 has-[:checked]:border-text-primary">
                                <div class="flex items-center gap-2.5">
                                    <input checked class="h-4 w-4 text-text-primary focus:ring-0" name="pickup_session"
                                        type="radio">
                                    <div>
                                        <p class="text-xs font-bold text-text-primary">Pagi</p>
                                        <p class="text-[11px] text-text-muted">09:00 — 11:30 WIB</p>
                                    </div>
                                </div>
                            </label>
                            <label
                                class="session-label flex cursor-pointer items-center justify-between rounded-xl border border-border-subtle bg-white p-3 hover:border-zinc-400 has-[:checked]:border-2 has-[:checked]:border-text-primary">
                                <div class="flex items-center gap-2.5">
                                    <input class="h-4 w-4 text-text-primary focus:ring-0" name="pickup_session"
                                        type="radio">
                                    <div>
                                        <p class="text-xs font-bold text-text-primary">Siang</p>
                                        <p class="text-[11px] text-text-muted">13:00 — 15:00 WIB</p>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div
                        class="flex flex-col justify-between gap-4 border-t border-border-subtle pt-2 sm:flex-row sm:items-center">
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-text-primary">Kuantitas:</span>
                            <div
                                class="inline-flex items-center rounded-full border border-border-subtle bg-white p-1 shadow-sm">
                                <button aria-label="Kurang kuantitas"
                                    class="flex h-8 w-8 items-center justify-center rounded-full text-base font-bold leading-none text-text-primary transition-colors hover:bg-zinc-100"
                                    id="btnMinus" type="button">−</button>
                                <input aria-label="Jumlah item"
                                    class="w-12 border-none p-0 text-center text-xs font-bold text-text-primary focus:ring-0"
                                    id="qtyInput" max="10" min="1" readonly type="number"
                                    value="1">
                                <button aria-label="Tambah kuantitas"
                                    class="flex h-8 w-8 items-center justify-center rounded-full text-base font-bold leading-none text-text-primary transition-colors hover:bg-zinc-100"
                                    id="btnPlus" type="button">+</button>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] text-text-muted">Total Pembayaran (Loket)</p>
                            <p class="text-xl font-extrabold text-text-primary" aria-live="polite" id="subtotalDisplay">Rp {{ number_format((float) $package->price, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                        <a class="flex flex-1 items-center justify-center gap-2 rounded-full bg-text-primary px-6 py-4 text-sm font-bold text-surface shadow-lg shadow-zinc-900/10 transition-all hover:scale-[1.01] hover:bg-zinc-800 active:scale-[0.99]"
                            data-checkout-url="{{ route('checkout') }}" href="{{ route('checkout') }}" id="btnOrder">
                            <span>Pesan Sekarang</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path d="M14 5l7 7m0 0l-7 7m7-7H3" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2.5"></path>
                            </svg>
                        </a>
                        <button
                            class="flex items-center justify-center rounded-full border border-border-subtle bg-white p-4 text-text-primary transition-colors hover:bg-zinc-50"
                            title="Simpan ke Daftar Kebutuhan" type="button">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path
                                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                            </svg>
                        </button>
                        <button
                            class="flex items-center justify-center rounded-full border border-border-subtle bg-white p-4 text-text-primary transition-colors hover:bg-zinc-50"
                            title="Bagikan ke WhatsApp Grup Praktikum" type="button">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0012.04 2zm5.8 14.15c-.24.68-1.4 1.25-1.92 1.33-.51.08-1.18.11-1.91-.12-.47-.15-1.07-.35-1.85-.7-3.29-1.46-5.43-4.79-5.6-5.01-.16-.23-1.34-1.78-1.34-3.4 0-1.62.85-2.42 1.15-2.75.3-.33.66-.41.88-.41.22 0 .44 0 .63.01.21.01.48-.08.76.58.28.68.96 2.33 1.04 2.5.08.17.14.37.03.59-.11.23-.17.37-.34.57-.17.2-.36.45-.52.61-.17.17-.35.36-.15.7.2.34.89 1.46 1.91 2.37 1.31 1.17 2.41 1.53 2.76 1.7.34.17.55.15.75-.09.2-.24.86-1 1.09-1.34.23-.34.46-.28.78-.17.31.11 1.98.93 2.32 1.1.34.17.57.26.65.41.08.15.08.87-.16 1.55z">
                                </path>
                            </svg>
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <section aria-label="Rincian Lengkap Produk" class="mt-16 border-t border-border-subtle pt-8">
            <div class="flex items-center gap-8 overflow-x-auto border-b border-border-subtle">
                <button
                    class="flex items-center gap-2 whitespace-nowrap border-b-2 border-text-primary pb-3 text-sm font-semibold text-text-primary transition-colors"
                    type="button">
                    <span>Deskripsi Lengkap</span>
                </button>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/user/detail-produk.js')
@endpush
