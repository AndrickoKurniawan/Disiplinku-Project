@extends('layouts.app')

@section('title', 'Akun & Multi-Role')
@section('page_title', 'Akun & Multi-Role')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Akun Pengguna</span>
@endsection

@section('content')
    <x-admin.header judul="Akun Pengguna" subjudul="Sistem tertutup: seluruh akun dibuat dan dikelola oleh Administrator.">
        <x-admin.button :href="route('admin.users.create')" variant="emas">+ Tambah Akun</x-admin.button>
    </x-admin.header>

    @if (session('kredensial_baru'))
        @php($kredensial = session('kredensial_baru'))
        <div class="rounded-xl border-2 border-emas bg-emas-soft p-5">
            <p class="text-sm font-bold text-zamrud">Kata sandi sementara &mdash; simpan dan sampaikan kepada pengguna</p>
            <p class="mt-1 text-xs text-slate-600">Kata sandi ini hanya ditampilkan sekali dan tidak dapat dilihat kembali.</p>
            <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg border border-emas/40 bg-white px-4 py-2.5">
                    <dt class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Username</dt>
                    <dd class="font-mono text-base font-bold text-slate-900">{{ $kredensial['username'] }}</dd>
                </div>
                <div class="rounded-lg border border-emas/40 bg-white px-4 py-2.5">
                    <dt class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Kata Sandi Sementara</dt>
                    <dd class="font-mono text-base font-bold text-slate-900">{{ $kredensial['password'] }}</dd>
                </div>
            </dl>
        </div>
    @endif

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-4 sm:items-end">
            <x-admin.input name="q" label="Pencarian" :value="$cari" placeholder="Nama atau username" class="sm:col-span-2" />
            <x-admin.select name="role" label="Peran" :value="$peran" :options="\App\Models\User::ROLE_LABELS" placeholder="Semua peran" />
            <div class="flex gap-2">
                <x-admin.select name="status" label="Status" :value="$status" :options="['1' => 'Aktif', '0' => 'Nonaktif']" placeholder="Semua" class="flex-1" />
                <x-admin.button class="self-end">Cari</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Pengguna</th>
                <th>Peran Utama</th>
                <th>Peran Tambahan</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarUser as $item)
                <tr>
                    <td>
                        <p class="font-semibold text-slate-800">{{ $item->nama_lengkap }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ '@'.$item->username }}</p>
                    </td>
                    <td><x-admin.badge warna="hijau">{{ \App\Models\User::labelForRole($item->role) }}</x-admin.badge></td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            @forelse ($item->roles->pluck('role')->reject(fn ($r) => $r === $item->role) as $kode)
                                <x-admin.badge warna="emas">{{ \App\Models\User::labelForRole($kode) }}</x-admin.badge>
                            @empty
                                <span class="text-xs text-slate-400">-</span>
                            @endforelse
                        </div>
                    </td>
                    <td>
                        <x-admin.badge :warna="$item->aktif ? 'hijau' : 'merah'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                        @if ($item->wajib_ganti_password)
                            <p class="mt-1 text-[11px] text-amber-600">Wajib ganti sandi</p>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                            <form method="POST" action="{{ route('admin.users.reset-password', $item) }}" class="inline"
                                  onsubmit="return confirm('Reset kata sandi {{ $item->username }}? Sandi lama tidak berlaku lagi.')">
                                @csrf
                                @method('PATCH')
                                <x-admin.button variant="emas" size="sm">Reset Sandi</x-admin.button>
                            </form>
                            <x-admin.button :href="route('admin.users.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                            @if ($item->id !== auth()->id())
                                <x-admin.hapus :action="route('admin.users.destroy', $item)" :pesan="'Hapus akun '.$item->username.'?'" />
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-slate-500">Akun pengguna tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarUser->links() }}
@endsection
