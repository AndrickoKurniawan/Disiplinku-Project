<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\Import\AnggotaKelasImportService;
use App\Services\Import\TemplateExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AnggotaKelasController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Anggota Kelas';

    public function index(Request $request): View
    {
        $opsiTahun = $this->daftarTahunAjaran();
        $tahunAjaran = $request->query('tahun_ajaran', $this->semesterAktif()?->tahun_ajaran ?? ($opsiTahun[0] ?? null));
        $kelasId = $request->query('kelas_id');

        $daftarKelas = Kelas::query()->where('tahun_ajaran', $tahunAjaran)->orderBy('tingkat')->orderBy('nama_kelas')->get();
        $kelasTerpilih = $kelasId ? $daftarKelas->firstWhere('id', (int) $kelasId) : null;

        $anggota = AnggotaKelas::query()
            ->with(['siswa:id,nis,nisn,nama_siswa,jenis_kelamin,status_siswa', 'kelas:id,nama_kelas'])
            ->where('tahun_ajaran', $tahunAjaran)
            ->when($kelasTerpilih, fn ($q) => $q->where('kelas_id', $kelasTerpilih->id))
            ->join('siswa', 'siswa.id', '=', 'anggota_kelas.siswa_id')
            ->orderBy('siswa.nama_siswa')
            ->select('anggota_kelas.*')
            ->paginate(30)
            ->withQueryString();

        $siswaBelumDitempatkan = Siswa::query()
            ->where('status_siswa', 'aktif')
            ->whereDoesntHave('anggotaKelas', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->orderBy('nama_siswa')
            ->get(['id', 'nis', 'nama_siswa'])
            ->mapWithKeys(fn (Siswa $s) => [$s->id => "{$s->nama_siswa} ({$s->nis})"])
            ->all();

        return view('admin.anggota-kelas.index', [
            'anggota' => $anggota,
            'daftarKelas' => $daftarKelas,
            'kelasTerpilih' => $kelasTerpilih,
            'tahunAjaran' => $tahunAjaran,
            'opsiTahun' => array_combine($opsiTahun, $opsiTahun),
            'opsiKelas' => $daftarKelas->pluck('nama_kelas', 'id')->all(),
            'opsiKelasSemua' => $this->opsiKelasSemua(),
            'siswaBelumDitempatkan' => $siswaBelumDitempatkan,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'siswa_id' => ['required', 'array', 'min:1'],
            'siswa_id.*' => ['integer', 'exists:siswa,id'],
        ], ['siswa_id.required' => 'Pilih minimal satu siswa.']);

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);

        $sudahAda = AnggotaKelas::query()
            ->where('tahun_ajaran', $kelas->tahun_ajaran)
            ->whereIn('siswa_id', $data['siswa_id'])
            ->pluck('siswa_id')
            ->all();

        $baru = array_values(array_diff($data['siswa_id'], $sudahAda));

        DB::transaction(function () use ($baru, $kelas): void {
            foreach ($baru as $siswaId) {
                AnggotaKelas::query()->create([
                    'kelas_id' => $kelas->id,
                    'siswa_id' => $siswaId,
                    'tahun_ajaran' => $kelas->tahun_ajaran,
                    'aktif' => true,
                ]);
            }
        });

        $this->catat('TAMBAH', self::MODUL, 'Menempatkan '.count($baru)." siswa ke kelas {$kelas->nama_kelas} ({$kelas->tahun_ajaran}).", null, null, ['kelas_id' => $kelas->id, 'siswa_id' => $baru]);

        $pesan = count($baru).' siswa berhasil ditempatkan ke kelas '.$kelas->nama_kelas.'.';
        if ($sudahAda !== []) {
            $pesan .= ' '.count($sudahAda).' siswa dilewati karena sudah memiliki kelas pada tahun ajaran ini.';
        }

        return redirect()->route('admin.anggota-kelas.index', ['tahun_ajaran' => $kelas->tahun_ajaran, 'kelas_id' => $kelas->id])->with('success', $pesan);
    }

    public function update(Request $request, AnggotaKelas $anggotaKelas): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => [
                'required', 'integer',
                Rule::exists('kelas', 'id')->where('tahun_ajaran', $anggotaKelas->tahun_ajaran),
            ],
        ], ['kelas_id.exists' => 'Kelas tujuan harus berada pada tahun ajaran yang sama.']);

        $lama = ['kelas_id' => $anggotaKelas->kelas_id];
        $anggotaKelas->update(['kelas_id' => $data['kelas_id']]);

        $this->catat('PINDAH_KELAS', self::MODUL, "Memindahkan siswa ID {$anggotaKelas->siswa_id} ke kelas ID {$data['kelas_id']}.", $anggotaKelas, $lama, ['kelas_id' => (int) $data['kelas_id']]);

        return back()->with('success', 'Siswa berhasil dipindahkan ke kelas lain.');
    }

    public function destroy(AnggotaKelas $anggotaKelas): RedirectResponse
    {
        $data = $anggotaKelas->only(['kelas_id', 'siswa_id', 'tahun_ajaran']);
        $anggotaKelas->delete();

        $this->catat('HAPUS', self::MODUL, 'Mengeluarkan siswa dari kelas pada tahun ajaran '.$data['tahun_ajaran'].'.', $anggotaKelas, $data, null);

        return back()->with('success', 'Siswa berhasil dikeluarkan dari kelas.');
    }

    /**
     * Salin/naik kelas massal: seluruh anggota kelas asal ditempatkan ke kelas tujuan pada tahun ajaran lain.
     */
    public function salin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_asal_id' => ['required', 'integer', 'exists:kelas,id'],
            'kelas_tujuan_id' => ['required', 'integer', 'exists:kelas,id', 'different:kelas_asal_id'],
        ], ['kelas_tujuan_id.different' => 'Kelas tujuan harus berbeda dari kelas asal.']);

        $asal = Kelas::query()->findOrFail($data['kelas_asal_id']);
        $tujuan = Kelas::query()->findOrFail($data['kelas_tujuan_id']);

        if ($asal->tahun_ajaran === $tujuan->tahun_ajaran) {
            return back()->withInput()->with('error', 'Salin/naik kelas harus antar tahun ajaran yang berbeda.');
        }

        $sudahDiTujuan = AnggotaKelas::query()->where('tahun_ajaran', $tujuan->tahun_ajaran)->pluck('siswa_id')->all();

        $calon = AnggotaKelas::query()
            ->where('kelas_id', $asal->id)
            ->whereHas('siswa', fn ($q) => $q->where('status_siswa', 'aktif'))
            ->whereNotIn('siswa_id', $sudahDiTujuan)
            ->pluck('siswa_id');

        $totalAsal = AnggotaKelas::query()->where('kelas_id', $asal->id)->count();

        DB::transaction(function () use ($calon, $tujuan): void {
            foreach ($calon as $siswaId) {
                AnggotaKelas::query()->create([
                    'kelas_id' => $tujuan->id,
                    'siswa_id' => $siswaId,
                    'tahun_ajaran' => $tujuan->tahun_ajaran,
                    'aktif' => true,
                ]);
            }
        });

        $this->catat('SALIN_KELAS', self::MODUL, "Menyalin {$calon->count()} anggota kelas {$asal->nama_kelas} ({$asal->tahun_ajaran}) ke kelas {$tujuan->nama_kelas} ({$tujuan->tahun_ajaran}).", null, null, [
            'kelas_asal_id' => $asal->id,
            'kelas_tujuan_id' => $tujuan->id,
            'disalin' => $calon->count(),
            'dilewati' => $totalAsal - $calon->count(),
        ]);

        return redirect()->route('admin.anggota-kelas.index', ['tahun_ajaran' => $tujuan->tahun_ajaran, 'kelas_id' => $tujuan->id])
            ->with('success', "{$calon->count()} siswa berhasil disalin ke kelas {$tujuan->nama_kelas}. ".($totalAsal - $calon->count()).' dilewati (sudah punya kelas atau tidak berstatus aktif).');
    }

    public function formImpor(): View
    {
        return view('admin.anggota-kelas.import', [
            'opsiTahun' => array_combine($this->daftarTahunAjaran(), $this->daftarTahunAjaran()),
            'tahunAktif' => $this->semesterAktif()?->tahun_ajaran,
            'kolom' => TemplateExcelService::KOLOM_ANGGOTA_KELAS,
        ]);
    }

    public function impor(Request $request, AnggotaKelasImportService $layanan): RedirectResponse
    {
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
        ], [
            'berkas.mimes' => 'Berkas harus berformat .xlsx atau .xls.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        try {
            $laporan = $layanan->impor($request->file('berkas')->getRealPath(), $request->string('tahun_ajaran')->toString());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Berkas tidak dapat dibaca. Pastikan berkas adalah Excel yang valid dan tidak rusak.');
        }

        $this->catat(
            'IMPOR_ANGGOTA_KELAS',
            self::MODUL,
            "Impor Excel penempatan kelas TA {$request->input('tahun_ajaran')}: {$laporan['berhasil']} berhasil, {$laporan['gagal']} gagal dari {$laporan['total']} baris.",
            null,
            null,
            [
                'berkas' => $request->file('berkas')->getClientOriginalName(),
                'tahun_ajaran' => $request->input('tahun_ajaran'),
                'total' => $laporan['total'],
                'berhasil' => $laporan['berhasil'],
                'gagal' => $laporan['gagal'],
            ],
        );

        return redirect()->route('admin.anggota-kelas.import')
            ->withInput($request->only('tahun_ajaran'))
            ->with($laporan['berhasil'] > 0 ? 'success' : 'warning', "Impor selesai: {$laporan['berhasil']} baris berhasil, {$laporan['gagal']} baris gagal.")
            ->with('laporan_import', $laporan);
    }

    public function unduhTemplate(TemplateExcelService $layanan): StreamedResponse
    {
        return $layanan->unduhTemplateAnggotaKelas();
    }

    /**
     * @return array<int, string>
     */
    private function opsiKelasSemua(): array
    {
        return Kelas::query()
            ->orderByDesc('tahun_ajaran')->orderBy('tingkat')->orderBy('nama_kelas')
            ->get()
            ->mapWithKeys(fn (Kelas $k) => [$k->id => "{$k->nama_kelas} ({$k->tahun_ajaran})"])
            ->all();
    }
}
