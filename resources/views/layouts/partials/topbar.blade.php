@php
    /** @var \App\Models\User|null $authUser */
    $authUser = auth()->user();
    $activeRole = $authUser?->activeRole() ?? 'guru_mapel';
    $availableRoles = $authUser?->availableRoles() ?? [];
@endphp

<header class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
    {{-- Kiri: Hamburger Mobile + Judul Halaman & Breadcrumb --}}
    <div class="flex min-w-0 items-center gap-3">
        <button type="button" data-sidebar-open class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 hover:text-zamrud lg:hidden" aria-label="Buka menu navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>

        <div class="min-w-0">
            <h1 class="truncate text-base font-bold text-slate-900 sm:text-lg">
                @yield('page_title', 'Dashboard')
            </h1>
            @hasSection('breadcrumb')
                <div class="hidden items-center gap-1.5 text-xs text-slate-500 sm:flex">
                    @yield('breadcrumb')
                </div>
            @endif
        </div>
    </div>

    {{-- Kanan: Badge Semester Aktif, Riwayat Aktivitas, Multi-Role Switcher, & Profil Pengguna --}}
    <div class="flex items-center gap-2.5 sm:gap-3.5">
        {{-- Badge Semester Aktif --}}
        <div class="hidden items-center gap-2 rounded-full border border-zamrud/20 bg-zamrud-soft px-3.5 py-1.5 text-xs font-semibold text-zamrud md:inline-flex">
            <svg class="h-4 w-4 text-emas-dark" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
            </svg>
            @if ($semesterAktifGlobal)
                <span>{{ $semesterAktifGlobal->tahun_ajaran }} &bull; {{ ucfirst($semesterAktifGlobal->semester) }}</span>
            @else
                <span>Semester Belum Diaktifkan</span>
            @endif
        </div>

        {{-- Dropdown Riwayat Aktivitas (Semua Peran) --}}
        @if ($authUser && isset($logAktivitasTopbar))
            @php
                $isAdminRole = $activeRole === 'admin';
            @endphp
            <div class="relative">
                <button type="button"
                        data-dropdown-toggle="activity-history-menu"
                        aria-expanded="false"
                        aria-label="{{ $isAdminRole ? 'Riwayat Aktivitas Sistem' : 'Riwayat Aktivitas Saya' }}"
                        title="{{ $isAdminRole ? 'Riwayat Aktivitas Sistem' : 'Riwayat Aktivitas Saya' }}"
                        class="relative inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border border-disiplin-garis bg-white text-disiplin-aksi transition hover:border-disiplin-aksi/40 hover:bg-disiplin-input focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-2.93-7.07L21 7m0-4v4h-4" />
                    </svg>
                    @if ($logAktivitasTopbar->isNotEmpty())
                        <span class="absolute top-2 right-2 h-2 w-2 rounded-full bg-emas ring-2 ring-white"></span>
                    @endif
                </button>

                <div id="activity-history-menu"
                     data-dropdown-menu
                     class="absolute right-0 mt-2 hidden w-80 origin-top-right overflow-hidden rounded-2xl border border-disiplin-garis bg-white shadow-xl ring-1 ring-black/5 sm:w-96">
                    {{-- Header Dropdown --}}
                    <div class="flex items-center justify-between border-b border-disiplin-garis/70 bg-disiplin-input px-4 py-3">
                        <h4 class="text-sm font-bold text-disiplin-teks">
                            {{ $isAdminRole ? 'Riwayat Aktivitas Sistem' : 'Riwayat Aktivitas Saya' }}
                        </h4>
                        @if ($isAdminRole && \Illuminate\Support\Facades\Route::has('admin.log-aktivitas.index'))
                            <a href="{{ route('admin.log-aktivitas.index') }}"
                               class="text-xs font-semibold text-disiplin-aksi hover:underline">
                                Lihat Semua
                            </a>
                        @endif
                    </div>

                    {{-- Daftar 6 Aktivitas Terbaru --}}
                    <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($logAktivitasTopbar as $log)
                            @php
                                $aksiUpper = strtoupper((string) $log->aksi);
                                $isLogin = str_contains($aksiUpper, 'LOGIN');
                                $isLogout = str_contains($aksiUpper, 'LOGOUT');
                            @endphp
                            <div class="flex items-start gap-3 px-4 py-3 transition hover:bg-disiplin-input/60">
                                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $isLogin ? 'bg-emerald-50 text-emerald-600' : ($isLogout ? 'bg-status-peringatan-bg text-status-peringatan-teks' : 'bg-status-info-bg text-status-info-teks') }}">
                                    @if ($isLogin)
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                        </svg>
                                    @elseif ($isLogout)
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15" />
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate text-sm font-semibold text-disiplin-teks">
                                            {{ ucwords(strtolower(str_replace('_', ' ', $log->aksi))) }}
                                        </p>
                                        @if ($isAdminRole)
                                            <span class="shrink-0 text-[11px] font-medium text-disiplin-subteks">
                                                {{ $log->user?->nama_lengkap ?? 'Sistem' }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs leading-relaxed text-disiplin-subteks italic">
                                        {{ $log->deskripsi }}
                                    </p>
                                    <p class="mt-1.5 text-right font-mono text-[11px] text-slate-400">
                                        {{ $log->created_at?->translatedFormat('H:i:s • l, d F Y') }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <div class="px-4 py-8 text-center text-xs text-disiplin-subteks">
                                Belum ada riwayat aktivitas tercatat.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        {{-- Dropdown Multi-Role Switcher (Kondisional hanya jika user punya > 1 peran) --}}
        @if ($authUser && $authUser->hasMultipleRoles())
            <div class="relative">
                <button type="button"
                        data-dropdown-toggle="role-switcher-menu"
                        aria-expanded="false"
                        class="inline-flex items-center gap-2 rounded-xl border border-emas/60 bg-emas-soft px-3 py-1.5 text-xs font-semibold text-zamrud-dark shadow-2xs transition hover:border-emas hover:bg-emas-light/50">
                    <svg class="h-4 w-4 text-emas-dark" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 0 1-9.201 2.466l-.312-.311h2.433a.75.75 0 0 0 0-1.5H3.989a.75.75 0 0 0-.75.75v4.242a.75.75 0 0 0 1.5 0v-2.43l.31.31a7 7 0 0 0 11.712-3.138.75.75 0 0 0-1.449-.39Zm1.23-3.723a.75.75 0 0 0 .219-.53V2.929a.75.75 0 0 0-1.5 0V5.36l-.31-.31A7 7 0 0 0 3.239 8.188a.75.75 0 1 0 1.448.389A5.5 5.5 0 0 1 13.89 6.11l.311.31h-2.432a.75.75 0 0 0 0 1.5h4.243a.75.75 0 0 0 .53-.219Z" clip-rule="evenodd" />
                    </svg>
                    <span class="hidden sm:inline">Peran:</span>
                    <span class="font-bold text-zamrud">{{ \App\Models\User::labelForRole($activeRole) }}</span>
                    <svg class="h-3.5 w-3.5 text-zamrud/70" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div id="role-switcher-menu"
                     data-dropdown-menu
                     class="absolute right-0 mt-2 hidden w-64 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg ring-1 ring-black/5">
                    <div class="border-b border-slate-100 px-3 py-2">
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Pindah Peran Aktif</p>
                        <p class="mt-0.5 text-xs text-slate-500">Beralih tampilan kewenangan tanpa keluar</p>
                    </div>
                    <div class="mt-1 space-y-0.5">
                        @foreach ($availableRoles as $roleItem)
                            @php
                                $isCurrentRole = $roleItem === $activeRole;
                            @endphp
                            <form method="POST" action="{{ route('role.switch') }}">
                                @csrf
                                <input type="hidden" name="role" value="{{ $roleItem }}">
                                <button type="submit"
                                        class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-medium transition {{ $isCurrentRole ? 'bg-zamrud text-white font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-zamrud' }}">
                                    <span>{{ \App\Models\User::labelForRole($roleItem) }}</span>
                                    @if ($isCurrentRole)
                                        <span class="rounded-full bg-emas px-2 py-0.5 text-[10px] font-bold text-zamrud-dark">Aktif</span>
                                    @endif
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Dropdown Profil Pengguna (Avatar Inisial Polos) --}}
        @if ($authUser)
            <div class="relative">
                <button type="button"
                        data-dropdown-toggle="user-profile-menu"
                        aria-expanded="false"
                        class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white py-1.5 pr-3 pl-1.5 text-left transition hover:border-zamrud/40 hover:bg-slate-50">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-zamrud text-xs font-bold tracking-wide text-emas-light">
                        {{ $authUser->initials() }}
                    </span>
                    <span class="hidden min-w-0 sm:block">
                        <span class="block max-w-[150px] truncate text-xs font-semibold text-slate-800">{{ $authUser->nama_lengkap }}</span>
                        <span class="block truncate text-[11px] font-medium text-zamrud">{{ $authUser->activeRoleLabel() }}</span>
                    </span>
                    <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div id="user-profile-menu"
                     data-dropdown-menu
                     class="absolute right-0 mt-2 hidden w-64 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg ring-1 ring-black/5">
                    <div class="border-b border-slate-100 px-3 py-2.5">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $authUser->nama_lengkap }}</p>
                        <p class="truncate text-xs text-slate-500">{{ '@'.$authUser->username }} &bull; {{ $authUser->activeRoleLabel() }}</p>
                    </div>

                    <div class="my-1 space-y-0.5">
                        <a href="{{ route('profil.edit') }}"
                           class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100 hover:text-zamrud">
                            <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z" />
                            </svg>
                            <span>Profil Saya</span>
                        </a>

                        <a href="{{ route('profil.edit') }}#ubah-password"
                           class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100 hover:text-zamrud">
                            <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                            </svg>
                            <span>Ubah Kata Sandi</span>
                        </a>
                    </div>

                    <div class="border-t border-slate-100 pt-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 0 1 5.25 2h5.5A2.25 2.25 0 0 1 13 4.25v2a.75.75 0 0 1-1.5 0v-2a.75.75 0 0 0-.75-.75h-5.5a.75.75 0 0 0-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 0 0 .75-.75v-2a.75.75 0 0 1 1.5 0v2A2.25 2.25 0 0 1 10.75 18h-5.5A2.25 2.25 0 0 1 3 15.75V4.25Z" clip-rule="evenodd" />
                                    <path fill-rule="evenodd" d="M19 10a.75.75 0 0 0-.75-.75H8.704l1.048-.943a.75.75 0 1 0-1.004-1.114l-2.5 2.25a.75.75 0 0 0 0 1.114l2.5 2.25a.75.75 0 1 0 1.004-1.114l-1.048-.943h9.546A.75.75 0 0 0 19 10Z" clip-rule="evenodd" />
                                </svg>
                                <span>Keluar dari Sistem</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</header>