@extends('layouts.dashboard')
@section('title', 'Manajemen Pesanan — HIMAKA Logistik')
@section('content')
    <div class="flex flex-col w-full">
        <div class="px-space-xl py-space-xl flex flex-col gap-space-xl max-w-[1440px] mx-auto w-full">
            <!-- Top Action / Title Header -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-lg">
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center gap-space-md flex-wrap">
                        <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Pesanan
                        </h1>
                    </div>
                    <p class="font-body-md text-body-md text-text-secondary max-w-2xl">
                        Kelola proses antrean cetak, serah terima
                        berkas praktikum, dan verifikasi pelunasan
                        COD secara real-time saat mahasiswa
                        mengambil pesanan.
                    </p>
                </div>
                <div class="flex items-center gap-space-sm flex-wrap">
                    <a class="inline-flex items-center gap-space-xs h-10 px-space-lg rounded-full bg-surface text-text-primary font-label-md text-label-md shadow-sm hover:bg-surface-container-low transition-all"
                        href="{{ route('orders.export') }}">
                        <span class="material-symbols-outlined text-[18px] text-text-secondary">file_download</span>
                        <span>Ekspor CSV/Excel</span>
                    </a>
                        <a class="inline-flex items-center gap-space-xs h-10 px-space-lg rounded-full bg-text-primary text-surface font-label-md text-label-md shadow-sm hover:bg-ink-hover transition-all"
                        href="{{ route('pesanan.manual') }}">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                        <span>Buat Pesanan Manual</span>
                    </a>
                </div>
            </div>
            <!-- Notifikasi hasil aksi -->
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
            <!-- Metric Bento Strip -->
            <div class="grid grid-cols-4 gap-space-lg">
                <div class="p-space-lg rounded-2xl bg-surface flex flex-col justify-between shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Total
                            Antrean</span>
                        <div
                            class="w-8 h-8 rounded-full bg-surface-container-low flex items-center justify-center text-text-primary">
                            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight">{{ $counts['total_antrean'] }}</span>
                        <span class="font-label-xs text-label-xs text-text-secondary">Aktif diproses</span>
                    </div>
                </div>
                <div class="p-space-lg rounded-2xl bg-accent-cream flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span
                            class="font-label-sm text-label-sm text-text-primary font-semibold uppercase tracking-wider">Perlu
                            Dicetak</span>
                        <div
                            class="w-8 h-8 rounded-full bg-surface/70 flex items-center justify-center text-status-warning">
                            <span class="material-symbols-outlined text-[18px]">print</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight">{{ $counts['printed'] }}</span>
                        <span
                            class="font-label-xs text-label-xs bg-surface/80 text-status-warning px-2 py-0.5 rounded-full font-semibold">Prioritas
                            Lab</span>
                    </div>
                </div>
                <div class="p-space-lg rounded-2xl bg-accent-sky flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span
                            class="font-label-sm text-label-sm text-text-primary font-semibold uppercase tracking-wider">Siap
                            Diambil</span>
                        <div class="w-8 h-8 rounded-full bg-surface/70 flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight">{{ $counts['ready'] }}</span>
                        <span
                            class="font-label-xs text-label-xs bg-surface/80 text-primary px-2 py-0.5 rounded-full font-semibold">Rak
                            Antrean</span>
                    </div>
                </div>
                <div class="p-space-lg rounded-2xl bg-surface flex flex-col justify-between shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-label-sm text-label-sm text-text-secondary uppercase tracking-wider">Pesanan
                            Selesai</span>
                        <div
                            class="w-8 h-8 rounded-full bg-status-success/10 flex items-center justify-center text-status-success">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        </div>
                    </div>
                    <div class="mt-space-md flex items-baseline justify-between">
                        <span
                            class="font-display-kpi text-display-kpi text-text-primary tracking-tight">{{ $counts['picked_up'] }}</span>
                        <span
                            class="font-label-xs text-label-xs bg-status-success/10 text-status-success px-2 py-0.5 rounded-full font-semibold">Sudah
                            diserahkan</span>
                    </div>
                </div>
            </div>
            <!-- Main Workspace -->
            <div class="relative gap-space-xl items-start flex flex-col w-full">
                <div class="flex flex-col gap-space-lg min-w-0 w-full">
                    <!-- Control Bar & Filters -->
                    <form method="GET" action="{{ route('pesanan') }}"
                        class="p-space-lg bg-surface rounded-2xl shadow-sm flex flex-col gap-space-md">
                        <div class="flex flex-col md:flex-row items-stretch md:items-center gap-space-md justify-between">
                            <!-- Search Bar -->
                            <div class="relative flex-1">
                                <span
                                    class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-tertiary text-[18px]">search</span>
                                <input
                                    class="w-full h-11 pl-10 pr-16 bg-surface-container-low rounded-xl font-body-sm text-body-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface-container-lowest transition-all"
                                    name="q" value="{{ $filters['q'] ?? '' }}"
                                    placeholder="Cari Kode Pesanan, Nama Mahasiswa, atau NIM..." type="text" />
                                <button type="submit"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-surface text-text-tertiary font-label-xs text-label-xs shadow-xs hover:text-text-primary">
                                    <span class="material-symbols-outlined text-[14px]">keyboard_return</span>
                                </button>
                            </div>
                            <!-- Filter Dropdowns -->
                            <div class="flex items-center gap-space-xs flex-wrap">
                                <label
                                    class="h-11 px-space-md bg-surface-container-low rounded-xl font-label-md text-label-md text-text-primary flex items-center gap-space-xs">
                                    <span class="text-text-secondary text-label-xs">Status:</span>
                                    <select name="status"
                                        class="bg-transparent font-semibold focus:outline-none cursor-pointer">
                                        <option value="">Semua</option>
                                        @foreach (\App\Enums\OrderStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                                                {{ $status->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </label>
                                <label
                                    class="h-11 px-space-md bg-surface-container-low rounded-xl font-label-md text-label-md text-text-primary flex items-center gap-space-xs">
                                    <span class="text-text-secondary text-label-xs">Bayar:</span>
                                    <select name="payment_status"
                                        class="bg-transparent font-semibold focus:outline-none cursor-pointer">
                                        <option value="">Semua</option>
                                        @foreach (\App\Enums\PaymentStatus::cases() as $payment)
                                            <option value="{{ $payment->value }}" @selected(($filters['payment_status'] ?? '') === $payment->value)>
                                                {{ $payment->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </label>
                                <label
                                    class="h-11 px-space-md bg-surface-container-low rounded-xl font-label-md text-label-md text-text-primary flex items-center gap-space-xs">
                                    <span
                                        class="material-symbols-outlined text-[16px] text-text-secondary">calendar_today</span>
                                    <input name="pickup_date" value="{{ $filters['pickup_date'] ?? '' }}" type="date"
                                        class="bg-transparent font-semibold focus:outline-none cursor-pointer" />
                                </label>
                                <button type="submit"
                                    class="h-11 px-space-md bg-text-primary text-surface rounded-xl font-label-md text-label-md hover:bg-ink-hover transition-colors">Terapkan</button>
                            </div>
                        </div>
                        <!-- Quick Filter Segmented Strip -->
                        <div class="flex items-center justify-between pt-space-xs flex-wrap gap-space-sm">
                            <div
                                class="flex items-center gap-1.5 p-1 bg-surface-container-low rounded-full overflow-x-auto max-w-full">
                                @php $activeStatus = $filters['status'] ?? null; @endphp
                                <a href="{{ route('pesanan') }}"
                                    class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm transition-colors {{ $activeStatus === null ? 'bg-surface text-text-primary font-semibold shadow-xs' : 'text-text-secondary hover:text-text-primary' }}">
                                    Semua ({{ $orders->total() }})
                                </a>
                                <a href="{{ route('pesanan', ['status' => 'printed']) }}"
                                    class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm transition-colors {{ $activeStatus === 'printed' ? 'bg-surface text-text-primary font-semibold shadow-xs' : 'text-text-secondary hover:text-text-primary' }}">
                                    Perlu Dicetak ({{ $counts['printed'] }})
                                </a>
                                <a href="{{ route('pesanan', ['status' => 'ready']) }}"
                                    class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm transition-colors {{ $activeStatus === 'ready' ? 'bg-surface text-text-primary font-semibold shadow-xs' : 'text-text-secondary hover:text-text-primary' }}">
                                    Siap Diambil ({{ $counts['ready'] }})
                                </a>
                                <a href="{{ route('pesanan', ['status' => 'picked_up']) }}"
                                    class="px-space-md py-1.5 rounded-full font-label-sm text-label-sm transition-colors {{ $activeStatus === 'picked_up' ? 'bg-surface text-text-primary font-semibold shadow-xs' : 'text-text-secondary hover:text-text-primary' }}">
                                    Sudah Diambil ({{ $counts['picked_up'] }})
                                </a>
                            </div>
                            <a href="{{ route('pesanan') }}"
                                class="inline-flex items-center gap-1 text-text-tertiary hover:text-text-primary font-label-xs text-label-xs transition-colors">
                                <span class="material-symbols-outlined text-[14px]">filter_alt_off</span>
                                <span>Reset Filter</span>
                            </a>
                        </div>
                    </form>
                    <!-- Table Container -->
                    <div class="bg-surface rounded-2xl shadow-sm overflow-hidden flex flex-col">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-surface-container-low text-text-secondary font-label-sm text-label-sm h-11">
                                        <th class="pl-space-lg pr-space-sm w-10">
                                            <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                type="checkbox" />
                                        </th>
                                        <th class="px-space-md font-semibold">Kode Pesanan</th>
                                        <th class="px-space-md font-semibold">Mahasiswa</th>
                                        <th class="px-space-md font-semibold">Item &amp; Paket</th>
                                        <th class="px-space-md font-semibold">Jadwal Ambil</th>
                                        <th class="px-space-md font-semibold">Status Pesanan</th>
                                        <th class="px-space-md font-semibold">Status Bayar</th>
                                        <th class="pr-space-lg pl-space-md text-right font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="divide-y divide-surface-container-low font-body-sm text-body-sm text-text-primary">
                                    @forelse ($orders as $order)
                                        @php
                                            [$statusClass, $dotClass] = match ($order->status) {
                                                \App\Enums\OrderStatus::Ordered => ['bg-status-warning/15 text-status-warning', 'bg-status-warning'],
                                                \App\Enums\OrderStatus::Printed => ['bg-accent-lavender text-brand-accent', 'bg-brand-accent'],
                                                \App\Enums\OrderStatus::Ready => ['bg-status-success/10 text-status-success', 'bg-status-success'],
                                                \App\Enums\OrderStatus::PickedUp => ['bg-surface-container-high text-text-secondary', 'bg-text-secondary'],
                                                \App\Enums\OrderStatus::Cancelled => ['bg-status-danger/10 text-status-danger', 'bg-status-danger'],
                                            };
                                            $statusAction = match ($order->status) {
                                                \App\Enums\OrderStatus::Ordered => [
                                                    'label' => 'Cetak',
                                                    'to' => \App\Enums\OrderStatus::Printed->value,
                                                    'confirm' => [
                                                        'title' => 'Cetak Pesanan',
                                                        'icon' => 'print',
                                                        'label' => 'Cetak',
                                                        'reason' => '0',
                                                        'note' => $order->notes,
                                                        'message' => "Pesanan {$order->code} — {$order->name} akan berpindah ke tahap "
                                                            .\App\Enums\OrderStatus::Printed->label()
                                                            .'. Slip cetak dibuka otomatis setelah dikonfirmasi.',
                                                    ],
                                                ],
                                                \App\Enums\OrderStatus::Printed => [
                                                    'label' => 'Siapkan Rak',
                                                    'to' => \App\Enums\OrderStatus::Ready->value,
                                                    'confirm' => null,
                                                ],
                                                default => null,
                                            };
                                            $canCancel = $order->status === \App\Enums\OrderStatus::Ordered;
                                            $canPay = $order->payment_status === \App\Enums\PaymentStatus::Unpaid
                                                && in_array($order->status, [
                                                    \App\Enums\OrderStatus::Ordered,
                                                    \App\Enums\OrderStatus::Printed,
                                                    \App\Enums\OrderStatus::Ready,
                                                ], true);
                                            $canHandover = $order->status === \App\Enums\OrderStatus::Ready;
                                            $unpaid = $order->payment_status === \App\Enums\PaymentStatus::Unpaid;
                                        @endphp
                                        <tr
                                            class="hover:bg-surface-bright transition-colors group {{ $order->status === \App\Enums\OrderStatus::Cancelled ? 'opacity-60' : '' }}">
                                            <td class="pl-space-lg pr-space-sm py-3.5">
                                                <input class="w-4 h-4 rounded bg-surface accent-primary cursor-pointer"
                                                    type="checkbox" />
                                            </td>
                                            <td class="px-space-md py-3.5 whitespace-nowrap">
                                                <div class="flex items-center gap-1.5">
                                                    <span
                                                        class="font-label-md text-label-md font-bold text-text-primary">{{ $order->code }}</span>
                                                </div>
                                                <span
                                                    class="font-label-xs text-label-xs text-text-secondary">{{ $order->created_at?->copy()->timezone('Asia/Jakarta')->format('H:i') }}
                                                    WIB</span>
                                            </td>
                                            <td class="px-space-md py-3.5">
                                                <div class="flex flex-col">
                                                    <div
                                                        class="flex items-center gap-1.5 font-label-md text-label-md font-semibold text-text-primary">
                                                        <span>{{ $order->name }}</span>
                                                        @if ($order->contact)
                                                            <a class="text-status-success hover:opacity-80 transition-opacity"
                                                                href="https://wa.me/{{ preg_replace('/^0/', '62', $order->contact) }}"
                                                                target="_blank">
                                                                <span class="material-symbols-outlined text-[15px]">chat</span>
                                                            </a>
                                                        @endif
                                                    </div>
                                                    <span class="font-label-xs text-label-xs text-text-secondary">NIM
                                                        {{ $order->student_id }}</span>
                                                </div>
                                            </td>
                                            <td class="px-space-md py-3.5 max-w-[200px]">
                                                @forelse ($order->items as $item)
                                                    <div class="truncate font-medium text-text-primary">
                                                        {{ $item->quantity }}x
                                                        {{ $item->paper_name ?? $item->paperType?->name ?? 'Item' }}</div>
                                                    @if ($item->course)
                                                        <span
                                                            class="font-label-xs text-label-xs text-text-secondary">{{ $item->course }}</span>
                                                    @endif
                                                @empty
                                                    <span class="text-text-tertiary">Tanpa item</span>
                                                @endforelse
                                            </td>
                                            <td class="px-space-md py-3.5 whitespace-nowrap">
                                                <div class="font-medium text-text-primary">
                                                    {{ $order->pickup_date?->format('d M Y') ?? '-' }}
                                                </div>
                                                <span class="font-label-xs text-label-xs text-text-secondary">
                                                    @if ($order->pickup_session)
                                                        Kloter {{ ucfirst($order->pickup_session) }}
                                                    @endif
                                                    @if ($order->rack_number)
                                                        &bull; Rak {{ $order->rack_number }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="px-space-md py-3.5 whitespace-nowrap">
                                                <span
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full {{ $statusClass }} font-label-xs text-label-xs font-semibold">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                                    {{ $order->status->label() }}
                                                </span>
                                            </td>
                                            <td class="px-space-md py-3.5 whitespace-nowrap">
                                                @if ($order->payment_status === \App\Enums\PaymentStatus::Paid)
                                                    <span
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">
                                                        Lunas{{ $order->payment_method ? ' ('.$order->payment_method->label().')' : '' }}
                                                    </span>
                                                @else
                                                    <span
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">
                                                        Belum Bayar (COD Rp
                                                        {{ number_format($order->total, 0, ',', '.') }})
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="pr-space-lg pl-space-md py-3.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1">
                                                    @if ($statusAction && auth()->user()->role->canManageOperations())
                                                        <form method="POST"
                                                            action="{{ route('orders.status', $order) }}" class="inline-flex">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="{{ $statusAction['to'] }}">
                                                            <button
                                                                class="px-3 py-1 bg-text-primary text-surface font-label-xs text-label-xs rounded-full hover:bg-ink-hover shadow-xs transition-all disabled:opacity-50 disabled:cursor-wait"
                                                                type="submit"
                                                                @if ($statusAction['confirm'])
                                                                    data-confirm-icon="{{ $statusAction['confirm']['icon'] }}"
                                                                    data-confirm-label="{{ $statusAction['confirm']['label'] }}"
                                                                    data-confirm-message="{{ $statusAction['confirm']['message'] }}"
                                                                    data-confirm-note="{{ $statusAction['confirm']['note'] ?? '' }}"
                                                                    data-confirm-reason="{{ $statusAction['confirm']['reason'] }}"
                                                                    data-confirm-title="{{ $statusAction['confirm']['title'] }}"
                                                                    onclick="return openOrderConfirm(this)"
                                                                @endif>{{ $statusAction['label'] }}</button>
                                                        </form>
                                                    @endif
                                                    @if ($canHandover && auth()->user()->role->canManageFinance())
                                                        <form method="POST"
                                                            action="{{ route('orders.handover', $order) }}" class="inline-flex">
                                                            @csrf
                                                            <input type="hidden" name="collect_cash" value="{{ $unpaid ? 1 : 0 }}">
                                                            <button
                                                                class="px-3 py-1 bg-text-primary text-surface font-label-xs text-label-xs rounded-full hover:bg-ink-hover shadow-xs transition-all"
                                                                type="submit">{{ $unpaid ? 'Serahkan & COD' : 'Serahkan' }}</button>
                                                        </form>
                                                    @endif
                                                    @if ($canPay && auth()->user()->role->canManageFinance())
                                                        <form method="POST"
                                                            action="{{ route('orders.payment', $order) }}" class="inline-flex">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button
                                                                class="px-3 py-1 bg-surface-container-low text-text-primary font-label-xs text-label-xs rounded-full hover:bg-surface-container transition-all disabled:opacity-50 disabled:cursor-wait"
                                                                type="submit"
                                                                data-confirm-icon="payments"
                                                                data-confirm-label="Lunasi"
                                                                data-confirm-message="Tandai {{ $order->code }} — {{ $order->name }} sebagai lunas sebesar Rp {{ number_format($order->total, 0, ',', '.') }}? Status bayar berubah menjadi Lunas dan tagihan COD ditutup."
                                                                data-confirm-note="{{ $order->notes ?? '' }}"
                                                                data-confirm-reason="0"
                                                                data-confirm-title="Lunasi Pesanan"
                                                                onclick="return openOrderConfirm(this)">Lunasi</button>
                                                        </form>
                                                    @endif
                                                    @if ($canCancel && auth()->user()->role->canManageOperations())
                                                        <form method="POST"
                                                            action="{{ route('orders.status', $order) }}" class="inline-flex">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="cancelled">
                                                            <input type="hidden" name="cancelled_reason" value="">
                                                            <button
                                                                class="px-3 py-1 bg-status-danger/10 text-status-danger font-label-xs text-label-xs rounded-full hover:bg-status-danger/20 transition-all disabled:opacity-50 disabled:cursor-wait"
                                                                type="submit"
                                                                data-confirm-icon="cancel"
                                                                data-confirm-label="Batalkan"
                                                                data-confirm-message="Batalkan {{ $order->code }} — {{ $order->name }}? Pesanan keluar dari antrean dan tidak bisa diproses lagi. Alasan wajib diisi."
                                                                data-confirm-note="{{ $order->notes ?? '' }}"
                                                                data-confirm-reason="1"
                                                                data-confirm-title="Batalkan Pesanan"
                                                                onclick="return openOrderConfirm(this)">Batalkan</button>
                                                        </form>
                                                    @endif
                                                    <a href="{{ route('pesanan', array_merge(request()->query(), ['detail' => $order->id])) }}"
                                                        class="w-8 h-8 rounded-full inline-flex items-center justify-center hover:bg-surface-container text-text-secondary"
                                                        title="Detail Pesanan">
                                                        <span class="material-symbols-outlined text-[18px]">
                                                            {{ $order->status === \App\Enums\OrderStatus::PickedUp ? 'receipt' : 'more_vert' }}
                                                        </span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="px-space-lg py-space-xl text-center text-text-secondary">
                                                Belum ada pesanan yang cocok dengan filter.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <!-- Table Pagination Footer -->
                        <div
                            class="px-space-lg py-space-md bg-surface border-t-0 flex items-center justify-between flex-wrap gap-space-md">
                            <span class="font-label-xs text-label-xs text-text-secondary">
                                Menampilkan {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} pesanan
                            </span>
                            <div class="flex items-center gap-space-xs">
                                @if ($orders->onFirstPage())
                                    <span
                                        class="h-8 px-3 rounded-full bg-surface-container-low text-text-tertiary font-label-xs text-label-xs cursor-not-allowed">Sebelumnya</span>
                                @else
                                    <a href="{{ $orders->previousPageUrl() }}"
                                        class="h-8 px-3 rounded-full bg-surface-container-low hover:bg-surface-container text-text-primary font-label-xs text-label-xs transition-colors">Sebelumnya</a>
                                @endif
                                @foreach ($orders->getUrlRange(1, $orders->lastPage()) as $page => $url)
                                    @if ($page === $orders->currentPage())
                                        <span
                                            class="w-8 h-8 rounded-full bg-text-primary text-surface font-label-xs text-label-xs font-semibold flex items-center justify-center shadow-xs">{{ $page }}</span>
                                    @else
                                        <a href="{{ $url }}"
                                            class="w-8 h-8 rounded-full bg-surface-container-low hover:bg-surface-container text-text-primary font-label-xs text-label-xs font-semibold flex items-center justify-center transition-colors">{{ $page }}</a>
                                    @endif
                                @endforeach
                                @if ($orders->hasMorePages())
                                    <a href="{{ $orders->nextPageUrl() }}"
                                        class="h-8 px-3 rounded-full bg-surface-container-low hover:bg-surface-container text-text-primary font-label-xs text-label-xs transition-colors">Selanjutnya</a>
                                @else
                                    <span
                                        class="h-8 px-3 rounded-full bg-surface-container-low text-text-tertiary font-label-xs text-label-xs cursor-not-allowed">Selanjutnya</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Slide-Over / Modal Detail Pesanan Column (High Fidelity Expanded Panel) -->
    @if ($detail)
        <div aria-labelledby="detail-panel-title" aria-modal="true" class="fixed inset-0 z-50 overflow-hidden"
            id="orderDetail" role="dialog">
            <a aria-label="Tutup detail" class="fixed inset-0 bg-text-primary/40 backdrop-blur-sm"
                href="{{ route('pesanan', request()->except('detail')) }}"></a>
            <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
                <div class="w-screen max-w-md bg-surface shadow-2xl flex flex-col">
                    <!-- Panel Top Bar -->
                    <div class="px-space-xl py-space-lg bg-surface-container-low flex items-center justify-between">
                        <div class="flex items-center gap-space-sm">
                            <div class="w-9 h-9 rounded-full bg-text-primary text-surface flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            </div>
                            <div>
                                <h3 class="font-headline-sm text-headline-sm text-text-primary" id="detail-panel-title">
                                    Detail Pesanan</h3>
                                <p class="font-label-xs text-label-xs text-text-secondary">
                                    {{ $detail->code }} &bull; {{ $detail->name }}</p>
                            </div>
                        </div>
                        <a class="w-8 h-8 rounded-full bg-surface hover:bg-surface-container-high flex items-center justify-center text-text-secondary transition-colors"
                            href="{{ route('pesanan', request()->except('detail')) }}">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </a>
                    </div>
                    <!-- Panel Body -->
                    <div class="px-space-xl py-space-lg flex-1 overflow-y-auto flex flex-col gap-space-lg">
                        <!-- Ringkasan -->
                        <div class="flex flex-wrap items-center gap-space-xs">
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-high text-text-secondary font-label-xs text-label-xs font-semibold">{{ $detail->status->label() }}</span>
                            @if ($detail->payment_status === \App\Enums\PaymentStatus::Paid)
                                <span
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">Lunas</span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">Belum
                                    Bayar</span>
                            @endif
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-low text-text-primary font-label-xs text-label-xs font-semibold">Total
                                Rp {{ number_format($detail->total, 0, ',', '.') }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-space-sm">
                            <div class="p-space-md bg-surface-container-low rounded-xl flex flex-col">
                                <span class="font-label-xs text-label-xs text-text-tertiary uppercase">Jadwal
                                    Ambil</span>
                                <span
                                    class="font-label-md text-label-md text-text-primary">{{ $detail->pickup_date?->format('d M Y') ?? '-' }}</span>
                            </div>
                            <div class="p-space-md bg-surface-container-low rounded-xl flex flex-col">
                                <span class="font-label-xs text-label-xs text-text-tertiary uppercase">Kloter /
                                    Rak</span>
                                <span
                                    class="font-label-md text-label-md text-text-primary">{{ ucfirst($detail->pickup_session ?? '-') }}
                                    / {{ $detail->rack_number ?? '-' }}</span>
                            </div>
                            <div class="p-space-md bg-surface-container-low rounded-xl flex flex-col">
                                <span class="font-label-xs text-label-xs text-text-tertiary uppercase">NIM</span>
                                <span
                                    class="font-label-md text-label-md text-text-primary">{{ $detail->student_id }}</span>
                            </div>
                            <div class="p-space-md bg-surface-container-low rounded-xl flex flex-col">
                                <span class="font-label-xs text-label-xs text-text-tertiary uppercase">Kontak</span>
                                <span
                                    class="font-label-md text-label-md text-text-primary">{{ $detail->contact ?? '-' }}</span>
                            </div>
                        </div>
                        @if ($detail->notes)
                            <p class="font-body-sm text-body-sm text-text-secondary">
                                <span class="font-semibold text-text-primary">Catatan:</span> {{ $detail->notes }}
                            </p>
                        @endif
                        <!-- Item -->
                        <section class="flex flex-col gap-space-sm">
                            <h4 class="font-label-md text-label-md text-text-primary font-semibold uppercase tracking-wider">
                                Item Pesanan</h4>
                            @forelse ($detail->items as $item)
                                <div class="p-space-md bg-surface-container-low rounded-xl flex items-start justify-between gap-space-sm">
                                    <div class="min-w-0">
                                        <div class="font-label-md text-label-md font-semibold text-text-primary truncate">
                                            {{ $item->quantity }}x
                                            {{ $item->paper_name ?? $item->paperType?->name ?? 'Item' }}
                                        </div>
                                        <span class="font-label-xs text-label-xs text-text-secondary">
                                            {{ $item->course ?? '-' }}@if ($item->paper_specification)
                                                &bull; {{ $item->paper_specification }}
                                            @endif
                                        </span>
                                    </div>
                                    <span class="font-label-md text-label-md text-text-primary whitespace-nowrap">Rp
                                        {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @empty
                                <p class="font-body-sm text-body-sm text-text-tertiary">Tidak ada item.</p>
                            @endforelse
                        </section>
                        <!-- Pembayaran -->
                        <section class="flex flex-col gap-space-sm">
                            <h4 class="font-label-md text-label-md text-text-primary font-semibold uppercase tracking-wider">
                                Pembayaran</h4>
                            @forelse ($detail->payments as $payment)
                                <div class="p-space-md bg-surface-container-low rounded-xl flex items-start justify-between gap-space-sm">
                                    <div>
                                        <div class="font-label-md text-label-md text-text-primary">
                                            {{ $payment->method->label() }} &bull; {{ $payment->status->label() }}</div>
                                        <span class="font-label-xs text-label-xs text-text-secondary">
                                            {{ $payment->paid_at?->format('d/m/Y H:i') ?? 'Belum dibayar' }}@if ($payment->reference)
                                                &bull; Ref {{ $payment->reference }}
                                            @endif
                                            @if ($payment->receivedBy)
                                                &bull; {{ $payment->receivedBy->name }}
                                            @endif
                                        </span>
                                    </div>
                                    <span class="font-label-md text-label-md text-text-primary whitespace-nowrap">Rp
                                        {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                                </div>
                            @empty
                                <p class="font-body-sm text-body-sm text-text-tertiary">Belum ada catatan pembayaran.</p>
                            @endforelse
                        </section>
                        <!-- Berkas -->
                        <section class="flex flex-col gap-space-sm">
                            <h4 class="font-label-md text-label-md text-text-primary font-semibold uppercase tracking-wider">
                                Berkas</h4>
                            @forelse ($detail->files as $file)
                                <div class="p-space-md bg-surface-container-low rounded-xl flex items-center justify-between gap-space-sm">
                                    <div class="min-w-0 flex items-center gap-space-sm">
                                        <span
                                            class="material-symbols-outlined text-[18px] text-text-secondary">description</span>
                                        <div class="min-w-0">
                                            <div class="font-label-md text-label-md text-text-primary truncate">
                                                {{ $file->original_filename }}</div>
                                            <span class="font-label-xs text-label-xs text-text-secondary">{{ $file->kind }}@if ($file->size_bytes)
                                                    &bull; {{ number_format($file->size_bytes / 1024, 1) }} KB
                                                @endif
                                                @if ($file->uploadedBy)
                                                    &bull; {{ $file->uploadedBy->name }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    @if ($file->is_verified)
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full bg-status-success/10 text-status-success font-label-xs text-label-xs font-semibold">Terverifikasi</span>
                                    @else
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full bg-status-warning/15 text-status-warning font-label-xs text-label-xs font-semibold">Menunggu</span>
                                    @endif
                                </div>
                            @empty
                                <p class="font-body-sm text-body-sm text-text-tertiary">Tidak ada berkas.</p>
                            @endforelse
                        </section>
                        <!-- Riwayat Status -->
                        <section class="flex flex-col gap-space-sm">
                            <h4 class="font-label-md text-label-md text-text-primary font-semibold uppercase tracking-wider">
                                Riwayat Status</h4>
                                                                        @if ($detail->cancelled_reason)
                                                <p class="font-body-sm text-body-sm text-status-danger">
                                                    Dibatalkan {{ $detail->cancelled_at?->format('d/m/Y H:i') }} —
                                                    {{ $detail->cancelled_reason }}
                                                </p>
                                            @endif
                            @forelse ($detail->statusHistories as $history)
                                <div class="flex gap-space-sm">
                                    <span class="w-1.5 h-1.5 mt-2 rounded-full bg-brand-accent shrink-0"></span>
                                    <div class="flex flex-col">
                                        <span class="font-label-md text-label-md text-text-primary">
                                            {{ $history->from_status?->label() ?? 'Pesanan dibuat' }} &rarr;
                                            {{ $history->to_status->label() }}
                                        </span>
                                        @if ($history->note)
                                            <span class="font-body-sm text-body-sm text-text-secondary">{{ $history->note }}</span>
                                        @endif
                                        <span class="font-label-xs text-label-xs text-text-tertiary">{{ $history->created_at?->format('d/m/Y H:i') }}
                                            &bull; {{ $history->changedBy?->name ?? 'Sistem' }}</span>
                                    </div>
                                </div>
                            @empty
                                <p class="font-body-sm text-body-sm text-text-tertiary">Belum ada riwayat status.</p>
                            @endforelse
                        </section>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <!-- Slip cetak: disiapkan oleh aksi "Cetak", hanya tampil di kertas -->
    @if ($printSlip)
        <style id="printSlipStyle">
            @media print {
                body {
                    background: #fff !important;
                }

                body * {
                    visibility: hidden !important;
                }

                #printSlip,
                #printSlip * {
                    visibility: visible !important;
                }

                #printSlip {
                    display: block !important;
                    position: fixed;
                    inset: 0;
                    width: 100%;
                    padding: 32px;
                    background: #fff;
                    color: #111;
                }
            }
        </style>
        <div class="hidden" id="printSlip">
            <div class="mx-auto flex w-full max-w-lg flex-col gap-3">
                <div class="flex items-center justify-between border-b-2 border-black pb-2">
                    <span class="text-sm font-bold uppercase tracking-wide">HIMAKA Logistik — Slip Cetak Berkas</span>
                    <span class="text-sm font-bold">{{ $printSlip->code }}</span>
                </div>
                <div class="flex flex-col gap-1 text-sm">
                    <div><strong>Mahasiswa:</strong> {{ $printSlip->name }} (NIM {{ $printSlip->student_id }})</div>
                    <div>
                        <strong>Jadwal ambil:</strong>
                        {{ $printSlip->pickup_date?->format('d M Y') ?? '-' }}
                        @if ($printSlip->pickup_session)
                            &bull; Kloter {{ ucfirst($printSlip->pickup_session) }}
                        @endif
                        @if ($printSlip->rack_number)
                            &bull; Rak {{ $printSlip->rack_number }}
                        @endif
                    </div>
                    <div><strong>Status:</strong> {{ $printSlip->status->label() }}</div>
                    @if ($printSlip->notes)
                        <div><strong>Catatan:</strong> {{ $printSlip->notes }}</div>
                    @endif
                </div>
                <div class="flex flex-col gap-1 border-t border-dashed border-black pt-2 text-sm">
                    @forelse ($printSlip->items as $item)
                        <div class="flex justify-between gap-4">
                            <span>{{ $item->quantity }}x
                                {{ $item->paper_name ?? $item->paperType?->name ?? 'Item' }}@if ($item->course)
                                    — {{ $item->course }}@endif</span>
                            <span>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div>Tanpa item</div>
                    @endforelse
                </div>
                <div class="flex justify-between border-t-2 border-black pt-2 text-sm font-bold">
                    <span>Total</span>
                    <span>Rp {{ number_format($printSlip->total, 0, ',', '.') }}</span>
                </div>
                <div class="text-xs">
                    Dicetak {{ now()->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                    &bull; Petugas: {{ auth()->user()->name ?? 'Sistem' }}
                </div>
            </div>
        </div>
    @endif
    <!-- Modal Konfirmasi Aksi Baris: Cetak / Lunasi / Batalkan -->
    <div aria-labelledby="orderConfirmTitle" aria-modal="true"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-text-primary/40 backdrop-blur-sm p-4"
        id="orderConfirm" onclick="if (event.target === this) closeOrderConfirm()" role="dialog">
        <div class="w-full max-w-md bg-surface rounded-3xl shadow-2xl p-6 flex flex-col gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-surface-container-low text-text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" id="orderConfirmIcon">print</span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-text-primary font-semibold" id="orderConfirmTitle">
                    Konfirmasi Aksi</h3>
            </div>
            <p class="font-body-md text-body-md text-text-secondary" id="orderConfirmMessage"></p>
            <p class="hidden rounded-xl bg-surface-container-low px-4 py-3 font-body-sm text-body-sm text-text-primary"
                id="orderConfirmNote"></p>
            <label class="hidden flex-col gap-1.5" for="orderConfirmReason" id="orderConfirmReasonWrap">
                <span class="font-label-sm text-label-sm text-text-primary font-semibold">Alasan pembatalan <span
                        class="text-status-danger">*</span></span>
                <textarea
                    class="w-full min-h-24 px-3.5 py-2.5 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:bg-surface-container-lowest transition-all resize-none"
                    id="orderConfirmReason" maxlength="1000" minlength="3" name="cancelled_reason" rows="3"
                    oninput="validateOrderConfirmReason()"
                    placeholder="Contoh: Mahasiswa membatalkan karena berkas belum lengkap"></textarea>
                <span class="font-label-xs text-label-xs text-status-danger hidden" id="orderConfirmReasonHint">Alasan
                    pembatalan minimal 3 karakter.</span>
            </label>
            <div class="flex items-center justify-end gap-2">
                <button
                    class="px-4 h-10 rounded-full bg-surface-container-low text-text-primary font-label-md text-label-md hover:bg-surface-container-high transition-colors"
                    onclick="closeOrderConfirm()" type="button">Kembali</button>
                <button
                    class="inline-flex items-center gap-2 px-5 h-10 rounded-full bg-text-primary text-surface font-label-md text-label-md hover:bg-ink-hover transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
                    id="orderConfirmSubmit" onclick="submitOrderConfirm()" type="button">Konfirmasi</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let orderConfirmForm = null;

        function openOrderConfirm(button) {
            const form = button.form;
            if (!form) return false;

            orderConfirmForm = form;

            document.getElementById('orderConfirmTitle').innerText =
                button.dataset.confirmTitle || 'Konfirmasi Aksi';
            document.getElementById('orderConfirmMessage').innerText =
                button.dataset.confirmMessage || '';
            document.getElementById('orderConfirmIcon').innerText =
                button.dataset.confirmIcon || 'help';

            const note = document.getElementById('orderConfirmNote');
            if (button.dataset.confirmNote) {
                note.innerText = 'Catatan pesanan: ' + button.dataset.confirmNote;
                note.classList.remove('hidden');
            } else {
                note.classList.add('hidden');
            }

            const withReason = button.dataset.confirmReason === '1';
            const wrap = document.getElementById('orderConfirmReasonWrap');
            wrap.classList.toggle('hidden', !withReason);
            wrap.classList.toggle('flex', withReason);

            const submit = document.getElementById('orderConfirmSubmit');
            submit.innerText = button.dataset.confirmLabel || 'Konfirmasi';
            submit.className = 'inline-flex items-center gap-2 px-5 h-10 rounded-full font-label-md text-label-md transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed '
                + (withReason
                    ? 'bg-status-danger text-white hover:opacity-90'
                    : 'bg-text-primary text-surface hover:bg-ink-hover');

            if (withReason) {
                const reason = document.getElementById('orderConfirmReason');
                reason.value = form.elements.cancelled_reason
                    ? form.elements.cancelled_reason.value
                    : '';
                validateOrderConfirmReason();
                reason.focus();
            } else {
                document.getElementById('orderConfirmReasonHint').classList.add('hidden');
                submit.disabled = false;
                submit.focus();
            }

            const modal = document.getElementById('orderConfirm');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            // menahan submit form sampai pengguna mengonfirmasi
            return false;
        }

        function validateOrderConfirmReason() {
            const reason = document.getElementById('orderConfirmReason');
            const submit = document.getElementById('orderConfirmSubmit');
            const hint = document.getElementById('orderConfirmReasonHint');
            const valid = reason.value.trim().length >= 3;

            submit.disabled = !valid;
            hint.classList.toggle('hidden', valid);

            return valid;
        }

        function closeOrderConfirm() {
            const modal = document.getElementById('orderConfirm');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            orderConfirmForm = null;
        }

        function submitOrderConfirm() {
            if (!orderConfirmForm) return false;

            const wrap = document.getElementById('orderConfirmReasonWrap');
            if (!wrap.classList.contains('hidden')) {
                if (!validateOrderConfirmReason()) {
                    document.getElementById('orderConfirmReason').focus();
                    return false;
                }

                orderConfirmForm.elements.cancelled_reason.value =
                    document.getElementById('orderConfirmReason').value.trim();
            }

            const submit = document.getElementById('orderConfirmSubmit');
            submit.disabled = true;
            submit.innerText = 'Memproses…';

            const rowButton = orderConfirmForm.querySelector('button[type="submit"]');
            if (rowButton) rowButton.disabled = true;

            orderConfirmForm.submit();

            return false;
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeOrderConfirm();
        });

        // Anti klik ganda: tombol submit langsung dinonaktifkan begitu form dikirim.
        document.addEventListener('submit', function (event) {
            const button = event.submitter;
            if (button && button.type === 'submit') {
                button.disabled = true;
            }
        }, true);

        @if ($printSlip)
            document.addEventListener('DOMContentLoaded', function () {
                const slip = document.getElementById('printSlip');
                if (!slip) return;

                window.addEventListener('afterprint', function () {
                    slip.remove();
                    const style = document.getElementById('printSlipStyle');
                    if (style) style.remove();
                });

                const openPrintDialog = function () {
                    window.print();
                };

                if (document.readyState === 'complete') {
                    openPrintDialog();
                } else {
                    window.addEventListener('load', openPrintDialog, { once: true });
                }
            });
        @endif
    </script>
@endpush
