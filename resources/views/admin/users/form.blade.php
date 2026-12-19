@extends('layouts.app')

@php
    $mode = $user->exists ? 'Ubah' : 'Tambah';
    $akunSiswa = $isAkunSiswa ?? false;
@endphp

@section('title', $mode.($akunSiswa ? ' Akun Siswa' : ' Akun'))
@section('page_title', $mode.($akunSiswa ? ' Akun Siswa' : ' Akun Pengguna'))

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.users.index', $akunSiswa ? ['tab' => 'siswa'] : []) }}" class="hover:text-zamrud">Akun</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    @if ($akunSiswa)
        <x-admin.card judul="Ubah Akun Portal Siswa" class="max-w-2xl">
            <div class="mb-4 rounded-xl border border-zamrud/20 bg-zamrud-soft/60 p-4 text-xs text-slate-700">
                <p class="font-bold text-zamrud">Terhubung ke Data Induk Siswa</p>
                <p class="mt-1">
                    Nama lengkap dan username login (<span class="font-mono font-semibold">NIS {{ $user->siswa?->nis ?? $user->username }}</span>) mengikuti Data Induk Siswa secara otomatis. Akun siswa terisolasi penuh dan tidak dapat digabung dengan peran staf.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap Siswa</label>
                        <input type="text"
                               value="{{ $user->siswa?->nama_siswa ?? $user->nama_lengkap }}"
                               disabled
                               class="block w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-600">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">NIS (Username Login)</label>
                        <input type="text"
                               value="{{ $user->siswa?->nis ?? $user->username }}"
                               disabled
                               class="block w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-mono text-sm text-slate-600">
                    </div>

                    <x-admin.input name="email" type="email" label="Email Siswa (Opsional)" :value="$user->email" />

                    <div class="sm:col-span-2">
                        <x-admin.checkbox name="aktif" label="Akun portal siswa aktif (dapat masuk ke sistem)" :checked="$user->aktif" />
                    </div>
                </div>

                <div class="flex gap-2 border-t border-slate-100 pt-4">
                    <x-admin.button>Simpan Perubahan</x-admin.button>
                    <x-admin.button :href="route('admin.users.index', ['tab' => 'siswa'])" variant="secondary">Batal</x-admin.button>
                </div>
            </form>
        </x-admin.card>
    @else
        @php
            $tambahanTerpilih = old('roles_tambahan', $peranTambahan);
            $sedangTertautGuru = filled(old('guru_id', $user->guru_id));
        @endphp
        <x-admin.card :judul="$mode.' Akun Pendidik & Staf'" class="max-w-3xl">
            <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="space-y-4">
                @csrf
                @if ($user->exists) @method('PUT') @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.select name="guru_id" label="Tautkan ke Data Guru" :value="$user->guru_id" :options="$opsiGuru"
                        placeholder="— Tidak ditautkan —" hint="Jika ditautkan, nama akun otomatis mengikuti Data Guru." class="sm:col-span-2" />

                    <div id="wrapper-nama-lengkap" class="sm:col-span-2 {{ $sedangTertautGuru ? 'hidden' : '' }}">
                        <x-admin.input name="nama_lengkap" label="Nama Lengkap" :value="$user->nama_lengkap" required />
                    </div>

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
                    <legend class="px-2 text-sm font-semibold text-zamrud">Peran Tambahan (Aktif Bersamaan)</legend>
                    <p class="mb-3 text-xs text-slate-500">Centang peran tambahan yang aktif secara bersamaan pada akun pendidik/staf ini.</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($labelPeran as $kode => $label)
                            <label data-peran-opsi="{{ $kode }}" class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                                <input type="checkbox" name="roles_tambahan[]" value="{{ $kode }}" @checked(in_array($kode, (array) $tambahanTerpilih, true))
                                       class="h-4 w-4 rounded border-slate-300 accent-zamrud">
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

        <script>
            (function () {
                const selectGuru = document.querySelector('select[name="guru_id"]');
                const wrapperNama = document.getElementById('wrapper-nama-lengkap');
                const inputNama = wrapperNama?.querySelector('input[name="nama_lengkap"]');

                if (selectGuru && wrapperNama && inputNama) {
                    const aturTampilanNama = () => {
                        const tertautGuru = selectGuru.value !== '';
                        wrapperNama.classList.toggle('hidden', tertautGuru);
                        inputNama.required = !tertautGuru;
                        inputNama.disabled = tertautGuru;
                    };

                    selectGuru.addEventListener('change', aturTampilanNama);
                    aturTampilanNama();
                }

                const selectRole = document.querySelector('select[name="role"]');
                const opsiTambahan = document.querySelectorAll('[data-peran-opsi]');

                if (selectRole && opsiTambahan.length > 0) {
                    const aturPeranTambahan = () => {
                        const utama = selectRole.value;
                        opsiTambahan.forEach((labelEl) => {
                            const kode = labelEl.getAttribute('data-peran-opsi');
                            const cb = labelEl.querySelector('input[type="checkbox"]');
                            const samaUtama = kode === utama;
                            labelEl.classList.toggle('hidden', samaUtama);
                            if (cb) {
                                cb.disabled = samaUtama;
                                if (samaUtama) cb.checked = false;
                            }
                        });
                    };

                    selectRole.addEventListener('change', aturPeranTambahan);
                    aturPeranTambahan();
                }
            })();
        </script>

        <script>
            (function () {
                const selectGuru = document.querySelector('select[name="guru_id"]');
                const inputEmail = document.querySelector('input[name="email"]');
                if (!selectGuru || !inputEmail) return;

                const emailGuruMap = @json($emailGuru ?? []);
                let emailDiisiOtomatis = '';

                selectGuru.addEventListener('change', () => {
                    const nilaiSaatIni = inputEmail.value.trim();
                    const emailBaru = (emailGuruMap[selectGuru.value] || '').trim();

                    if (nilaiSaatIni === '' || nilaiSaatIni === emailDiisiOtomatis) {
                        if (emailBaru !== '' || nilaiSaatIni === emailDiisiOtomatis) {
                            inputEmail.value = emailBaru;
                            emailDiisiOtomatis = emailBaru;
                        }
                    }
                });
            })();
        </script>
    @endif
@endsection
