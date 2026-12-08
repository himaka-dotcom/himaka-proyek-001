{{-- Hanya dirender sekali setelah redirect dari checkout (flash), tidak saat refresh. --}}
@if (session('order_created') && $order)
    <div
        aria-labelledby="order-created-title"
        aria-modal="true"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-on-background/45 p-4 backdrop-blur-md sm:p-6"
        id="order-created-modal"
        role="dialog"
    >
        <div
            class="relative max-h-[90vh] w-full max-w-[480px] overflow-y-auto rounded-3xl border border-border-subtle bg-surface-card p-6 shadow-2xl sm:p-8"
            id="order-created-dialog"
            tabindex="-1"
        >
            {{-- Ikon sukses, judul, subjudul --}}
            <div class="mb-6 flex flex-col items-center text-center">
                <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-status-success/15">
                    <span class="material-symbols-outlined text-[32px] text-status-success"
                        style="font-variation-settings: 'FILL' 1;">check_circle</span>
                </div>
                <h2 class="mb-2 font-headline-lg text-headline-lg text-text-primary" id="order-created-title">
                    Pesanan Berhasil Dibuat!
                </h2>
                <p class="max-w-[380px] font-body-lg text-body-lg text-text-secondary">
                    Tunjukkan kode pesanan ini saat pengambilan di Sekretariat HIMAKA.
                </p>
            </div>

            {{-- Ringkasan kode & detail pesanan --}}
            <div class="mb-6 space-y-4 rounded-2xl border border-border-subtle bg-surface-canvas p-5">
                <div class="flex items-center justify-between gap-3 border-b border-border-subtle pb-4">
                    <div>
                        <p class="mb-0.5 font-label-md text-label-md text-text-secondary">Kode Pesanan</p>
                        <p class="font-headline-md text-headline-md font-bold tracking-wide text-text-primary"
                            id="order-created-code">{{ $order->code }}</p>
                    </div>
                    <button
                        class="inline-flex items-center gap-1.5 rounded-full border border-border-subtle bg-surface-card px-3 py-1.5 font-label-md text-label-md text-text-primary transition-colors hover:bg-surface-container-low"
                        id="order-created-copy"
                        type="button"
                    >
                        <span class="material-symbols-outlined text-[15px]" id="order-created-copy-icon">content_copy</span>
                        <span id="order-created-copy-text">Salin Kode</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-status-pending-bg px-3 py-1 font-label-md text-label-md text-text-primary">
                        <span class="material-symbols-outlined text-[13px]">payments</span>
                        {{ $order->payment_method?->label() ?? 'Bayar di Loket' }}
                    </span>
                </div>

                <div class="space-y-2.5 pt-1">
                    <div class="flex items-start justify-between gap-3">
                        <span class="font-body-md text-body-md text-text-secondary">Item</span>
                        <span class="text-right font-label-md text-label-md text-text-primary">
                            {{ $order->items->map(fn ($item) => $item->paper_name.' ('.$item->quantity.'×)')->join(', ') }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-body-md text-body-md text-text-secondary">Total Tagihan</span>
                        <span class="font-label-lg text-label-lg font-semibold tabular-nums text-text-primary">
                            Rp {{ number_format($order->total, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-body-md text-body-md text-text-secondary">Jadwal</span>
                        <span class="text-right font-label-md text-label-md text-text-primary">
                            {{ $order->pickup_date?->translatedFormat('l, d F Y') }}
                            {{ $order->pickupSession?->time_range ?? strtoupper($order->pickup_session ?? '') }}
                        </span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="font-body-md text-body-md text-text-secondary">Lokasi</span>
                        <span class="text-right font-label-md text-label-md text-text-primary">
                            Sekretariat HIMAKA, Gedung F Lt. 5 (D.507)
                        </span>
                    </div>
                </div>
            </div>

            {{-- Aksi modal --}}
            <div class="space-y-3">
                <button
                    class="flex h-11 w-full items-center justify-center gap-2 rounded-full bg-text-primary font-label-lg text-label-lg text-on-primary transition-colors hover:bg-border-strong"
                    id="order-created-detail"
                    type="button"
                >
                    <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                    <span>Lihat Detail Pesanan</span>
                </button>
                <a
                    class="flex h-11 w-full items-center justify-center rounded-full border border-border-subtle bg-transparent font-label-lg text-label-lg text-text-primary transition-colors hover:bg-surface-container-low"
                    href="{{ route('home') }}"
                >
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const modal = document.getElementById('order-created-modal');
                const dialog = document.getElementById('order-created-dialog');
                if (!modal || !dialog) return;

                const codeEl = document.getElementById('order-created-code');
                const copyText = document.getElementById('order-created-copy-text');
                const copyIcon = document.getElementById('order-created-copy-icon');

                const focusables = () =>
                    [...dialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')];

                const close = () => {
                    document.removeEventListener('keydown', onKeydown);
                    document.body.style.overflow = '';
                    modal.remove();
                };

                const onKeydown = (event) => {
                    if (event.key === 'Escape') {
                        close();
                        return;
                    }
                    if (event.key !== 'Tab') return;

                    const items = focusables();
                    if (items.length === 0) return;

                    const first = items[0];
                    const last = items[items.length - 1];
                    if (!items.includes(document.activeElement)) {
                        event.preventDefault();
                        (event.shiftKey ? last : first).focus();
                    } else if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                };

                document.body.style.overflow = 'hidden';
                document.addEventListener('keydown', onKeydown);
                dialog.focus();

                modal.addEventListener('mousedown', (event) => {
                    if (event.target === modal) close();
                });

                document.getElementById('order-created-detail')?.addEventListener('click', () => {
                    close();
                    document.getElementById('result-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });

                document.getElementById('order-created-copy')?.addEventListener('click', async () => {
                    const code = codeEl.textContent.trim();
                    try {
                        await navigator.clipboard.writeText(code);
                    } catch {
                        const temp = document.createElement('textarea');
                        temp.value = code;
                        document.body.appendChild(temp);
                        temp.select();
                        document.execCommand('copy');
                        temp.remove();
                    }
                    copyText.textContent = 'Tersalin!';
                    copyIcon.textContent = 'check';
                    setTimeout(() => {
                        copyText.textContent = 'Salin Kode';
                        copyIcon.textContent = 'content_copy';
                    }, 2000);
                });
            })();
        </script>
    @endpush
@endif
