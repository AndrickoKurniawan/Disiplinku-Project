# Product Requirements Document (PRD) — Disiplinku
**Aplikasi Manajemen Kehadiran, Pelanggaran & Kedisiplinan Siswa**

* **Instansi:** SMP Negeri 2 Sungai Apit (Jl. Nurdin Kampung Lelang, Kec. Sungai Apit, Kab. Siak — NPSN `10403473`)
* **Versi Dokumen:** 3.0 Final (Integrasi Absensi Per Mapel + Sistem Poin Pelanggaran — *Tanpa Fitur Status Online*)
* **Lingkungan & Stack Teknologi:** Laragon (Apache/Nginx, PHP 8.2+, MySQL 8.0+ / MariaDB 10.5+, Virtual Host `http://disiplinku.test`), Framework **Laravel** (11/12), Blade, **Tailwind CSS** (Vite), Alpine.js, Chart.js, Maatwebsite/Laravel-Excel, Barryvdh/Laravel-DomPDF

---

## 1. Tujuan & Ruang Lingkup Produk

**Disiplinku** mendigitalisasi pencatatan kehadiran siswa per mata pelajaran, penyusunan rekap ketidakhadiran bulanan 3 tingkat untuk pendamping input nilai e-Rapor, pencatatan pelanggaran tata tertib berbobot poin, serta penerbitan Surat Peringatan (SP) dan Surat Panggilan Orang Tua berformat PDF secara otomatis.

* **Dalam Ruang Lingkup:**
  * Autentikasi tertutup *multi-role* berbasis akun sekolah.
  * Manajemen Data Master & Impor Excel Dapodik.
  * Absensi tatap muka murni per mata pelajaran.
  * Rekap bulanan 3 tingkat (tampilan Web, ekspor Excel `.xlsx`, dan cetak PDF).
  * Sistem Poin Pelanggaran (31 pasal tata tertib & 5 jenjang sanksi tahunan hingga batas maksimal 125 poin).
  * Otomasi SP dua jalur (Jalur Alfa per mapel & Jalur Poin tahunan) serta cetak PDF Surat Panggilan Orang Tua umum.
  * Dashboard Eksekutif Kepala Sekolah (*read-only*).
* **Di Luar Ruang Lingkup:**
  * Penggantian aplikasi e-Rapor resmi Kemendikbudristek (nilai kognitif/rapor).
  * Akun login mandiri siswa / registrasi publik (`/register`).
  * **Fitur pelacakan status online (*online presence* / `last_seen_at` / indikator titik hijau status online).**

---

## 2. Peran Pengguna & Hak Akses (Multi-Role RBAC)

Sistem bersifat tertutup (seluruh akun dibuat oleh Admin). Satu akun pengguna dapat memiliki lebih dari satu peran melalui kolom `users.role` (peran utama/dashboard awal saat login) dan tabel `user_roles`, lalu berpindah tampilan melalui **Role Switcher** pada bilah atas.

| Peran (`role`) | Kewenangan Utama | Batasan Akses |
| :--- | :--- | :--- |
| **Admin (`admin`)** | CRUD penuh Data Master (Semester, Guru, User & Multi-Role, Kelas, Anggota Kelas, Siswa + Impor Dapodik, Mapel, Pengampu), Pengaturan Sekolah, Aturan SP Alfa, 5 Jenjang Sanksi Poin, dan 31 Jenis Pelanggaran. | Tidak menginput absensi kelas dan tidak menerbitkan SP maupun konseling BK. |
| **Guru Mapel (`guru_mapel`)** | Input & edit absensi pertemuan kelas yang diampu, lihat/unduh **Rekap Bulanan 3 Tingkat** pendamping input nilai, serta input laporan pelanggaran yang terjadi di dalam kelas. | Terbatas hanya pada kelas & mapel yang ditugaskan pada semester aktif. |
| **Wali Kelas (`wali_kelas`)** | Pantau rekap absensi & akumulasi poin kelas binaan, verifikasi perubahan Alfa ke Sakit/Izin susulan, catat pelanggaran luar kelas, terbitkan peringatan/panggilan jenjang 30 & 60 poin, ekspor rekap e-Rapor. | Terbatas hanya pada siswa dalam rombongan belajar kelas binaannya. |
| **Guru BK (`bk`)** | Kelola kasus pelanggaran & tindak lanjut konseling, unggah lampiran berita acara/perjanjian, pantau antrean prioritas SP (Jalur Alfa & Jalur Poin), terbitkan SP 1–3, skorsing, serta cetak PDF Surat Peringatan & Surat Panggilan Umum. | Tidak dapat mengubah Data Master sekolah, kelas, atau manajemen akun. |
| **Kepala Sekolah (`kepala_sekolah`)** | Dashboard eksekutif (*read-only*): statistik kehadiran, tren pelanggaran, daftar SP aktif, kepatuhan input absensi guru, persetujuan akhir SP/musyawarah, dan unduh laporan periodik. | Seluruh modul bersifat *read-only* terhadap data operasional. |

---

## 3. Kebutuhan Fungsional Utama

### 3.1 Autentikasi & Keamanan Sesi
* Halaman login tunggal tanpa tautan pendaftaran publik.
* Pemaksaan ganti kata sandi saat login pertama kali atau pasca-reset oleh Admin (`wajib_ganti_password = 1`).
* Proteksi rute sisi server menggunakan middleware multi-role (`403 Forbidden` jika peran aktif tidak memiliki izin) serta Policy/Gate untuk otorisasi level kepemilikan data.
* Kolom kredensial menggunakan `password_hash` (Bcrypt/Argon2) yang dipetakan melalui metode `getAuthPasswordName()` di Model `User`.

### 3.2 Absensi Tatap Muka Murni Per Mapel
* Absensi dicatat berdasarkan sesi `pertemuan` (`pengampu_id`, `pertemuan_ke`, `tanggal`).
* Antarmuka input cepat mengatur seluruh siswa ke status bawaan **Hadir (H)**; sistem cukup menyimpan baris deviasi (`S`, `I`, `A`) beserta keterangan ke tabel `absensi` (atau menghapus baris jika dikembalikan ke `H`).
* **Alfa dihitung murni terpisah per mata pelajaran** (tanpa tabel `rekap_harian` gabungan lintas mapel).
* Koreksi susulan dari `A` menjadi `S` atau `I` oleh Wali Kelas/Guru mencatat ID verifikator pada `absensi.diverifikasi_oleh`.

### 3.3 Rekap Bulanan 3 Tingkat (Pendamping Input Nilai Guru Mapel & Wali Kelas)
Struktur tabel baku menggunakan **header 3 tingkat** yang identik pada tampilan Web, ekspor **Excel (`.xlsx`)**, dan cetak **PDF**:
* **Kolom Kiri (`rowspan=3`):** `No.` dan `Nama Siswa` (diurutkan abjad A–Z sesuai daftar e-Rapor).
* **Kolom Tengah (`colspan=18`):** Grup `Ketidakhadiran / Bulan / Alasan` yang otomatis menampilkan **Juli–Desember** (Semester Ganjil) atau **Januari–Juni** (Semester Genap), masing-masing terbagi ke sub-kolom `S`, `I`, dan `A`.
* **Kolom Kanan (`rowspan=2, colspan=3`):** Grup `Jumlah` berisi total semester `S`, `I`, dan `A`.
* Pada tampilan web, sistem menyoroti siswa dengan persentase kehadiran di bawah `75%` atau jumlah Alfa mencapai ambang SP, serta menyediakan rincian tanggal ketidakhadiran untuk membantu pemeriksaan susulan penilaian.

### 3.4 Sistem Poin Pelanggaran & Kasus BK
* **Master 31 Pasal Tata Tertib (`jenis_pelanggaran`):** Kode `P01`–`P31` terbagi menjadi kriteria **Ringan** (1–3 poin), **Sedang** (6–10 poin), **Berat** (11–70 poin), dan **DO** (70–126 poin), dilengkapi kolom `hukuman_tambahan` untuk tindakan edukatif langsung.
* **Adaptasi SMPN 2 Sungai Apit:** Item `P01` (Alpa, 7 poin) dan `P31` (Tidak fingerprint, 1 poin) dinonaktifkan secara default (`aktif = 0`) agar tidak terjadi penghitungan ganda dengan modul Absensi per Mapel (Admin dapat mengaktifkannya sewaktu-waktu).
* **Pencatatan Kasus & Snapshot Poin:** Satu kasus (`kasus`) dapat melibatkan satu atau banyak siswa (`kasus_siswa`). Siswa berperan `pelaku`/`provokator`/`terlibat` otomatis menyimpan snapshot `poin_dikenakan` sesuai bobot saat kejadian; peran `korban`/`saksi` otomatis `0` poin.
* **Periode Akumulasi & Reset:** Poin diakumulasikan selama **1 Tahun Ajaran (Semester Ganjil + Genap)** dengan batas maksimal **125 poin**, dan otomatis kembali ke **0** setiap tahun ajaran baru.

### 3.5 Otomasi SP Dua Jalur & Surat Panggilan Umum
* **Jalur A — SP Alfa Per Mapel (Per Semester):** Dipantau otomatis oleh `v_perlu_sp` berdasarkan `aturan_sp` (default: SP 1 = 3 Alfa, SP 2 = 6 Alfa, SP 3 = 9 Alfa per mapel). Mapel pemicu disimpan pada `surat_peringatan.mapel_id` sebagai catatan internal.
* **Jalur B — Sanksi Akumulasi Poin (Per Tahun Ajaran):** Dipantau otomatis oleh `v_perlu_sanksi_poin` berdasarkan `aturan_sanksi_poin`:
  1. **30 poin:** Peringatan Tertulis oleh Wali Kelas.
  2. **60 poin:** Pemanggilan Orang Tua & Peringatan Tertulis oleh Wali Kelas.
  3. **75 poin (SP 1):** Pemanggilan Orang Tua, SP 1 & Surat Perjanjian Tertulis (Wali Kelas, BK, diketahui Kepala Sekolah).
  4. **100 poin (SP 2):** Pemanggilan Orang Tua, Peringatan Terakhir, Perjanjian Bermaterai & Skorsing 7 hari (1 minggu).
  5. **125 poin (SP 3 / DO):** Musyawarah Wali Kelas, BK, Kepala Sekolah, dan Orang Tua untuk pengembalian ke orang tua apabila tidak dapat dimusyawarahkan.
* **Format PDF Surat Panggilan Umum (`surat_panggilan`):** Mencetak kop surat resmi SMP Negeri 2 Sungai Apit, nomor surat (`421.3/xxx/SMPN2SA/Romawi/Tahun`), identitas siswa, serta hari/tanggal, jam, dan tempat pertemuan secara **umum**. Kolom `catatan_internal` dan rincian mapel/kasus **dilarang muncul di PDF**.

---

## 4. Arsitektur Basis Data (24 Tabel & 5 SQL Views — Bersih Tanpa Fitur Online)

| Kelompok Modul | Daftar Tabel & Views | Keterangan Utama |
| :--- | :--- | :--- |
| **Master Pengguna** | `guru`, `users`, `user_roles` | `users` memakai `password_hash` dan `terakhir_login`, **tanpa** kolom `last_seen_at`. `user_roles` menyimpan peran ganda `(user_id, role)`. |
| **Master Akademik** | `semester`, `kelas`, `siswa`, `anggota_kelas`, `mapel`, `pengampu`, `jenis_pelanggaran` | Riwayat kelas terikat tahun ajaran lewat `anggota_kelas`. `jenis_pelanggaran` memuat 31 pasal berkriteria dan berbobot poin. |
| **Absensi Per Mapel** | `pertemuan`, `absensi`, `saldo_awal_absensi` | Absensi tercatat per sesi tatap muka mapel; tidak ada tabel `rekap_harian` lintas mapel. |
| **Kasus & Poin BK** | `kasus`, `kasus_siswa`, `tindak_lanjut`, `lampiran_kasus` | Mencatat kronologi kejadian, lokasi (`dalam_kelas`/`luar_kelas`/`luar_sekolah`), peran siswa, snapshot poin, langkah pembinaan, dan bukti unggahan. |
| **Sanksi & Surat** | `aturan_sp`, `aturan_sanksi_poin`, `surat_peringatan`, `surat_panggilan`, `nomor_surat_counter` | Memisahkan ambang SP Alfa per mapel (`aturan_sp`) dengan 5 jenjang sanksi poin tahunan (`aturan_sanksi_poin`). |
| **Pendukung** | `pengaturan_sekolah`, `log_aktivitas` | Identitas kop surat sekolah, parameter sistem (tanpa `online_timeout_menit`), dan jejak audit aksi pengguna. |
| **SQL Views (5)** | `v_rekap_mapel_semester`, `v_rekap_bulanan_mapel`, `v_perlu_sp`, `v_poin_pelanggaran_tahunan`, `v_perlu_sanksi_poin` | Agregasi otomatis untuk rekap e-Rapor 3 tingkat, total poin tahunan, dan antrean prioritas penerbitan SP. |

---

## 5. Spesifikasi Desain Tampilan (UI/UX — Tailwind CSS Hijau Zamrud & Emas)

* **Implementasi Frontend:** Menggunakan **Tailwind CSS** (dikompilasi via Vite di Laragon) dan **Alpine.js** untuk interaksi komponen (dropdown, modal, tab, dan tombol absensi cepat) tanpa ketergantungan framework CSS lain (tanpa Bootstrap).
* **Palet Warna:**
  * **Primary / Sidebar:** Hijau Zamrud Tua (`#0F5132` / Tailwind `bg-[#0F5132]` & `emerald-950`).
  * **Accent:** Emas Akademik (`#D4AF37` / Tailwind `bg-[#D4AF37]` & `amber-500`) untuk indikator menu aktif, garis aksen, dan tombol sorotan utama.
  * **Permukaan & Teks:** Latar kanvas abu lembut (`#F8FAFC` / `bg-slate-50`), kartu putih bersih (`bg-white border border-slate-200 rounded-xl shadow-sm`), teks utama gelap (`text-slate-800`).
  * **Status Semantik:** Hijau (`Aman` / `<30 poin`), Kuning (`Perhatian` / `30–74 poin`), Oranye (`SP 1` / `75–99 poin`), Merah (`Kritis` / `≥100 poin` atau Alfa mencapai batas SP).
* **Tata Letak (Layout 16:9 Desktop & Responsif Mobile — Tanpa Elemen Online):**
  * **Halaman Login:** Split-screen 16:9 (kiri panel hijau zamrud-emas dengan identitas SMP Negeri 2 Sungai Apit; kanan form login bersih tanpa tautan daftar).
  * **Sidebar Kiri (Fixed 260px, Collapsible di Mobile):** Logo sekolah, judul **Disiplinku**, subjudul *SMP Negeri 2 Sungai Apit*, serta menu navigasi kontekstual sesuai peran aktif dengan penanda garis emas. **Tidak ada** widget staf online maupun daftar pengguna aktif.
  * **Topbar Atas (Putih, Tinggi 64px):** Judul halaman & breadcrumb di sisi kiri; di kanan hanya memuat **Badge Semester Aktif** (contoh: `2026/2027 • Ganjil`), **Dropdown Role Switcher** (tampil kondisional jika akun memiliki >1 peran), serta **Profil Pengguna** (avatar inisial bersih tanpa titik status online, nama, peran aktif, menu Ubah Password & Keluar).
  * **Komponen Utama per Modul:**
    * *Form Absensi Cepat:* Segmented button `H | S | I | A` (default `H`) dengan input keterangan inline.
    * *Tabel Rekap Bulanan 3 Tingkat:* Kolom sticky `No.` dan `Nama Siswa` dengan horizontal scroll halus + tombol **Unduh Excel** dan **Cetak PDF**.
    * *Profil Kedisiplinan Siswa:* Kartu identitas, *progress bar* poin tahun ajaran (`total_poin / 125 Poin`) berwarna dinamis, serta 2 tab riwayat (**Absensi Per Mapel** & **Riwayat Pelanggaran/SP**).