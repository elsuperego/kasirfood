@extends('layouts.admin')

@section('title', 'Pengguna')
@section('eyebrow', 'Manajemen Akun')
@section('heading', 'Daftar Pengguna')

@section('content')
    <div class="space-y-4">
        {{-- Form Tambah User --}}
        <div class="admin-card p-5">
            <h3 class="mb-4 font-display text-lg font-extrabold text-stone-900">Tambah Pengguna</h3>

            <form method="POST" action="{{ route('admin.users.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.15em] text-stone-500">Nama</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="input-field" required>
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.15em] text-stone-500">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="input-field" required>
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.15em] text-stone-500">Password</label>
                    <input type="password" id="password" name="password" class="input-field" placeholder="Minimal 8 karakter" required>
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.15em] text-stone-500">Role</label>
                    <select id="role" name="role" class="input-field" required>
                        <option value="kasir" @selected(old('role', 'kasir'))>Kasir</option>
                        <option value="dapur" @selected(old('role') === 'dapur')>Dapur</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-end sm:col-span-2 lg:col-span-1">
                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="plus" class="h-4 w-4" />
                        Tambah
                    </button>
                </div>
            </form>
        </div>

        {{-- Flash --}}
        @if (session('success'))
            <div class="admin-card border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="admin-card border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Daftar User --}}
        <div class="admin-card overflow-hidden">
            <div class="border-b border-stone-100 px-5 py-4">
                <h3 class="font-display text-lg font-extrabold text-stone-900">Daftar Pengguna</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-xs font-bold uppercase tracking-[0.15em] text-stone-500">
                        <tr>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($users as $user)
                            <tr class="transition hover:bg-stone-50/50">
                                <td class="px-5 py-3.5 font-semibold text-stone-900">{{ $user->name }}</td>
                                <td class="px-5 py-3.5 text-stone-500">{{ $user->email }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($user->role === 'admin')
                                        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-200">Admin</span>
                                    @elseif ($user->role === 'dapur')
                                        <span class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">Dapur</span>
                                    @else
                                        <span class="badge bg-stone-100 text-stone-600">Kasir</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Aktif</span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if ($user->role !== 'admin')
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                            onsubmit="return confirm('Hapus akun ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-bold text-red-600 transition hover:text-red-700">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-stone-400">Belum ada pengguna.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
