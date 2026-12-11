@extends('layouts.user')
@section('title', 'Riwayat Pesanan — HIMAKA Logistik')

@section('description', 'Pantau status pesanan kertas praktikum, antrean loket pengambilan, dan verifikasi pembayaran di
    Sekretariat HIMAKA.')

@section('content')
    @include('user.riwayat-pesanan.modals')
    @include('user.riwayat-pesanan.order-created-modal')
    <div class="flex flex-col w-full">
        <!-- Content Canvas Area -->
        <div class="max-w-[1440px] w-full mx-auto px-margin-mobile md:px-margin py-space-lg flex flex-col gap-space-xl">
            <!-- Breadcrumb & Top Page Header -->
            <div class="flex flex-col gap-space-md">
                <!-- Breadcrumb -->
                <nav class="flex items-center gap-space-xs text-text-secondary font-body-sm text-body-sm">
                    <a class="hover:text-primary transition-colors flex items-center gap-1"
                        href="{{ route('katalog-produk') }}">
                        <span class="material-symbols-outlined text-[16px]">box</span>
                        Produk
                    </a>
                    <span class="material-symbols-outlined text-[14px] text-text-muted">chevron_right</span>
                    <span class="text-text-primary font-label-md">Riwayat Pesanan</span>
                </nav>
                <!-- Title & Search Control Row -->
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-lg pt-space-xs">
                    <div class="flex flex-col max-w-2xl">
                        <h1 class="font-headline-lg text-headline-lg text-text-primary tracking-tight">Riwayat
                            Pesanan</h1>
                        <p class="font-body-md text-body-md text-text-secondary mt-1">Semua pesanan atas nama Anda.
                            Tunjukkan kode tiket di bawah ini kepada petugas loket saat pengambilan berkas.</p>
                        @if ($studentId)
                            <p class="font-body-sm text-body-sm text-text-muted mt-1">Terkait dengan NIM
                                <span class="font-code-num font-semibold text-text-secondary">{{ $studentId }}</span>
                            </p>
                        @endif
                    </div>
                    @auth
                        <span
                            class="inline-flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-full border border-border-subtle font-label-md text-label-md text-text-secondary">
                            <span class="material-symbols-outlined text-[15px] text-primary">receipt_long</span>
                            {{ $orders->count() }} Pesanan
                        </span>
                    @endauth
                </div>
            </div>

            @if ($orders->isEmpty())
                <!-- Empty State -->
                <div class="flex flex-col items-center justify-center py-space-2xl px-space-lg text-center">
                    <div class="w-20 h-20 rounded-full bg-surface-container flex items-center justify-center mb-space-md">
                        <span class="material-symbols-outlined text-[48px] text-text-muted">receipt_long</span>
                    </div>
                    <h2 class="font-headline-md text-headline-md text-text-primary mb-space-xs">Belum ada pesanan</h2>
                    <p class="font-body-md text-body-md text-text-secondary max-w-md mb-space-lg">
                        Pesanan yang Anda buat akan tampil di sini beserta status cetak dan kode tiket COD-nya.
                    </p>
                    <a href="{{ route('detail-produk') }}"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-inverse-surface transition-colors shadow-sm">
                        <span class="material-symbols-outlined text-[18px]">shopping_cart</span>
                        <span>Pesan Sekarang</span>
                    </a>
                </div>
            @else
                <!-- Orders List -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter items-start" id="riwayat-list">
                    <!-- Primary Column: Order History List -->
                    <div class="lg:col-span-12 flex flex-col gap-space-lg">
                        @foreach ($orders as $order)
                            <article
                                class="p-space-lg md:p-space-xl rounded-3xl bg-surface shadow-[0_1px_4px_rgba(17,24,39,0.04)] hover:shadow-md transition-shadow flex flex-col gap-space-md">
                                <!-- Card Header -->
                                <div
                                    class="flex flex-wrap items-center justify-between gap-space-sm pb-space-sm border-b border-border-subtle">
                                    <div class="flex items-center gap-space-sm">
                                        <div
                                            class="w-10 h-10 rounded-2xl {{ $order->status === \App\Enums\OrderStatus::Ready ? 'bg-primary-fixed text-primary' : ($order->status === \App\Enums\OrderStatus::Ordered ? 'bg-status-pending-bg text-status-pending' : ($order->status === \App\Enums\OrderStatus::PickedUp ? 'bg-status-success-bg text-status-success' : 'bg-surface-container-low text-text-secondary')) }} flex items-center justify-center">
                                            <span
                                                class="material-symbols-outlined text-[20px]">{{ $order->status->icon() }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <span
                                                class="font-headline-sm text-headline-sm font-bold text-text-primary font-mono break-all">{{ $order->code }}</span>
                                            <span class="block font-body-sm text-body-sm text-text-secondary">
                                                {{ $order->created_at->translatedFormat('l, d F Y') }}
                                                @if ($order->pickupSession)
                                                    • {{ $order->pickupSession->name }}
                                                @endif
                                                @if ($order->pickup_date)
                                                    • Ambil {{ $order->pickup_date->format('d M Y') }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    <!-- Status Badge -->
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-body-sm text-body-sm font-semibold
                                        {{ $order->status === \App\Enums\OrderStatus::Ready ? 'bg-primary-fixed text-primary' : ($order->status === \App\Enums\OrderStatus::Ordered || $order->status === \App\Enums\OrderStatus::Printed ? 'bg-status-pending-bg text-text-primary' : ($order->status === \App\Enums\OrderStatus::PickedUp ? 'bg-status-success-bg text-status-success' : 'bg-surface-container-low text-text-secondary')) }}">
                                        @if ($order->status === \App\Enums\OrderStatus::Ready)
                                            <span class="w-1.5 h-1.5 rounded-full bg-primary animate-pulse"></span>
                                        @elseif ($order->status === \App\Enums\OrderStatus::Ordered || $order->status === \App\Enums\OrderStatus::Printed)
                                            <span class="w-1.5 h-1.5 rounded-full bg-status-pending animate-pulse"></span>
                                        @elseif ($order->status === \App\Enums\OrderStatus::PickedUp)
                                            <span
                                                class="material-symbols-outlined text-[14px] text-status-success">check_circle</span>
                                        @endif
                                        {{ $order->status->label() }}
                                        @if ($order->payment_status === \App\Enums\PaymentStatus::Paid)
                                            ({{ $order->payment_status->label() }})
                                        @endif
                                    </span>
                                </div>

                                <!-- Order Items -->
                                <div class="flex flex-col gap-space-sm">
                                    @foreach ($order->items as $item)
                                        <div class="flex items-center justify-between gap-space-md py-space-xs">
                                            <div class="flex items-center gap-space-md min-w-0">
                                                <div
                                                    class="w-12 h-12 rounded-xl bg-surface-container-low shrink-0 flex items-center justify-center">
                                                    <span
                                                        class="material-symbols-outlined text-[24px] text-text-secondary">description</span>
                                                </div>
                                                <div class="min-w-0">
                                                    <h4
                                                        class="font-label-lg text-label-lg font-semibold text-text-primary truncate">
                                                        {{ $item->paper_name ?? ($item->paperType?->name ?? 'Item') }}
                                                    </h4>
                                                    <p class="font-body-sm text-body-sm text-text-secondary">
                                                        {{ $item->quantity }} {{ $item->unit }}
                                                        @if ($item->paper_specification)
                                                            • {{ $item->paper_specification }}
                                                        @endif
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <span class="font-headline-sm text-headline-sm font-bold text-text-primary">
                                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <!-- Total & Payment Info -->
                                <div class="flex items-center justify-between pt-space-sm border-t border-border-subtle">
                                    <div class="flex flex-col">
                                        <span class="font-body-sm text-body-sm text-text-secondary">Metode
                                            Pembayaran:</span>
                                        <span class="font-label-md text-label-md text-text-primary">
                                            {{ $order->payment_method?->label() ?? 'Belum dipilih' }}
                                        </span>
                                    </div>
                                    <div class="text-right">
                                        <span class="font-body-sm text-body-sm text-text-secondary block">Total:</span>
                                        <span class="font-headline-md text-headline-md font-bold text-text-primary">
                                            Rp {{ number_format($order->total, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>

                                @if ($order->status === \App\Enums\OrderStatus::Ready && $order->queue_number)
                                    <!-- Pickup Info for Ready Orders -->
                                    <div
                                        class="flex items-start gap-space-md p-space-md rounded-2xl bg-primary-fixed/50 text-text-primary">
                                        <span
                                            class="material-symbols-outlined text-[24px] text-primary shrink-0 mt-0.5">info</span>
                                        <div class="flex flex-col">
                                            <span class="font-label-md text-label-md font-semibold text-text-primary">
                                                Nomor Antrean Loket: <strong
                                                    class="text-primary">{{ $order->queue_number }}</strong>
                                            </span>
                                            <p class="font-body-sm text-body-sm text-text-secondary mt-0.5">
                                                Tunjukkan kode pesanan <strong>{{ $order->code }}</strong> dan NIM kepada
                                                petugas piket.
                                            </p>
                                        </div>
                                    </div>
                                @endif

                                @if ($order->notes)
                                    <!-- Order Notes -->
                                    <div class="p-space-md rounded-2xl bg-surface-container-low">
                                        <span
                                            class="font-label-sm text-label-sm text-text-secondary block mb-1">Catatan:</span>
                                        <p class="font-body-sm text-body-sm text-text-primary">{{ $order->notes }}</p>
                                    </div>
                                @endif

                                @if ($order->status === \App\Enums\OrderStatus::Cancelled && $order->cancelled_reason)
                                    <!-- Cancellation Reason -->
                                    <div class="p-space-md rounded-2xl bg-error-container text-on-error-container">
                                        <span class="font-label-sm text-label-sm block mb-1">Alasan pembatalan:</span>
                                        <p class="font-body-sm text-body-sm">{{ $order->cancelled_reason }}</p>
                                    </div>
                                @endif

                                <div
                                    class="flex flex-wrap items-center justify-between gap-space-sm pt-space-sm border-t border-border-subtle">
                                    <p class="font-body-sm text-body-sm text-text-muted">Tunjukkan kode tiket &amp; NIM ke
                                        petugas loket.</p>
                                    <div class="flex flex-wrap items-center gap-space-sm">
                                        <a href="{{ route('orders.lookup', ['code' => $order->code, 'student_id' => $order->student_id]) }}"
                                            class="inline-flex items-center gap-1.5 px-space-md py-2 rounded-full border border-border-subtle bg-surface-card font-label-md text-label-md font-semibold text-text-primary shadow-sm transition-colors hover:bg-surface-container-low">
                                            <span class="material-symbols-outlined text-[16px]">confirmation_number</span>
                                            Lihat Tiket
                                        </a>
                                        <button
                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-border-subtle bg-surface-card font-label-md text-label-md text-text-primary hover:bg-surface-container-low transition-colors"
                                            data-order-code="{{ $order->code }}"
                                            data-qr-payload="{{ route('orders.lookup', ['code' => $order->code, 'student_id' => $order->student_id]) }}"
                                            onclick="toggleQRModal(true, this)" type="button">
                                            <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                                            Tampilkan QR
                                        </button>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
