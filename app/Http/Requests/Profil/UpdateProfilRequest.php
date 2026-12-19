<?php

namespace App\Http\Requests\Profil;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();
        $userId = $user?->id;
        $isSiswa = $user !== null && $user->isSiswa();

        return [
            'nama_lengkap' => $isSiswa
                ? ['nullable', 'string', 'max:150']
                : ['required', 'string', 'max:150'],
            'email' => [
                'nullable',
                'email',
                'max:120',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'no_hp' => ['nullable', 'string', 'max:25'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 150 karakter.',
            'email.email' => 'Format alamat surel (email) tidak valid.',
            'email.max' => 'Alamat surel maksimal 120 karakter.',
            'email.unique' => 'Alamat surel tersebut sudah digunakan oleh akun lain.',
            'no_hp.max' => 'Nomor telepon/HP maksimal 25 karakter.',
        ];
    }
}
