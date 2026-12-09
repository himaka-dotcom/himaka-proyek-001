@extends('layouts.user')

@section('title', 'Profil Mahasiswa')

@section('description', 'Kelola informasi akun SSO, kontak WhatsApp, dan preferensi pengambilan berkas praktikum Anda di
    HIMAKA.')

@section('content')
    <div class="w-full max-w-[1440px] mx-auto px-margin-mobile md:px-margin py-space-lg">
        <div class="mb-6 md:mb-8">
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-body-sm font-body-sm text-text-secondary mb-3">
                <a class="hover:text-text-primary transition-colors" href="{{ route('home') }}">Beranda</a>
                <span class="material-symbols-outlined text-[16px] text-text-muted">chevron_right</span>
                <span class="text-text-primary font-medium">Profil Mahasiswa</span>
            </nav>
            <h1 class="font-headline-lg text-headline-lg text-text-primary tracking-tight">Profil Mahasiswa</h1>
            <p class="text-body-lg font-body-lg text-text-secondary mt-1.5 max-w-2xl">
                Perbarui data akun SSO, kontak WhatsApp, dan pilihan pengambilan berkas praktikum Anda agar tetap terhubung.
            </p>

        </div>

        <!-- 12-Column Bento Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left Column (4 Columns) -->
            <div class="lg:col-span-4 flex flex-col gap-5">
                <!-- Kartu Identitas Utama -->
                <section
                    class="bg-surface rounded-3xl border border-border-subtle p-6 shadow-sm flex flex-col items-center text-center">
                    <div class="relative mb-4">
                        <div
                            class="w-24 h-24 rounded-full bg-primary-fixed text-primary flex items-center justify-center text-headline-lg font-headline-lg ring-4 ring-primary-fixed/70">
                            {{ collect(explode(' ', $user->name))->take(2)->map(fn($w) => mb_substr($w, 0, 1))->implode('') }}
                        </div>
                        <span
                            class="absolute bottom-0.5 right-0.5 w-6 h-6 rounded-full bg-status-success text-on-primary flex items-center justify-center ring-2 ring-surface"
                            title="Terverifikasi SSO">
                            <span class="material-symbols-outlined text-[14px]">check</span>
                        </span>
                    </div>
                    <h2 class="text-headline-md font-headline-md text-text-primary">{{ $user->name }}</h2>
                    <p class="text-body-md font-body-md text-text-secondary tabular-nums mt-0.5">NIM
                        {{ $profile?->student_id ?? '—' }}</p>
                    <p class="text-body-md font-body-md text-text-secondary mt-4 pt-4 border-t border-border-subtle w-full">
                        {{ $profile?->major ?? 'Mahasiswa' }}
                    </p>
                    <button
                        class="mt-4 w-full h-11 px-6 rounded-full border border-border-subtle bg-surface text-text-primary text-label-lg font-label-lg hover:bg-surface-container-low transition-colors duration-200 flex items-center justify-center gap-2 active:scale-[0.98]"
                        onclick="showToast('Fitur unggah foto profil akan segera dibuka.')" type="button">
                        <span class="material-symbols-outlined text-[18px]">photo_camera</span>
                        <span>Ubah Foto Profil</span>
                    </button>
                </section>

                <!-- Kartu Statistik Aktivitas Praktikum -->
                <section class="bg-surface rounded-3xl border border-border-subtle p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-headline-sm font-headline-sm text-text-primary">Aktivitas Praktikum</h3>
                        <span class="material-symbols-outlined text-text-muted text-[20px]">analytics</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3">
                        <!-- Stat 1: Netral -->
                        <div class="bg-secondary-container rounded-2xl p-4 flex items-center justify-between">
                            <div>
                                <p class="text-label-md font-label-md text-text-secondary">Total Pesanan</p>
                                <p class="text-headline-lg font-headline-lg text-text-primary tabular-nums mt-0.5">
                                    {{ $totalOrders }} Pesanan</p>
                            </div>
                            <div
                                class="w-10 h-10 rounded-full bg-surface/70 flex items-center justify-center text-text-primary">
                                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                            </div>
                        </div>
                        <!-- Stat 2: Biru -->
                        <div class="bg-primary-fixed rounded-2xl p-4 flex items-center justify-between">
                            <div>
                                <p class="text-label-md font-label-md text-text-secondary">Berkas Diambil</p>
                                <p class="text-headline-lg font-headline-lg text-text-primary tabular-nums mt-0.5">
                                    {{ $pickedUpOrders }} Selesai</p>
                            </div>
                            <div
                                class="w-10 h-10 rounded-full bg-surface/70 flex items-center justify-center text-text-primary">
                                <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                            </div>
                        </div>
                        <!-- Stat 3: Lavender -->
                        <div class="bg-surface-container rounded-2xl p-4 flex items-center justify-between">
                            <div>
                                <p class="text-label-md font-label-md text-text-secondary">Status Akun</p>
                                <p class="text-headline-lg font-headline-lg text-primary mt-0.5">
                                    {{ $profile?->is_active ? 'Aktif' : 'Nonaktif' }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-full bg-surface/70 flex items-center justify-center text-primary">
                                <span class="material-symbols-outlined text-[20px]">shield_person</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right Column (8 Columns) -->
            <div class="lg:col-span-8 flex flex-col gap-5">
                <!-- Kartu Informasi Pribadi & Kontak -->
                <section class="bg-surface rounded-3xl border border-border-subtle p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <div>
                            <h3 class="text-headline-md font-headline-md text-text-primary">Informasi Pribadi &amp; Kontak
                            </h3>
                        </div>
                        <button
                            class="h-10 px-5 rounded-full border border-border-subtle bg-surface text-text-primary text-label-md font-label-md hover:bg-surface-container-low transition-colors duration-200 flex items-center gap-1.5 active:scale-[0.98]"
                            id="toggleEditBtn" onclick="toggleEditMode()" type="button">
                            <span class="material-symbols-outlined text-[18px]">edit</span>
                            <span id="editBtnText">Edit Profil</span>
                        </button>
                    </div>
                    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" id="profileForm" method="POST"
                        action="{{ route('profile.update') }}">
                        @csrf
                        @method('PATCH')
                        <!-- Nama Lengkap (Locked SSO) -->
                        <div>
                            <label class="block text-label-md font-label-md text-text-secondary mb-1.5"
                                for="namaLengkap">Nama
                                Lengkap</label>
                            <div class="relative">
                                <input
                                    class="w-full h-11 px-4 pr-10 rounded-xl bg-surface-container-low border border-border-subtle text-body-lg font-body-lg text-text-secondary cursor-not-allowed"
                                    disabled id="namaLengkap" type="text" value="{{ $user->name }}">
                                <span
                                    class="material-symbols-outlined text-[18px] text-text-muted absolute right-3.5 top-1/2 -translate-y-1/2"
                                    title="Terkunci oleh SSO Kampus">lock</span>
                            </div>
                            <p class="text-label-md font-label-md text-text-muted mt-1">Terkunci SSO Kampus</p>
                        </div>
                        <!-- NIM (Locked SSO) -->
                        <div>
                            <label class="block text-label-md font-label-md text-text-secondary mb-1.5"
                                for="nimMahasiswa">NIM</label>
                            <div class="relative">
                                <input
                                    class="w-full h-11 px-4 pr-10 rounded-xl bg-surface-container-low border border-border-subtle text-body-lg font-body-lg text-text-secondary tabular-nums cursor-not-allowed"
                                    disabled id="nimMahasiswa" type="text" value="{{ $profile?->student_id ?? '—' }}">
                                <span
                                    class="material-symbols-outlined text-[18px] text-text-muted absolute right-3.5 top-1/2 -translate-y-1/2"
                                    title="Terkunci oleh SSO Kampus">lock</span>
                            </div>
                            <p class="text-label-md font-label-md text-text-muted mt-1">Terkunci SSO Kampus</p>
                        </div>
                        <!-- Email Kampus -->
                        <div>
                            <label class="block text-label-md font-label-md text-text-secondary mb-1.5"
                                for="emailKampus">Email
                                Kampus</label>
                            <input
                                class="w-full h-11 px-4 rounded-xl bg-surface-container-low border border-border-subtle text-body-lg font-body-lg text-text-secondary cursor-not-allowed"
                                id="emailKampus" readonly type="email" value="{{ $user->email }}">
                            <p class="text-label-md font-label-md text-text-muted mt-1">Terkunci SSO Kampus</p>
                        </div>
                        <!-- Nomor WhatsApp Aktif -->
                        <div>
                            <label class="block text-label-md font-label-md text-text-secondary mb-1.5" for="nomorWa">Nomor
                                WhatsApp Aktif</label>
                            <input
                                class="editable-field w-full h-11 px-4 rounded-xl bg-surface border border-border-subtle text-body-lg font-body-lg text-text-primary tabular-nums focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-fixed transition-all"
                                id="nomorWa" name="phone" readonly type="tel"
                                value="{{ old('phone', $profile?->phone) }}">
                            <p class="text-label-md font-label-md text-text-secondary mt-1">Digunakan untuk notifikasi
                                status
                                &amp; pengambilan berkas praktikum.</p>
                            @error('phone')
                                <p class="text-label-md font-label-md text-error mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <!-- Kelas / Kelompok Praktikum Default -->
                        <div>
                            <label class="block text-label-md font-label-md text-text-secondary mb-1.5"
                                for="kelasDefault">Kelas
                                / Kelompok Praktikum Default</label>
                            <input
                                class="editable-field w-full h-11 px-4 rounded-xl bg-surface border border-border-subtle text-body-lg font-body-lg text-text-primary focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-fixed transition-all"
                                id="kelasDefault" name="class_name" readonly type="text"
                                value="{{ old('class_name', $profile?->class_name) }}">
                            @error('class_name')
                                <p class="text-label-md font-label-md text-error mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <!-- Fakultas -->
                        <div>
                            <label class="block text-label-md font-label-md text-text-secondary mb-1.5"
                                for="fakultas">Fakultas</label>
                            <input
                                class="editable-field w-full h-11 px-4 rounded-xl bg-surface border border-border-subtle text-body-lg font-body-lg text-text-primary focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-fixed transition-all"
                                id="fakultas" name="faculty" readonly type="text"
                                value="{{ old('faculty', $profile?->faculty) }}">
                            @error('faculty')
                                <p class="text-label-md font-label-md text-error mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <!-- Submit Action -->
                        <div class="md:col-span-2 flex justify-end pt-2 hidden" id="saveProfileRow">
                            <button
                                class="h-11 px-6 rounded-full bg-text-primary text-surface hover:bg-inverse-surface text-label-lg font-label-lg transition-all duration-200 flex items-center gap-2 active:scale-[0.98]"
                                type="submit">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Kartu Keamanan & Integrasi SSO -->
                <section
                    class="bg-surface rounded-3xl border border-border-subtle p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div
                            class="w-11 h-11 rounded-2xl bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">verified_user</span>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-headline-sm font-headline-sm text-text-primary">Keamanan &amp; Integrasi
                                    SSO</h3>
                                <span
                                    class="px-2.5 py-0.5 rounded-full bg-status-success/10 text-status-success text-label-md font-label-md">Terhubung</span>
                            </div>
                            <p class="text-body-sm font-body-sm text-text-secondary mt-1">SSO Terpadu Kampus aktif • Sesi
                                login terakhir: {{ $profile?->last_login_at?->format('d M Y, H:i') ?? 'Belum tercatat' }}
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                        @csrf
                        <button type="submit"
                            class="h-11 px-5 rounded-full border border-border-subtle bg-surface text-text-primary hover:bg-surface-container-low text-label-lg font-label-lg transition-colors duration-200 flex items-center justify-center gap-2 active:scale-[0.98]">
                            <span class="material-symbols-outlined text-[18px]">logout</span>
                            <span>Keluar dari Akun</span>
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="fixed bottom-6 right-6 z-50 transform translate-y-24 opacity-0 transition-all duration-300 pointer-events-none"
        id="toast-notification" role="status" aria-live="polite">
        <div class="flex items-center gap-3 px-5 py-3.5 bg-surface-card rounded-xl shadow-xl border border-border-subtle">
            <span class="material-symbols-outlined text-status-success text-[20px]">check_circle</span>
            <span class="font-body-md text-body-md text-text-primary" id="toast-text">Perubahan disimpan.</span>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let isEditingProfile = false;

        window.toggleEditMode = function() {
            isEditingProfile = !isEditingProfile;

            document.querySelectorAll('.editable-field').forEach((field) => {
                field.readOnly = !isEditingProfile;
                field.classList.toggle('bg-primary-fixed/30', isEditingProfile);
                field.classList.toggle('border-primary-container', isEditingProfile);
                field.classList.toggle('border-border-subtle', !isEditingProfile);
            });

            document.getElementById('editBtnText').textContent = isEditingProfile ? 'Batal Edit' : 'Edit Profil';
            document.getElementById('saveProfileRow').classList.toggle('hidden', !isEditingProfile);

            if (isEditingProfile) {
                document.getElementById('nomorWa').focus();
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            @if ($errors->any())
                window.toggleEditMode();
            @endif

            @if (session('status'))
                window.showToast(@json(session('status')));
            @endif
        });
    </script>
@endpush
