@php
    $qrOrder = $order ?? null;
    $qrPayload = $qrOrder
        ? route('orders.lookup', ['code' => $qrOrder->code, 'student_id' => $qrOrder->student_id])
        : '';
@endphp
                <!-- Interactive Toast Notification Placeholder -->
                <div
                    class="fixed bottom-6 right-6 z-50 transform translate-y-24 opacity-0 transition-all duration-300 pointer-events-none"
                    id="toast-notification"
                >
                    <div
                        class="flex items-center gap-3 px-5 py-3.5 bg-surface-card rounded-xl shadow-xl border border-border-subtle"
                    >
                        <span
                            class="material-symbols-outlined text-status-success text-[20px]"
                            style="font-variation-settings: &quot;FILL&quot; 1"
                            >check_circle</span
                        >
                        <span
                            class="font-body-md text-body-md text-text-primary"
                            id="toast-text"
                            >E-Tiket berhasil diunduh ke perangkat Anda.</span
                        >
                    </div>
                </div>
                <!-- QR Modal Overlay -->
                <div
                    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 backdrop-blur-md p-4 transition-all duration-200"
                    id="qr-modal"
                >
                    <div
                        class="relative w-full max-w-sm max-h-[90vh] overflow-y-auto bg-surface-card rounded-2xl p-6 shadow-2xl flex flex-col items-center text-center"
                    >
                        <button
                            aria-label="Tutup modal"
                            class="absolute top-4 right-4 p-2 text-text-muted hover:text-text-primary rounded-full hover:bg-surface-container transition-colors"
                            onclick="toggleQRModal(false)"
                        >
                            <span class="material-symbols-outlined text-[20px]"
                                >close</span
                            >
                        </button>
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success-bg text-status-success font-label-md text-label-md uppercase mb-4"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-status-success animate-ping"
                            ></span>
                            Valid untuk Loket Sekretariat HIMAKA • Gedung F Lt. 5 (D.507)
                        </span>
                        <h3
                            class="font-headline-md text-headline-md text-text-primary mb-1"
                        >
                            QR Pengambilan Berkas
                        </h3>
                        <p
                            class="font-body-sm text-body-sm text-text-secondary mb-6"
                        >
                            Tunjukkan kode QR ini ke petugas jaga loket untuk
                            verifikasi instan.
                        </p>
                        <!-- SVG QR Code Visual Representation -->
                        <div
                            class="p-4 bg-white rounded-xl shadow-inner mb-4 flex items-center justify-center"
                            data-qr-payload="{{ $qrPayload }}"
                            id="qr-code"
                        >
                            <svg
                                class="w-48 h-48 text-text-primary"
                                fill="currentColor"
                                viewBox="0 0 120 120"
                            >
                                <path
                                    d="M10,10 h35 v35 h-35 z M15,15 v25 h25 v-25 z M20,20 h15 v15 h-15 z"
                                ></path>
                                <path
                                    d="M75,10 h35 v35 h-35 z M80,15 v25 h25 v-25 z M85,20 h15 v15 h-15 z"
                                ></path>
                                <path
                                    d="M10,75 h35 v35 h-35 z M15,80 v25 h25 v-25 z M20,85 h15 v15 h-15 z"
                                ></path>
                                <rect
                                    height="6"
                                    width="16"
                                    x="52"
                                    y="10"
                                ></rect>
                                <rect
                                    height="15"
                                    width="8"
                                    x="58"
                                    y="20"
                                ></rect>
                                <rect
                                    height="8"
                                    width="20"
                                    x="50"
                                    y="40"
                                ></rect>
                                <rect
                                    height="12"
                                    width="12"
                                    x="10"
                                    y="52"
                                ></rect>
                                <rect
                                    height="6"
                                    width="14"
                                    x="28"
                                    y="52"
                                ></rect>
                                <rect
                                    height="6"
                                    width="12"
                                    x="34"
                                    y="62"
                                ></rect>
                                <rect
                                    height="20"
                                    width="8"
                                    x="75"
                                    y="52"
                                ></rect>
                                <rect
                                    height="8"
                                    width="22"
                                    x="88"
                                    y="52"
                                ></rect>
                                <rect
                                    height="14"
                                    width="14"
                                    x="86"
                                    y="66"
                                ></rect>
                                <rect
                                    height="10"
                                    width="12"
                                    x="52"
                                    y="75"
                                ></rect>
                                <rect
                                    height="25"
                                    width="8"
                                    x="68"
                                    y="75"
                                ></rect>
                                <rect
                                    height="18"
                                    width="10"
                                    x="52"
                                    y="92"
                                ></rect>
                                <rect
                                    height="12"
                                    width="12"
                                    x="80"
                                    y="90"
                                ></rect>
                                <rect
                                    height="25"
                                    width="12"
                                    x="98"
                                    y="85"
                                ></rect>
                            </svg>
                        </div>
                        <div
                            class="w-full bg-surface-container-low rounded-xl p-3 mb-5"
                        >
                            <span
                                class="font-body-sm text-body-sm text-text-secondary block"
                                >Kode Pesanan:</span
                            >
                            <span
                                class="font-code-num text-headline-sm text-primary-container tracking-wider font-bold"
                                id="qr-order-code"
                                >{{ $qrOrder?->code ?? '#PRK-2024-0039' }}</span
                            >
                            @if ($qrOrder)
                                <div
                                    class="mt-2 pt-2 border-t border-border-subtle flex items-center justify-between gap-3 font-body-sm text-body-sm text-text-secondary"
                                >
                                    <span>NIM</span>
                                    <span class="font-code-num text-text-primary">{{ $qrOrder->student_id }}</span>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-3 font-body-sm text-body-sm text-text-secondary"
                                >
                                    <span>Jadwal</span>
                                    <span class="text-right text-text-primary">
                                        {{ $qrOrder->pickup_date?->translatedFormat('d M Y') }}
                                        {{ $qrOrder->pickupSession?->time_range ?? strtoupper($qrOrder->pickup_session ?? '') }}
                                    </span>
                                </div>
                            @endif
                        </div>
                        <button
                            class="w-full py-2.5 px-6 rounded-full bg-text-primary text-surface font-label-lg text-label-lg hover:bg-neutral-800 transition-colors"
                            onclick="toggleQRModal(false)"
                        >
                            Tutup Tampilan
                        </button>
                    </div>
                </div>
