@extends('layouts.admin')

@section('title', 'Kitchen Display')
@section('eyebrow', 'Dapur')
@section('heading', 'Pesanan Siap Masak')

@section('actions')
    <button
        type="button"
        @click="autoRefresh = !autoRefresh"
        class="flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-2 text-[11px] font-bold text-stone-600 shadow-sm transition hover:border-stone-300"
    >
        <x-icon name="refresh" class="h-3.5 w-3.5" />
        <span x-text="autoRefresh ? 'Jeda' : 'Lanjutkan'"></span>
    </button>
@endsection

@section('content')
    <div x-data="kitchenDisplay(5000)">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <p class="flex items-center gap-2 text-[11px] font-semibold text-stone-500">
                <span class="flex h-2 w-2 rounded-full" :class="autoRefresh ? 'bg-emerald-500 animate-soft-pulse' : 'bg-stone-300'"></span>
                <span x-text="autoRefresh ? 'Pembaruan otomatis tiap 5 detik' : 'Pembaruan otomatis dijeda'"></span>
                <span class="text-stone-400" x-show="lastUpdated" x-text="lastUpdated ? '· ' + lastUpdated.toLocaleTimeString('id-ID') : ''"></span>
            </p>

            <div class="flex gap-2">
                <span class="rounded-xl bg-stone-100 px-3 py-2 text-[11px] font-bold text-stone-600">
                    <span x-text="stats.active"></span> aktif
                </span>
                <span class="rounded-xl bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-700">
                    <span x-text="stats.preparing"></span> masak
                </span>
                <span class="rounded-xl bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-700">
                    <span x-text="stats.ready"></span> siap
                </span>
            </div>
        </div>

        <div id="kitchen-live">
            @if ($orders->isEmpty())
                <div class="admin-card px-6 py-16 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-400">
                        <x-icon name="receipt" class="h-7 w-7" />
                    </span>
                    <p class="mt-4 font-display text-base font-extrabold text-stone-800">Belum ada pesanan</p>
                    <p class="mt-1 text-sm text-stone-500">Pesanan yang sudah dibayar akan otomatis muncul di sini.</p>
                </div>
            @else
                <div class="grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
                    @foreach ($orders as $order)
                        <article class="admin-card flex flex-col overflow-hidden" data-order-id="{{ $order->id }}">
                            <div class="flex items-start justify-between gap-3 border-b border-stone-100 px-4 py-3.5">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-stone-400">Nomor Antrean</p>
                                    <p class="font-display text-2xl font-extrabold leading-tight text-stone-900">{{ $order->queue_number }}</p>
                                </div>

                                <div class="flex flex-col items-end gap-1.5">
                                    @if ($order->table_no !== null || $order->plaque_number !== null)
                                        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-200">
                                            {{ $order->delivery_badge }}
                                        </span>
                                    @endif
                                    <span class="badge {{ match($order->status) {
                                        'paid' => 'bg-amber-50 text-amber-700',
                                        'preparing' => 'bg-sun-100 text-amber-700',
                                        'ready' => 'bg-emerald-50 text-emerald-700',
                                        default => 'bg-stone-100 text-stone-500',
                                    } }}">
                                        {{ $order->status_label }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 border-b border-stone-100 bg-stone-50/60 px-4 py-2.5">
                                <span class="badge bg-white text-stone-600 ring-1 ring-stone-200">{{ $order->order_type_label }}</span>
                                <span class="badge bg-white text-stone-600 ring-1 ring-stone-200">{{ $order->items->sum('quantity') }} item</span>
                                <span class="ml-auto text-[11px] font-medium text-stone-400">{{ $order->created_at?->translatedFormat('H:i') }}</span>
                            </div>

                            <div class="flex-1 px-4 py-3">
                                <ul class="space-y-2">
                                    @foreach ($order->items as $item)
                                        @php
                                            $optionNames = collect($item->options ?? [])->pluck('name')->filter()->implode(', ');
                                        @endphp
                                        <li class="text-xs">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="min-w-0 font-semibold text-stone-700">
                                                    <span class="text-stone-400">{{ $item->quantity }}×</span>
                                                    {{ $item->product_name ?: 'Menu' }}
                                                </p>
                                            </div>
                                            @if ($optionNames !== '')
                                                <p class="mt-0.5 pl-4 text-[11px] leading-4 text-stone-400">{{ $optionNames }}</p>
                                            @endif
                                            @if ($item->note)
                                                <p class="mt-0.5 flex items-start gap-1 pl-4 text-[11px] italic leading-4 text-brand-600">
                                                    <x-icon name="info" class="mt-0.5 h-3 w-3 shrink-0" />
                                                    {{ $item->note }}
                                                </p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="flex items-center justify-between gap-3 border-t border-stone-100 px-4 py-3">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wide text-stone-400">Total</p>
                                    <p class="font-display text-lg font-extrabold text-stone-900">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                                </div>

                                <div class="flex gap-2" data-actions="{{ $order->id }}">
                                    @if ($order->status === 'paid')
                                        <button type="button" data-action-btn="preparing" class="flex h-11 items-center gap-2 rounded-2xl bg-amber-500 px-4 text-xs font-extrabold text-white transition hover:bg-amber-600 active:scale-[0.98]">
                                            <x-icon name="clock" class="h-4 w-4" />
                                            Mulai Masak
                                        </button>
                                    @elseif ($order->status === 'preparing')
                                        <button type="button" data-action-btn="ready" class="flex h-11 items-center gap-2 rounded-2xl bg-emerald-600 px-4 text-xs font-extrabold text-white transition hover:bg-emerald-700 active:scale-[0.98]">
                                            <x-icon name="check-circle" class="h-4 w-4" />
                                            Siap
                                        </button>
                                    @elseif ($order->status === 'ready')
                                        <button type="button" data-action-btn="done" class="flex h-11 items-center gap-2 rounded-2xl bg-stone-700 px-4 text-xs font-extrabold text-white transition hover:bg-stone-800 active:scale-[0.98]">
                                            <x-icon name="check-circle" class="h-4 w-4" />
                                            Selesai
                                        </button>
                                    @endif

                                    @if (in_array($order->status, ['paid', 'preparing', 'ready'], true))
                                        <button type="button" data-action-btn="cancelled" class="flex h-11 items-center gap-2 rounded-2xl border border-stone-200 bg-white px-4 text-xs font-bold text-stone-500 transition hover:bg-stone-50">
                                            <x-icon name="x-circle" class="h-4 w-4" />
                                            Batal
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            function kitchenDisplay(intervalMs) {
                return {
                    autoRefresh: true,
                    lastUpdated: null,
                    pollTimer: null,

                    stats: @json($stats),
                    csrf: @json(csrf_token()),
                    intervalMs: intervalMs,

                    init() {
                        this.startPolling();
                        this.bindActions();
                    },

                    startPolling() {
                        if (this.pollTimer) {
                            clearInterval(this.pollTimer);
                        }

                        this.pollTimer = setInterval(() => {
                            if (this.autoRefresh) {
                                this.fetchOrders();
                            }
                        }, this.intervalMs);
                    },

                    bindActions() {
                        document.querySelectorAll('[data-action-btn]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                const orderId = btn.closest('[data-order-id]')?.dataset.orderId;
                                const newStatus = btn.dataset.actionBtn;

                                if (orderId && newStatus) {
                                    this.updateStatus(orderId, newStatus);
                                }
                            });
                        });
                    },

                    async updateStatus(orderId, status) {
                        try {
                            const response = await fetch(`/admin/kitchen/${orderId}/status`, {
                                method: 'PATCH',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': this.csrf,
                                },
                                body: JSON.stringify({ status }),
                            });

                            if (!response.ok) {
                                throw new Error('Gagal mengubah status');
                            }

                            this.fetchOrders();
                        } catch (error) {
                            console.error('Status update error:', error);
                        }
                    },

                    async fetchOrders() {
                        try {
                            const response = await fetch('{{ route('admin.kitchen.index') }}?partial=1', {
                                headers: { 'Accept': 'text/html' },
                                cache: 'no-store',
                            });

                            if (!response.ok) {
                                return;
                            }

                            const html = await response.text();
                            const container = document.getElementById('kitchen-live');

                            if (container) {
                                container.innerHTML = html;
                                this.bindActions();
                            }

                            this.lastUpdated = new Date();
                        } catch (error) {
                            console.error('Kitchen display fetch error:', error);
                        }
                    },

                    mount() {
                        this.stats = @json($stats);
                    },
                };
            }
        </script>
    @endpush
@endsection
