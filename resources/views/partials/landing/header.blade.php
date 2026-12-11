<header class="fixed top-0 w-full z-50 bg-surface/80 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
    <div class="h-16 max-w-7xl mx-auto px-6 lg:px-12 flex items-center justify-between gap-4">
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
        <nav class="hidden xl:flex items-center gap-1.5">
            <x-nav-link href="{{ route('beranda') }}" :active="request()->routeIs('beranda', 'home')">Beranda</x-nav-link>
            <x-nav-link href="{{ route('alur-pemesanan') }}" :active="request()->routeIs('alur-pemesanan')">Alur Pemesanan</x-nav-link>
            <x-nav-link href="{{ route('ketentuan-cod') }}" :active="request()->routeIs('ketentuan-cod')">Ketentuan COD</x-nav-link>
            <x-nav-link href="{{ route('orders.lookup') }}" :active="request()->routeIs('orders.lookup')">Cek Status Tiket</x-nav-link>
        </nav>
        <div class="flex items-center gap-3">
            <button
                class="xl:hidden inline-flex h-10 w-10 items-center justify-center rounded-full text-text-primary transition-colors hover:bg-surface-container-low"
                type="button"
                aria-controls="landing-mobile-nav"
                aria-expanded="false"
                aria-label="Buka menu navigasi"
                onclick="toggleMobileNav('landing-mobile-nav', this)">
                <span class="material-symbols-outlined text-[22px]">menu</span>
            </button>
            <a class="hidden sm:inline-flex items-center justify-center font-label-lg text-label-lg bg-text-primary text-surface px-5 py-2 rounded-full hover:bg-neutral-800 transition-all"
                data-path="login" href="/login">Pesan Sekarang / Login</a>
        </div>
    </div>
    <nav class="hidden xl:hidden border-t border-border-subtle bg-surface px-4 py-3 shadow-lg"
        id="landing-mobile-nav" aria-label="Navigasi mobile">
        <div class="flex flex-col gap-1 font-label-lg text-label-lg">
            <x-nav-link href="{{ route('beranda') }}" :active="request()->routeIs('beranda', 'home')">Beranda</x-nav-link>
            <x-nav-link href="{{ route('alur-pemesanan') }}" :active="request()->routeIs('alur-pemesanan')">Alur Pemesanan</x-nav-link>
            <x-nav-link href="{{ route('ketentuan-cod') }}" :active="request()->routeIs('ketentuan-cod')">Ketentuan COD</x-nav-link>
            <x-nav-link href="{{ route('orders.lookup') }}" :active="request()->routeIs('orders.lookup')">Cek Status Tiket</x-nav-link>
        </div>
        <a class="mt-3 inline-flex w-full items-center justify-center rounded-full bg-text-primary px-5 py-2.5 font-label-lg text-label-lg text-surface sm:hidden"
            href="/login">Pesan Sekarang / Login</a>
    </nav>
</header>
