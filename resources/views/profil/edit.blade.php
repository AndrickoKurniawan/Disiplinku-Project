@extends('layouts.app')

@section('title', 'Profil & Keamanan Akun')
@section('page_title', 'Profil & Keamanan Akun')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-zamrud">Beranda</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Profil & Ubah Sandi</span>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" crossorigin="anonymous">
    <style>
        #avatar-cropper-modal {
            position: fixed;
            inset: 0;
            z-index: 60;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background-color: rgba(15, 23, 42, 0.55);
        }
        #avatar-cropper-modal.is-open {
            display: flex;
        }
        #avatar-cropper-dialog {
            width: 100%;
            max-width: 26rem;
            max-height: calc(100dvh - 2rem);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .avatar-cropper-stage {
            position: relative;
            width: 100%;
            height: min(68vw, 19rem);
            min-height: 14.5rem;
            background-color: #0f172a;
            overflow: hidden;
            border-radius: 0.75rem;
        }
        .avatar-cropper-stage img {
            display: block;
            max-width: 100%;
        }
        #avatar-cropper-modal .cropper-view-box,
        #avatar-cropper-modal .cropper-face {
            border-radius: 50%;
        }
        #avatar-cropper-modal .cropper-view-box {
            outline: 2px solid rgba(255, 255, 255, 0.9);
            outline-offset: -1px;
        }
        #avatar-cropper-modal .cropper-face {
            background-color: transparent;
        }
        #avatar-cropper-modal .cropper-line,
        #avatar-cropper-modal .cropper-point,
        #avatar-cropper-modal .cropper-dashed {
            display: none;
        }
        #avatar-cropper-modal .cropper-modal {
            background-color: #0f172a;
            opacity: 0.62;
        }
        #cropper-zoom-slider {
            -webkit-appearance: none;
            appearance: none;
            height: 0.25rem;
            border-radius: 9999px;
            background: #cbd5e1;
            outline: none;
            cursor: pointer;
        }
        #cropper-zoom-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 0.95rem;
            height: 0.95rem;
            border-radius: 9999px;
            background: #29569B;
            border: 2px solid #ffffff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.25);
            cursor: pointer;
        }
        #cropper-zoom-slider::-moz-range-thumb {
            width: 0.95rem;
            height: 0.95rem;
            border-radius: 9999px;
            background: #29569B;
            border: 2px solid #ffffff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.25);
            cursor: pointer;
        }
    </style>
@endpush

@section('content')
    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Kartu Identitas Akun & Kepegawaian --}}
        <div class="space-y-6 lg:col-span-4">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="h-20 bg-gradient-to-r from-zamrud to-zamrud-dark"></div>
                <div class="px-6 pb-6">
                    <div class="-mt-10 flex items-end justify-between">
                        <img id="kartu-identitas-avatar"
                             src="{{ $user->avatar_url }}"
                             alt="Foto profil {{ $user->nama_lengkap }}"
                             class="h-20 w-20 rounded-full border-4 border-white bg-zamrud object-cover shadow-sm">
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

        {{-- Kolom Kanan: Foto Profil, Form Informasi Profil & Form Ubah Kata Sandi --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Section Foto Profil --}}
            <div id="foto-profil" class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">Foto Profil</h3>
                </div>

                <div class="p-6">
                    <div class="flex flex-wrap items-center gap-5">
                        <img id="avatar-live-preview"
                             src="{{ $user->avatar_url }}"
                             alt="Foto profil {{ $user->nama_lengkap }}"
                             class="h-20 w-20 shrink-0 rounded-full border border-slate-200 bg-zamrud object-cover">

                        <div class="flex flex-wrap items-center gap-2.5">
                            <form id="form-upload-avatar"
                                  method="POST"
                                  action="{{ route('profil.avatar.update') }}"
                                  enctype="multipart/form-data">
                                @csrf
                                <input id="avatar_input"
                                       name="avatar"
                                       type="file"
                                       accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                       class="sr-only">
                                <label for="avatar_input"
                                       class="inline-flex cursor-pointer items-center justify-center rounded-xl bg-zamrud px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-zamrud-light focus-within:ring-2 focus-within:ring-zamrud/20">
                                    {{ $user->hasAvatar() ? 'Ubah Foto' : 'Pilih Foto' }}
                                </label>
                            </form>

                            @if ($user->hasAvatar())
                                <form method="POST"
                                      action="{{ route('profil.avatar.destroy') }}"
                                      onsubmit="return confirm('Hapus foto profil saat ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:ring-2 focus:ring-red-200 focus:outline-none">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <p id="avatar-client-error" class="mt-3 hidden text-xs font-medium text-red-600"></p>
                    @error('avatar')
                        <p class="mt-3 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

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

    {{-- Modal Editor Foto Profil --}}
    <div id="avatar-cropper-modal" role="dialog" aria-modal="true" aria-labelledby="avatar-cropper-title">
        <div id="avatar-cropper-dialog" class="rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <h3 id="avatar-cropper-title" class="text-sm font-bold text-slate-900">Atur Foto Profil</h3>
                <button type="button"
                        id="btn-cropper-close"
                        aria-label="Batal"
                        class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 p-5">
                <div class="avatar-cropper-stage">
                    <img id="avatar-cropper-image" src="" alt="Atur Foto Profil">
                </div>

                {{-- Kontrol Zoom, Putar 90°, dan Reset --}}
                <div class="flex items-center gap-2">
                    <button type="button"
                            id="btn-cropper-zoom-out"
                            aria-label="Perkecil"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                        </svg>
                    </button>

                    <input id="cropper-zoom-slider"
                           type="range"
                           min="0"
                           max="100"
                           step="1"
                           value="0"
                           aria-label="Zoom"
                           class="min-w-0 flex-1">

                    <button type="button"
                            id="btn-cropper-zoom-in"
                            aria-label="Perbesar"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                        </svg>
                    </button>

                    <span class="mx-0.5 h-5 w-px shrink-0 bg-slate-200" aria-hidden="true"></span>

                    <button type="button"
                            id="btn-cropper-rotate"
                            aria-label="Putar 90 derajat"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 4.55a8 8 0 0 0-11 7.45 8 8 0 0 0 8 8 8 8 0 0 0 7.75-6M15 4.55V9h-4.45M15 4.55l3 3" />
                        </svg>
                    </button>

                    <button type="button"
                            id="btn-cropper-reset"
                            aria-label="Reset"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 3-6.708L3 8m0-5v5h5" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 px-5 py-3.5">
                <button type="button"
                        id="btn-cropper-cancel"
                        class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:ring-2 focus:ring-slate-200 focus:outline-none">
                    Batal
                </button>
                <button type="button"
                        id="btn-cropper-save"
                        class="inline-flex cursor-pointer items-center justify-center rounded-xl bg-zamrud px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-zamrud-light focus:ring-2 focus:ring-zamrud/25 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60">
                    Simpan
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js" crossorigin="anonymous"></script>
    <script>
        (function () {
            const avatarInput = document.getElementById('avatar_input');
            const formUpload = document.getElementById('form-upload-avatar');
            const errorEl = document.getElementById('avatar-client-error');
            const modal = document.getElementById('avatar-cropper-modal');
            const cropperImg = document.getElementById('avatar-cropper-image');
            const zoomSlider = document.getElementById('cropper-zoom-slider');
            const btnZoomOut = document.getElementById('btn-cropper-zoom-out');
            const btnZoomIn = document.getElementById('btn-cropper-zoom-in');
            const btnRotate = document.getElementById('btn-cropper-rotate');
            const btnReset = document.getElementById('btn-cropper-reset');
            const btnCancel = document.getElementById('btn-cropper-cancel');
            const btnClose = document.getElementById('btn-cropper-close');
            const btnSave = document.getElementById('btn-cropper-save');

            if (!avatarInput || !formUpload || !modal || !cropperImg || !btnSave) {
                return;
            }

            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            let cropper = null;
            let sourceObjectUrl = null;
            let baseZoom = 1;
            let maxZoom = 3;
            let syncingSlider = false;
            let sedangMenyimpan = false;
            let namaFileAsli = 'avatar';

            const tampilkanError = function (pesan) {
                if (!errorEl) {
                    return;
                }
                if (pesan) {
                    errorEl.textContent = pesan;
                    errorEl.classList.remove('hidden');
                } else {
                    errorEl.textContent = '';
                    errorEl.classList.add('hidden');
                }
            };

            const hapusCropper = function () {
                if (cropper) {
                    cropper.destroy();
                    cropper = null;
                }
                if (sourceObjectUrl) {
                    URL.revokeObjectURL(sourceObjectUrl);
                    sourceObjectUrl = null;
                }
                cropperImg.onload = null;
                cropperImg.onerror = null;
                cropperImg.removeAttribute('src');
                if (zoomSlider) {
                    zoomSlider.value = '0';
                }
            };

            const tutupModal = function (resetInput) {
                modal.classList.remove('is-open');
                document.body.style.overflow = '';
                hapusCropper();
                if (resetInput) {
                    avatarInput.value = '';
                }
                sedangMenyimpan = false;
                btnSave.disabled = false;
                if (btnCancel) {
                    btnCancel.disabled = false;
                }
            };

            const perbaruiSliderDariRatio = function (ratio) {
                if (!zoomSlider || maxZoom <= baseZoom) {
                    return;
                }
                const persen = Math.round(((ratio - baseZoom) / (maxZoom - baseZoom)) * 100);
                syncingSlider = true;
                zoomSlider.value = String(Math.max(0, Math.min(100, persen)));
                syncingSlider = false;
            };

            const hitungUlangRentangZoom = function () {
                if (!cropper) {
                    return;
                }
                const imgData = cropper.getImageData();
                if (imgData && imgData.naturalWidth > 0) {
                    baseZoom = imgData.width / imgData.naturalWidth;
                    maxZoom = baseZoom * 3;
                }
            };

            avatarInput.addEventListener('change', function () {
                tampilkanError('');
                const file = avatarInput.files && avatarInput.files[0];
                if (!file) {
                    return;
                }

                const ekstensiValid = /\.(jpe?g|png|webp)$/i.test(file.name || '');
                if (!allowedTypes.includes(file.type) && !ekstensiValid) {
                    avatarInput.value = '';
                    tampilkanError('Format foto profil harus JPG, JPEG, PNG, atau WEBP.');
                    return;
                }

                if (typeof Cropper === 'undefined') {
                    avatarInput.value = '';
                    tampilkanError('Editor foto gagal dimuat. Periksa koneksi jaringan Anda.');
                    return;
                }

                namaFileAsli = ((file.name || 'avatar').replace(/\.[^/.]+$/, '') || 'avatar')
                    .replace(/[^A-Za-z0-9_-]/g, '_')
                    .slice(0, 40);

                hapusCropper();
                sourceObjectUrl = URL.createObjectURL(file);

                cropperImg.onload = function () {
                    cropperImg.onload = null;
                    cropperImg.onerror = null;

                    modal.classList.add('is-open');
                    document.body.style.overflow = 'hidden';

                    cropper = new Cropper(cropperImg, {
                        aspectRatio: 1,
                        viewMode: 1,
                        dragMode: 'move',
                        cropBoxMovable: false,
                        cropBoxResizable: false,
                        autoCropArea: 1,
                        guides: false,
                        center: false,
                        highlight: false,
                        background: false,
                        responsive: true,
                        checkOrientation: true,
                        toggleDragModeOnDblclick: false,
                        ready: function () {
                            hitungUlangRentangZoom();
                            if (zoomSlider) {
                                zoomSlider.value = '0';
                            }
                        },
                        zoom: function (event) {
                            if (event.detail.ratio > maxZoom) {
                                event.preventDefault();
                                cropper.zoomTo(maxZoom);
                                perbaruiSliderDariRatio(maxZoom);
                                return;
                            }
                            if (!syncingSlider) {
                                perbaruiSliderDariRatio(event.detail.ratio);
                            }
                        },
                    });
                };

                cropperImg.onerror = function () {
                    cropperImg.onload = null;
                    cropperImg.onerror = null;
                    tutupModal(true);
                    tampilkanError('File yang diunggah wajib berupa gambar.');
                };

                cropperImg.src = sourceObjectUrl;
            });

            zoomSlider?.addEventListener('input', function () {
                if (!cropper) {
                    return;
                }
                const nilai = Number(zoomSlider.value) || 0;
                const targetRatio = baseZoom + (nilai / 100) * (maxZoom - baseZoom);
                syncingSlider = true;
                cropper.zoomTo(targetRatio);
                syncingSlider = false;
            });

            btnZoomOut?.addEventListener('click', function () {
                if (!cropper) {
                    return;
                }
                const imgData = cropper.getImageData();
                const currentRatio = imgData.width / imgData.naturalWidth;
                const step = (maxZoom - baseZoom) * 0.12;
                cropper.zoomTo(Math.max(baseZoom, currentRatio - step));
            });

            btnZoomIn?.addEventListener('click', function () {
                if (!cropper) {
                    return;
                }
                const imgData = cropper.getImageData();
                const currentRatio = imgData.width / imgData.naturalWidth;
                const step = (maxZoom - baseZoom) * 0.12;
                cropper.zoomTo(Math.min(maxZoom, currentRatio + step));
            });

            btnRotate?.addEventListener('click', function () {
                if (!cropper) {
                    return;
                }
                cropper.rotate(90);
                const imgData = cropper.getImageData();
                if (imgData && imgData.naturalWidth > 0) {
                    const currentRatio = imgData.width / imgData.naturalWidth;
                    if (currentRatio < baseZoom) {
                        baseZoom = currentRatio;
                        maxZoom = baseZoom * 3;
                    }
                    perbaruiSliderDariRatio(currentRatio);
                }
            });

            btnReset?.addEventListener('click', function () {
                if (!cropper) {
                    return;
                }
                cropper.reset();
                hitungUlangRentangZoom();
                if (zoomSlider) {
                    zoomSlider.value = '0';
                }
            });

            btnCancel?.addEventListener('click', function () {
                if (!sedangMenyimpan) {
                    tutupModal(true);
                }
            });

            btnClose?.addEventListener('click', function () {
                if (!sedangMenyimpan) {
                    tutupModal(true);
                }
            });

            modal.addEventListener('click', function (event) {
                if (event.target === modal && !sedangMenyimpan) {
                    tutupModal(true);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal.classList.contains('is-open') && !sedangMenyimpan) {
                    tutupModal(true);
                }
            });

            btnSave.addEventListener('click', function () {
                if (!cropper || sedangMenyimpan) {
                    return;
                }

                sedangMenyimpan = true;
                btnSave.disabled = true;
                if (btnCancel) {
                    btnCancel.disabled = true;
                }

                const canvas = cropper.getCroppedCanvas({
                    width: 400,
                    height: 400,
                    fillColor: '#ffffff',
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                });

                if (!canvas) {
                    tutupModal(true);
                    tampilkanError('Gagal memproses foto profil.');
                    return;
                }

                canvas.toBlob(function (blob) {
                    if (!blob) {
                        tutupModal(true);
                        tampilkanError('Gagal menyimpan hasil pemotongan foto.');
                        return;
                    }

                    if (blob.size > 2048 * 1024) {
                        tutupModal(true);
                        tampilkanError('Ukuran foto profil maksimal 2 MB (2048 KB).');
                        return;
                    }

                    const fileHasil = new File([blob], namaFileAsli + '.jpg', {
                        type: 'image/jpeg',
                        lastModified: Date.now(),
                    });

                    const dt = new DataTransfer();
                    dt.items.add(fileHasil);
                    avatarInput.files = dt.files;

                    tutupModal(false);
                    formUpload.submit();
                }, 'image/jpeg', 0.8);
            });
        })();
    </script>
@endpush
