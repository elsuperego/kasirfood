<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#d92d0b">
    <title>@yield('title', 'Dapur') · {{ config('app.frontend_name', 'KlikKluk') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/klikkluk_logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $navItems = [
        [
            'route' => 'kitchen.standalone',
            'label' => 'Pesanan Aktif',
            'icon' => 'fire',
            'active' => request()->routeIs('kitchen.standalone'),
        ],
        [
            'route' => 'kitchen.history',
            'label' => 'History',
            'icon' => 'clock',
            'active' => request()->routeIs('kitchen.history'),
        ],
    ];
@endphp
<body class="min-h-full bg-stone-100 font-sans text-stone-900 antialiased" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        {{-- Backdrop mobile --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-30 bg-stone-950/50 backdrop-blur-sm lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        {{-- Sidebar --}}
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-stone-200 bg-white transition-transform duration-200 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center gap-3 border-b border-stone-100 px-5 py-5">
                <x-application-logo class="h-11 w-11 shrink-0 text-brand-600" />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-display text-base font-extrabold tracking-tight text-stone-900">
                        {{ config('app.frontend_name', 'KlikKluk') }}
                    </p>
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-stone-400">Dapur Panel</p>
                </div>
                <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded-xl text-stone-400 transition hover:bg-stone-100 lg:hidden"
                    @click="sidebarOpen = false"
                    aria-label="Tutup menu"
                >
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-stone-400">Dapur</p>

                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        @class([
                            'flex items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-semibold transition',
                            'bg-brand-600 text-white shadow-card' => $item['active'],
                            'text-stone-600 hover:bg-stone-100 hover:text-stone-900' => ! $item['active'],
                        ])
                    >
                        <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                        <span class="flex-1">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-stone-100 p-3">
                <div class="flex items-center gap-3 rounded-2xl bg-stone-50 px-3.5 py-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-stone-900 text-white">
                        <x-icon name="user" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-stone-900">{{ auth()->user()?->name }}</p>
                        <p class="truncate text-[11px] text-stone-500">{{ auth()->user()?->email }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-semibold text-stone-500 transition hover:bg-red-50 hover:text-red-600">
                        <x-icon name="logout" class="h-5 w-5 shrink-0" />
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main --}}
        <div class="flex min-w-0 flex-1 flex-col lg:pl-72">
            <header class="sticky top-0 z-20 border-b border-stone-200/80 bg-stone-100/85 backdrop-blur-xl">
                <div class="flex items-center gap-3 px-4 py-3.5 sm:px-6 lg:px-8">
                    <button
                        type="button"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-stone-200 bg-white text-stone-600 shadow-sm transition hover:border-stone-300 lg:hidden"
                        @click="sidebarOpen = true"
                        aria-label="Buka menu"
                    >
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-brand-600">@yield('eyebrow', 'Dapur')</p>
                        <h1 class="truncate font-display text-lg font-extrabold tracking-tight text-stone-900 sm:text-xl">
                            @yield('heading', 'Pesanan Aktif')
                        </h1>
                    </div>

                    @hasSection('actions')
                        <div class="flex shrink-0 items-center gap-2">
                            @yield('actions')
                        </div>
                    @endif
                </div>
            </header>

            <main class="flex-1 px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
