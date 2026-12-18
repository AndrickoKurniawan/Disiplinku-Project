<?php

namespace App\Providers;

use App\Models\LogAktivitas;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['layouts.*', 'auth.*', 'errors.*'], function ($view): void {
            static $cachedPengaturan = false;
            static $cachedSemesterAktif = false;

            if ($cachedPengaturan === false) {
                try {
                    $cachedPengaturan = PengaturanSekolah::query()->first();
                } catch (Throwable) {
                    $cachedPengaturan = null;
                }
            }

            if ($cachedSemesterAktif === false) {
                try {
                    $cachedSemesterAktif = Semester::query()->aktif()->first();
                } catch (Throwable) {
                    $cachedSemesterAktif = null;
                }
            }

            $view->with([
                'pengaturanSekolah' => $cachedPengaturan,
                'semesterAktifGlobal' => $cachedSemesterAktif,
            ]);
        });

        View::composer('layouts.partials.topbar', function ($view): void {
            $authUser = Auth::user();
            $logAktivitasTopbar = null;

            if ($authUser instanceof User) {
                try {
                    $query = LogAktivitas::query()
                        ->with('user')
                        ->tanpaAutentikasi()
                        ->latest();

                    if (! $authUser->hasRole('admin')) {
                        $query->where('user_id', $authUser->id)
                            ->tanpaAktivitasPassword();
                    }

                    $logAktivitasTopbar = $query->take(6)->get();
                } catch (Throwable) {
                    $logAktivitasTopbar = collect();
                }
            }

            $view->with('logAktivitasTopbar', $logAktivitasTopbar);
        });
    }
}