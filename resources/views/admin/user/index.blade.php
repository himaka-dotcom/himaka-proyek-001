@php
    $tabs = [
        'all' => ['Semua User', $tabCounts['all']],
        'admin' => ['Admin Lab', $tabCounts['admin']],
        'petugas' => ['Petugas Piket', $tabCounts['petugas']],
        'inactive' => ['Non-Aktif', $tabCounts['inactive']],
    ];
    // tab baru → reset ke halaman 1, filter lain (q/status/shift) tetap ikut
    $tabUrl = fn(string $key) => route('user', array_merge(request()->except(['page']), ['tab' => $key]));
@endphp
@extends('layouts.dashboard')

@section('title', 'Kelola Pengguna - HIMAKA Admin Portal')

@section('content')
    <div class="p-8 max-w-7xl w-full mx-auto space-y-6">
        <div class="flex flex-col w-full gap-6">
            <!-- Header & Quick Actions Bar -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Kelola Data User </h1>
                    <p class="font-body-lg text-body-lg text-text-secondary max-w-2xl">
                        Kelola Hak Akses Setiap User
                    </p>
                </div>
                <!-- Quick Actions -->
                <div class="flex items-center gap-2.5 flex-wrap">
                    <button
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface text-text-primary hover:bg-surface-container-low transition-colors shadow-sm font-label-md text-label-md font-semibold"
                        type="button">
                        <span class="material-symbols-outlined text-[19px] text-text-secondary">description</span>
                        <span>Log Aktivitas</span>
                    </button>
                    <button
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface text-text-primary hover:bg-surface-container-low transition-colors shadow-sm font-label-md text-label-md font-semibold"
                        type="button">
                        <span class="material-symbols-outlined text-[19px] text-text-secondary">event_note</span>
                        <span>Atur Shift Piket</span>
                    </button>
                    <button
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-text-primary text-surface hover:bg-ink-hover transition-colors shadow-md font-label-md text-label-md font-semibold"
                        onclick="openUserModal()" type="button">
                        <span class="material-symbols-outlined text-[19px]">person_add</span>
                        <span>Tambah User Baru</span>
                    </button>
                </div>
            </div>
            <!-- Notifikasi hasil aksi -->
            @if (session('status'))
                <div
                    class="px-5 py-3 rounded-2xl bg-status-success/10 text-status-success font-label-md text-label-md">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div
                    class="px-5 py-3 rounded-2xl bg-status-danger/10 text-status-danger font-label-md text-label-md">
                    {{ $errors->first() }}
                </div>
            @endif
            <!-- 4 Kartu KPI Bento Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <!-- Card 1: Total Pengguna -->
                <div
                    class="bg-surface rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between">
                        <div
                            class="w-10 h-10 rounded-2xl bg-surface-container flex items-center justify-center text-text-primary">
                            <span class="material-symbols-outlined text-[22px]">group</span>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-low text-text-secondary font-label-xs text-label-xs font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                            {{ $stats['verified_pct'] }}% Terverifikasi
                        </span>
                    </div>
                    <div class="mt-6 flex flex-col">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['total'] }}</span>
                        <span class="font-label-sm text-label-sm text-text-secondary mt-0.5">Total Pengguna
                            Terdaftar</span>
                    </div>
                </div>
                <!-- Card 2: Admin Utama -->
                <div
                    class="bg-accent-lavender rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between">
                        <div
                            class="w-10 h-10 rounded-2xl bg-surface/80 backdrop-blur-sm flex items-center justify-center text-brand-accent">
                            <span class="material-symbols-outlined text-[22px]">verified_user</span>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface/80 text-brand-accent font-label-xs text-label-xs font-semibold backdrop-blur-sm">
                            Akses Penuh Sistem
                        </span>
                    </div>
                    <div class="mt-6 flex flex-col">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['staff'] }}</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Admin Lab &amp;
                            Koordinator</span>
                    </div>
                </div>
                <!-- Card 3: Petugas Piket Aktif -->
                <div
                    class="bg-accent-cream rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between">
                        <div
                            class="w-10 h-10 rounded-2xl bg-surface/80 backdrop-blur-sm flex items-center justify-center text-status-warning">
                            <span class="material-symbols-outlined text-[22px]">badge</span>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface/80 text-status-warning font-label-xs text-label-xs font-semibold backdrop-blur-sm">
                            Pagi &amp; Siang On-duty
                        </span>
                    </div>
                    <div class="mt-6 flex flex-col">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['petugas'] }}</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Petugas Piket Hari
                            Ini</span>
                    </div>
                </div>
                <!-- Card 4: Sesi Login Aktif -->
                <div
                    class="bg-accent-sky rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between">
                        <div
                            class="w-10 h-10 rounded-2xl bg-surface/80 backdrop-blur-sm flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[22px]">sensors</span>
                        </div>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface/80 text-primary font-label-xs text-label-xs font-semibold backdrop-blur-sm">
                            Realtime di Sekre &amp; Lab
                        </span>
                    </div>
                    <div class="mt-6 flex flex-col">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['online'] }}</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Sesi Login Aktif
                            Saat Ini</span>
                    </div>
                </div>
            </div>
            <!-- Kontrol Pencarian, Filter & Tabs -->
            <div
                class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-surface p-2.5 rounded-3xl shadow-sm">
                <!-- Filter Tabs Pill -->
                <div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-full overflow-x-auto">
                    @foreach ($tabs as $key => [$label, $count])
                        <a href="{{ $tabUrl($key) }}"
                            class="px-4 py-1.5 rounded-full font-label-sm text-label-sm whitespace-nowrap transition-colors {{ $tab === $key ? 'bg-surface shadow-sm text-text-primary font-semibold' : 'text-text-secondary hover:text-text-primary font-medium' }}">
                            {{ $label }} <span
                                class="ml-1 text-text-tertiary tabular-nums {{ $tab === $key ? 'font-normal' : '' }}">{{ $count }}</span>
                        </a>
                    @endforeach
                </div>
                <!-- Right Side Controls -->
                <form method="GET" action="{{ route('user') }}"
                    class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <!-- Search Input -->
                    <div class="relative min-w-[280px]">
                        <span
                            class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-tertiary text-[18px]">search</span>
                        <input
                            class="w-full h-10 pl-10 pr-4 rounded-full bg-surface-container-low text-text-primary placeholder:text-text-tertiary font-body-sm text-body-sm focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 transition-all border-none"
                            placeholder="Cari nama, NIM, email, role..." type="search" name="q"
                            value="{{ $q }}">
                    </div>
                    <!-- Dropdown Shift -->
                    <div class="relative">
                        <select
                            class="h-10 pl-3.5 pr-8 rounded-full bg-surface-container-low text-text-primary font-label-sm text-label-sm appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent/30 border-none">
                            <option>Semua Shift / Divisi</option>
                            <option>Shift Pagi (08:00 - 12:00)</option>
                            <option>Shift Siang (12:00 - 16:00)</option>
                            <option>Shift Fleksibel Lab</option>
                        </select>
                        <span
                            class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-text-tertiary text-[16px] pointer-events-none">expand_more</span>
                    </div>
                    <!-- Dropdown Status -->
                    <div class="relative">
                        <select
                            class="h-10 pl-3.5 pr-8 rounded-full bg-surface-container-low text-text-primary font-label-sm text-label-sm appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent/30 border-none">
                            <option>Status: Semua</option>
                            <option selected="">Status: Aktif</option>
                            <option>Status: Non-Aktif / Izin</option>
                        </select>
                        <span
                            class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-text-tertiary text-[16px] pointer-events-none">expand_more</span>
                    </div>
                </form>
            </div>
            <!-- Bento Card Table Pengguna -->
            <div class="bg-surface rounded-3xl shadow-sm overflow-hidden flex flex-col">
                <!-- Table Header & Bulk Actions Bar -->
                <div class="px-6 py-4 flex items-center justify-between bg-surface">
                    <div class="flex items-center gap-2">
                        <span class="font-headline-sm text-headline-sm text-text-primary font-semibold">Daftar
                            Petugas &amp; Hak Akses</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            class="p-2 rounded-full hover:bg-surface-container-low text-text-secondary transition-colors"
                            title="Export Excel / CSV" type="button">
                            <span class="material-symbols-outlined text-[20px]">download</span>
                        </button>
                        <button
                            class="p-2 rounded-full hover:bg-surface-container-low text-text-secondary transition-colors"
                            title="Muat Ulang Data" type="button">
                            <span class="material-symbols-outlined text-[20px]">refresh</span>
                        </button>
                    </div>
                </div>
                <!-- Table Responsive Wrapper -->
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low text-text-secondary font-label-sm text-label-sm">
                                <th class="w-12 px-6 py-3.5 font-medium text-center">
                                    <input
                                        class="w-4 h-4 rounded text-brand-accent focus:ring-brand-accent/20 cursor-pointer border-none bg-surface"
                                        type="checkbox">
                                </th>
                                <th class="px-4 py-3.5 font-medium">Profil Pengguna</th>
                                <th class="px-4 py-3.5 font-medium">Role &amp; Hak Akses</th>
                                <th class="px-4 py-3.5 font-medium">Kontak &amp; Email</th>
                                <th class="px-4 py-3.5 font-medium">Jadwal Shift</th>
                                <th class="px-4 py-3.5 font-medium">Terakhir Aktif</th>
                                <th class="px-4 py-3.5 font-medium text-center">Status</th>
                                <th class="px-6 py-3.5 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-low font-body-md text-body-md text-text-primary">
                            @forelse ($users as $user)
                                @php
                                    $profile = $user->profile;
                                    $initials = collect(explode(' ', $user->name))
                                        ->filter()
                                        ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                        ->take(2)
                                        ->implode('');
                                    $online = $profile?->last_login_at?->gt(now()->subMinutes(15));
                                    $modalData = [
                                        'id' => $user->id,
                                        'name' => $user->name,
                                        'email' => $user->email,
                                        'role' => $user->role?->value,
                                        'student_id' => $profile?->student_id,
                                        'phone' => $profile?->phone,
                                        'shift' => $profile?->shift,
                                        'division' => $profile?->division,
                                        'position' => $profile?->position,
                                        'is_active' => (bool) ($profile?->is_active ?? true),
                                        'update_url' => route('user.update', $user),
                                    ];
                                @endphp
                                <tr class="hover:bg-surface-container-low/50 transition-colors group">
                                    <td class="px-6 py-4 text-center">
                                        <input
                                            class="w-4 h-4 rounded text-brand-accent focus:ring-brand-accent/20 cursor-pointer border-none bg-surface-container"
                                            type="checkbox" value="{{ $user->id }}">
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-10 h-10 rounded-2xl bg-brand-accent text-white flex items-center justify-center font-bold text-sm shadow-sm ring-2 ring-brand-subtle">
                                                {{ $initials }}
                                            </div>
                                            <div class="flex flex-col min-w-0">
                                                <span
                                                    class="font-headline-sm text-headline-sm text-text-primary font-semibold leading-tight group-hover:text-brand-accent transition-colors">
                                                    {{ $user->name }}
                                                </span>
                                                <span
                                                    class="font-label-xs text-label-xs text-text-secondary tabular-nums mt-0.5">
                                                    {{ $profile?->student_id ? 'NIM: ' . $profile->student_id : $profile?->position ?? '—' }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-subtle text-brand-accent font-label-xs text-label-xs font-semibold">
                                            <span class="material-symbols-outlined text-[14px]">shield</span>
                                            {{ $user->role?->label() ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-col text-text-secondary font-body-sm text-body-sm">
                                            <span class="text-text-primary font-medium">{{ $user->email }}</span>
                                            <span
                                                class="text-text-tertiary tabular-nums">{{ $profile?->phone ?? '—' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($profile?->shift)
                                            <div class="flex flex-col">
                                                <span class="font-medium text-text-primary">{{ $profile->shift }}</span>
                                                <span
                                                    class="font-label-xs text-label-xs text-text-secondary">{{ $profile->division ?? '—' }}</span>
                                            </div>
                                        @else
                                            <span class="text-text-tertiary">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($online)
                                            <div
                                                class="inline-flex items-center gap-1.5 text-status-success font-label-sm text-label-sm font-semibold">
                                                <span class="w-2 h-2 rounded-full bg-status-success animate-pulse"></span>
                                                Sedang Online
                                            </div>
                                        @elseif ($profile?->last_login_at)
                                            <span
                                                class="font-label-sm text-label-sm text-text-secondary">{{ $profile->last_login_at->diffForHumans() }}</span>
                                        @else
                                            <span class="font-label-sm text-label-sm text-text-tertiary">Belum pernah
                                                login</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span
                                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full font-label-xs text-label-xs font-semibold {{ $profile?->is_active ?? true ? 'bg-status-success/10 text-status-success' : 'bg-status-warning/10 text-status-warning' }}">
                                            {{ $profile?->is_active ?? true ? 'Aktif' : 'Non-Aktif' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-brand-accent hover:bg-brand-subtle transition-colors"
                                                data-user="{{ json_encode($modalData) }}"
                                                onclick="openUserModal(JSON.parse(this.dataset.user))" title="Ubah Data"
                                                type="button">
                                                <span class="material-symbols-outlined text-[17px]">edit</span>
                                            </button>
                                            <button
                                                class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-text-primary hover:bg-surface-container transition-colors"
                                                data-user="{{ json_encode($modalData) }}"
                                                onclick="openUserModal(JSON.parse(this.dataset.user), true)"
                                                title="Reset Sandi" type="button">
                                                <span class="material-symbols-outlined text-[17px]">key</span>
                                            </button>
                                            <button
                                                class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-status-danger hover:bg-status-danger/10 transition-colors"
                                                data-user="{{ json_encode(['id' => $user->id, 'name' => $user->name, 'delete_url' => route('user.destroy', $user)]) }}"
                                                onclick="openDeleteModal(JSON.parse(this.dataset.user))"
                                                title="Hapus User" type="button">
                                                <span class="material-symbols-outlined text-[17px]">delete</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8"
                                        class="px-6 py-10 text-center text-text-secondary font-body-md text-body-md">
                                        Tidak ada pengguna yang cocok dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <!-- Table Pagination Footer -->
                <div class="px-6 py-4 bg-surface flex flex-col sm:flex-row items-center justify-between gap-4">
                    <span class="font-body-sm text-body-sm text-text-secondary">
                        Menampilkan <strong
                            class="text-text-primary tabular-nums font-semibold">{{ $users->firstItem() ?? 0 }}</strong>
                        – <strong
                            class="text-text-primary tabular-nums font-semibold">{{ $users->lastItem() ?? 0 }}</strong>
                        dari <strong class="text-text-primary tabular-nums font-semibold">{{ $users->total() }}</strong>
                        pengguna sistem
                    </span>
                    <div class="flex items-center gap-1.5">
                        @if ($users->onFirstPage())
                            <span
                                class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary font-label-sm text-label-sm font-semibold opacity-40 cursor-not-allowed">Sebelumnya</span>
                        @else
                            <a href="{{ $users->previousPageUrl() }}"
                                class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary hover:text-text-primary font-label-sm text-label-sm font-semibold transition-colors">Sebelumnya</a>
                        @endif
                        <div class="flex items-center gap-1 px-1">
                            {{-- shortcut: semua nomor halaman dirender; bila >10 halaman ganti dengan {{ $users->links() }} --}}
                            @for ($page = 1; $page <= $users->lastPage(); $page++)
                                <a href="{{ $users->url($page) }}"
                                    class="w-8 h-8 rounded-full font-label-sm text-label-sm flex items-center justify-center transition-colors {{ $users->currentPage() === $page ? 'bg-text-primary text-surface font-bold' : 'hover:bg-surface-container-low text-text-primary font-medium' }}">
                                    {{ $page }}
                                </a>
                            @endfor
                        </div>
                        @if ($users->hasMorePages())
                            <a href="{{ $users->nextPageUrl() }}"
                                class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary hover:text-text-primary font-label-sm text-label-sm font-semibold transition-colors">Selanjutnya</a>
                        @else
                            <span
                                class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary font-label-sm text-label-sm font-semibold opacity-40 cursor-not-allowed">Selanjutnya</span>
                        @endif
                    </div>
                </div>
            </div>
            <!-- Bottom Bento Auxiliary Section (Hak Akses Policy & Shift Summary) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- Info Kebijakan Keamanan -->
                <div class="bg-surface rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-10 h-10 rounded-2xl bg-brand-subtle text-brand-accent flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">lock_reset</span>
                        </div>
                        <div class="flex flex-col">
                            <h2 class="font-headline-sm text-headline-sm text-text-primary font-semibold">Kebijakan
                                Hak Akses</h2>
                            <span class="font-label-xs text-label-xs text-text-secondary">Keamanan Akun
                                Multi-Level</span>
                        </div>
                    </div>
                    <p class="font-body-md text-body-md text-text-secondary mt-3">
                        Setiap akun petugas piket wajib mengaktifkan 2FA melalui Google Authenticator dan rotasi
                        kredensial password setiap 60 hari kalender demi keamanan data lab.
                    </p>
                    <div
                        class="mt-4 pt-3 flex items-center justify-between text-brand-accent font-label-sm text-label-sm font-semibold cursor-pointer hover:underline">
                        <span>Pelajari SOP Akses Petugas</span>
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $inputClass = fn(string $field) => 'h-10 px-3.5 rounded-xl bg-surface-container-low text-text-primary placeholder:text-text-tertiary font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-brand-accent/30 border-none' . ($errors->has($field) ? ' ring-2 ring-status-danger/50' : '');
    @endphp

    <!-- Modal Tambah / Ubah User -->
    <div aria-labelledby="userModalTitle" aria-modal="true"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4"
        id="userModal" onclick="if (event.target === this) closeUserModal()" role="dialog">
        <div class="w-full max-w-2xl max-h-[90vh] bg-surface rounded-3xl shadow-2xl flex flex-col overflow-hidden">
            <!-- Modal Top Bar -->
            <div class="px-6 py-4 bg-surface-container-low flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-brand-subtle text-brand-accent flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]" id="userModalIcon">person_add</span>
                    </div>
                    <div class="flex flex-col">
                        <h3 class="font-headline-sm text-headline-sm text-text-primary font-semibold" id="userModalTitle">
                            Tambah User Baru</h3>
                        <p class="font-label-xs text-label-xs text-text-secondary">Akun portal &amp; profil petugas</p>
                    </div>
                </div>
                <button
                    class="w-8 h-8 rounded-full bg-surface hover:bg-surface-container-high flex items-center justify-center text-text-secondary transition-colors"
                    onclick="closeUserModal()" type="button">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <form class="flex-1 flex flex-col min-h-0" id="userForm" method="POST" action="{{ route('user.store') }}">
                @csrf
                <input id="userMethod" name="_method" type="hidden" value="POST">
                <input id="userId" name="user_id" type="hidden" value="{{ old('user_id') }}">

                <!-- Modal Body -->
                <div class="px-6 py-5 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if ($errors->any() && ! $errors->has('user'))
                        <div
                            class="sm:col-span-2 flex items-start gap-2 px-4 py-3 rounded-xl bg-status-danger/10 text-status-danger font-label-sm text-label-sm">
                            <span class="material-symbols-outlined text-[18px]">error</span>
                            <span>Periksa kembali isian yang ditandai merah.</span>
                        </div>
                    @endif
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Nama Lengkap</span>
                        <input
                            class="{{ $inputClass('name') }}"
                            id="userName" maxlength="255" name="name" placeholder="Nama lengkap user" required
                            type="text" value="{{ old('name') }}">
                        @error('name')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Email</span>
                        <input
                            class="{{ $inputClass('email') }}"
                            id="userEmail" maxlength="255" name="email" placeholder="nama@himaka.ac.id" required
                            type="email" value="{{ old('email') }}">
                        @error('email')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold"
                            id="userPasswordLabel">Password</span>
                        <input
                            class="{{ $inputClass('password') }}"
                            autocomplete="new-password" id="userPassword" minlength="8" name="password"
                            placeholder="Minimal 8 karakter" type="password">
                        @error('password')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Role &amp; Hak
                            Akses</span>
                        <select class="{{ $inputClass('role') }}" id="userRole" name="role" required>
                            @foreach ($roles as $role)
                                <option @selected(old('role') === $role->value) value="{{ $role->value }}">
                                    {{ $role->label() }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">NIM / ID
                            Mahasiswa</span>
                        <input
                            class="{{ $inputClass('student_id') }}"
                            id="userStudentId" maxlength="30" name="student_id" placeholder="2110512011"
                            type="text" value="{{ old('student_id') }}">
                        @error('student_id')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">No. HP</span>
                        <input
                            class="{{ $inputClass('phone') }}"
                            id="userPhone" maxlength="30" name="phone" placeholder="08xxxxxxxxxx" type="tel"
                            value="{{ old('phone') }}">
                        @error('phone')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Shift Piket</span>
                        <input
                            class="{{ $inputClass('shift') }}"
                            id="userShift" list="shiftOptions" maxlength="30" name="shift"
                            placeholder="Contoh: Pagi" type="text" value="{{ old('shift') }}">
                        <datalist id="shiftOptions">
                            @foreach ($shifts as $shiftOption)
                                <option value="{{ $shiftOption }}"></option>
                            @endforeach
                        </datalist>
                        @error('shift')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Divisi</span>
                        <input
                            class="{{ $inputClass('division') }}"
                            id="userDivision" maxlength="255" name="division" placeholder="Contoh: Laboratorium"
                            type="text" value="{{ old('division') }}">
                        @error('division')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Jabatan /
                            Posisi</span>
                        <input
                            class="{{ $inputClass('position') }}"
                            id="userPosition" maxlength="255" name="position" placeholder="Contoh: Koordinator Lab"
                            type="text" value="{{ old('position') }}">
                        @error('position')
                            <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                        @enderror
                    </label>
                    <label
                        class="flex items-center justify-between gap-3 h-10 px-3.5 rounded-xl bg-surface-container-low cursor-pointer">
                        <span class="font-label-sm text-label-sm text-text-primary font-semibold">Status Aktif</span>
                        <input name="is_active" type="hidden" value="0">
                        <input @checked(old('is_active', true)) class="w-4 h-4 rounded text-brand-accent cursor-pointer border-none"
                            id="userActive" name="is_active" type="checkbox" value="1">
                    </label>
                </div>

                <!-- Modal Bottom Actions -->
                <div class="px-6 py-4 bg-surface-container-low flex items-center justify-end gap-2">
                    <button
                        class="px-4 h-10 rounded-full bg-surface text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
                        onclick="closeUserModal()" type="button">Batal</button>
                    <button
                        class="inline-flex items-center gap-2 px-5 h-10 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm"
                        type="submit">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span id="userSubmitLabel">Simpan User</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus User -->
    <div aria-labelledby="deleteUserTitle" aria-modal="true"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4"
        id="deleteUserModal" onclick="if (event.target === this) closeDeleteModal()" role="dialog">
        <div class="w-full max-w-md bg-surface rounded-3xl shadow-2xl p-6 flex flex-col gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-status-danger/10 text-status-danger flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">delete</span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-text-primary font-semibold" id="deleteUserTitle">Hapus
                    User</h3>
            </div>
            <p class="font-body-md text-body-md text-text-secondary">
                Yakin ingin menghapus <strong class="text-text-primary" id="deleteUserName"></strong>? Akun dan
                profilnya akan dihapus permanen.
            </p>
            <form class="flex items-center justify-end gap-2" id="deleteUserForm" method="POST">
                @csrf
                @method('DELETE')
                <button
                    class="px-4 h-10 rounded-full bg-surface-container-low text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
                    onclick="closeDeleteModal()" type="button">Batal</button>
                <button
                    class="inline-flex items-center gap-2 px-5 h-10 rounded-full bg-status-danger text-white font-label-md text-label-md hover:opacity-90 transition-opacity shadow-sm"
                    type="submit">
                    <span class="material-symbols-outlined text-[18px]">delete</span>
                    Hapus User
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const userModal = document.getElementById('userModal');
        const deleteUserModal = document.getElementById('deleteUserModal');
        const userForm = document.getElementById('userForm');

        function openUserModal(data = null, focusPassword = false) {
            const editing = Boolean(data && data.id);
            userForm.action = editing ? data.update_url : @js(route('user.store'));
            document.getElementById('userMethod').value = editing ? 'PATCH' : 'POST';
            document.getElementById('userId').value = editing ? data.id : '';
            document.getElementById('userModalTitle').innerText = editing ? 'Ubah Data User' : 'Tambah User Baru';
            document.getElementById('userModalIcon').innerText = editing ? 'manage_accounts' : 'person_add';
            document.getElementById('userSubmitLabel').innerText = editing ? 'Simpan Perubahan' : 'Simpan User';

            document.getElementById('userName').value = data?.name ?? '';
            document.getElementById('userEmail').value = data?.email ?? '';
            document.getElementById('userPassword').value = '';
            document.getElementById('userPassword').required = !editing;
            document.getElementById('userPasswordLabel').innerText = editing
                ? 'Password Baru (kosongkan jika tidak diubah)'
                : 'Password';
            document.getElementById('userRole').value = data?.role ?? 'student';
            document.getElementById('userStudentId').value = data?.student_id ?? '';
            document.getElementById('userPhone').value = data?.phone ?? '';
            document.getElementById('userShift').value = data?.shift ?? '';
            document.getElementById('userDivision').value = data?.division ?? '';
            document.getElementById('userPosition').value = data?.position ?? '';
            document.getElementById('userActive').checked = data ? Boolean(data.is_active) : true;

            userModal.classList.remove('hidden');
            userModal.classList.add('flex');
            (focusPassword ? document.getElementById('userPassword') : document.getElementById('userName')).focus();
        }

        function closeUserModal() {
            userModal.classList.add('hidden');
            userModal.classList.remove('flex');
        }

        function openDeleteModal(data) {
            document.getElementById('deleteUserForm').action = data.delete_url;
            document.getElementById('deleteUserName').innerText = data.name;
            deleteUserModal.classList.remove('hidden');
            deleteUserModal.classList.add('flex');
        }

        function closeDeleteModal() {
            deleteUserModal.classList.add('hidden');
            deleteUserModal.classList.remove('flex');
        }

        @if ($errors->any() && ! $errors->has('user'))
            openUserModal({
                id: @js(old('user_id')),
                name: @js(old('name', '')),
                email: @js(old('email', '')),
                role: @js(old('role', 'student')),
                student_id: @js(old('student_id', '')),
                phone: @js(old('phone', '')),
                shift: @js(old('shift', '')),
                division: @js(old('division', '')),
                position: @js(old('position', '')),
                is_active: @js((bool) old('is_active', true)),
                update_url: @js(old('user_id') ? route('user.update', old('user_id')) : ''),
            });
        @endif
    </script>
@endpush
