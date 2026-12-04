<?php use App\Enums\UserRole;

?>

@extends('layouts.dashboard')

@section('title', 'Kelola Pengguna - HIMAKA Admin Portal')

@section('content')
    <div class="p-8 max-w-7xl w-full mx-auto space-y-6">
            <div class="flex flex-col w-full gap-6">
                <!-- Header & Quick Actions Bar -->
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Kelola User &amp;
                            Petugas</h1>
                        <p class="font-body-lg text-body-lg text-text-secondary max-w-2xl">
                            Kelola data akun administrator, koordinator lab, serta sinkronisasi jadwal dan tingkat
                            wewenang petugas piket sekretariat HIMAKA.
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
                            type="button">
                            <span class="material-symbols-outlined text-[19px]">person_add</span>
                            <span>Tambah User Baru</span>
                        </button>
                    </div>
                </div>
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
                                100% Terverifikasi
                            </span>
                        </div>
                        <div class="mt-6 flex flex-col">
                            <span
                                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $counts['total'] }}</span>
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
                                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $counts['admin'] }}</span>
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
                                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $counts['on_duty'] }}</span>
                            <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Petugas Piket Hari
                                Ini</span>
                        </div>
                    </div>
                    <!-- Card 4: Login 30 Hari Terakhir -->
                    <div
                        class="bg-accent-sky rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
                        <div class="flex items-start justify-between">
                            <div
                                class="w-10 h-10 rounded-2xl bg-surface/80 backdrop-blur-sm flex items-center justify-center text-primary">
                                <span class="material-symbols-outlined text-[22px]">sensors</span>
                            </div>
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface/80 text-primary font-label-xs text-label-xs font-semibold backdrop-blur-sm">
                                Login 30 Hari Terakhir
                            </span>
                        </div>
                        <div class="mt-6 flex flex-col">
                            <span
                                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $counts['login_30d'] }}</span>
                            <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Login 30 Hari Terakhir</span>
                        </div>
                    </div>
                </div>
                <!-- Kontrol Pencarian, Filter & Tabs -->
                <form method="get" action="{{ route('user') }}">
                <div
                    class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-surface p-2.5 rounded-3xl shadow-sm">
                    <!-- Filter Tabs Pill -->
                    <div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-full overflow-x-auto">
                        <button
                            class="px-4 py-1.5 rounded-full text-text-primary font-label-sm text-label-sm font-semibold whitespace-nowrap {{ ($filters['tab'] ?? 'all') === 'all' ? 'bg-surface shadow-sm' : 'text-text-secondary hover:text-text-primary font-medium' }}"
                            type="submit" name="tab" value="all">
                            Semua User <span class="ml-1 text-text-tertiary tabular-nums font-normal">{{ $counts['total'] }}</span>
                        </button>
                        <button
                            class="px-4 py-1.5 rounded-full font-label-sm text-label-sm whitespace-nowrap transition-colors {{ ($filters['tab'] ?? 'all') === 'admin' ? 'bg-surface shadow-sm text-text-primary font-semibold' : 'text-text-secondary hover:text-text-primary font-medium' }}"
                            type="submit" name="tab" value="admin">
                            Admin Lab <span class="ml-1 text-text-tertiary tabular-nums">{{ $counts['admin'] }}</span>
                        </button>
                        <button
                            class="px-4 py-1.5 rounded-full font-label-sm text-label-sm whitespace-nowrap transition-colors {{ ($filters['tab'] ?? 'all') === 'petugas' ? 'bg-surface shadow-sm text-text-primary font-semibold' : 'text-text-secondary hover:text-text-primary font-medium' }}"
                            type="submit" name="tab" value="petugas">
                            Petugas Piket <span class="ml-1 text-text-tertiary tabular-nums">{{ $counts['petugas'] }}</span>
                        </button>
                        <button
                            class="px-4 py-1.5 rounded-full font-label-sm text-label-sm whitespace-nowrap transition-colors {{ ($filters['tab'] ?? 'all') === 'inactive' ? 'bg-surface shadow-sm text-text-primary font-semibold' : 'text-text-secondary hover:text-text-primary font-medium' }}"
                            type="submit" name="tab" value="inactive">
                            Non-Aktif <span class="ml-1 text-text-tertiary tabular-nums">{{ $counts['inactive'] }}</span>
                        </button>
                    </div>
                    <!-- Right Side Controls -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <!-- Search Input -->
                        <div class="relative min-w-[280px]">
                            <button type="submit" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-tertiary">
                                <span class="material-symbols-outlined text-[18px]">search</span>
                            </button>
                            <input
                                class="w-full h-10 pl-10 pr-4 rounded-full bg-surface-container-low text-text-primary placeholder:text-text-tertiary font-body-sm text-body-sm focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 transition-all border-none"
                                placeholder="Cari nama, NIM, email, role.." type="text" name="q"
                                value="{{ $filters['q'] ?? '' }}">
                        </div>
                        <!-- Dropdown Shift -->
                        <div class="relative">
                            <select
                                class="h-10 pl-3.5 pr-8 rounded-full bg-surface-container-low text-text-primary font-label-sm text-label-sm appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent/30 border-none"
                                name="shift"
                                onchange="this.form.submit()">
                                <option value="" @selected(($filters['shift'] ?? '') === '')>Semua Shift / Divisi</option>
                                @foreach ($shiftOptions as $shift)
                                    <option value="{{ $shift }}" @selected(($filters['shift'] ?? '') === $shift)>{{ $shift }}</option>
                                @endforeach
                            </select>
                            <span
                                class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-text-tertiary text-[16px] pointer-events-none">expand_more</span>
                        </div>
                        <!-- Dropdown Status -->
                        <div class="relative">
                            <select
                                class="h-10 pl-3.5 pr-8 rounded-full bg-surface-container-low text-text-primary font-label-sm text-label-sm appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent/30 border-none"
                                name="status"
                                onchange="this.form.submit()">
                                <option value="" @selected(($filters['status'] ?? '') === '')>Status: Semua</option>
                                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Status: Aktif</option>
                                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Status: Non-Aktif / Izin</option>
                            </select>
                            <span
                                class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-text-tertiary text-[16px] pointer-events-none">expand_more</span>
                        </div>
                    </div>
                </div>
                </form>
                <!-- Bento Card Table Pengguna -->
                <div class="bg-surface rounded-3xl shadow-sm overflow-hidden flex flex-col">
                    <!-- Table Header & Bulk Actions Bar -->
                    <div class="px-6 py-4 flex items-center justify-between bg-surface">
                        <div class="flex items-center gap-2">
                            <span class="font-headline-sm text-headline-sm text-text-primary font-semibold">Daftar
                                Petugas &amp; Hak Akses</span>
                            <span
                                class="px-2.5 py-0.5 rounded-full bg-brand-subtle text-brand-accent font-label-xs text-label-xs font-semibold tabular-nums">
                                {{ $users->count() }} Ditampilkan
                            </span>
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
                            <tbody
                                class="divide-y divide-surface-container-low font-body-md text-body-md text-text-primary" data-t4-marker="yes">
    @php
    $avatarTones = [
        0 => 'bg-brand-accent text-white ring-brand-subtle',
        1 => 'bg-accent-lavender text-brand-accent ring-accent-lavender',
        2 => 'bg-accent-sky text-primary ring-accent-sky',
        3 => 'bg-brand-subtle text-brand-accent ring-brand-subtle',
        4 => 'bg-surface-container-high text-text-secondary ring-surface-container-high',
    ];
    $roleBadges = [
        UserRole::SuperAdmin->value => 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-subtle text-brand-accent font-label-xs text-label-xs font-semibold',
        UserRole::Admin->value => 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-accent-cream text-status-warning font-label-xs text-label-xs font-semibold',
        UserRole::Secretary->value => 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-text-primary font-label-xs text-label-xs font-semibold',
        UserRole::Treasurer->value => 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-text-primary font-label-xs text-label-xs font-semibold',
        UserRole::Student->value => 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-text-primary font-label-xs text-label-xs font-semibold',
    ];
    @endphp
    @forelse($users as $user)
    <tr class="
        hover:bg-surface-container-low/50 transition-colors group
        @if (! $user->profile?->is_active) opacity-75 hover:opacity-100 @endif">
        <td class="px-6 py-4 text-center">
            <input
                class="w-4 h-4 rounded text-brand-accent focus:ring-brand-accent/20 cursor-pointer border-none bg-surface-container"
                type="checkbox">
        </td>
        <td class="px-4 py-4">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-2xl {{ $avatarTones[$user->id % 5] }} flex items-center justify-center font-bold text-sm shadow-sm ring-2 {{ str_replace('bg-', 'ring-', $avatarTones[$user->id % 5]) }}">
                    @php
                        $nameParts = preg_split('/\s+/', trim($user->name));
                        $initials = strtoupper($nameParts[0]);
                        if (isset($nameParts[1])) {
                            $initials .= strtoupper($nameParts[1][0]);
                        }
                        echo $initials;
                    @endphp>
                </div>
                <div class="flex flex-col min-w-0">
                    <span
                        class="font-headline-sm text-headline-sm text-text-primary font-semibold leading-tight group-hover:text-brand-accent transition-colors">
                        {{ $user->name }}
                    </span>
                    <span
                        class="font-label-xs text-label-xs text-text-secondary tabular-nums mt-0.5">
                        {{ $user->profile?->student_id ?? '—' }}
                    </span>
                </div>
            </div>
        </td>
        <td class="px-4 py-4">
            <span
                class="{{ $roleBadges[$user->role->value] }}">
                <span class="material-symbols-outlined text-[14px]">account_circle</span>
                {{ $user->profile?->position ?? $user->role->label() }}
            </span>
        </td>
        <td class="px-4 py-4">
            <div class="flex flex-col text-text-secondary font-body-sm text-body-sm">
                <span class="text-text-primary font-medium">{{ $user->email }}</span>
                <span class="text-text-tertiary tabular-nums">{{ $user->profile?->phone ?? '—' }}</span>
            </div>
        </td>
        <td class="px-4 py-4">
            <div class="flex flex-col">
                <span class="font-medium text-text-primary">{{ $user->profile?->shift ?? '—' }}</span>
                <span class="font-label-xs text-label-xs text-text-secondary">{{ $user->profile?->division }}</span>
            </div>
        </td>
        <td class="px-4 py-4">
            @php
                $last = $user->profile?->last_login_at;
            @endphp
            @if ($last === null)
                <span class="font-body-sm text-body-sm text-text-secondary">Belum pernah login</span>
            @elseif ((int) abs($last->diffInMinutes(now())) < 15)
                <span class="inline-flex items-center gap-1.5 text-status-success font-label-sm text-label-sm font-semibold">
                    <span class="w-2 h-2 rounded-full bg-status-success animate-pulse"></span>
                    Sedang Online
                </span>
            @else
                {{ $last->diffForHumans(['parts' => 1]) }}
            @endif
        </td>
        <td class="px-4 py-4 text-center">
            @if ($user->profile?->is_active)
                <span
                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">
                    Aktif
                </span>
            @else
                <span
                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-high text-text-secondary font-label-xs text-label-xs font-semibold">
                    Non-Aktif
                </span>
            @endif
        </td>
        <td class="px-6 py-4 text-right">
            <div class="inline-flex items-center gap-1">
                <button
                    class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-brand-accent hover:bg-brand-subtle transition-colors"
                    title="Ubah Data" type="button">
                    <span class="material-symbols-outlined text-[17px]">edit</span>
                </button>
                <button
                    class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-text-primary hover:bg-surface-container transition-colors"
                    title="Reset Sandi" type="button">
                    <span class="material-symbols-outlined text-[17px]">key</span>
                </button>
                <button
                    class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-text-primary hover:bg-surface-container transition-colors"
                    title="Opsi Lanjutan" type="button">
                    <span class="material-symbols-outlined text-[17px]">more_vert</span>
                </button>
            </div>
        </td>
    </tr>
    @empty
        <tr>
            <td colspan="8" class="px-6 py-10 text-center text-text-secondary">
                Belum ada pengguna yang cocok dengan filter ini.
            </td>
        </tr>
    @endforelse<!-- T4_DYNAMIC_ROWS -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Table Pagination Footer -->
                <div class="px-6 py-4 bg-surface flex flex-col sm:flex-row items-center justify-between gap-4">
                    <span class="font-body-sm text-body-sm text-text-secondary">
                        Menampilkan <strong class="text-text-primary tabular-nums font-semibold">{{ $users->count() }}</strong> dari
                        <strong class="text-text-primary tabular-nums font-semibold">{{ $users->total() }}</strong> pengguna sistem
                    </span>
                    <div class="flex items-center gap-1.5">
                        @if ($users->onFirstPage())
                            <span class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary font-label-sm text-label-sm font-semibold opacity-40 cursor-not-allowed">
                                Sebelumnya
                            </span>
                        @else
                            <a href="{{ $users->previousPageUrl() }}"
                                class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary hover:text-text-primary font-label-sm text-label-sm font-semibold transition-colors">
                                Sebelumnya
                            </a>
                        @endif
                        <div class="flex items-center gap-1 px-1">
                            @for ($i = 1; $i <= $users->lastPage(); $i++)
                                @if ($i === $users->currentPage())
                                    <span class="w-8 h-8 rounded-full bg-text-primary text-surface font-label-sm text-label-sm font-bold flex items-center justify-center">{{ $i }}</span>
                                @else
                                    <a href="{{ $users->url($i) }}"
                                        class="w-8 h-8 rounded-full hover:bg-surface-container-low text-text-primary font-label-sm text-label-sm font-medium flex items-center justify-center transition-colors">{{ $i }}</a>
                                @endif
                            @endfor
                        </div>
                        @if ($users->hasMorePages())
                            <a href="{{ $users->nextPageUrl() }}"
                                class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary hover:text-text-primary font-label-sm text-label-sm font-semibold transition-colors">
                                Selanjutnya
                            </a>
                        @else
                            <span class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary font-label-sm text-label-sm font-semibold opacity-40 cursor-not-allowed">
                                Selanjutnya
                            </span>
                        @endif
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
                    <!-- Quick Stats Petugas Hari Ini -->
                    <div class="bg-surface rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-2xl bg-accent-sky text-primary flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[20px]">schedule</span>
                                </div>
                                <div class="flex flex-col">
                                    <h2 class="font-headline-sm text-headline-sm text-text-primary font-semibold">Status
                                        Shift Hari Ini</h2>
                                    <span class="font-label-xs text-label-xs text-text-secondary">Jumat
                                        Operasional</span>
                                </div>
                            </div>
                            <span class="w-2.5 h-2.5 rounded-full bg-status-success animate-ping"></span>
                        </div>
                        <div class="mt-4 space-y-2.5">
                            <div class="flex items-center justify-between font-body-sm text-body-sm">
                                <span class="text-text-secondary">Shift Pagi (08:00 - 12:00)</span>
                                <span class="font-semibold text-text-primary tabular-nums">3 Petugas On-Duty</span>
                            </div>
                            <div class="w-full bg-surface-container-low rounded-full h-2 overflow-hidden">
                                <div class="bg-status-success h-full rounded-full w-full"></div>
                            </div>
                            <div class="flex items-center justify-between font-body-sm text-body-sm pt-1">
                                <span class="text-text-secondary">Shift Siang (12:00 - 16:00)</span>
                                <span class="font-semibold text-text-primary tabular-nums">2 Siap / 1 Izin</span>
                            </div>
                            <div class="w-full bg-surface-container-low rounded-full h-2 overflow-hidden">
                                <div class="bg-status-warning h-full rounded-full w-2/3"></div>
                            </div>
                        </div>
                        <div
                            class="mt-4 flex items-center justify-between font-label-xs text-label-xs text-text-tertiary">
                            <span>Presensi via Lokasi Sekre Valid</span>
                            <span class="text-status-success font-medium">Semua Terverifikasi</span>
                        </div>
                    </div>
                    <!-- Sync & Export Card -->
                    <div
                        class="bg-gradient-to-br from-brand-accent to-surface-tint rounded-3xl p-6 shadow-md text-white flex flex-col justify-between">
                        <div>
                            <div
                                class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 backdrop-blur-md text-white font-label-xs text-label-xs font-semibold mb-3">
                                <span class="material-symbols-outlined text-[15px]">cloud_sync</span>
                                Sinkronisasi Otomatis
                            </div>
                            <h2 class="font-headline-md text-headline-md font-bold tracking-tight text-white">Integrasi
                                Portal Akademik</h2>
                            <p class="font-body-sm text-body-sm text-white/80 mt-1.5">
                                Data mahasiswa &amp; NIM langsung terverifikasi dengan server pusat kampus via SSO
                                Terpadu.
                            </p>
                        </div>
                        <div class="mt-6 flex items-center gap-3">
                            <button
                                class="px-4 py-2 rounded-full bg-white text-brand-accent font-label-sm text-label-sm font-bold hover:bg-white/90 transition-colors shadow-sm"
                                type="button">
                                Sinkron Sekarang
                            </button>
                            <button
                                class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white font-label-sm text-label-sm font-semibold transition-colors"
                                type="button">
                                Riwayat API
                            </button>
                        </div>
                    </div>
                </div>
            </div>

    </div>
@endsection