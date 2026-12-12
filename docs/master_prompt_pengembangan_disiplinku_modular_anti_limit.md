# Master Prompt Pengembangan "Disiplinku" (Modular Anti-Limit per Tahap)

**SMP Negeri 2 Sungai Apit — Stack: Laragon + Laravel 13 + Tailwind CSS + PhpSpreadsheet**

## Panduan Penggunaan Anti-Limit (Wajib Dibaca Sebelum Mulai)

Agar proses generasi kode oleh AI Coding Assistant (Cursor, Windsurf, Claude, Gemini, atau ChatGPT) **tidak pernah terpotong di tengah jalan** dan tidak membuang kuota token saat terkena limit:

1. **Satu Sesi = Satu Tahap:** Jangan pernah menempelkan seluruh tahap sekaligus. Salin **hanya 1 blok prompt tahap** yang sedang dikerjakan.

2. **Gunakan `@docs/PRD_Disiplinku.md`:** Jika memakai IDE (Cursor/Windsurf), sebutkan `@docs/PRD_Disiplinku.md` sebagai referensi utama agar AI tidak mengulang penjelasan panjang.

3. **Aturan Output Tuntas per File:** Setiap prompt sudah dilengkapi instruksi agar AI menulis **kode lengkap per file tanpa placeholder (`// ...`)** dan berhenti dengan status *Checkpoint* yang jelas sehingga mudah dilanjutkan jika sesi terputus.

## Konteks Global (Tempelkan di Awal Setiap Chat Baru)

```
Konteks Proyek: Aplikasi web "Disiplinku" (SMP Negeri 2 Sungai Apit) dikembangkan di lingkungan Laragon (Windows, PHP 8.2+, MySQL 8.0+ / MariaDB 10.5+, virtual host `http://disiplinku.test`) menggunakan Framework Laravel 13, Blade, Tailwind CSS (Vite), Alpine.js, Chart.js, phpoffice/phpspreadsheet, dan barryvdh/laravel-dompdf.
Referensi utama: @docs/PRD_Disiplinku.md (jika file tersedia di workspace).

ATURAN MUTLAK (DILARANG DILANGGAR):
1. STACK WAJIB: Backend 100% Laravel 13 (PHP 8.2+), Styling 100% Tailwind CSS (dilarang memakai Bootstrap), Excel menggunakan `phpoffice/phpspreadsheet` (jangan memakai `maatwebsite/excel`), PDF menggunakan `barryvdh/laravel-dompdf`, Local Server Laragon (`DB_HOST=127.0.0.1`, `DB_DATABASE=db_disiplinku`, `DB_USERNAME=root`, `DB_PASSWORD=` kosong default Laragon).
2. TANPA FITUR ONLINE: Jangan buat kolom `last_seen_at`, middleware online presence, titik hijau status online di avatar, atau widget staf online.
3. ALFA MURNI PER MAPEL: Jangan buat tabel `rekap_harian` gabungan lintas mapel. Alfa dihitung terpisah per mapel.
4. SURAT PANGGILAN UMUM: `catatan_internal`, uraian kasus, dan nama mapel dilarang muncul di PDF Surat Panggilan Orang Tua.
5. SISTEM TERTUTUP: Tanpa rute `/register`. Kolom password di tabel `users` adalah `password_hash` (mapping via `getAuthPasswordName()`).
6. TEMA TAILWIND CSS: Hijau Zamrud Tua (`#0F5132`), Emas Akademik (`#D4AF37`), latar `bg-slate-50` (`#F8FAFC`), kartu putih `bg-white border border-slate-200 rounded-xl shadow-sm`, 100% Bahasa Indonesia formal.
7. ATURAN ANTI-LIMIT: Tulis kode LENGKAP per file (dilarang menggunakan `// ... kode lainnya`). Jika jumlah file banyak, kerjakan secara berurutan dalam batch kecil (maksimal 5–6 file per respons) dan akhiri dengan daftar file yang sudah selesai vs sisa file berikutnya.

```

## TAHAP 1 — Setup Laragon, Laravel 13, Tailwind CSS, Database & Seeder

> **Target Output:** Verifikasi paket di Terminal Laragon (`phpoffice/phpspreadsheet`, `barryvdh/laravel-dompdf`, Tailwind CSS), 24 Migration + 5 SQL Views, seluruh Model Eloquent & relasinya, serta `DatabaseSeeder`.

```
Kerjakan TAHAP 1 dari proyek "Disiplinku": Setup Lingkungan Laragon + Laravel 13 + Tailwind CSS, Fondasi Database, Model Eloquent, dan Seeder.

Spesifikasi Teknis Tahap 1:
1. Verifikasi Konfigurasi Laragon (`D:\laragon\www\disiplinku`):
   - Pastikan `.env` mengarah ke MySQL Laragon (`DB_DATABASE=db_disiplinku`, `DB_USERNAME=root`, `DB_PASSWORD=`), Tailwind CSS terkonfigurasi via Vite (`resources/css/app.css`), serta `phpoffice/phpspreadsheet` dan `barryvdh/laravel-dompdf` terpasang.
2. Buat migration bersih untuk 24 tabel (sesuai PRD v3, tanpa `last_seen_at` dan tanpa `rekap_harian`):
   - Master Pengguna: `guru`, `users` (kolom `password_hash`, `role`, `avatar_url`, `wajib_ganti_password`, `password_diubah_pada`, `aktif`, `terakhir_login`, `remember_token`), `user_roles` (PK komposit `user_id, role`).
   - Master Akademik: `semester`, `kelas`, `siswa`, `anggota_kelas`, `mapel`, `pengampu`, `jenis_pelanggaran` (`kode`, `nama_jenis`, `deskripsi`, `kriteria`: ringan/sedang/berat/do, `bobot_poin`, `hukuman_tambahan`, `aktif`).
   - Absensi: `pertemuan`, `absensi` (`pertemuan_id`, `siswa_id`, `status`: H/S/I/A, `keterangan`, `diverifikasi_oleh`), `saldo_awal_absensi` (`siswa_id`, `mapel_id`, `semester_id`, `sakit`, `izin`, `alfa`, `catatan`).
   - Kasus & Poin: `kasus`, `kasus_siswa` (`peran`, `poin_dikenakan`), `tindak_lanjut`, `lampiran_kasus`.
   - Sanksi & Surat: `aturan_sp`, `aturan_sanksi_poin`, `surat_peringatan`, `surat_panggilan`, `nomor_surat_counter`.
   - Pendukung: `pengaturan_sekolah`, `log_aktivitas`.
3. Buat migration khusus untuk 5 SQL Views:
   - `v_rekap_mapel_semester`, `v_rekap_bulanan_mapel`, `v_perlu_sp`, `v_poin_pelanggaran_tahunan`, `v_perlu_sanksi_poin`.
   - Gunakan `CAST(... AS SIGNED)` pada operasi pengurangan agregat agar aman dari unsigned underflow MySQL 8.0 / MariaDB Laragon.
4. Buat seluruh Model Eloquent lengkap dengan `$fillable`, `$casts`, dan relasi (`belongsTo`, `hasMany`, `belongsToMany`). Pada Model `User`, tambahkan `getAuthPasswordName(): string { return 'password_hash'; }` dan helper `hasRole()` / `availableRoles()`.
5. Buat `DatabaseSeeder` berisi:
   - Pengaturan SMP Negeri 2 Sungai Apit (NPSN `10403473`, kode surat `SMPN2SA`, `batas_hadir_min_persen = 75`, `poin_maksimal_tahunan = 125`).
   - 31 jenis pelanggaran (`P01`–`P31`) dengan `P01` dan `P31` berstatus `aktif = 0`.
   - 5 jenjang `aturan_sanksi_poin` (30, 60, 75, 100, 125 poin) & 3 tingkat `aturan_sp` (3, 6, 9 alfa).
   - 5 user demo (Admin, BK, Kepala Sekolah, Guru Mapel, dan 1 guru merangkap `guru_mapel` + `wali_kelas` di `user_roles`).

Eksekusi Tahap 1 secara bertahap per batch file (Batch 1A: Migrations, Batch 1B: Models, Batch 1C: Seeders) agar tidak terpotong limit. Mulai dari Batch 1A sekarang.

```

## TAHAP 2 — Autentikasi Tertutup, Multi-Role Middleware & Master Layout Tailwind (Hijau–Emas)

> **Target Output:** Login tertutup tanpa `/register`, paksa ganti password pertama, `EnsureActiveRole` middleware, Role Switcher di topbar, dan Master Layout Blade + Tailwind CSS (Hijau Zamrud `#0F5132` & Emas `#D4AF37`) tanpa elemen status online.

```
Kerjakan TAHAP 2 dari proyek "Disiplinku": Sistem Autentikasi Tertutup, Multi-Role RBAC, dan Master Layout Tailwind CSS.

Spesifikasi Teknis Tahap 2:
1. Autentikasi & Keamanan Sesi Laravel 13:
   - Nonaktifkan rute `/register` dan `/password/reset` publik.
   - Buat `AuthController` (login menggunakan `username` + `password`, update `terakhir_login`, set session `active_role` dari `users.role`).
   - Buat middleware `ForcePasswordChange`: jika `wajib_ganti_password == 1`, paksa redirect ke halaman `/ganti-password` sebelum bisa mengakses menu lain.
   - Buat middleware `EnsureActiveRole`: cek kecocokan session `active_role` dengan rute yang diakses; kembalikan halaman error `403` berdesain Tailwind yang rapi jika tidak berhak.
   - Daftarkan alias middleware di `bootstrap/app.php`.
   - Buat endpoint `POST /switch-role` untuk berpindah `active_role` bagi user yang memiliki lebih dari 1 peran di `user_roles`.
2. Master Layout Tailwind CSS (16:9 Desktop & Responsif Mobile):
   - Konfigurasi warna kustom Tailwind (`zamrud: '#0F5132'`, `emas: '#D4AF37'`) pada `resources/css/app.css`.
   - Halaman Login (`resources/views/auth/login.blade.php`): Split-screen elegan berbasis Tailwind (kiri panel hijau zamrud-emas dengan identitas SMP Negeri 2 Sungai Apit + logo + deskripsi singkat; kanan form login bersih).
   - Sidebar (`resources/views/layouts/partials/sidebar.blade.php`): Menu navigasi dinamis menyesuaikan `session('active_role')` dengan indikator garis emas aktif. DILARANG menampilkan widget staf online.
   - Topbar (`resources/views/layouts/partials/topbar.blade.php`): Judul halaman & breadcrumb di kiri; di kanan hanya Badge Semester Aktif, Dropdown Role Switcher (tampil hanya jika user punya >1 role), dan Dropdown Profil (avatar inisial polos tanpa titik hijau online, nama, role aktif, Ubah Password, Keluar).
   - Sediakan placeholder dashboard awal untuk masing-masing dari 5 peran agar alur login & pindah peran langsung bisa diuji di `http://disiplinku.test`.

Tulis kode lengkap per file tanpa disingkat.

```

## TAHAP 3 — Modul Admin & Data Master (Termasuk Impor Excel Dapodik)

> **Target Output:** CRUD Semester (aktivasi tunggal), Guru, Users & Multi-Role (reset password), Kelas & Anggota Kelas, Siswa + Impor Excel Dapodik (`phpoffice/phpspreadsheet`), Mapel, Pengampu, Pengaturan Sekolah, Aturan SP Alfa, 5 Jenjang Sanksi Poin, dan 31 Jenis Pelanggaran.

```
Kerjakan TAHAP 3 dari proyek "Disiplinku": Modul Admin & Data Master Lengkap (Laravel 13 + Tailwind CSS + PhpSpreadsheet).

Spesifikasi Teknis Tahap 3 (dilindungi middleware role `admin`):
1. Manajemen Semester: CRUD semester + tombol "Aktifkan Semester" (menggunakan `DB::transaction` agar hanya 1 semester berstatus `aktif = 1`).
2. Manajemen Guru & Akun Pengguna:
   - CRUD `guru` dan `users` (buat akun otomatis/manual dari data guru, pilih peran utama + centang peran tambahan ke `user_roles`, tombol Reset Password yang mengembalikan `wajib_ganti_password = 1`).
3. Manajemen Kelas, Anggota Kelas & Siswa:
   - CRUD `kelas` (terikat `tahun_ajaran` dan `wali_kelas_id`).
   - Penempatan `anggota_kelas` (tambah satuan maupun salin/naik kelas massal antar tahun ajaran).
   - CRUD `siswa` + fitur **Impor Excel Dapodik** (`SiswaImportService` menggunakan `PhpOffice\PhpSpreadsheet\IOFactory` untuk membaca `.xlsx`/`.xls` kolom NIS, NISN, Nama, L/P, Tanggal Lahir, Nama Ortu, No HP Ortu, Alamat, dan langsung menempatkan ke kelas terpilih) + unduh template Excel `.xlsx` via `Spreadsheet`.
4. Manajemen Mapel & Pengampu:
   - CRUD `mapel` dan penugasan `pengampu` (Guru X mengajar Mapel Y di Kelas Z pada Semester Aktif) dengan validasi anti-duplikat.
5. Pengaturan Sekolah & Konfigurasi Sanksi:
   - Form edit `pengaturan_sekolah` (identitas kop surat, Kepala Sekolah & NIP, `batas_hadir_min_persen`, `poin_maksimal_tahunan`).
   - Kelola `aturan_sp` (batas Alfa per mapel), `aturan_sanksi_poin` (5 jenjang 30/60/75/100/125 poin), dan `jenis_pelanggaran` (tambah/edit pasal & toggle aktif/nonaktif `P01`–`P31`).

Kerjakan dalam 2 batch (Batch 3A: Master Akademik & Impor Siswa PhpSpreadsheet, Batch 3B: Pengampu, Pengaturan & Master Poin/Sanksi) dengan kode lengkap per file.

```

## TAHAP 4 — Modul Guru Mapel (Absensi Cepat Per Mapel & Rekap Bulanan 3 Tingkat)

> **Target Output:** Daftar kelas ampu, input/edit absensi tatap muka cepat (`H/S/I/A`), Tabel Rekap Bulanan 3 Tingkat (Web Tailwind + Export Excel `.xlsx` via `PhpSpreadsheet` + Cetak PDF), dan form input laporan pelanggaran dalam kelas.

```
Kerjakan TAHAP 4 dari proyek "Disiplinku": Modul Guru Mapel (Absensi Per Mapel & Rekap Bulanan 3 Tingkat).

Spesifikasi Teknis Tahap 4 (dilindungi middleware `guru_mapel` + Policy kepemilikan `pengampu`):
1. Daftar Kelas Ampu & Riwayat Pertemuan:
   - Tampilkan kartu kelas & mapel yang diampu pada semester aktif beserta jumlah pertemuan terlaksana dan tombol "Input Absensi Baru" / "Riwayat Pertemuan".
2. Form Input & Edit Absensi Cepat (`AbsensiController`):
   - Otomatis menyarankan `pertemuan_ke` berikutnya dan tanggal hari ini (validasi unique `pengampu_id, pertemuan_ke`).
   - Daftar siswa diurutkan abjad A–Z dengan segmented button Tailwind + Alpine.js `H | S | I | A` (default `H`) dan input keterangan singkat jika memilih `S`, `I`, atau `A`.
   - Optimasi penyimpanan: cukup simpan record ke `absensi` untuk status `S`, `I`, `A` (hapus record jika dikembalikan ke `H`).
   - Setelah menyimpan absensi, panggil `HitungSpService::evaluasiAlfaPerMapel()` untuk mengecek apakah ada siswa yang mencapai batas SP pada mapel tersebut.
3. Rekap Bulanan 3 Tingkat (Pendamping Input Nilai):
   - Filter Semester, Kelas, dan Mapel yang diampu.
   - Render tabel Tailwind dengan header 3 tingkat:
     * Baris 1: `No.` (`rowspan=3`) | `Nama Siswa` (`rowspan=3`) | `Ketidakhadiran / Bulan / Alasan` (`colspan=18`) | `Jumlah` (`rowspan=2, colspan=3`).
     * Baris 2: 6 bulan dinamis (`Juli–Desember` jika Ganjil; `Januari–Juni` jika Genap, masing-masing `colspan=3`).
     * Baris 3: sub-kolom `S | I | A` untuk tiap bulan + `S | I | A` untuk Jumlah.
   - Soroti baris siswa dengan kehadiran `< 75%` atau Alfa mencapai batas SP, serta sediakan modal Alpine.js rincian tanggal tidak hadir.
   - Buat Export Excel (`RekapBulananMapelExportService` menggunakan `PhpOffice\PhpSpreadsheet\Spreadsheet` & `Xlsx` writer dengan `mergeCells` presisi + blok tanda tangan) dan Cetak PDF (`rekap-bulanan-mapel.blade.php` via `DomPDF`).
4. Laporan Pelanggaran Dalam Kelas:
   - Form ringkas bagi Guru Mapel untuk mencatat pelanggaran siswa di dalam jam pelajarannya (`lokasi_kejadian = 'dalam_kelas'`), memilih pasal dari `jenis_pelanggaran`, mengisi `hukuman_langsung_diberikan`, dan otomatis mengkalkulasi poin siswa.

Tulis kode lengkap per file tanpa disingkat.

```

## TAHAP 5 — Modul Wali Kelas (Pemantauan Kelas, Verifikasi Susulan & Sanksi 30/60 Poin)

> **Target Output:** Dashboard kelas binaan, matriks absensi lintas mapel, verifikasi perubahan `A -> S/I`, input pelanggaran luar kelas, penerbitan peringatan/panggilan 30 & 60 poin, dan rekap e-Rapor Wali Kelas.

```
Kerjakan TAHAP 5 dari proyek "Disiplinku": Modul Wali Kelas (Laravel 13 + Tailwind CSS).

Spesifikasi Teknis Tahap 5 (dilindungi middleware `wali_kelas` + pembatasan akses hanya kelas binaan):
1. Dashboard & Matriks Kelas Binaan:
   - Ringkasan jumlah siswa, statistik S/I/A kelas, daftar siswa dengan akumulasi poin tertinggi, serta matriks kehadiran per mapel.
2. Verifikasi & Koreksi Susulan Absensi:
   - Menampilkan daftar ketidakhadiran `A` (Alfa) siswa kelas binaan lintas mapel.
   - Wali Kelas dapat memverifikasi/mengubah status `A` menjadi `S` atau `I` dengan alasan (mis. surat dokter menyusul) dan mencatat `diverifikasi_oleh = auth()->id()` serta mencatat ke `log_aktivitas`.
3. Pencatatan Pelanggaran Luar Kelas & Tindak Lanjut 30 / 60 Poin:
   - Form input kasus pelanggaran di luar jam pelajaran (`lokasi_kejadian = 'luar_kelas'`).
   - Daftar siswa kelas binaan yang menyentuh ambang **30 poin** (Peringatan Tertulis Wali Kelas) dan **60 poin** (Pemanggilan Orang Tua & Peringatan Wali Kelas) beserta tombol terbitkan surat peringatan/panggilan.
4. Rekap Bulanan 3 Tingkat Wali Kelas:
   - Tampilan rekap bulanan 3 tingkat untuk seluruh siswa kelas binaan (Web Tailwind, Export Excel via `PhpSpreadsheet`, dan Cetak PDF via `DomPDF`) siap lampiran e-Rapor.

Tulis kode lengkap per file tanpa disingkat.

```

## TAHAP 6 — Modul BK, `HitungSpService` Dua Jalur & Cetak PDF Surat Resmi

> **Target Output:** `HitungSpService` (Jalur Alfa Per Mapel & Jalur Poin Tahunan), manajemen Kasus BK & Tindak Lanjut + Lampiran, Profil Siswa dengan Progress Bar Poin (`X / 125`), Antrean Prioritas SP 2 Tab, serta PDF Surat Peringatan, Surat Perjanjian, & Surat Panggilan Umum.

```
Kerjakan TAHAP 6 dari proyek "Disiplinku": Modul Guru BK, HitungSpService, dan Penerbitan Surat PDF.

Spesifikasi Teknis Tahap 6 (dilindungi middleware `bk`):
1. Service Layer (`App\Services\HitungSpService` & `NomorSuratService`):
   - `evaluasiAlfaPerMapel($siswaId, $mapelId, $semesterId)`: mengecek `v_perlu_sp` (per mapel, per semester).
   - `evaluasiPoinTahunan($siswaId, $tahunAjaran)`: mengecek `v_perlu_sanksi_poin` (akumulasi Ganjil + Genap, reset ke 0 tiap tahun ajaran baru, batas maks 125).
   - `NomorSuratService`: generate nomor surat urut otomatis dari `nomor_surat_counter` (format `421.3/xxx/SMPN2SA/RomawiBulan/Tahun`) yang tetap bisa diedit manual sebelum cetak.
2. Manajemen Kasus Pelanggaran, Tindak Lanjut & Lampiran:
   - CRUD `kasus` multi-siswa (`kasus_siswa`: peran `pelaku`/`provokator`/`terlibat` otomatis diberi `poin_dikenakan = bobot_poin`; `korban`/`saksi` = `0`).
   - Timeline `tindak_lanjut` konseling dan unggah `lampiran_kasus` (foto surat perjanjian bermaterai / berita acara, validasi PDF/JPG/PNG maks 5MB).
3. Profil Kedisiplinan Siswa:
   - Halaman detail siswa dengan kartu identitas, **Progress Bar Poin Tahun Ajaran (`total_poin / 125 Poin`)** berdesain Tailwind berwarna semantik (Hijau `<30`, Kuning `30–74`, Oranye `75–99`, Merah `>=100`), serta 2 tab riwayat: **Absensi Per Mapel** dan **Riwayat Pelanggaran & SP**.
4. Antrean Prioritas SP (2 Tab) & Cetak PDF Resmi (`DomPDF`):
   - Tab 1: **Jalur Alfa (Per Mapel)** dari `v_perlu_sp`; Tab 2: **Jalur Poin Pelanggaran (Tahunan)** dari `v_perlu_sanksi_poin`.
   - Proses persetujuan, input tanggal skorsing (untuk jenjang 100 poin), dan cetak PDF:
     * **PDF Surat Peringatan (SP 1 / SP 2 / SP 3)** & **PDF Surat Perjanjian** (dilengkapi kolom materai Rp10.000 otomatis untuk jenjang 100 poin).
     * **PDF Surat Panggilan Orang Tua Umum**: kop surat SMP Negeri 2 Sungai Apit, identitas siswa, hari/tanggal, jam, dan tempat pertemuan secara UMUM. DILARANG keras menampilkan `catatan_internal`, uraian pelanggaran, atau nama mapel pemicu di PDF.

Kerjakan dalam 2 batch (Batch 6A: Services, Kasus BK & Profil Siswa; Batch 6B: Antrean SP & Template PDF Surat) dengan kode lengkap per file.

```

## TAHAP 7 — Dashboard Eksekutif Kepala Sekolah & Laporan Periodik

> **Target Output:** Dashboard *read-only* Kepala Sekolah dengan 4 kartu KPI Tailwind, grafik tren kehadiran & pelanggaran bulanan (Chart.js), tabel kepatuhan input absensi guru mapel, persetujuan akhir SP berat/musyawarah, dan unduh laporan periodik.

```
Kerjakan TAHAP 7 dari proyek "Disiplinku": Dashboard Eksekutif Kepala Sekolah dan Laporan Periodik.

Spesifikasi Teknis Tahap 7 (dilindungi middleware `kepala_sekolah`):
1. Dashboard Eksekutif (100% Read-Only terhadap data operasional):
   - 4 Kartu KPI Utama (Tailwind CSS): Persentase Kehadiran Siswa Semester Aktif, Total Pelanggaran Bulan Ini, Siswa dalam Status Waspada/SP Aktif, dan Tingkat Kepatuhan Input Absensi Guru.
   - 2 Grafik Interaktif (`Chart.js` dengan palet warna Hijau Zamrud & Emas):
     * Tren Ketidakhadiran (S/I/A) & Pelanggaran per Bulan.
     * Distribusi Pelanggaran Berdasarkan Kriteria (Ringan, Sedang, Berat, DO).
2. Audit Kepatuhan Input Guru Mapel:
   - Tabel monitoring per guru & kelas ampu: total pertemuan yang sudah diinput dan tanggal pertemuan terakhir tercatat (tanpa indikator status online).
3. Pemantauan & Persetujuan SP Tingkat Lanjut:
   - Daftar siswa dengan SP 2 / SP 3 (ambang 100 & 125 poin atau SP 3 Alfa) beserta tombol pengesahan/catatan Kepala Sekolah.
4. Laporan Eksekutif Periodik (Cetak PDF & Export Excel):
   - Rekapitulasi kedisiplinan siswa per kelas dan ringkasan penanganan kasus BK untuk rapat evaluasi bulanan/semester sekolah.

Tulis kode lengkap per file tanpa disingkat.

```