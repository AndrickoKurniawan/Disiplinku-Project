<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Guru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Master Guru';

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $daftarGuru = Guru::query()
            ->with('user:id,guru_id,username,role,aktif')
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('nip', 'like', "%{$cari}%")
                    ->orWhere('nuptk', 'like', "%{$cari}%");
            }))
            ->when(in_array($status, ['1', '0'], true), fn ($q) => $q->where('aktif', $status === '1'))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('admin.guru.index', compact('daftarGuru', 'cari', 'status'));
    }

    public function create(): View
    {
        return view('admin.guru.form', ['guru' => new Guru(['aktif' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = Guru::query()->create($this->validasi($request));

        $this->catat('TAMBAH', self::MODUL, "Menambah guru {$guru->nama_lengkap}.", $guru, null, $guru->toArray());

        return redirect()->route('admin.guru.index')->with('success', "Data guru {$guru->nama_lengkap} berhasil ditambahkan.");
    }

    public function edit(Guru $guru): View
    {
        return view('admin.guru.form', compact('guru'));
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $lama = $guru->toArray();
        $data = $this->validasi($request, $guru);

        DB::transaction(function () use ($guru, $data): void {
            $guru->update($data);

            $user = $guru->user;
            if ($user !== null) {
                $perubahanAkun = [];
                if ($user->nama_lengkap !== $guru->nama_lengkap) {
                    $perubahanAkun['nama_lengkap'] = $guru->nama_lengkap;
                }
                if ($guru->wasChanged('email') && $user->email !== $guru->email) {
                    $perubahanAkun['email'] = $guru->email;
                }
                if ($perubahanAkun !== []) {
                    $user->update($perubahanAkun);
                }
            }
        });

        $this->catat('UBAH', self::MODUL, "Mengubah data guru {$guru->nama_lengkap}.", $guru, $lama, $guru->fresh()->toArray());

        return redirect()->route('admin.guru.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        if ($guru->user()->exists()) {
            return redirect()->route('admin.guru.index')->with('error', 'Guru ini masih memiliki akun pengguna. Hapus akunnya terlebih dahulu atau nonaktifkan guru.');
        }

        return $this->hapusAman($guru, self::MODUL, "Data guru {$guru->nama_lengkap}", 'admin.guru.index', $guru->toArray());
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Guru $guru = null): array
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('guru', 'nip')->ignore($guru?->getKey())],
            'nuptk' => ['nullable', 'string', 'max:30', Rule::unique('guru', 'nuptk')->ignore($guru?->getKey())],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'email' => array_filter([
                'nullable',
                'email',
                'max:120',
                $guru?->user !== null ? Rule::unique('users', 'email')->ignore($guru->user->getKey()) : null,
            ]),
            'jabatan' => ['nullable', 'string', 'max:100'],
        ]);

        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}