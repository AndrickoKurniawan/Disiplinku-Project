@extends('layouts.app')

@section('title', 'Profil & Keamanan Akun')
@section('page_title', 'Profil & Keamanan Akun')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-zamrud">Beranda</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Profil & Ubah Sandi</span>
@endsection

@section('content')
    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Kartu Identitas Akun & Kepegawaian --}}
        <div class="space-y-6 lg:col-span-4">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="h-20 bg-gradient-to-r from-zamrud to-zamrud-dark"></div>
                <div class="px-6 pb-6">
                    <div class="-mt-10 flex items-end justify-between">
                        <div class="flex h-20 w-20 items-center justify-center rounded-2xl border-4 border-white bg-zamrud text-2xl font-extrabold tracking-wide text-emas-light shadow-sm">
                            {{ $user->initials() }}
                        </div>
                        <span class="rounded-full border border-zamrud/20 bg-zamrud-soft px-3 py-1 text-xs font-semibold text-zamrud">
                            Akun Aktif
                        </span>
                    </div>

                    <h2 class="mt-4 text-lg font-bold text-slate-900">{{ $user->nama_lengkap }}</h2>
                    <p class="text-xs font-medium text-slate-500">{{ '@'.$user->username }}</p>

                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Daftar Kewenangan Peran</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($user->availableRoles() as $roleKode)
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-zamrud px-2.5 py-1 text-xs font-semibold text-emas-light">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emas"></span>
                                    {{ \App\Models\User::labelForRole($roleKode) }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-xs">
                        @if ($user->guru)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">NIP</dt>
                                <dd class="font-mono font-semibold text-slate-800">{{ $user->guru->nip ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">NUPTK</dt>
                                <dd class="font-mono font-semibold text-slate-800">{{ $user->guru->nuptk ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">Jabatan</dt>
                                <dd class="text-right font-semibold text-slate-800">{{ $user->guru->jabatan ?? '-' }}</dd>
                            </div>
                        @elseif ($user->siswa)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">NIS</dt>
                                <dd class="font-mono font-semibold text-slate-800">{{ $user->siswa->nis }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">NISN</dt>
                                <dd class="font-mono font-semibold text-slate-800">{{ $user->siswa->nisn ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">Kelas Aktif</dt>
                                <dd class="text-right font-semibold text-slate-800">{{ $user->siswa->anggotaKelas->first()?->kelas?->nama_kelas ?? 'Belum Ditempatkan' }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Login Terakhir</dt>
                            <dd class="font-medium text-slate-700">
                                {{ $user->terakhir_login ? $user->terakhir_login->format('d/m/Y H:i') : '-' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Sandi Diperbarui</dt>
                            <dd class="font-medium text-slate-700">
                                {{ $user->password_diubah_pada ? $user->password_diubah_pada->format('d/m/Y H:i') : '-' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Form Informasi Profil & Form Ubah Kata Sandi --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Form Perbarui Informasi Profil --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">Informasi Profil Pengguna</h3>
                    <p class="text-xs text-slate-500">Perbarui nama lengkap, alamat surel, serta nomor telepon aktif Anda</p>
                </div>

                <form method="POST" action="{{ route('profil.update') }}" class="space-y-5 p-6">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700">
                                {{ $user->isSiswa() ? 'Nama Lengkap Peserta Didik' : 'Nama Lengkap & Gelar' }}
                            </label>
                            @if ($user->isSiswa())
                                <input id="nama_lengkap"
                                       type="text"
                                       value="{{ $user->siswa?->nama_siswa ?? $user->nama_lengkap }}"
                                       disabled
                                       class="mt-1.5 block w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm text-slate-500">
                                <p class="mt-1 text-[11px] text-slate-400">Nama peserta didik mengikuti data induk akademik sekolah.</p>
                            @else
                                <input id="nama_lengkap"
                                       name="nama_lengkap"
                                       type="text"
                                       value="{{ old('nama_lengkap', $user->nama_lengkap) }}"
                                       required
                                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                                @error('nama_lengkap')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="username_readonly" class="block text-xs font-semibold text-slate-700">
                                {{ $user->isSiswa() ? 'NIS (Username Login)' : 'Nama Pengguna (Username)' }}
                            </label>
                            <input id="username_readonly"
                                   type="text"
                                   value="{{ $user->username }}"
                                   disabled
                                   class="mt-1.5 block w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 font-mono text-sm text-slate-500">
                            <p class="mt-1 text-[11px] text-slate-400">{{ $user->isSiswa() ? 'Gunakan NIS ini setiap kali masuk ke Portal Siswa.' : 'Username dikelola oleh Administrator Sekolah.' }}</p>
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700">
                                Alamat Surel (Email)
                            </label>
                            <input id="email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email', $user->email) }}"
                                   placeholder="nama@smpn2sungaiapit.sch.id"
                                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                            @error('email')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($user->guru)
                            <div class="sm:col-span-2">
                                <label for="no_hp" class="block text-xs font-semibold text-slate-700">
                                    Nomor Telepon / WhatsApp Aktif
                                </label>
                                <input id="no_hp"
                                       name="no_hp"
                                       type="text"
                                       value="{{ old('no_hp', $user->guru->no_hp) }}"
                                       placeholder="0812xxxxxxxx"
                                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                                @error('no_hp')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-zamrud px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-zamrud-light focus:ring-2 focus:ring-emas focus:ring-offset-2 focus:outline-none">
                            <span>Simpan Perubahan Profil</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Form Ubah Kata Sandi --}}
            <div id="ubah-password" class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">Ubah Kata Sandi</h3>
                    <p class="text-xs text-slate-500">Gunakan kombinasi minimal 8 karakter yang kuat untuk menjaga kerahasiaan data akademik</p>
                </div>

                <form method="POST" action="{{ route('profil.password.update') }}" class="space-y-5 p-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-slate-700">
                            Kata Sandi Saat Ini
                        </label>
                        <div class="relative mt-1.5">
                            <input id="current_password"
                                   name="current_password"
                                   type="password"
                                   required
                                   autocomplete="current-password"
                                   class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-11 pl-4 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                            <button type="button"
                                    data-password-toggle="current_password"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-zamrud"
                                    aria-label="Tampilkan kata sandi saat ini">
                                <svg data-icon-show class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <svg data-icon-hide class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="new_password" class="block text-xs font-semibold text-slate-700">
                                Kata Sandi Baru
                            </label>
                            <div class="relative mt-1.5">
                                <input id="new_password"
                                       name="password"
                                       type="password"
                                       required
                                       autocomplete="new-password"
                                       placeholder="Minimal 8 karakter"
                                       class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-11 pl-4 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                                <button type="button"
                                        data-password-toggle="new_password"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-zamrud"
                                        aria-label="Tampilkan kata sandi baru">
                                    <svg data-icon-show class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg data-icon-hide class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700">
                                Konfirmasi Kata Sandi Baru
                            </label>
                            <div class="relative mt-1.5">
                                <input id="password_confirmation"
                                       name="password_confirmation"
                                       type="password"
                                       required
                                       autocomplete="new-password"
                                       placeholder="Ulangi kata sandi baru"
                                       class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-11 pl-4 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                                <button type="button"
                                        data-password-toggle="password_confirmation"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-zamrud"
                                        aria-label="Tampilkan konfirmasi kata sandi baru">
                                    <svg data-icon-show class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg data-icon-hide class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-zamrud px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-zamrud-light focus:ring-2 focus:ring-emas focus:ring-offset-2 focus:outline-none">
                            <span>Perbarui Kata Sandi</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
