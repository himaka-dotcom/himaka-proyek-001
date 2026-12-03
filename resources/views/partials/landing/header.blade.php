<header
            class="fixed top-0 w-full z-50 bg-surface/80 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"
        >
            <div
                class="h-16 max-w-7xl mx-auto px-6 lg:px-12 flex items-center justify-between gap-4"
            >
                <div class="flex items-center gap-3">
                    <div class="flex flex-col">
                        <span
                            class="font-headline-sm text-headline-sm font-bold tracking-tight text-text-primary leading-none"
                            >Luna Paper</span
                        >
                    </div>
                </div>
                <nav class="hidden xl:flex items-center gap-1.5">
                    <x-nav-link href="{{ route('beranda') }}" :active="request()->routeIs('beranda', 'home')">Beranda</x-nav-link>
                    <x-nav-link href="{{ route('alur-pemesanan') }}" :active="request()->routeIs('alur-pemesanan')">Alur Pemesanan</x-nav-link>
                    <x-nav-link href="{{ route('ketentuan-cod') }}" :active="request()->routeIs('ketentuan-cod')">Ketentuan COD</x-nav-link>
                    <x-nav-link href="{{ route('cek-status-tiket') }}" :active="request()->routeIs('cek-status-tiket')">Cek Status Tiket</x-nav-link>
                </nav>
                <div class="flex items-center gap-3">
                    <a
                        class="hidden sm:inline-flex items-center justify-center font-label-lg text-label-lg bg-text-primary text-surface px-5 py-2 rounded-full hover:bg-neutral-800 transition-all"
                        data-path="login"
                        href="/login"
                        >Pesan Sekarang / Login</a
                    >
                </div>
            </div>
        </header>