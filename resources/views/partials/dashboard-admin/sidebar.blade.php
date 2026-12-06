<aside
    class="fixed left-0 top-0 bottom-0 w-72 bg-surface z-50 flex flex-col justify-between py-space-xl px-space-lg border-r border-black/[0.04]">
    <div class="flex flex-col gap-space-xl">
        <!-- Brand / Logo -->
        <div class="flex items-center gap-space-md px-space-xs">
            <div class="w-10 h-10 rounded-2xl bg-text-primary flex items-center justify-center text-surface shadow-sm">
                <span class="material-symbols-outlined text-[22px]">local_printshop</span>
            </div>
            <div class="flex flex-col">
                <span class="font-headline-sm text-headline-sm text-text-primary leading-tight tracking-tight">Luna
                    Paper</span>
                <span class="font-label-xs text-label-xs text-text-tertiary uppercase tracking-wider">Admin Portal</span>
            </div>
        </div>
        <!-- Navigation -->
        <nav class="flex flex-col gap-space-md" aria-label="Navigasi utama">
            <x-sidebar route="dashboard" icon="grid_view">Dashboard</x-sidebar>
            <x-sidebar route="pesanan" pattern="pesanan*" icon="receipt_long">Pesanan</x-sidebar>
            <x-sidebar route="stok" pattern="stok*" icon="layers">Stok &amp; Jenis Kertas</x-sidebar>
            @if (auth()->user()->role->canViewFinance())
                <x-sidebar route="keuangan" pattern="keuangan*" icon="account_balance_wallet">Keuangan</x-sidebar>
            @endif
            @if (auth()->user()->role->canManageUsers())
                <x-sidebar route="user" pattern="user*" icon="groups">Kelola User</x-sidebar>
            @endif
        </nav>
    </div>

    <!-- Footer / User Profile & Logout -->
    @php
        $user = auth()->user();
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->join('');
    @endphp
    <div class="flex flex-col gap-space-md pt-space-lg bg-surface">
        <div class="p-space-md bg-surface-container-low rounded-2xl flex items-center gap-space-md">
            <div
                class="w-9 h-9 rounded-full bg-surface flex items-center justify-center text-text-primary shadow-sm font-label-sm text-label-sm font-semibold">
                {{ $initials }}</div>
            <div class="flex flex-col min-w-0 flex-1">
                <span class="font-label-md text-label-md text-text-primary truncate">{{ $user->name }}</span>
                <span class="font-label-xs text-label-xs text-text-secondary truncate">{{ $user->role->label() }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full flex items-center gap-space-md px-space-lg py-space-sm rounded-full font-label-md text-label-md text-status-danger hover:bg-error-container hover:text-on-error-container transition-all duration-150">
                <span class="material-symbols-outlined text-[18px]">logout</span>
                <span>Keluar Portal</span>
            </button>
        </form>
    </div>
</aside>
