@extends('layouts.kitchen')

@section('title', 'History · Dapur')
@section('eyebrow', 'Dapur')
@section('heading', 'History Pesanan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <span class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700">
            <span class="text-base font-extrabold">{{ $stats['done'] }}</span>
            selesai
        </span>
        <span class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700">
            <span class="text-base font-extrabold">{{ $stats['cancelled'] }}</span>
            dibatalkan
        </span>
    </div>

    @if ($orders->isEmpty())
        <div class="admin-card px-6 py-16 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-400">
                <x-icon name="clock" class="h-7 w-7" />
            </span>
            <p class="mt-4 font-display text-base font-extrabold text-stone-800">Belum ada riwayat pesanan</p>
            <p class="mt-1 text-sm text-stone-500">Pesanan yang sudah selesai atau dibatalkan akan tampil di sini.</p>
        </div>
    @else
        <div class="grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
            @foreach ($orders as $order)
                <article class="admin-card flex flex-col overflow-hidden">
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
                                'done' => 'bg-emerald-50 text-emerald-700',
                                'cancelled' => 'bg-red-50 text-red-600',
                                default => 'bg-stone-100 text-stone-500',
                            } }}">
                                {{ $order->status_label }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 border-b border-stone-100 bg-stone-50/60 px-4 py-2.5">
                        <span class="badge bg-white text-stone-600 ring-1 ring-stone-200">{{ $order->order_type_label }}</span>
                        <span class="badge bg-white text-stone-600 ring-1 ring-stone-200">{{ $order->items->sum('quantity') }} item</span>
                        <span class="ml-auto text-[11px] font-medium text-stone-400">{{ $order->updated_at?->translatedFormat('d M H:i') }}</span>
                    </div>

                    <div class="flex-1 px-4 py-3">
                        <ul class="space-y-2">
                            @foreach ($order->items as $item)
                                @php
                                    $optionNames = collect($item->options ?? [])->pluck('name')->filter()->implode(', ');
                                @endphp
                                <li class="text-xs">
                                    <p class="min-w-0 font-semibold text-stone-700">
                                        <span class="text-stone-400">{{ $item->quantity }}×</span>
                                        {{ $item->product_name ?: 'Menu' }}
                                    </p>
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
                        <span class="text-[11px] font-semibold text-stone-400">{{ $order->order_number }}</span>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($orders->hasPages())
            <div class="mt-6">
                {{ $orders->links() }}
            </div>
        @endif
    @endif
@endsection
