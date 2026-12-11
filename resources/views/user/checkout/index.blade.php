@extends('layouts.user')

@section('title', 'Penyelesaian Berkas Praktikum — Checkout')

@section('description', 'Lengkapi data praktikan dan tentukan sesi waktu pengambilan berkas cetak di sekretariat HIMAKA.')

@section('content')
    <div class="flex flex-col w-full">
        <div class="w-full max-w-7xl mx-auto px-margin-mobile md:px-margin py-space-lg sm:py-space-xl">
            {{-- Top Bar: Navigation Breadcrumb & Stepper Minimalist --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md mb-space-xl">
                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-baseline gap-2.5 mt-0.5">
                        <h1 class="font-headline-lg text-text-primary tracking-tight font-bold">Penyelesaian Pembelian</h1>
                    </div>  
                    <p class="font-body-sm text-text-secondary">Lengkapi data praktikan dan tentukan sesi waktu pengambilan
                        berkas cetak di sekretariat.</p>
                </div>
                <div
                    class="flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-full border border-border-subtle self-start md:self-center max-w-full overflow-x-auto">
                    <div class="flex shrink-0 items-center gap-1 whitespace-nowrap text-status-success text-xs font-medium">
                        <span class="material-symbols-outlined text-[15px]">check_circle</span><span>1. Paket Terpilih</span>
                    </div>
                    <span class="text-text-muted text-xs">•</span>
                    <div class="flex shrink-0 items-center gap-1 whitespace-nowrap text-primary text-xs font-semibold">
                        <span
                            class="w-4 h-4 rounded-full bg-primary text-on-primary flex items-center justify-center text-[10px]">2</span><span>Data
                            &amp; Ambil</span>
                    </div><span class="text-text-muted text-xs">•</span>
                    <div class="flex shrink-0 items-center gap-1 whitespace-nowrap text-text-muted text-xs font-medium">
                        <span
                            class="w-4 h-4 rounded-full bg-surface-variant text-text-muted flex items-center justify-center text-[10px]">3</span><span>Konfirmasi</span>
                    </div>
                </div>
            </div>
            {{-- Main Grid Workspace (65% : 35% ratio on desktop) --}}
            <form class="grid grid-cols-1 lg:grid-cols-12 gap-gutter items-start" id="checkout-form" method="POST"
                action="{{ route('orders.store') }}">
                @csrf
                <input name="pickup_date" type="hidden" value="{{ now('Asia/Jakarta')->toDateString() }}">
                <input name="items[0][paper_type_id]" type="hidden" value="{{ $package->id }}">
                <input name="items[0][quantity]" type="hidden" value="{{ $quantity }}">
                <input name="idempotency_key" type="hidden"
                    value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                @if ($errors->any())
                    <div
                        class="lg:col-span-12 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                        <ul class="list-disc pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                {{-- LEFT COLUMN: Forms, Pickup, and Payment (Col span 7 to 8) --}}
                <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-space-lg">
                    {{-- CARD 1: Identitas Praktikan / Mahasiswa --}}
                    <section class="bg-surface rounded-lg p-space-lg sm:p-space-xl shadow-sm relative overflow-hidden">
                        <div
                            class="flex flex-wrap items-center justify-between gap-space-sm mb-space-lg pb-space-sm border-b border-border-subtle">
                            <div class="flex items-center gap-space-sm">
                                <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[20px]">badge</span>
                                </div>
                                <div>
                                    <h2 class="font-headline-sm text-text-primary font-bold">Biodata Pembeli</h2>
                                    <p class="font-body-sm text-text-secondary">Data terhubung dengan sistem presensi akademik
                                        laboratorium</p>
                                </div>
                            </div>
                        </div>
                        @php($nameVerified = filled($user?->name))
                        @php($nimVerified = filled($profile?->student_id))
                        @php($nameLocked = filled($user?->name))
                        @php($nimLocked = filled($profile?->student_id))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs text-text-secondary font-semibold uppercase tracking-wider">Nama
                                    Lengkap Mahasiswa</label>
                                <div class="relative">
                                    <input
                                        class="w-full h-11 px-3.5 pr-10 cursor-not-allowed rounded-lg bg-surface-container-low font-body-md text-text-primary outline-none select-all border border-border-subtle"
                                        data-expected="{{ $user?->name ?? '' }}" data-verified-input
                                        name="name" type="text" value="{{ old('name', $user?->name) }}" @readonly($nameLocked)>
                                    <span aria-hidden="true" data-verified-badge
                                        class="absolute right-3 top-3 material-symbols-outlined text-[17px] text-status-success" style="{{ $nameVerified ? '' : 'display:none' }}">verified</span>
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs text-text-secondary font-semibold uppercase tracking-wider">NIM
                                    (Nomor Induk Mahasiswa)</label>
                                <div class="relative">
                                    <input
                                        class="w-full h-11 px-3.5 pr-10 cursor-not-allowed rounded-lg bg-surface-container-low font-body-md text-text-primary outline-none font-mono border border-border-subtle"
                                        data-expected="{{ $profile?->student_id ?? '' }}" data-verified-input
                                        name="student_id" type="text" value="{{ old('student_id', $profile?->student_id) }}" @readonly($nimLocked)>
                                    <span aria-hidden="true" data-verified-badge
                                        class="absolute right-3 top-3 material-symbols-outlined text-[17px] text-status-success" style="{{ $nimVerified ? '' : 'display:none' }}">verified</span>
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs text-text-secondary font-semibold uppercase tracking-wider">Program
                                    Studi</label>
                                <div
                                    class="h-11 px-3.5 rounded-lg bg-surface-container-low border border-border-subtle flex items-center justify-between">
                                    <span
                                        class="font-body-md text-text-primary font-medium">{{ $profile?->major ?? 'Teknik Informatika (S1)' }}</span>
                                    @if (filled($profile?->major))
                                        <span aria-hidden="true"
                                            class="material-symbols-outlined text-[17px] text-status-success">verified</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs text-text-secondary font-semibold uppercase tracking-wider"
                                    for="input-wa">Nomor WhatsApp<br></label>
                                <div class="relative">
                                    <input
                                        class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest font-body-md text-text-primary border border-border-subtle focus:shadow-[0_0_0_2px_rgba(99,64,213,0.8)] transition-all outline-none"
                                        id="input-wa" name="contact" placeholder="08xxxxxxxxxx" type="tel"
                                        value="{{ old('contact', $profile?->phone) }}">
                                    <span
                                        class="absolute right-3 top-3 material-symbols-outlined text-[17px] text-text-muted">chat</span>
                                </div>
                            </div>
                            <div class="sm:col-span-2 flex flex-col gap-1.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs text-text-secondary font-semibold uppercase tracking-wider"
                                        for="input-kelas">Kelas&nbsp;</label><span
                                        class="text-xs font-medium text-text-muted">Opsional</span>
                                </div>
                                <input
                                    class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest font-body-md text-text-primary border border-border-subtle focus:shadow-[0_0_0_2px_rgba(99,64,213,0.8)] transition-all outline-none"
                                    id="input-kelas" name="class_name" placeholder="D7" type="text"
                                    value="{{ old('class_name', $profile?->class_name) }}">
                            </div>
                        </div>
                    </section>
                    {{-- CARD 2: Titik & Sesi Pengambilan Fisik --}}
                    <section class="bg-surface rounded-lg p-space-lg sm:p-space-xl shadow-sm relative">
                        <div class="flex items-center justify-between mb-space-md pb-space-sm border-b border-border-subtle">
                            <div class="flex items-center gap-space-sm">
                                <div class="w-9 h-9 rounded-xl bg-amber-50 text-text-primary flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[20px]">pin_drop</span>
                                </div>
                                <div>
                                    <h2 class="font-headline-sm text-text-primary font-bold">Lokasi &amp; Sesi Pengambilan</h2>
                                    <p class="font-body-sm text-text-secondary">Pengambilan mandiri di loket resmi divisi
                                        inventaris</p>
                                </div>
                            </div>
                        </div>
                        <div
                            class="bg-surface-container-low rounded-lg p-space-md mb-space-lg border border-border-subtle/70">
                            <div class="flex items-start gap-space-md">
                                <div
                                    class="mt-0.5 p-2 bg-surface rounded-lg text-primary shadow-xs border border-border-subtle">
                                    <span class="material-symbols-outlined text-[20px]">apartment</span>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-headline-sm text-text-primary font-semibold">Sekretariat HIMAKA
                                            (Gedung F Lantai 5, D.507)</span>
                                    </div>
                                    <p class="font-body-sm text-text-secondary mt-1">Kampus Terpadu, Koridor Sayap Kanan.
                                        Tunjukkan
                                        <strong class="text-text-primary">QR Code Pesanan</strong> atau <strong
                                            class="text-text-primary">NIM</strong> ke petugas piket jaga divisi inventaris.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-space-sm mb-space-md">
                            <div class="flex items-center justify-between">
                                <label class="text-xs text-text-secondary font-semibold uppercase tracking-wider">Sesi
                                    Jam Pengambilan</label>
                                @if ($selectedSession)
                                    <a class="text-xs font-semibold text-primary transition-colors hover:text-text-primary"
                                        href="{{ route('detail-produk', ['id' => $package->id]) }}">Ubah</a>
                                @endif
                            </div>

                            @if ($selectedSession)
                                <div
                                    class="flex items-center justify-between rounded-lg border border-border-subtle bg-surface-container-lowest p-space-md">
                                    <div class="flex items-center gap-space-sm">
                                        <span class="material-symbols-outlined text-[20px] text-primary">schedule</span>
                                        <div>
                                            <p class="font-headline-sm font-semibold text-text-primary">
                                                {{ $selectedSession->name }}</p>
                                            <p class="font-label-md text-text-secondary">{{ $selectedSession->time_range }}
                                            </p>
                                        </div>
                                    </div>
                                    <span
                                        class="material-symbols-outlined text-[18px] text-status-success">check_circle</span>
                                </div>
                                <input name="pickup_session_id" type="hidden" value="{{ $selectedSession->id }}">
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm" id="session-selector">
                                    @php($activeSessionId = old('pickup_session_id', $sessions->first()?->id))
                                    @foreach ($sessions as $session)
                                        @php($isActive = $activeSessionId == $session->id)
                                        <label
                                            class="session-card relative flex flex-col p-space-md rounded-lg bg-surface-container-lowest cursor-pointer transition-all hover:bg-surface-bright {{ $isActive ? 'shadow-[0_0_0_2px_#18181B]' : 'shadow-[0_0_0_1px_rgba(229,231,235,1)]' }}">
                                            <input @checked($isActive) class="peer sr-only" name="pickup_session_id"
                                                type="radio" value="{{ $session->id }}">
                                            <div class="flex items-center justify-between mb-1">
                                                <span
                                                    class="font-headline-sm flex items-center gap-1.5 font-semibold {{ $isActive ? 'text-text-primary' : 'text-text-secondary' }}"><span
                                                        class="w-2.5 h-2.5 rounded-full {{ $session->slug === 'pagi' ? 'bg-status-success' : 'bg-status-pending' }}"></span>{{ $session->name }}</span>
                                                @if ($isActive)
                                                    <span
                                                        class="w-5 h-5 rounded-full bg-text-primary text-on-primary flex items-center justify-center text-[10px]"><span
                                                            class="material-symbols-outlined text-[13px]">done</span></span>
                                                @else
                                                    <span
                                                        class="w-5 h-5 rounded-full bg-surface-variant text-transparent flex items-center justify-center text-[10px]"></span>
                                                @endif
                                            </div>
                                            <span
                                                class="font-label-md {{ $isActive ? 'text-text-primary font-bold' : 'text-text-secondary font-medium' }}">{{ $session->time_range }}</span>
                                            @if ($loop->first)
                                                <div
                                                    class="flex items-center justify-between mt-2 pt-1.5 border-t border-border-subtle">
                                                </div>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs text-text-secondary font-semibold uppercase tracking-wider"
                                for="pickup-notes">Catatan Tambahan Pengambilan</label>
                            <textarea
                                class="w-full p-3 rounded-lg bg-surface-container-lowest font-body-sm text-text-primary border border-border-subtle focus:shadow-[0_0_0_2px_rgba(99,64,213,0.8)] transition-all outline-none resize-none"
                                id="pickup-notes" name="notes"
                                placeholder="Contoh: Titip serah terima bersama teman sekelompok (Sdr. Kevin IF-4A)"
                                rows="2">{{ old('notes') }}</textarea>
                        </div>
                    </section>
                    {{-- CARD 3: Metode Pembayaran --}}
                    <section class="bg-surface rounded-lg p-space-lg sm:p-space-xl shadow-sm">
                        <div class="flex items-center gap-space-sm mb-space-md pb-space-sm border-b border-border-subtle">
                            <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                            </div>
                            <div>
                                <h2 class="font-headline-sm text-text-primary font-bold">Metode Pembayaran</h2>
                                <p class="font-body-sm text-text-secondary">Selesaikan tagihan langsung di loket atau scan QR
                                    instan</p>
                            </div>
                        </div>
                        <div class="flex flex-col gap-space-sm" id="payment-selector">
                            <label
                                class="payment-card relative flex items-start gap-space-md p-space-md rounded-lg bg-surface-container-lowest cursor-pointer transition-all shadow-[0_0_0_2px_#18181B]">
                                <input @checked(old('payment_method', 'cash') === 'cash') class="peer sr-only" name="payment_method"
                                    type="radio" value="cash">
                                <div class="w-5 h-5 mt-0.5 rounded-full bg-text-primary flex items-center justify-center text-on-primary">
                                    <div class="w-2 h-2 rounded-full bg-on-primary"></div>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-headline-sm text-text-primary font-semibold">METODE PEMBAYARAN (COD)</span>
                                    </div>
                                    <p class="font-body-sm text-text-secondary mt-1">Biar prosesnya makin cepat, mohon siapkan uang pas ya saat kamu mengambil berkas di Sekretariat HIMAKA D.507. Sampai ketemu di sekretariat</p>
                                </div>
                            </label>
                        </div>
                    </section>
                </div>
                {{-- RIGHT COLUMN: Order Summary (Col span 5 to 4) - Sticky Desktop --}}
                <div class="lg:col-span-5 xl:col-span-4 flex flex-col gap-space-md lg:sticky lg:top-28">
                    <div class="bg-surface rounded-lg p-space-lg shadow-sm">
                        <div class="flex items-center justify-between pb-space-sm mb-space-md border-b border-border-subtle">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[19px] text-primary">shopping_bag</span>
                                <h3 class="font-headline-sm text-text-primary font-bold">Ringkasan Pesanan</h3>
                            </div>
                        </div>
                        <div
                            class="flex gap-space-md p-space-sm rounded-lg bg-surface-container-low mb-space-md border border-border-subtle/60">
                            <div
                                class="w-20 h-24 rounded-lg overflow-hidden bg-surface flex-shrink-0 relative shadow-xs border border-border-subtle/50">
                                @if ($package->image_path)
                                    <img class="w-full h-full object-cover" alt="{{ $package->name }}"
                                        src="{{ Storage::disk('public')->url($package->image_path) }}">
                                @else
                                    <img class="w-full h-full object-cover" alt="{{ $package->name }}"
                                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuBRxL-mTLfHACv-YGWkrlN95K1kQP1B4cm8NrU4WJvVdJ0LNSc_P0r3rbGbAzWTlWQh11tj2Jt8NyRcYHlf-Jif3s0hFW4p7UUbDzDV6G2iQhcoDrAksrE6kvh392wg2g2ZTY3Qhigy48dAy_1Mfl5_Zmi7-P4aWjfoBcucN3Eu-IG6y8h1me06ozDLputq1IkG1jJnOitGPwTdvQ9i1Qs6WTR69vJc5v8ZgLO19qwt">
                                @endif
                                <span
                                    class="absolute bottom-1 right-1 text-xs font-medium px-1.5 py-0.5 rounded bg-text-primary/80 text-on-primary font-mono text-[10px]">{{ $quantity }}x</span>
                            </div>
                            <div class="flex flex-col justify-between min-w-0 py-0.5">
                                <div>
                                    <h4 class="font-headline-sm text-text-primary font-bold leading-tight truncate">
                                        {{ $package->name }}</h4>
                                    <p class="font-body-sm text-text-secondary mt-0.5 line-clamp-1">
                                        {{ $package->specification }}</p>
                                </div>
                                <div class="flex items-baseline justify-between mt-1">
                                    <span class="font-headline-sm text-text-primary font-bold">Rp {{ number_format((float) $package->price, 0, ',', '.') }}</span><span
                                        class="text-xs font-medium text-text-muted">Qty: {{ $quantity }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2 pt-space-sm border-t border-border-subtle mb-space-lg">
                            <div class="flex justify-between font-body-md text-text-secondary">
                                <span>Subtotal Produk</span><span class="text-text-primary font-medium">Rp {{ number_format((float) $package->price * $quantity, 0, ',', '.') }}</span>
                            </div>
                            <div
                                class="flex items-baseline justify-between pt-space-sm border-t border-dashed border-border-subtle mt-1">
                                <span class="font-headline-sm text-text-primary font-bold">Total Pembayaran</span>
                                <div class="text-right">
                                    <span class="text-3xl text-text-primary tracking-tight font-bold block">Rp {{ number_format((float) $package->price * $quantity, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                        <button
                            class="w-full h-12 rounded-full bg-text-primary hover:bg-black text-on-primary font-label-lg font-semibold flex items-center justify-center gap-2 shadow-sm transition-all transform active:scale-[0.99]"
                            id="btn-submit-order" type="submit"><span>Konfirmasi &amp; Selesaikan Pesanan</span><span
                                class="material-symbols-outlined text-[18px]">arrow_forward</span></button>
                        <p class="text-xs font-medium text-text-muted text-center mt-3 leading-relaxed">Dengan menyelesaikan
                            pesanan, Anda menyetujui jadwal pengambilan fisik berkas di sekretariat.</p>
                        <div
                            class="mt-space-md pt-space-md border-t border-border-subtle flex items-center justify-center">
                            <a class="inline-flex items-center gap-1.5 text-xs font-medium text-text-secondary hover:text-text-primary transition-colors"
                                href="https://wa.me/6281234567890" target="_blank"></a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Session Selection Visual Toggle
        const sessionCards = document.querySelectorAll('.session-card');
        sessionCards.forEach(card => {
            card.addEventListener('click', () => {
                sessionCards.forEach(c => {
                    c.classList.remove('shadow-[0_0_0_2px_#18181B]');
                    c.classList.add('shadow-[0_0_0_1px_rgba(229,231,235,1)]');
                    const title = c.querySelector('.font-headline-sm');
                    if (title) {
                        title.classList.remove('text-text-primary');
                        title.classList.add('text-text-secondary');
                    }
                    const iconContainer = c.querySelector('.w-4.h-4');
                    if (iconContainer) {
                        iconContainer.className = 'w-4 h-4 rounded-full bg-surface-variant text-transparent flex items-center justify-center text-[10px]';
                        iconContainer.innerHTML = '';
                    }
                });

                card.classList.remove('shadow-[0_0_0_1px_rgba(229,231,235,1)]');
                card.classList.add('shadow-[0_0_0_2px_#18181B]');
                const activeTitle = card.querySelector('.font-headline-sm');
                if (activeTitle) {
                    activeTitle.classList.remove('text-text-secondary');
                    activeTitle.classList.add('text-text-primary');
                }
                const activeIconContainer = card.querySelector('.w-4.h-4');
                if (activeIconContainer) {
                    activeIconContainer.className = 'w-4 h-4 rounded-full bg-text-primary text-on-primary flex items-center justify-center text-[10px]';
                    activeIconContainer.innerHTML = '<span class="material-symbols-outlined text-[12px]">done</span>';
                }
            });
        });

        // Payment Selection Visual Toggle
        const paymentCards = document.querySelectorAll('.payment-card');
        paymentCards.forEach(card => {
            card.addEventListener('click', () => {
                paymentCards.forEach(p => {
                    p.classList.remove('shadow-[0_0_0_2px_#18181B]');
                    p.classList.add('shadow-[0_0_0_1px_rgba(229,231,235,1)]');
                    const dotWrapper = p.querySelector('.w-5.h-5');
                    if (dotWrapper) {
                        dotWrapper.className = 'w-5 h-5 mt-0.5 rounded-full bg-surface-variant flex items-center justify-center';
                        dotWrapper.innerHTML = '<div class="w-2 h-2 rounded-full bg-transparent"></div>';
                    }
                });

                card.classList.remove('shadow-[0_0_0_1px_rgba(229,231,235,1)]');
                card.classList.add('shadow-[0_0_0_2px_#18181B]');
                const activeDotWrapper = card.querySelector('.w-5.h-5');
                if (activeDotWrapper) {
                    activeDotWrapper.className = 'w-5 h-5 mt-0.5 rounded-full bg-text-primary flex items-center justify-center text-on-primary';
                    activeDotWrapper.innerHTML = '<div class="w-2 h-2 rounded-full bg-on-primary"></div>';
                }
            });
        });

        // Verified live-sync: badge hanya tampil saat nilai input sama persis dengan profil (data-expected).
        document.querySelectorAll('[data-verified-input]').forEach(input => {
            const badge = input.parentElement.querySelector('[data-verified-badge]');
            if (!badge) return;
            const expected = input.dataset.expected ?? '';
            const syncVerified = () => {
                // Inline style, bukan class `hidden`: utility Tailwind v4 (@layer) kalah dari
                // .material-symbols-outlined Google Fonts (unlayered, display:inline-block).
                badge.style.display = (expected.trim() !== '' && input.value === expected) ? '' : 'none';
            };
            input.addEventListener('input', syncVerified);
            syncVerified();
        });

        // Submit Order
        const btnSubmit = document.getElementById('btn-submit-order');
        const checkoutForm = document.getElementById('checkout-form');
        if (checkoutForm && btnSubmit) {
            checkoutForm.addEventListener('submit', () => {
                btnSubmit.innerHTML = '<span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span><span>Memproses Pesanan...</span>';
                btnSubmit.disabled = true;
            });
        }
    </script>
@endpush
