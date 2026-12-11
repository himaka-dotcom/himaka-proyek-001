<aside
    id="admin-sidebar"
    class="fixed left-0 top-0 bottom-0 w-[var(--sidebar-w)] bg-surface z-50 flex flex-col justify-between py-space-xl px-space-lg border-r border-black/[0.04]">
    <div class="flex flex-col gap-space-xl">
        <!-- Brand / Logo -->
        <div class="flex items-center gap-space-md px-space-xs">
            <img alt="Logo HIMAKA" class="h-10 w-10 shrink-0 object-contain"
                src="{{ asset('images/logo-himaka.svg') }}">
            <div class="flex min-w-0 flex-col">
                <span class="font-headline-sm text-headline-sm text-text-primary leading-tight tracking-tight">HIMAKA</span>
                <span class="font-label-xs text-label-xs text-text-tertiary leading-tight">Himpunan Mahasiswa Teknik Informatika</span>
            </div>
            <button type="button" data-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="true"
                class="ml-auto shrink-0 p-space-xs text-text-secondary hover:text-text-primary transition-colors">
                <span class="material-symbols-outlined text-[20px]">menu_open</span>
            </button>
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

    <div id="sidebar-resizer"
        class="absolute inset-y-0 right-0 w-1.5 cursor-col-resize touch-none hover:bg-brand-subtle active:bg-brand-subtle focus-visible:bg-brand-subtle focus-visible:outline-none"
        role="separator" aria-orientation="vertical" aria-label="Atur lebar sidebar" aria-valuemin="240"
        aria-valuemax="420" aria-valuenow="288" tabindex="0"></div>
</aside>

<button id="sidebar-open" type="button" data-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="false"
    class="fixed left-0 top-20 z-50 items-center justify-center rounded-r-xl border border-l-0 border-border-default bg-surface px-1.5 py-3 text-text-secondary shadow-sm transition-colors hover:text-text-primary">
    <span class="material-symbols-outlined text-[20px]">chevron_right</span>
</button>
