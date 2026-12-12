@extends('layouts.app')

@php($mode = $user->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Akun')
@section('page_title', $mode.' Akun Pengguna')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.users.index') }}" class="hover:text-zamrud">Akun</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    @php($tambahanTerpilih = old('roles_tambahan', $peranTambahan))
    <x-admin.card :judul="$mode.' Akun Pengguna'" class="max-w-3xl">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="space-y-4">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.select name="guru_id" label="Tautkan ke Data Guru" :value="$user->guru_id" :options="$opsiGuru"
                    placeholder="— Tidak ditautkan —" hint="Hanya guru yang belum memiliki akun." class="sm:col-span-2" />
                <x-admin.input name="nama_lengkap" label="Nama Lengkap" :value="$user->nama_lengkap" required class="sm:col-span-2" />
                <x-admin.input name="username" label="Username" :value="$user->username" required />
                <x-admin.input name="email" type="email" label="Email" :value="$user->email" />

                @unless ($user->exists)
                    <x-admin.input name="password" type="password" label="Kata Sandi Awal" autocomplete="new-password"
                        hint="Kosongkan untuk dibuatkan kata sandi acak. Pengguna wajib menggantinya saat login pertama." class="sm:col-span-2" />
                @endunless

                <x-admin.select name="role" label="Peran Utama (dashboard awal)" :value="$user->role" :options="$labelPeran" required />
                <div class="flex items-end pb-2">
                    <x-admin.checkbox name="aktif" label="Akun aktif" :checked="$user->aktif" />
                </div>
            </div>

            <fieldset class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <legend class="px-2 text-sm font-semibold text-zamrud">Peran Tambahan (Multi-Role)</legend>
                <p class="mb-3 text-xs text-slate-500">Centang peran lain yang dapat dipilih pengguna melalui Role Switcher.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($labelPeran as $kode => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                            <input type="checkbox" name="roles_tambahan[]" value="{{ $kode }}" @checked(in_array($kode, (array) $tambahanTerpilih, true))
                                   class="h-4 w-4 rounded border-slate-300 accent-[#0F5132]">
                            <span class="text-slate-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('roles_tambahan.*')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.users.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
