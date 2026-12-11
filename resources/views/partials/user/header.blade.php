<header class="sticky top-0 z-50 w-full border-b border-border-subtle bg-surface-card/80 backdrop-blur-md">
    <div class="flex w-full items-center justify-between gap-4 px-4 py-2.5 sm:px-6 lg:px-8">
        <a class="group flex shrink-0 items-center gap-2.5" href="{{ route('katalog-produk') }}" title="HIMAKA">
            <img alt="Logo HIMAKA" class="h-9 w-9 shrink-0 object-contain transition-transform group-hover:scale-95"
                src="{{ asset('images/logo-himaka.svg') }}">
            <span class="flex min-w-0 flex-col">
                <span class="text-sm font-black uppercase leading-none tracking-wide text-text-primary">HIMAKA</span>
                <span class="mt-1 hidden text-[10px] font-medium leading-none text-text-muted sm:block">
                    Himpunan Mahasiswa Teknik Informatika
                </span>
            </span>
        </a>
        {{-- Navbar --}}
        <nav class="hidden items-center gap-5 text-xs font-semibold md:flex" aria-label="Navigasi user">
            <x-nav-link :href="route('katalog-produk')" :active="request()->routeIs('katalog-produk*')"> Produk</x-nav-link>
            <x-nav-link :href="route('riwayat-pesanan')" :active="request()->routeIs('riwayat-pesanan*')"> Riwayat Pesanan</x-nav-link> 
        </nav>
        <div class="flex shrink-0 items-center gap-2">
            <button aria-label="Cart"
                class="relative flex h-10 w-10 items-center justify-center rounded-full border border-border-subtle bg-surface-card text-text-primary transition-colors hover:bg-surface-container-low"
                type="button">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2"></path>
                </svg>
                <span
                    class="absolute -right-1 -top-1 flex h-4 w-4 items-center justify-center rounded-full bg-text-primary text-[9px] font-bold text-surface"
                    id="cart-badge">1</span>
            </button>
            <a class="inline-flex items-center gap-2 rounded-full border border-border-subtle bg-surface-card px-3.5 py-1.5 text-xs font-bold text-text-primary shadow-sm transition-colors hover:bg-surface-container-low"
                href="/profile" aria-label="Akun">
                <svg class="h-3.5 w-3.5 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2"></path>
                </svg>
            </a>
            <button
                class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-full border border-border-subtle bg-surface-card text-text-primary transition-colors hover:bg-surface-container-low"
                type="button"
                aria-controls="user-mobile-nav"
                aria-expanded="false"
                aria-label="Buka menu navigasi"
                onclick="toggleMobileNav('user-mobile-nav', this)">
                <span class="material-symbols-outlined text-[22px]">menu</span>
            </button>
        </div>
    </div>
    <nav class="hidden md:hidden border-t border-border-subtle bg-surface-card px-4 py-3 text-xs font-semibold"
        id="user-mobile-nav" aria-label="Navigasi user mobile">
        <div class="flex flex-col gap-1">
            <x-nav-link class="w-full" :href="route('katalog-produk')" :active="request()->routeIs('katalog-produk*')">Produk</x-nav-link>
            <x-nav-link class="w-full" :href="route('riwayat-pesanan')" :active="request()->routeIs('riwayat-pesanan*')">Riwayat Pesanan</x-nav-link>
            <x-nav-link class="w-full" :href="route('profile')" :active="request()->routeIs('profile*')">Profil</x-nav-link>
        </div>
    </nav>
</header>
