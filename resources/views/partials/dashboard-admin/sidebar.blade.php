<aside
    class="fixed left-0 top-0 bottom-0 w-72 bg-surface z-50 flex flex-col justify-between py-space-xl px-space-lg border-r border-black/[0.04]">
    <div class="flex flex-col gap-space-xl">
        <!-- Brand / Logo -->
        <div class="flex items-center gap-space-md px-space-xs">
            <div class="w-10 h-10 rounded-2xl bg-text-primary flex items-center justify-center text-surface shadow-sm">
                    <span class="material-symbols-outlined text-[22px]">local_printshop</span>
            </div>
            <div class="flex flex-col">
                <span class="font-headline-sm text-headline-sm text-text-primary leading-tight tracking-tight">HIMACHA
                    &gt;&lt;&nbsp;</span>
                <span class="font-label-xs text-label-xs text-text-tertiary uppercase tracking-wider">Admin Portal</span>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex flex-col gap-space-xs"
            data-active-classes="bg-text-primary text-surface font-label-md shadow-sm">
            <a @if (request()->is('dashboard')) aria-current="page" @endif
                class="flex items-center gap-space-md px-space-lg py-space-md rounded-full transition-all duration-150 {{ request()->is('dashboard') ? 'bg-text-primary text-surface font-label-md shadow-sm' : 'font-label-md text-label-md text-text-secondary hover:bg-surface-container-low hover:text-text-primary' }}"
                data-path="dashboard" href="{{ route('dashboard') }}">
                <span class="material-symbols-outlined text-[20px]">grid_view</span>
                <span>Dashboard</span>
            </a>

            <a @if (request()->is('pesanan')) aria-current="page" @endif
                class="flex items-center gap-space-md px-space-lg py-space-md rounded-full transition-all duration-150 {{ request()->is('pesanan') ? 'bg-text-primary text-surface font-label-md shadow-sm' : 'font-label-md text-label-md text-text-secondary hover:bg-surface-container-low hover:text-text-primary' }}"
                data-path="pesanan" href="{{ route('pesanan') }}">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                <span>Pesanan</span>
            </a>

            <a @if (request()->is('stok')) aria-current="page" @endif
                class="flex items-center gap-space-md px-space-lg py-space-md rounded-full transition-all duration-150 {{ request()->is('stok') ? 'bg-text-primary text-surface font-label-md shadow-sm' : 'font-label-md text-label-md text-text-secondary hover:bg-surface-container-low hover:text-text-primary' }}"
                data-path="stok-dan-jenis-kertas" href="{{ route('stok') }}">
                <span class="material-symbols-outlined text-[20px]">layers</span>
                <span>Stok &amp; Jenis Kertas</span>
            </a>

            <a @if (request()->is('keuangan')) aria-current="page" @endif
                class="flex items-center gap-space-md px-space-lg py-space-md rounded-full transition-all duration-150 {{ request()->is('keuangan') ? 'bg-text-primary text-surface font-label-md shadow-sm' : 'font-label-md text-label-md text-text-secondary hover:bg-surface-container-low hover:text-text-primary' }}"
                data-path="keuangan" href="{{ route('keuangan') }}">
                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                <span>Keuangan</span>
            </a>
            <a @if (request()->is('user')) aria-current="page" @endif
                class="flex items-center gap-space-md px-space-lg py-space-md rounded-full transition-all duration-150 {{ request()->is('user') ? 'bg-text-primary text-surface font-label-md shadow-sm' : 'font-label-md text-label-md text-text-secondary hover:bg-surface-container-low hover:text-text-primary' }}"
                data-path="user" href="{{ route('user') }}">
                <span class="material-symbols-outlined">
                    groups
                </span>
                <span>Kelola User</span>
            </a>
        </nav>
    </div>

    <!-- Footer / User Profile & Logout -->
    <div class="flex flex-col gap-space-md pt-space-lg bg-surface">
        <div class="p-space-md bg-surface-container-low rounded-2xl flex items-center gap-space-md">
            <div
                class="w-9 h-9 rounded-full bg-surface flex items-center justify-center text-text-primary shadow-sm font-label-sm text-label-sm font-semibold">
                AP</div>
            <div class="flex flex-col min-w-0 flex-1">
                <span class="font-label-md text-label-md text-text-primary truncate">Admin Piket</span>
                <span class="font-label-xs text-label-xs text-text-secondary truncate">Lab HIMAKA</span>
            </div>
        </div>

        <a class="flex items-center gap-space-md px-space-lg py-space-sm rounded-full font-label-md text-label-md text-status-danger hover:bg-error-container hover:text-on-error-container transition-all duration-150"
            data-path="login" href="#">
            <span class="material-symbols-outlined text-[18px]">logout</span>
            <span>Keluar Portal</span>
        </a>
    </div>
</aside>
