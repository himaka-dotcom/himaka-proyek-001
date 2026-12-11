@extends('layouts.dashboard')

@section('title', 'Buat Pesanan Manual — HIMAKA Logistik')

@section('content')
    @php
        $inputClass = 'w-full h-11 px-3.5 rounded-lg bg-surface-container-low font-body-md text-text-primary border border-border-subtle focus:outline-none focus:shadow-[0_0_0_2px_rgba(99,64,213,0.8)] transition-all';
    @endphp

    <div class="flex flex-col w-full">
        <div class="max-w-[1440px] mx-auto w-full px-space-xl py-space-xl flex flex-col gap-space-xl">
            <!-- Header -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-lg">
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center gap-space-sm">
                        <a class="w-9 h-9 rounded-full bg-surface flex items-center justify-center text-text-secondary hover:text-text-primary shadow-sm transition-colors"
                            href="{{ route('pesanan') }}" title="Kembali ke daftar pesanan">
                            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                        </a>
                        <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Buat Pesanan Manual
                        </h1>
                    </div>
                    <p class="font-body-md text-body-md text-text-secondary max-w-2xl">
                        Input pesanan atas nama mahasiswa untuk pesanan yang dibuat langsung di sekretariat.
                    </p>
                </div>
            </div>

            <!-- Notifikasi -->
            @if (session('status'))
                <div
                    class="px-space-lg py-space-md rounded-2xl bg-status-success/10 text-status-success font-label-md text-label-md">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div
                    class="px-space-lg py-space-md rounded-2xl bg-status-danger/10 text-status-danger font-label-md text-label-md">
                    {{ $errors->first() }}
                </div>
            @endif

            @if ($paperTypes->isEmpty())
                <div
                    class="px-space-lg py-space-md rounded-2xl bg-status-warning/15 text-status-warning font-label-md text-label-md">
                    Tidak ada paket kertas aktif. Aktifkan paket terlebih dahulu sebelum membuat pesanan manual.
                </div>
            @endif

            <form class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start" method="POST"
                action="{{ route('orders.manual.store') }}">
                @csrf
                <input name="idempotency_key" type="hidden"
                    value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

                <!-- Kolom kiri -->
                <div class="lg:col-span-7 flex flex-col gap-space-lg">
                    <!-- Identitas -->
                    <section class="bg-surface rounded-2xl p-space-lg sm:p-space-xl shadow-sm flex flex-col gap-space-lg">
                        <div class="flex items-center gap-space-sm pb-space-sm border-b border-border-subtle">
                            <div class="w-9 h-9 rounded-xl bg-brand-subtle text-brand-accent flex items-center justify-center">
                                <span class="material-symbols-outlined text-[20px]">badge</span>
                            </div>
                            <div>
                                <h2 class="font-headline-sm text-text-primary font-bold">Identitas Mahasiswa</h2>
                                <p class="font-body-sm text-text-secondary">Data pemesan yang akan tercatat pada pesanan.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                            <label class="sm:col-span-2 flex flex-col gap-1.5">
                                <span class="font-label-sm text-label-sm text-text-primary font-semibold">Nama
                                    Lengkap</span>
                                <input class="{{ $inputClass }} @error('name') ring-2 ring-status-danger/50 @enderror"
                                    maxlength="255" name="name" placeholder="Nama lengkap mahasiswa" required
                                    type="text" value="{{ old('name') }}">
                                @error('name')
                                    <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                                @enderror
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-label-sm text-label-sm text-text-primary font-semibold">NIM</span>
                                <input class="{{ $inputClass }} @error('student_id') ring-2 ring-status-danger/50 @enderror"
                                    maxlength="30" name="student_id" placeholder="2110512034" required type="text"
                                    value="{{ old('student_id') }}">
                                @error('student_id')
                                    <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                                @enderror
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-label-sm text-label-sm text-text-primary font-semibold">No.
                                    WhatsApp</span>
                                <input class="{{ $inputClass }} @error('contact') ring-2 ring-status-danger/50 @enderror"
                                    maxlength="30" name="contact" placeholder="08xxxxxxxxxx" type="tel"
                                    value="{{ old('contact') }}">
                                @error('contact')
                                    <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                                @enderror
                            </label>
                        </div>
                    </section>

                    <!-- Jadwal -->
                    <section class="bg-surface rounded-2xl p-space-lg sm:p-space-xl shadow-sm flex flex-col gap-space-lg">
                        <div class="flex items-center gap-space-sm pb-space-sm border-b border-border-subtle">
                            <div class="w-9 h-9 rounded-xl bg-accent-cream text-status-warning flex items-center justify-center">
                                <span class="material-symbols-outlined text-[20px]">pin_drop</span>
                            </div>
                            <div>
                                <h2 class="font-headline-sm text-text-primary font-bold">Jadwal Pengambilan</h2>
                                <p class="font-body-sm text-text-secondary">Tentukan tanggal dan sesi pengambilan di
                                    sekretariat.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                            <label class="flex flex-col gap-1.5">
                                <span class="font-label-sm text-label-sm text-text-primary font-semibold">Tanggal
                                    Ambil</span>
                                <input class="{{ $inputClass }} @error('pickup_date') ring-2 ring-status-danger/50 @enderror"
                                    min="{{ now()->toDateString() }}" name="pickup_date" required type="date"
                                    value="{{ old('pickup_date', now()->toDateString()) }}">
                                @error('pickup_date')
                                    <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                                @enderror
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-label-sm text-label-sm text-text-primary font-semibold">Sesi
                                    Pengambilan</span>
                                <select class="{{ $inputClass }} @error('pickup_session_id') ring-2 ring-status-danger/50 @enderror"
                                    name="pickup_session_id" required>
                                    <option value="">Pilih sesi pengambilan</option>
                                    @foreach ($pickupSessions as $session)
                                        <option value="{{ $session->id }}" @selected((string) old('pickup_session_id') === (string) $session->id)>
                                            {{ $session->name }} — {{ $session->time_range }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('pickup_session_id')
                                    <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                                @enderror
                            </label>
                        </div>

                        <label class="flex flex-col gap-1.5">
                            <span class="font-label-sm text-label-sm text-text-primary font-semibold">Catatan
                                Tambahan</span>
                            <textarea class="{{ $inputClass }} h-auto min-h-[96px] py-3 resize-none @error('notes') ring-2 ring-status-danger/50 @enderror"
                                maxlength="1000" name="notes" placeholder="Contoh: titip diambil oleh teman sekelompok."
                                rows="3">{{ old('notes') }}</textarea>
                            @error('notes')
                                <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                            @enderror
                        </label>
                    </section>
                </div>

                <!-- Kolom kanan -->
                <div class="lg:col-span-5 flex flex-col gap-space-lg">
                    <!-- Paket -->
                    <section class="bg-surface rounded-2xl p-space-lg sm:p-space-xl shadow-sm flex flex-col gap-space-lg">
                        <div class="flex items-center gap-space-sm pb-space-sm border-b border-border-subtle">
                            <div class="w-9 h-9 rounded-xl bg-brand-subtle text-brand-accent flex items-center justify-center">
                                <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                            </div>
                            <div>
                                <h2 class="font-headline-sm text-text-primary font-bold">Paket Pesanan</h2>
                                <p class="font-body-sm text-text-secondary">Saat ini hanya satu paket yang dijual.</p>
                            </div>
                        </div>

                        @php($paperType = $paperTypes->first())

                        @if ($paperType)
                            <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-space-xs">
                                <span class="font-label-md text-label-md text-text-primary font-semibold">
                                    {{ $paperType->name }}
                                </span>
                                @if ($paperType->course)
                                    <span class="font-label-xs text-label-xs text-text-secondary">
                                        {{ $paperType->course }}
                                    </span>
                                @endif
                                @if ($paperType->specification)
                                    <span class="font-body-sm text-body-sm text-text-secondary">
                                        {{ $paperType->specification }}
                                    </span>
                                @endif
                                <span class="font-headline-sm text-headline-sm text-text-primary font-bold mt-2">
                                    Rp {{ number_format((float) $paperType->price, 0, ',', '.') }}
                                    <span class="font-label-xs text-label-xs text-text-secondary font-normal">
                                        / {{ $paperType->unit ?? 'paket' }}
                                    </span>
                                </span>
                            </div>
                        @else
                            <p class="font-body-sm text-body-sm text-text-secondary">
                                Tidak ada paket aktif yang bisa dipesan.
                            </p>
                        @endif

                        <label class="flex flex-col gap-1.5">
                            <span class="font-label-sm text-label-sm text-text-primary font-semibold">Jumlah
                                Paket</span>
                            <input class="{{ $inputClass }} @error('quantity') ring-2 ring-status-danger/50 @enderror"
                                min="1" max="50" name="quantity" required type="number"
                                value="{{ old('quantity', 1) }}">
                            @error('quantity')
                                <span class="font-label-xs text-label-xs text-status-danger">{{ $message }}</span>
                            @enderror
                            <span class="font-label-xs text-label-xs text-text-tertiary">Minimal 1, maksimal 50
                                paket.</span>
                        </label>
                    </section>

                    <!-- Aksi -->
                    <section class="bg-surface rounded-2xl p-space-lg shadow-sm flex flex-col gap-space-sm">
                        <button
                            class="w-full h-11 rounded-full bg-text-primary text-surface font-label-md text-label-md shadow-sm hover:bg-ink-hover transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                            @disabled($paperTypes->isEmpty()) type="submit">
                            Simpan Pesanan Manual
                        </button>
                        <a class="w-full h-11 rounded-full bg-surface-container-low text-text-primary font-label-md text-label-md flex items-center justify-center hover:bg-surface-container transition-colors"
                            href="{{ route('pesanan') }}">
                            Batal
                        </a>
                    </section>
                </div>
            </form>
        </div>
    </div>
@endsection