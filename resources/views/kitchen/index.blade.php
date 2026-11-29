@extends('layouts.kitchen')

@section('title', 'Pesanan Aktif · Dapur')
@section('eyebrow', 'Dapur')
@section('heading', 'Pesanan Aktif')

@section('content')
    <div
        x-data="kitchenStandalone({
            statusUrl: @js(route('kitchen.status', ['order' => 0])),
            partialUrl: @js(route('kitchen.standalone') . '?partial=1'),
            stats: @js($stats),
        })"
        x-init="init"
        @kitchen:status.window="updateStatus($event.detail.orderId, $event.detail.status)"
    >
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-600 shadow-sm">
                    <span class="text-base font-extrabold text-stone-900" x-text="stats.active">{{ $stats['active'] }}</span>
                    aktif
                </span>
                <span class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-700">
                    <span class="text-base font-extrabold" x-text="stats.preparing">{{ $stats['preparing'] }}</span>
                    masak
                </span>
                <span class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700">
                    <span class="text-base font-extrabold" x-text="stats.ready">{{ $stats['ready'] }}</span>
                    siap
                </span>
                <span class="rounded-xl border border-stone-300 bg-stone-200/70 px-3 py-2 text-xs font-bold text-stone-700">
                    <span class="text-base font-extrabold" x-text="stats.done">{{ $stats['done'] }}</span>
                    selesai
                </span>
            </div>

            <div class="flex items-center gap-3">
                <p class="hidden items-center gap-2 text-[11px] font-semibold text-stone-500 sm:flex">
                    <span class="flex h-2 w-2 rounded-full" :class="!paused ? 'bg-emerald-500 animate-soft-pulse' : 'bg-stone-300'"></span>
                    <span x-text="!paused ? 'Pembaruan otomatis tiap 5 detik' : 'Pembaruan otomatis dijeda'"></span>
                </p>

                <button
                    type="button"
                    @click="togglePause"
                    class="flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-600 shadow-sm transition hover:bg-stone-50"
                >
                    <x-icon name="play" class="h-4 w-4" x-show="paused" x-cloak />
                    <x-icon name="pause" class="h-4 w-4" x-show="!paused" />
                    <span x-text="paused ? 'Lanjut' : 'Jeda'"></span>
                </button>
            </div>
        </div>

        @include('kitchen._list')
    </div>

    <script>
        function kitchenStandalone(initial) {
            return {
                paused: false,
                stats: initial.stats || { active: 0, preparing: 0, ready: 0, done: 0 },
                init() {
                    this.startPolling();
                },
                startPolling() {
                    setInterval(() => {
                        if (!this.paused) this.poll();
                    }, 5000);
                },
                async poll() {
                    try {
                        const response = await fetch(initial.partialUrl, {
                            cache: 'no-store',
                            headers: { Accept: 'text/html' },
                        });
                        if (!response.ok) return;
                        const html = await response.text();
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const content = doc.querySelector('#kitchen-live');
                        if (content) {
                            if (content.dataset.stats) {
                                this.stats = JSON.parse(content.dataset.stats);
                            }
                            const target = document.getElementById('kitchen-live');
                            if (target) target.outerHTML = content.outerHTML;
                        }
                    } catch (error) {
                        console.error('Kitchen polling error:', error);
                    }
                },
                togglePause() {
                    this.paused = !this.paused;
                },
                async updateStatus(orderId, status) {
                    try {
                        const url = initial.statusUrl.replace('/0/', '/' + orderId + '/');
                        const response = await fetch(url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                            },
                            body: JSON.stringify({ status }),
                        });
                        const data = await response.json();
                        if (!response.ok) {
                            alert(data.message || 'Gagal mengubah status');
                            return;
                        }
                        await this.poll();
                    } catch (error) {
                        console.error('Status update error:', error);
                        alert('Terjadi kesalahan saat mengubah status');
                    }
                },
            };
        }
    </script>
@endsection
