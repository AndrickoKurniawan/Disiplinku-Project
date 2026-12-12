<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengampu;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PengampuController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Penugasan Pengampu';

    public function index(Request $request): View
    {
        $semesterId = $request->query('semester_id', $this->semesterAktif()?->id);
        $kelasId = $request->query('kelas_id');
        $guruId = $request->query('guru_id');

        $daftarPengampu = Pengampu::query()
            ->with(['guru:id,nama_lengkap', 'mapel:id,nama_mapel,kode_mapel', 'kelas:id,nama_kelas', 'semester:id,nama_semester'])
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($guruId, fn ($q) => $q->where('guru_id', $guruId))
            ->orderBy('kelas_id')
            ->orderBy('mapel_id')
            ->paginate(25)
            ->withQueryString();

        $kelasPerSemester = Kelas::query()
            ->when($semesterId, fn ($q) => $q->where('tahun_ajaran', Semester::query()->whereKey($semesterId)->value('tahun_ajaran')))
            ->orderBy('tingkat')->orderBy('nama_kelas')
            ->pluck('nama_kelas', 'id')->all();

        return view('admin.pengampu.index', [
            'daftarPengampu' => $daftarPengampu,
            'semesterId' => $semesterId,
            'kelasId' => $kelasId,
            'guruId' => $guruId,
            'opsiSemester' => $this->opsiSemester(),
            'opsiKelas' => $kelasPerSemester,
            'opsiGuru' => $this->opsiGuru(),
        ]);
    }

    public function create(Request $request): View
    {
        $pengampu = new Pengampu(['aktif' => true, 'semester_id' => $request->query('semester_id', $this->semesterAktif()?->id)]);

        return view('admin.pengampu.form', $this->dataForm($pengampu));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $pengampu = Pengampu::query()->create($data);

        $this->catat('TAMBAH', self::MODUL, $this->deskripsi($pengampu, 'Menugaskan'), $pengampu, null, $pengampu->toArray());

        return redirect()->route('admin.pengampu.index', ['semester_id' => $pengampu->semester_id])->with('success', 'Penugasan pengampu berhasil ditambahkan.');
    }

    public function edit(Pengampu $pengampu): View
    {
        return view('admin.pengampu.form', $this->dataForm($pengampu));
    }

    public function update(Request $request, Pengampu $pengampu): RedirectResponse
    {
        $data = $this->validasi($request, $pengampu);
        $lama = $pengampu->toArray();
        $pengampu->update($data);

        $this->catat('UBAH', self::MODUL, $this->deskripsi($pengampu, 'Mengubah penugasan'), $pengampu, $lama, $pengampu->fresh()->toArray());

        return redirect()->route('admin.pengampu.index', ['semester_id' => $pengampu->semester_id])->with('success', 'Penugasan pengampu berhasil diperbarui.');
    }

    public function destroy(Pengampu $pengampu): RedirectResponse
    {
        return $this->hapusAman($pengampu, self::MODUL, 'Penugasan pengampu', 'admin.pengampu.index', $pengampu->toArray());
    }

    private function deskripsi(Pengampu $pengampu, string $kata): string
    {
        $pengampu->loadMissing(['guru:id,nama_lengkap', 'mapel:id,nama_mapel', 'kelas:id,nama_kelas', 'semester:id,nama_semester']);

        return "{$kata} {$pengampu->guru?->nama_lengkap} mengampu {$pengampu->mapel?->nama_mapel} di kelas {$pengampu->kelas?->nama_kelas} ({$pengampu->semester?->nama_semester}).";
    }

    /**
     * @return array<int, string>
     */
    private function opsiSemester(): array
    {
        return Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get()
            ->mapWithKeys(fn (Semester $s) => [$s->id => $s->nama_semester.($s->aktif ? ' (Aktif)' : '')])->all();
    }

    /**
     * @return array<int, string>
     */
    private function opsiGuru(): array
    {
        return Guru::query()->where('aktif', true)->orderBy('nama_lengkap')->pluck('nama_lengkap', 'id')->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Pengampu $pengampu): array
    {
        $opsiKelas = Kelas::query()->where('aktif', true)->orderByDesc('tahun_ajaran')->orderBy('tingkat')->orderBy('nama_kelas')->get()
            ->mapWithKeys(fn (Kelas $k) => [$k->id => "{$k->nama_kelas} ({$k->tahun_ajaran})"])->all();

        return [
            'pengampu' => $pengampu,
            'opsiSemester' => $this->opsiSemester(),
            'opsiGuru' => $this->opsiGuru(),
            'opsiKelas' => $opsiKelas,
            'opsiMapel' => Mapel::query()->where('aktif', true)->orderBy('nama_mapel')->pluck('nama_mapel', 'id')->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Pengampu $pengampu = null): array
    {
        $data = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semester,id'],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'mapel_id' => [
                'required', 'integer', 'exists:mapel,id',
                Rule::unique('pengampu', 'mapel_id')
                    ->where(fn ($q) => $q->where('kelas_id', $request->input('kelas_id'))->where('semester_id', $request->input('semester_id')))
                    ->ignore($pengampu?->getKey()),
            ],
            'guru_id' => ['required', 'integer', 'exists:guru,id'],
            'jam_per_minggu' => ['nullable', 'integer', 'between:1,40'],
        ], [
            'mapel_id.unique' => 'Mapel tersebut sudah memiliki guru pengampu pada kelas dan semester yang sama.',
        ]);

        $semester = Semester::query()->findOrFail($data['semester_id']);
        $kelas = Kelas::query()->findOrFail($data['kelas_id']);

        if ($kelas->tahun_ajaran !== $semester->tahun_ajaran) {
            throw ValidationException::withMessages([
                'kelas_id' => "Kelas {$kelas->nama_kelas} terdaftar pada tahun ajaran {$kelas->tahun_ajaran}, tidak sesuai dengan semester {$semester->nama_semester}.",
            ]);
        }

        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
