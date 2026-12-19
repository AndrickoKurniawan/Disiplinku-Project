<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class CompleteSiswaActivationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->hasValidActivationSession()) {
            $this->session()->forget('aktivasi_siswa');

            throw new HttpResponseException(
                redirect()
                    ->route('register')
                    ->with('warning', 'Sesi verifikasi aktivasi telah berakhir. Silakan masukkan kembali NIS dan NISN Anda.')
            );
        }

        $email = trim((string) $this->input('email', ''));

        $this->merge([
            'email' => $email !== '' ? $email : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 120 karakter.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok dengan kata sandi yang dibuat.',
        ];
    }

    public function hasValidActivationSession(): bool
    {
        $sesi = $this->session()->get('aktivasi_siswa');

        if (! is_array($sesi) || empty($sesi['siswa_id']) || empty($sesi['expires_at'])) {
            return false;
        }

        return (int) $sesi['expires_at'] >= now()->timestamp;
    }
}
