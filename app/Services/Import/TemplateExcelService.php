<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TemplateExcelService
{
    /**
     * @var array<int, string>
     */
    public const KOLOM_SISWA = ['NIS', 'NISN', 'Nama Siswa', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Nama Orang Tua', 'No HP Orang Tua', 'Alamat'];

    /**
     * @var array<int, string>
     */
    public const KOLOM_ANGGOTA_KELAS = ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas'];

    public function unduhTemplateSiswa(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $lembar = $spreadsheet->getActiveSheet();
        $lembar->setTitle('Data Siswa');

        $this->tulisJudul($lembar, self::KOLOM_SISWA);

        foreach (['A', 'B', 'D', 'H'] as $kolom) {
            $lembar->getStyle("{$kolom}2:{$kolom}1000")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $lembar->getStyle('F2:F1000')->getNumberFormat()->setFormatCode('dd/mm/yyyy');

        foreach (['A' => 16, 'B' => 16, 'C' => 32, 'D' => 8, 'E' => 20, 'F' => 16, 'G' => 28, 'H' => 18, 'I' => 40] as $kolom => $lebar) {
            $lembar->getColumnDimension($kolom)->setWidth($lebar);
        }

        $this->tambahPetunjuk($spreadsheet, [
            'Petunjuk Pengisian Template Data Siswa',
            'Isi data mulai baris ke-2 pada sheet "Data Siswa". Jangan mengubah atau menghapus baris judul.',
            'Kolom wajib: NIS, Nama Siswa, dan L/P.',
            'NIS dan NISN harus unik. Baris dengan NIS/NISN yang sudah terdaftar atau ganda dalam berkas akan ditolak dan dilaporkan.',
            'L/P diisi dengan huruf L (laki-laki) atau P (perempuan).',
            'Tanggal Lahir diisi dengan format DD/MM/YYYY, contoh: 17/08/2012.',
            'Kolom NIS, NISN, dan No HP berformat teks agar angka 0 di depan tidak hilang.',
            'Penempatan ke kelas dapat dipilih langsung pada halaman impor (opsional).',
        ]);

        return $this->kirim($spreadsheet, 'template-import-siswa.xlsx');
    }

    public function unduhTemplateAnggotaKelas(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $lembar = $spreadsheet->getActiveSheet();
        $lembar->setTitle('Anggota Kelas');

        $this->tulisJudul($lembar, self::KOLOM_ANGGOTA_KELAS);

        foreach (['A', 'B', 'D'] as $kolom) {
            $lembar->getStyle("{$kolom}2:{$kolom}1000")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        foreach (['A' => 16, 'B' => 16, 'C' => 32, 'D' => 14] as $kolom => $lebar) {
            $lembar->getColumnDimension($kolom)->setWidth($lebar);
        }

        $this->tambahPetunjuk($spreadsheet, [
            'Petunjuk Pengisian Template Penempatan Anggota Kelas',
            'Isi data mulai baris ke-2 pada sheet "Anggota Kelas". Jangan mengubah baris judul.',
            'Siswa harus sudah terdaftar di Data Siswa. Isi NIS (atau NISN jika NIS kosong).',
            'Kolom Nama Siswa hanya sebagai pengingat dan tidak dipakai saat impor.',
            'Nama Kelas harus sama dengan nama kelas di menu Kelas pada tahun ajaran yang dipilih saat impor, contoh: 7A.',
            'Satu siswa hanya dapat ditempatkan di satu kelas per tahun ajaran. Baris yang melanggar akan ditolak dan dilaporkan.',
        ]);

        return $this->kirim($spreadsheet, 'template-import-anggota-kelas.xlsx');
    }

    /**
     * @param  array<int, string>  $judul
     */
    private function tulisJudul(Worksheet $lembar, array $judul): void
    {
        foreach ($judul as $indeks => $teks) {
            $lembar->setCellValueExplicit([$indeks + 1, 1], $teks, DataType::TYPE_STRING);
        }

        $rentang = 'A1:'.$lembar->getHighestColumn().'1';
        $gaya = $lembar->getStyle($rentang);
        $gaya->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F5132');
        $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $gaya->getBorders()->getBottom()->setBorderStyle('medium')->getColor()->setRGB('D4AF37');
        $lembar->getRowDimension(1)->setRowHeight(24);
        $lembar->freezePane('A2');
    }

    /**
     * @param  array<int, string>  $baris
     */
    private function tambahPetunjuk(Spreadsheet $spreadsheet, array $baris): void
    {
        $lembar = $spreadsheet->createSheet();
        $lembar->setTitle('Petunjuk');

        foreach ($baris as $indeks => $teks) {
            $lembar->setCellValueExplicit([1, $indeks + 1], $teks, DataType::TYPE_STRING);
        }

        $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F5132');
        $lembar->getColumnDimension('A')->setWidth(120);
        $spreadsheet->setActiveSheetIndex(0);
    }

    private function kirim(Spreadsheet $spreadsheet, string $namaBerkas): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $namaBerkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
