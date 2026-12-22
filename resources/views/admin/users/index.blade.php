@extends('layouts.app')

@section('title', 'Akun & Peran Pengguna')
@section('page_title', 'Akun & Peran Pengguna')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Akun Pengguna</span>
@endsection

@section('content')
    <x-admin.header
        judul="Akun Pengguna Sistem"
        subjudul="Kelola akun Pendidik/Staf multi-role serta pantau atau reset kata sandi akun Portal Siswa yang telah diaktifkan.">
        @if ($tab === 'staf')
            <x-admin.button :href="route('admin.users.create')" variant="emas">+ Tambah Akun Staf</x-admin.button>
        @else
            <x-admin.button :href="route('admin.siswa.index')" variant="secondary">Kelola Data Induk Siswa</x-admin.button>
        @endif
    </x-admin.header>

    @if (session('kredensial_baru'))
        @php
            $kredensial = session('kredensial_baru');
        @endphp
        <div class="rounded-xl border-2 border-emas bg-emas-soft p-5">
            <p class="text-sm font-bold text-zamrud">Kata sandi sementara &mdash; simpan dan sampaikan kepada pengguna</p>
            <p class="mt-1 text-xs text-slate-600">Kata sandi ini hanya ditampilkan sekali dan pengguna wajib menggantinya saat login berikutnya.</p>
            <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg border border-emas/40 bg-white px-4 py-2.5">
                    <dt class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Username / NIS</dt>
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

    {{-- Navigasi Pemisahan Tab Akun Staf vs Akun Siswa --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('admin.users.index', ['tab' => 'staf']) }}"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'staf' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            <span>Akun Staf</span>
            <span class="rounded-full px-2 py-0.5 font-mono text-xs {{ $tab === 'staf' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                {{ $totalAkunStaf }}
            </span>
        </a>
        <a href="{{ route('admin.users.index', ['tab' => 'siswa']) }}"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'siswa' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            <span>Akun Siswa</span>
            <span class="rounded-full px-2 py-0.5 font-mono text-xs {{ $tab === 'siswa' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                {{ $totalAkunSiswa }}
            </span>
        </a>
    </div>

    @if ($tab === 'siswa')
        {{-- Ringkasan Status Aktivasi Akun Siswa --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Total Siswa Aktif</p>
                <p class="mt-1.5 font-mono text-2xl font-extrabold text-slate-900">{{ $totalSiswaAktif }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Peserta didik berstatus aktif</p>
            </div>
            <div class="rounded-xl border border-zamrud/20 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Sudah Aktivasi</p>
                <p class="mt-1.5 font-mono text-2xl font-extrabold text-zamrud">{{ $siswaSudahAktivasi }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Siswa aktif telah memiliki akun portal</p>
            </div>
            <div class="rounded-xl border border-emas/50 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Belum Aktivasi</p>
                <p class="mt-1.5 font-mono text-2xl font-extrabold text-amber-700">{{ $siswaBelumAktivasi }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Menunggu aktivasi mandiri via NIS &amp; NISN</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Akun Siswa Nonaktif</p>
                <p class="mt-1.5 font-mono text-2xl font-extrabold {{ $akunSiswaNonaktif > 0 ? 'text-red-600' : 'text-slate-700' }}">{{ $akunSiswaNonaktif }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Akun portal sedang dinonaktifkan Admin</p>
            </div>
        </div>

        {{-- Filter Pencarian Tab Akun Siswa --}}
        <x-admin.card>
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-3 sm:grid-cols-4 sm:items-end">
                <input type="hidden" name="tab" value="siswa">
                <x-admin.input name="q" label="Pencarian Siswa" :value="$cari" placeholder="Nama siswa, NIS, NISN, atau email" class="sm:col-span-2" />
                <x-admin.select name="kelas_id" label="Kelas Aktif" :value="$kelasId ?: null" :options="$opsiKelas" placeholder="Semua kelas" />
                <div class="flex gap-2">
                    <x-admin.select name="status" label="Status Akun" :value="$status" :options="['1' => 'Aktif', '0' => 'Nonaktif']" placeholder="Semua" class="flex-1" />
                    <x-admin.button class="self-end">Cari</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Siswa &amp; NIS</th>
                    <th>Kelas Aktif</th>
                    <th>Status Induk</th>
                    <th>Status Akun &amp; Login</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarUser as $item)
                    @php
                        $kelasAktifSiswa = $item->siswa?->anggotaKelas?->first()?->kelas?->nama_kelas;
                        $statusInduk = $item->siswa?->status_siswa ?? '-';
                    @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="{{ $item->avatar_url }}"
                                     alt="Foto profil {{ $item->nama_lengkap }}"
                                     class="h-9 w-9 shrink-0 rounded-full border border-slate-200 bg-zamrud object-cover">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800">{{ $item->nama_lengkap }}</p>
                                    <p class="font-mono text-xs text-slate-500">
                                        NIS {{ $item->username }}
                                        @if ($item->siswa?->nisn)
                                            &bull; NISN {{ $item->siswa->nisn }}
                                        @endif
                                    </p>
                                    @if (filled($item->email))
                                        <p class="text-xs text-slate-500">{{ $item->email }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($kelasAktifSiswa)
                                <x-admin.badge warna="hijau">{{ $kelasAktifSiswa }}</x-admin.badge>
                            @else
                                <span class="text-xs text-slate-400">Belum ditempatkan</span>
                            @endif
                        </td>
                        <td>
                            <x-admin.badge :warna="$statusInduk === 'aktif' ? 'hijau' : 'slate'">
                                {{ ucfirst($statusInduk) }}
                            </x-admin.badge>
                        </td>
                        <td>
                            <x-admin.badge :warna="$item->aktif ? 'hijau' : 'merah'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                            @if ($item->wajib_ganti_password)
                                <p class="mt-1 text-[11px] text-amber-600">Wajib ganti sandi</p>
                            @endif
                            @if ($item->terakhir_login)
                                <p class="mt-0.5 font-mono text-[11px] text-slate-400">Login: {{ $item->terakhir_login->format('d/m/Y H:i') }}</p>
                            @endif
                        </td>
                        <td>
                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                <form method="POST" action="{{ route('admin.users.reset-password', $item) }}" class="inline"
                                      onsubmit="return confirm('Reset kata sandi akun siswa {{ $item->nama_lengkap }} (NIS {{ $item->username }})?')">
                                    @csrf
                                    @method('PATCH')
                                    <x-admin.button variant="emas" size="sm">Reset Sandi</x-admin.button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.toggle-aktif', $item) }}" class="inline"
                                      onsubmit="return confirm('{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun siswa {{ $item->nama_lengkap }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <x-admin.button :variant="$item->aktif ? 'secondary' : 'primary'" size="sm">
                                        {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </x-admin.button>
                                </form>
                                <x-admin.hapus :action="route('admin.users.destroy', $item)" :pesan="'Hapus akun portal siswa '.$item->nama_lengkap.' (data induk siswa tidak ikut terhapus)?'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center text-slate-500">
                            Belum ada akun siswa yang diaktifkan melalui halaman Aktivasi Akun Siswa.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>

        {{ $daftarUser->links() }}
    @else
        {{-- Filter Pencarian Tab Akun Pendidik & Staf --}}
        <x-admin.card>
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-3 sm:grid-cols-4 sm:items-end">
                <input type="hidden" name="tab" value="staf">
                <x-admin.input name="q" label="Pencarian" :value="$cari" placeholder="Nama atau username" class="sm:col-span-2" />
                <x-admin.select name="role" label="Peran" :value="$peran" :options="$labelPeranStaf" placeholder="Semua peran staf" />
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
                            <div class="flex items-center gap-3">
                                <img src="{{ $item->avatar_url }}"
                                     alt="Foto profil {{ $item->nama_lengkap }}"
                                     class="h-9 w-9 shrink-0 rounded-full border border-slate-200 bg-zamrud object-cover">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800">{{ $item->nama_lengkap }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ '@'.$item->username }}</p>
                                    @if (filled($item->email))
                                        <p class="text-xs text-slate-500">{{ $item->email }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><x-admin.badge warna="hijau">{{ \App\Models\User::labelForRole($item->role) }}</x-admin.badge></td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @forelse ($item->roles->pluck('role')->reject(fn ($r) => $r === $item->role || $r === 'siswa') as $kode)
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
                    <tr><td colspan="5" class="py-10 text-center text-slate-500">Akun pendidik/staf tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </x-admin.tabel>

        {{ $daftarUser->links() }}
    @endif
@endsection
