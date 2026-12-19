@extends('layouts.app')

@section('title', 'Akun & Peran Pengguna')
@section('page_title', 'Akun & Peran Pengguna')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Akun Pengguna</span>
@endsection

@section('content')
    <x-admin.header judul="Akun Pengguna" subjudul="Seluruh akun pengguna dibuat dan dikelola langsung oleh Administrator demi keamanan data sekolah.">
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
                <div class="flex items-center justify-between gap-3 rounded-lg border border-emas/40 bg-white px-4 py-2.5">
                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Kata Sandi Sementara</dt>
                        <dd id="temp-password-value" class="font-mono text-base font-bold text-slate-900 select-all">{{ $kredensial['password'] }}</dd>
                    </div>
                    <button type="button"
                            onclick="salinKataSandiSementara(this)"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-[0.98]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                        </svg>
                        <span data-copy-label>Salin</span>
                    </button>
                </div>
            </dl>
        </div>
        <script>
            function salinKataSandiSementara(btn) {
                const teks = document.getElementById('temp-password-value')?.textContent?.trim();
                if (!teks) return;

                const label = btn.querySelector('[data-copy-label]');
                const beriUmpanBalik = () => {
                    if (!label) return;
                    const lama = label.textContent;
                    label.textContent = 'Tersalin!';
                    btn.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
                    setTimeout(() => {
                        label.textContent = lama;
                        btn.classList.remove('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
                    }, 1800);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(teks).then(beriUmpanBalik);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = teks;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    beriUmpanBalik();
                }
            }
        </script>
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
                        @if (filled($item->email))
                            <p class="text-xs text-slate-500">{{ $item->email }}</p>
                        @endif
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
