@extends('layouts.user')

@section('title', 'Katalog Produk — HIMAKA Logistik')

@section('description', 'Pilih paket kertas laporan resmi berstempel basah HIMAKA. Ambil langsung (COD / QRIS) di Sekretariat HIMAKA Gedung D Lt. 5 (D.507).')

@section('content')
    @php
        $categories = $packages->pluck('category')->filter()->unique('slug')->sortBy('sort_order')->values();
        $images = [
            'PKT-A01' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDgu_Ps5le7bMQpgpsM-L3hUkjybFyTBREtzm44DtgcYrXaNHsez7PAHBIjX_D0qNaD2SLKfHMuy-ip9WhmWiUoCmdOylVSO-GCqGjYim_NwVmbw9amG8cqZnCKyoH40eyqMzxHBgZLC_viPhDWipYtR0NuUS5bbEw2Ev425FJvmhY-_9VjDSbzdZi02I6pPg1vQaihsFBjpF_nTGsq-d2Z6fOr_sjfgPGAwratwY5k',
        ];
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
                    <button aria-pressed="true"
                        class="filter-chip whitespace-nowrap rounded-full px-4 py-2 font-label-md text-label-md text-text-secondary transition-colors hover:text-text-primary aria-pressed:bg-surface aria-pressed:text-text-primary aria-pressed:shadow-sm"
                        data-filter="all" type="button">Semua Paket</button>
                    @foreach ($categories as $category)
                        <button aria-pressed="false"
                            class="filter-chip whitespace-nowrap rounded-full px-4 py-2 font-label-md text-label-md text-text-secondary transition-colors hover:text-text-primary aria-pressed:bg-surface aria-pressed:text-text-primary aria-pressed:shadow-sm"
                            data-filter="{{ $category->slug }}" type="button">{{ $category->name }}</button>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Grid Kartu Produk --}}
        <section aria-label="Daftar paket praktikum" class="grid grid-cols-1 gap-gutter md:grid-cols-2 xl:grid-cols-3"
            id="product-grid">
            @forelse ($packages as $package)
                <article
                    class="product-card group flex flex-col overflow-hidden rounded-3xl border border-border-subtle bg-surface shadow-sm transition-shadow hover:shadow-md"
                    data-category="{{ $package->category?->slug ?? 'lainnya' }}" data-stock="{{ $package->stock }}">
                    {{-- Gambar --}}
                    <div class="relative aspect-[4/3] overflow-hidden bg-surface-container-low">
                        @if ($image = $images[$package->code] ?? null)
                            <img alt="Foto {{ $package->name }}"
                                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                loading="lazy" src="{{ $image }}">
                        @else
                            <div class="flex h-full items-center justify-center">
                                <span class="material-symbols-outlined text-[48px] text-text-muted">inventory_2</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col gap-space-sm p-space-lg">
                        <p class="font-label-md text-label-md uppercase tracking-wider text-text-muted">
                            {{ $package->category?->name ?? 'Paket Praktikum' }}</p>
                        <h2 class="font-headline-md text-headline-md text-text-primary">{{ $package->name }}</h2>

                        {{-- Isi Paket --}}
                        <ul class="mt-space-xs flex flex-col gap-1.5">
                            @foreach (array_filter(array_map('trim', explode(',', $package->specification ?? ''))) as $item)
                                <li class="flex items-start gap-2 font-body-sm text-body-sm text-text-secondary">
                                    <span
                                        class="material-symbols-outlined mt-px text-[16px] text-status-success">check_circle</span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>

                        {{-- Harga & Status --}}
                        <div class="mt-auto flex items-baseline justify-between gap-space-sm pt-space-md">
                            <span class="font-headline-lg text-headline-lg text-text-primary">Rp {{ number_format((float) $package->price, 0, ',', '.') }}</span>
                            @if ($package->stock < 1)
                                <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-error">
                                    <span class="h-1.5 w-1.5 rounded-full bg-error"></span>
                                    Stok Habis
                                </span>
                            @elseif ($package->is_low_stock)
                                <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-status-pending">
                                    <span class="h-1.5 w-1.5 rounded-full bg-status-pending"></span>
                                    Stok Terbatas
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-status-success">
                                    <span class="h-1.5 w-1.5 rounded-full bg-status-success"></span>
                                    Stok Tersedia
                                </span>
                            @endif
                        </div>

                        {{-- Aksi --}}
                        <div class="flex items-center gap-space-sm border-t border-border-subtle pt-space-md">
                            <button
                                class="order-btn inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-full bg-text-primary px-5 font-label-lg text-label-lg text-surface transition-colors hover:bg-inverse-surface active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
                                data-product="{{ $package->name }}" type="button" @disabled($package->stock < 1)>
                                Pesan Sekarang
                                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </button>
                            <button
                                class="detail-btn inline-flex h-11 items-center justify-center rounded-full border border-border-subtle px-5 font-label-lg text-label-lg text-text-primary transition-colors hover:bg-surface-container-low active:scale-[0.98]"
                                data-detail="{{ $package->description ?? $package->specification ?? '' }}"
                                type="button">Detail</button>
                        </div>
                    </div>
                </article>
            @empty
                <div
                    class="col-span-full flex flex-col items-center justify-center gap-space-md rounded-3xl border border-dashed border-border-subtle bg-surface p-space-2xl text-center">
                    <span class="material-symbols-outlined text-[48px] text-text-muted">inventory_2</span>
                    <p class="font-headline-md text-headline-md text-text-primary">Belum ada paket yang dijual</p>
                    <p class="font-body-md text-body-md text-text-secondary">Paket praktikum akan tampil di sini setelah
                        diaktifkan oleh pengelola.</p>
                </div>
            @endforelse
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
