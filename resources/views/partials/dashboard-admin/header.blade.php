<header
    class="fixed top-0 left-[var(--sidebar-offset)] right-0 h-16 bg-surface/85 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.03)] z-40 px-space-xl flex items-center justify-end">
    <div class="flex items-center gap-space-lg">
        <!-- Notifikasi -->
        <button class="relative p-space-xs text-text-secondary hover:text-text-primary transition-colors" type="button">
            <span class="material-symbols-outlined text-[22px]">notifications</span>
            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-brand-accent ring-2 ring-surface"></span>
        </button>
        <!-- Avatar Profil -->
        {{-- <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center">
            <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
        </div> --}}
        <a class="inline-flex items-center gap-2 rounded-full border border-border-subtle bg-surface-card px-3.5 py-1.5 text-xs font-bold text-text-primary shadow-sm transition-colors hover:bg-surface-container-low"
            href="/profile" aria-label="Akun">
            <svg class="h-3.5 w-3.5 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                aria-hidden="true">
                <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round"
                    stroke-linejoin="round" stroke-width="2"></path>
            </svg>
        </a>
    </div>
</header>
