@extends('layouts.user')

@section('title', 'Katalog Produk — HIMAKA Logistik')

@section('description', 'Pilih paket kertas laporan resmi berstempel basah HIMAKA. Ambil langsung (COD / QRIS) di Sekretariat HIMAKA Gedung D Lt. 5 (D.507).')

@section('content')
    @php
        $products = [
            [
                'category' => 'bundel',
                'label' => 'Paket Bundel',
                'badge' => 'Terlaris',
                'badge_class' => 'bg-primary-fixed text-primary',
                'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDgu_Ps5le7bMQpgpsM-L3hUkjybFyTBREtzm44DtgcYrXaNHsez7PAHBIjX_D0qNaD2SLKfHMuy-ip9WhmWiUoCmdOylVSO-GCqGjYim_NwVmbw9amG8cqZnCKyoH40eyqMzxHBgZLC_viPhDWipYtR0NuUS5bbEw2Ev425FJvmhY-_9VjDSbzdZi02I6pPg1vQaihsFBjpF_nTGsq-d2Z6fOr_sjfgPGAwratwY5k',
                'alt' => 'Tumpukan kertas laporan A4, kertas grafik, dan map berstempel di meja laboratorium',
                'title' => 'Paket A — Bundel Lengkap Kertas Laporan Praktikum',
                'items' => [
                    'Kertas Graf A4 (50 lbr)',
                    'Kertas Kop Resmi (250 lbr)',
                    'Kartu Kendali (10 lbr)',
                    'Bonus Map Berkas Lab',
                ],
                'price' => 'Rp 50.000',
                'detail' => 'Paket A mencakup 50 lembar Kertas Graf A4, 250 lembar Kertas Kop Resmi HIMAKA berstempel basah, 10 lembar Kartu Kendali, serta 1 Map Berkas Lab.',
            ],
            [
                'category' => 'bundel',
                'label' => 'Paket Bundel',
                'badge' => 'Hemat',
                'badge_class' => 'bg-status-success-bg text-status-success',
                'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDemixUuSdwPbXvTbALtqI9ffI3J5lazwdZgmER4oVW-kbQvKaJlZXcAraaqo5yF8NbldMTdcIlct1ZkKfOw0u6GzTw50kr6QUPEPr2y7hZ5Q0r2sVUqju9r3BchgBZ7uxxQboSE-D07EhIG7bcxS9D9N9TCsmY_3tXTAuRqiL71aF9ovXEx4PKlDtJ-Xw6UTghn08-5CCzgaa-jW_3PTYgM3lrtRwU_YwM9oclibET',
                'alt' => 'Bundel kertas grafik dan kop surat resmi yang diikat rapi di atas meja putih',
                'title' => 'Paket B — Bundel Hemat Praktikum',
                'items' => [
                    'Kertas Graf / Logaritmik A4 (25 lbr)',
                    'Kertas Kop Resmi Himpunan (100 lbr)',
                    'Kartu Kendali Lab (5 lbr)',
                ],
                'price' => 'Rp 32.000',
                'detail' => 'Paket B cocok untuk kebutuhan praktikum semester pendek: 25 lembar Kertas Graf/Logaritmik A4, 100 lembar Kertas Kop Resmi Himpunan, dan 5 lembar Kartu Kendali Lab.',
            ],
            [
                'category' => 'isi-ulang',
                'label' => 'Isi Ulang',
                'badge' => 'Isi Ulang',
                'badge_class' => 'bg-secondary-container text-text-primary',
                'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCcbAEWF0SQSknd76Zy26S0PZbeaXM4Prv2nKeNJkozHkAWMDKbGuhnOZurgEoPl66ILBPkJ2Jy_xdo0f0X2xKFPBOuzrud2qBIC3CeyArffeQ8Qzjsq0X1v_f4AdEVE1TotX5Rz8czId5ojvg5SnK00g23nTOVTNwv3YiqVT0qaAbYzvL5baBQE_jtzpxrbTJ45vMfdgyRfFNub8vWmxXvVE6s_qjqYj7fvlBSSfGc',
                'alt' => 'Kertas kop laporan resmi dan lembar asistensi lab berstempel di atas permukaan netral',
                'title' => 'Paket C — Isi Ulang Kop & Asistensi',
                'items' => [
                    'Kertas Kop Resmi Laporan Himpunan A4 (100 lbr)',
                    'Lembar Asistensi Lab berstempel (10 lbr)',
                ],
                'price' => 'Rp 18.000',
                'detail' => 'Paket C adalah paket isi ulang praktis berisi 100 lembar Kertas Kop Resmi Laporan Himpunan A4 dan 10 lembar Lembar Asistensi Lab berstempel basah.',
            ],
        ];
        $filters = ['all' => 'Semua Paket', 'bundel' => 'Bundel Lengkap', 'isi-ulang' => 'Isi Ulang'];
    @endphp

    <div class="mx-auto flex w-full max-w-[1440px] flex-col gap-space-xl px-margin-mobile py-space-lg md:px-margin">
        {{-- Header Katalog --}}
        <section class="flex flex-col gap-space-md">    
            <div class="flex flex-col gap-space-lg lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="font-headline-lg text-headline-lg tracking-tight text-text-primary">Katalog Produk</h1>
                    <p class="mt-1.5 font-body-md text-body-md text-text-secondary">Pilih paket kertas laporan resmi
                        berstempel basah HIMAKA. Ambil langsung (COD / QRIS) di Sekretariat HIMAKA Gedung D Lt. 5
                        (D.507).</p>
                </div>
                {{-- Filter Paket --}}
                <div aria-label="Filter paket" role="group"
                    class="inline-flex max-w-full items-center gap-1 self-start overflow-x-auto rounded-full border border-border-subtle bg-surface-container-low p-1">
                    @foreach ($filters as $filter => $label)
                        <button aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}"
                            class="filter-chip whitespace-nowrap rounded-full px-4 py-2 font-label-md text-label-md text-text-secondary transition-colors hover:text-text-primary aria-pressed:bg-surface aria-pressed:text-text-primary aria-pressed:shadow-sm"
                            data-filter="{{ $filter }}" type="button">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Grid Kartu Produk --}}
        <section aria-label="Daftar paket praktikum" class="grid grid-cols-1 gap-gutter md:grid-cols-2 xl:grid-cols-3"
            id="product-grid">
            @foreach ($products as $product)
                <article
                    class="product-card group flex flex-col overflow-hidden rounded-3xl border border-border-subtle bg-surface shadow-sm transition-shadow hover:shadow-md"
                    data-category="{{ $product['category'] }}">
                    {{-- Gambar & Badge --}}
                    <div class="relative aspect-[4/3] overflow-hidden bg-surface-container-low">
                        <img alt="{{ $product['alt'] }}"
                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                            loading="lazy" src="{{ $product['image'] }}">
                        <div class="absolute left-space-md top-space-md flex flex-wrap gap-space-xs">
                            <span
                                class="rounded-full px-3 py-1 font-label-md text-label-md shadow-sm {{ $product['badge_class'] }}">{{ $product['badge'] }}</span>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-space-sm p-space-lg">
                        <p class="font-label-md text-label-md uppercase tracking-wider text-text-muted">
                            {{ $product['label'] }}</p>
                        <h2 class="font-headline-md text-headline-md text-text-primary">{{ $product['title'] }}</h2>

                        {{-- Isi Paket --}}
                        <ul class="mt-space-xs flex flex-col gap-1.5">
                            @foreach ($product['items'] as $item)
                                <li class="flex items-start gap-2 font-body-sm text-body-sm text-text-secondary">
                                    <span
                                        class="material-symbols-outlined mt-px text-[16px] text-status-success">check_circle</span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>

                        {{-- Harga & Status --}}
                        <div class="mt-auto flex items-baseline justify-between gap-space-sm pt-space-md">
                            <span class="font-headline-lg text-headline-lg text-text-primary">{{ $product['price'] }}</span>
                            <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-status-success">
                                <span class="h-1.5 w-1.5 rounded-full bg-status-success"></span>
                                Stok Tersedia
                            </span>
                        </div>

                        {{-- Aksi --}}
                        <div class="flex items-center gap-space-sm border-t border-border-subtle pt-space-md">
                            <button
                                class="order-btn inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-full bg-text-primary px-5 font-label-lg text-label-lg text-surface transition-colors hover:bg-inverse-surface active:scale-[0.98]"
                                data-product="{{ $product['title'] }}" type="button">
                                Pesan Sekarang
                                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </button>
                            <button
                                class="detail-btn inline-flex h-11 items-center justify-center rounded-full border border-border-subtle px-5 font-label-lg text-label-lg text-text-primary transition-colors hover:bg-surface-container-low active:scale-[0.98]"
                                data-detail="{{ $product['detail'] }}" type="button">Detail</button>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
    </div>

    {{-- Toast Notifikasi --}}
    <div aria-live="polite"
        class="pointer-events-none fixed bottom-6 right-6 z-50 translate-y-24 opacity-0 transition-all duration-300"
        id="toast-notification">
        <div class="flex items-center gap-3 rounded-xl border border-border-subtle bg-surface-card px-5 py-3.5 shadow-xl">
            <span class="material-symbols-outlined text-[20px] text-status-success">check_circle</span>
            <span class="font-body-md text-body-md text-text-primary" id="toast-text"></span>
        </div>
    </div>

    {{-- Modal Detail Paket --}}
    <dialog aria-labelledby="detail-modal-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl border border-border-subtle bg-surface p-0 text-text-primary shadow-2xl backdrop:bg-black/40"
        id="detail-modal">
        <div class="flex flex-col gap-space-md p-space-lg">
            <div class="flex items-start justify-between gap-space-md border-b border-border-subtle pb-space-sm">
                <h2 class="font-headline-md text-headline-md text-text-primary" id="detail-modal-title">Detail Paket</h2>
                <button aria-label="Tutup detail"
                    class="flex h-8 w-8 items-center justify-center rounded-full text-text-secondary transition-colors hover:bg-surface-container-low hover:text-text-primary"
                    data-close-modal type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            <p class="font-body-md text-body-md text-text-secondary" id="modal-body"></p>
            <button
                class="inline-flex h-11 items-center justify-center rounded-full bg-text-primary px-5 font-label-lg text-label-lg text-surface transition-colors hover:bg-inverse-surface"
                data-close-modal type="button">Mengerti</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    @vite('resources/js/user/katalog-produk.js')
@endpush
