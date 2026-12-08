<header class="sticky top-0 z-50 w-full border-b border-border-subtle bg-surface-card/80 backdrop-blur-md">
    <div class="flex w-full items-center justify-between gap-4 px-4 py-2.5 sm:px-6 lg:px-8">
        <a class="group flex shrink-0 items-center gap-2.5" href="#" title="HIMAKA">
            <span
                class="flex h-9 w-9 items-center justify-center rounded-full bg-text-primary text-sm font-extrabold tracking-tighter text-surface shadow-sm transition-transform group-hover:scale-95">H</span>
            <span class="flex flex-col">
                <span class="text-xs font-black uppercase leading-tight tracking-widest text-text-primary">HIMAKA</span>
                <span class="text-[9px] font-medium leading-none tracking-wider text-text-muted">LAB DIVISION</span>
            </span>
        </a>

        {{-- Navbar --}}
        <nav class="hidden items-center gap-5 text-xs font-semibold md:flex" aria-label="Navigasi user">
            <x-nav-link :href="route('detail-produk')" :active="request()->routeIs('detail-produk*')"> Produk</x-nav-link>
            <x-nav-link :href="route('detail-produk')" :active="request()->routeIs('detail-produk*')"> Produk </x-nav-link>
            {{-- <x-nav-link :href="route('pesanan-saya')" :active="request()->routeIs('pesanan-saya*')"> Pesanan Saya</x-nav-link> --}}
            <x-nav-link :href="route('riwayat-pesanan')" :active="request()->routeIs('riwayat-pesanan*')"> Riwayat Pesanan</x-nav-link> 
        </nav>

        <div class="flex shrink-0 items-center gap-2">
            <button aria-label="Cart"
                class="relative flex h-9 w-9 items-center justify-center rounded-full border border-border-subtle bg-surface-card text-text-primary transition-colors hover:bg-surface-container-low"
                type="button">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2"></path>
                </svg>
                <span
                    class="absolute -right-1 -top-1 flex h-4 w-4 items-center justify-center rounded-full bg-text-primary text-[9px] font-bold text-surface">1</span>
            </button>
            <a class="inline-flex items-center gap-2 rounded-full border border-border-subtle bg-surface-card px-3.5 py-1.5 text-xs font-bold text-text-primary shadow-sm transition-colors hover:bg-surface-container-low"
                href="/profile" aria-label="Akun">
                <svg class="h-3.5 w-3.5 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2"></path>
                </svg>
            </a>
        </div>
    </div>
</header>
