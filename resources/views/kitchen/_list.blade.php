<div id="kitchen-live" data-stats="{{ json_encode($stats ?? ['active' => 0, 'preparing' => 0, 'ready' => 0, 'done' => 0]) }}">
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
                        <button
                            type="button"
                            @click="$dispatch('kitchen:status', { orderId: {{ $order->id }}, status: 'preparing' })"
                            class="flex h-11 items-center gap-2 rounded-2xl bg-amber-500 px-4 text-xs font-extrabold text-white transition hover:bg-amber-600 active:scale-[0.98]"
                        >
                            <x-icon name="clock" class="h-4 w-4" />
                            Mulai Masak
                        </button>
                    @elseif ($order->status === 'preparing')
                        <button
                            type="button"
                            @click="$dispatch('kitchen:status', { orderId: {{ $order->id }}, status: 'ready' })"
                            class="flex h-11 items-center gap-2 rounded-2xl bg-emerald-600 px-4 text-xs font-extrabold text-white transition hover:bg-emerald-700 active:scale-[0.98]"
                        >
                            <x-icon name="check-circle" class="h-4 w-4" />
                            Siap
                        </button>
                    @elseif ($order->status === 'ready')
                        <button
                            type="button"
                            @click="$dispatch('kitchen:status', { orderId: {{ $order->id }}, status: 'done' })"
                            class="flex h-11 items-center gap-2 rounded-2xl bg-stone-700 px-4 text-xs font-extrabold text-white transition hover:bg-stone-800 active:scale-[0.98]"
                        >
                            <x-icon name="check-circle" class="h-4 w-4" />
                            Selesai
                        </button>
                    @endif

                    @if (in_array($order->status, ['paid', 'preparing', 'ready'], true))
                        <button
                            type="button"
                            @click="$dispatch('kitchen:status', { orderId: {{ $order->id }}, status: 'cancelled' })"
                            class="flex h-11 items-center gap-2 rounded-2xl border border-stone-200 bg-white px-4 text-xs font-bold text-stone-500 transition hover:bg-stone-50"
                        >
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
