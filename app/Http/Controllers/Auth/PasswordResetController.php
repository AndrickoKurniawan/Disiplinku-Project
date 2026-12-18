<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $neutralMessage = 'Jika email tersebut terdaftar pada akun aktif, tautan konfirmasi reset kata sandi telah dikirim. Silakan cek kotak masuk atau folder Spam Anda.';

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('aktif', true)
            ->first();

        if ($user === null) {
            return back()->with('status', $neutralMessage);
        }

        $existing = DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->first();

        if ($existing !== null && ! Carbon::parse($existing->created_at)->addSeconds(60)->isPast()) {
            return back()->with('status', $neutralMessage);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        try {
            Mail::send('emails.reset-password', [
                'user' => $user,
                'resetUrl' => $resetUrl,
            ], function ($message) use ($user): void {
                $message->to($user->email, $user->nama_lengkap)
                    ->subject('Konfirmasi Reset Kata Sandi - Disiplinku');
            });
        } catch (\Throwable $e) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            Log::error('Gagal mengirim email reset kata sandi.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->withErrors(['email' => 'Pengiriman email sedang bermasalah. Silakan coba lagi nanti atau hubungi Admin.']);
        }

        return back()->with('status', $neutralMessage);
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));

        $record = DB::table('password_reset_tokens')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($record === null || ! Hash::check($validated['token'], $record->token)) {
            return back()
                ->withInput(['email' => $email])
                ->withErrors(['email' => 'Tautan reset kata sandi tidak valid atau sudah digunakan.']);
        }

        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $record->email)->delete();

            return back()
                ->withInput(['email' => $email])
                ->withErrors(['email' => 'Tautan reset kata sandi sudah kedaluwarsa. Silakan ajukan ulang.']);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('aktif', true)
            ->first();

        if ($user === null) {
            return back()->withErrors(['email' => 'Akun pengguna tidak ditemukan atau tidak aktif.']);
        }

        DB::transaction(function () use ($user, $validated, $request): void {
            $user->update([
                'password_hash' => $validated['password'],
                'wajib_ganti_password' => false,
                'password_diubah_pada' => now(),
            ]);

            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            LogAktivitas::catat(
                aksi: 'RESET_PASSWORD_EMAIL',
                modul: 'Autentikasi',
                deskripsi: "Pengguna {$user->username} mereset kata sandi melalui tautan reset email.",
                tabelReferensi: 'users',
                referensiId: $user->id,
                dataBaru: ['metode' => 'tautan_reset_email'],
                userId: $user->id,
                request: $request,
            );
        });

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }
}