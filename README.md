<p align="center">
  <img src="./frontend/assets/logo.png" alt="Logo SIMRS RSUD Sehat Sentosa" width="96">
</p>

<h1 align="center">SIMRS RSUD Sehat Sentosa — Instalasi Rawat Jalan (IRJ)</h1>

<p align="center">
  Sistem Informasi Manajemen Rumah Sakit (SIMRS) terpadu untuk pelayanan <strong>Instalasi Rawat Jalan</strong> dari pendaftaran pasien & Anjungan Mandiri (APM), pemeriksaan klinis EMR (TTV, SOAP & ICD-10), pelayanan E-Resep Farmasi, hingga Kasir, Verifikasi Klaim BPJS/JKN, dan Laporan Operasional.<br>
  <strong>Proyek Kelompok 7</strong>
</p>

---

## 1. Tech Stack & Framework yang Digunakan

Proyek ini dibangun dengan arsitektur terpisah secara rapi antara direktori **`backend/`** (logika bisnis, autentikasi, dan basis data) dan **`frontend/`** (antarmuka pengguna, aset gaya, dan *bundler*):

| Lapisan | Teknologi / Framework | Kegunaan dalam Sistem |
| :--- | :--- | :--- |
| **Backend Framework** | **Laravel 13** (`PHP 8.3+ / 8.4`) | Arsitektur MVC, routing modular per anggota, validasi medis, autentikasi multi-role, dan transaksi database (`DB::transaction`) |
| **ORM & Database** | **Eloquent ORM + TiDB Cloud MySQL** | Database MySQL *cloud* terpusat (`simrs_irj` di AWS Singapore) sehingga seluruh laptop anggota kelompok terhubung ke 1 data yang sama secara *real-time* |
| **Frontend View & UI** | **Laravel Blade + Tailwind CSS v4** | Antarmuka klinis bersih (*clean light medical workspace*), tipografi `Plus Jakarta Sans` (`tabular-nums`), mode layar sentuh Kiosk APM, serta layout cetak dokumen (`@media print`) |
| **Asset Bundler** | **Vite 8** (`laravel-vite-plugin`) | Kompilasi cepat stylesheet CSS & JavaScript dari folder `frontend/` ke `backend/public/build/` |
| **Automated Testing** | **PHPUnit 12** | 19 pengujian fitur otomatis (*162 assertions*) mencakup seluruh modul dari Tahap 1 hingga Tahap 4 |

---

## 2. Struktur Folder Repositori (`backend/` & `frontend/`)

```text
SIMRS-C-KELOMPOK7/
├── backend/                              # Seluruh kode server, database & logika bisnis (Laravel)
│   ├── app/
│   │   ├── Http/Controllers/             # Controller tiap modul anggota (Master, APM, Patient, EMR, Pharmacy, Billing)
│   │   ├── Http/Middleware/              # Middleware proteksi hak akses per jabatan (EnsureUserHasRole)
│   │   └── Models/                       # 11 Model Eloquent & generator nomor otomatis (RM, Antrean, SEP, Invoice)
│   ├── config/                           # Konfigurasi sistem (termasuk pemetaan view ke ../frontend/views)
│   ├── database/
│   │   ├── migrations/                   # Skema tabel database SIMRS terpusat
│   │   └── seeders/DatabaseSeeder.php    # Data awal akun petugas, poliklinik, dokter, obat, ICD-10 & pasien sampel
│   ├── public/                           # Entry point HTTP, logo/favicon publik & hasil kompilasi build aset
│   ├── routes/
│   │   ├── web.php                       # Pemuat rute utama & autentikasi
│   │   └── modules/                      # File rute terpisah untuk 5 anggota (bebas merge conflict)
│   └── tests/Feature/                    # Pengujian otomatis alur rawat jalan end-to-end
│
├── frontend/                             # Seluruh kode antarmuka pengguna (UI) & konfigurasi aset
│   ├── assets/                           # Master aset logo & ikon resmi rumah sakit
│   ├── css/app.css                       # Konfigurasi tema warna medis, tipografi & aturan cetak Tailwind v4
│   ├── js/app.js                         # Skrip sisi klien
│   ├── views/                            # Template halaman antarmuka per modul anggota
│   │   ├── layouts/                      # Layout ruang kerja petugas (app) & layar sentuh mandiri (kiosk)
│   │   ├── auth/                         # Halaman login multi-role petugas
│   │   ├── master/                       # Halaman CRUD Master Poliklinik & Dokter (Aulia) serta Formularium Obat
│   │   ├── apm/                          # Layar Kiosk Check-In Anjungan Mandiri & cetak struk (Aulia)
│   │   ├── patients/                     # Master Pasien & form penerbitan No. RM baru (Zaka)
│   │   ├── registrations/                # Registrasi kunjungan poli, validasi SEP BPJS & antrean (Zaka)
│   │   ├── emr/                          # Pemeriksaan TTV, SOAP, referensi ICD-10, resume & surat SKDP (Agnes)
│   │   ├── pharmacy/                     # Antrean E-Resep, telaah 3 tepat, stok, riwayat & etiket obat (Audrey)
│   │   └── billing/                      # Kasir Umum, verifikasi klaim JKN & laporan kunjungan (Dino)
│   ├── package.json
│   └── vite.config.js
│
├── docs/                                 # Dokumen PDF Flowchart resmi alur pelayanan IRJ
├── NYALAKAN-SIMRS.bat                    # Launcher otomatis 1-klik (Nyalakan MySQL + Setup + Buka SIMRS)
├── MATIKAN-SIMRS.bat                     # Penghenti server lokal SIMRS (Port 8070)
└── README.md
```

---

## 3. Alur Pelayanan SIMRS Rawat Jalan (Tahap 1 – Tahap 4)

Alur kerja sistem dirancang mengikuti standar pelayanan **Instalasi Rawat Jalan (IRJ)** pada dokumen [docs/IRJ Patient Registration and Care Flow-2026-12-03-120526.pdf](./docs/IRJ%20Patient%20Registration%20and%20Care%20Flow-2026-12-03-120526.pdf):

```mermaid
flowchart TD
    Start["Pasien Datang / Akses Sistem"] --> CekPasien{"Status Pasien?"}
    CekPasien -->|"Pasien Baru"| LoketBaru["Loket: Verifikasi KTP/KK & Terbitkan No. RM Otomatis (patients)"]
    CekPasien -->|"Pasien Lama"| Kanal{"Kanal Pendaftaran?"}
    Kanal -->|"Langsung ke Loket"| LoketLama["Loket: Cari No. RM & Cek Surat Kontrol / Rujukan"]
    Kanal -->|"Mandiri / Kiosk"| APM["Anjungan Mandiri (APM): Check-In & Cetak Struk Antrean"]

    LoketBaru --> Penjamin{"Jenis Penjamin?"}
    LoketLama --> Penjamin
    APM --> Penjamin

    Penjamin -->|"Umum / Mandiri"| RegUmum["Simpan Registrasi + Karcis Pendaftaran (registrations)"]
    Penjamin -->|"BPJS / JKN"| RegBPJS["Validasi Rujukan + Fingerprint + Terbitkan SEP (registrations)"]

    RegUmum --> TungguPoli["Ruang Tunggu Poliklinik (Status: menunggu)"]
    RegBPJS --> TungguPoli

    TungguPoli --> Perawat["Perawat Poli: Klik Panggil/Periksa & Input TTV (Status: diperiksa)"]
    Perawat --> Dokter["Dokter Poli: Pemeriksaan SOAP, Kode ICD-10 & Rencana Terapi (medical_records)"]
    Dokter --> TindakLanjut{"Tindak Lanjut Dokter?"}

    TindakLanjut -->|"Penunjang Diagnostik"| Lab["Order Lab / Radiologi"] --> Dokter
    TindakLanjut -->|"Rujuk Internal"| Rujuk["Surat Rujukan Internal Antar Poli"] --> TungguPoli
    TindakLanjut -->|"Perlu Kontrol Ulang"| SKDP["Terbitkan Surat Kontrol (SKDP) -> Status: selesai"] --> AdaResep{"Ada E-Resep?"}
    TindakLanjut -->|"Selesai Layanan"| SelesaiPoli["Simpan Catatan Medis -> Status: selesai"] --> AdaResep

    AdaResep -->|"Ya"| Farmasi["Depo Farmasi IRJ: Telaah Resep 3 Tepat & Konfirmasi Obat Diserahkan"]
    AdaResep -->|"Tidak"| Kasir["Kasir & Klaim: Rekap Biaya Otomatis"]
    Farmasi --> Kasir

    Kasir --> Penyelesaian{"Penyelesaian Administrasi"}
    Penyelesaian -->|"Pasien Umum"| BayarUmum["Pembayaran Tunai / QRIS / Debit & Cetak Kuitansi Lunas"]
    Penyelesaian -->|"Pasien BPJS"| KlaimBPJS["Verifikasi Kelengkapan SEP & Kode ICD-10 untuk Klaim JKN"]
    BayarUmum --> Pulang["Pasien Pulang & Tercatat di Laporan Harian"]
    KlaimBPJS --> Pulang
```

### Penjelasan Detail Tiap Tahapan:
1. **Tahap 1 — Pendaftaran & Penerbitan Antrean (Loket / APM)**
   - **Pasien Baru**: Petugas Loket membuka form tambah pasien baru, memverifikasi KTP/KK, dan sistem menerbitkan **Nomor Rekam Medis (`RM-YYYY-XXXX`)** otomatis ke tabel `patients`.
   - **Pasien Lama**: Dapat melakukan *check-in* mandiri tanpa login di layar **Anjungan Mandiri (`/apm`)** atau dicari oleh petugas Loket menggunakan `No. RM`, `NIK`, maupun `No. Kartu BPJS`.
   - **Registrasi & Nomor Antrean**: Pemilihan Poliklinik, Dokter pemeriksa, dan Penjamin (`Umum` atau `BPJS` lengkap dengan validasi No. Rujukan, *Fingerprint*, dan penerbitan `No. SEP`). Sistem menyimpan kunjungan ke tabel `registrations` berstatus `menunggu` dan menerbitkan kode antrean per poli (`A-001`, `B-001`, dst.).
2. **Tahap 2 — Skrining & Pemeriksaan Medis (Perawat & Dokter Poliklinik)**
   - **Pemanggilan Pasien**: Perawat atau Dokter mengklik tombol **Panggil / Periksa** sehingga status kunjungan berubah menjadi `diperiksa`.
   - **Asesmen Awal (Perawat)**: Menginput Tanda-Tanda Vital (**TTV**) meliputi Tekanan Darah (`mmHg`), Suhu Tubuh (`°C`), Berat Badan (`kg`), Tinggi Badan, dan Nadi.
   - **Pemeriksaan Klinis (Dokter)**: Mengisi catatan **SOAP** (*Subjective*, *Objective*, *Assessment* berupa kode diagnosa **ICD-10**, serta *Plan* terapi & **E-Resep** obat) ke tabel `medical_records`. Setelah disimpan final, status kunjungan berubah menjadi `selesai`.
3. **Tahap 3 — Pengambilan Obat (Instalasi Farmasi IRJ)**
   - Apabila Dokter menuliskan obat pada bagian *Plan / E-Resep*, data resep otomatis tampil di layar antrean petugas **Depo Farmasi IRJ**.
   - Apoteker melakukan telaah resep (*Tepat Pasien, Tepat Obat, Tepat Dosis*), mencetak etiket, lalu menekan **Konfirmasi Obat Diserahkan** yang otomatis mengurangi stok obat di tabel `medicines`. *(Jika tidak ada resep obat, pasien langsung melewati tahap ini menuju Kasir/Klaim).*
4. **Tahap 4 — Penyelesaian Administrasi, Pulang & Pelaporan (Kasir / Klaim)**
   - **Rekap Biaya Otomatis**: Sistem mengakumulasikan **Biaya Pendaftaran Poli + Jasa Konsultasi Dokter + Harga Obat E-Resep**.
   - **Pembayaran / Verifikasi Klaim**: Pasien **Umum** melunasi tagihan di kasir (hitung kembalian otomatis & cetak kuitansi resmi), sedangkan pasien **BPJS** diverifikasi kelengkapan berkas **SEP** dan kode diagnosa **ICD-10**-nya untuk pengajuan klaim JKN.
   - **Laporan Operasional**: Seluruh kunjungan terekam permanen pada halaman **Laporan Kunjungan Harian & Rekapitulasi per Poliklinik** (mendukung cetak A4 dan unduh CSV/Excel).

---

## 4. Pembagian Tugas Anggota Kelompok 7

| No | Nama Anggota | Modul & Ruang Lingkup Tanggung Jawab | File Utama (`backend/` & `frontend/`) |
| :-: | :--- | :--- | :--- |
| 1 | **Aulia** | Autentikasi Role, Layout Utama, Master Data (Poli & Dokter) & Anjungan Mandiri (APM) | `AuthController.php`, `DashboardController.php`, `MasterController.php`, `ApmController.php`, `MasterAndUserSeeder.php`, `frontend/views/layouts/`, `auth/`, `master/`, `apm/` |
| 2 | **Zaka** | Loket Pendaftaran, Master Pasien (Auto No. RM) & Validasi Rujukan/SEP BPJS | `PatientController.php`, `RegistrationController.php`, `PatientDirectorySeeder.php`, `frontend/views/patients/`, `registrations/` |
| 3 | **Agnes** | Poliklinik Perawat & Dokter (EMR: TTV, SOAP, Referensi ICD-10, Resume & SKDP) | `MedicalRecordController.php`, `Icd10CatalogSeeder.php`, `frontend/views/emr/` |
| 4 | **Audrey** | Instalasi Farmasi Rawat Jalan (Antrean E-Resep, Telaah 3 Tepat, Stok & Riwayat Obat) | `PharmacyController.php`, `MedicineFormularySeeder.php`, `frontend/views/pharmacy/`, `master/medicines.blade.php` |
| 5 | **Dino** | Kasir, Billing, Klaim JKN, Rekap Laporan, Tema UI & Branding, Setup Cloud DB & Integrasi E2E | `BillingController.php`, `Billing.php`, `frontend/views/billing/`, `frontend/css/app.css`, `frontend/assets/`, `NYALAKAN-SIMRS.bat`, `SimrsOutpatientFlowTest.php` |

---

## 5. Spesifikasi Minimum, Tools Wajib & Cara Menjalankan Proyek

Agar website dapat berjalan dengan lancar di laptop masing-masing anggota, pastikan perangkat memenuhi spesifikasi dan telah memasang *tools* berikut:

### A. Daftar Tools & Versi yang Wajib Di-Download

| No | Nama Tool / Aplikasi | Versi yang Diperlukan | Fungsi & Link Download Resmi | Cara Cek di Terminal |
| :-: | :--- | :--- | :--- | :--- |
| 1 | **Git** | Versi terbaru (`2.x+`) | Mengunduh (*clone/pull*) & mengunggah kode ke GitHub — [Download Git](https://git-scm.com/download/win) | `git --version` |
| 2 | **PHP** | **Minimal PHP `8.3` atau `8.4`** *(Wajib, tidak bisa PHP 8.0–8.2)* | Bahasa server untuk menjalankan Laravel 13 (ekstensi aktif: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`) | `php -v` |
| 3 | **Composer** | Versi **`2.7+` / `2.8+`** | Menginstal paket *library* PHP Laravel di folder `backend/` — [Download Composer](https://getcomposer.org/download/) | `composer -V` |
| 4 | **Database Cloud** | **TiDB Cloud Serverless (MySQL 8)** | **Tidak perlu install XAMPP / MySQL lokal** — database sudah terpusat di cloud melalui konfigurasi `backend/.env` | Otomatis dicek oleh `NYALAKAN-SIMRS.bat` |
| 5 | **Node.js & NPM** | Node.js **`20 LTS` / `22+`** *(Opsional jika tidak edit CSS)* | Mem-build ulang Tailwind CSS v4 & Vite di folder `frontend/` *(hasil build sudah disertakan di repo)* — [Download Node.js](https://nodejs.org/) | `node -v` |
| 6 | **Web Browser** | Chrome / Edge terbaru | Membuka aplikasi di `http://127.0.0.1:8070` & mencetak kuitansi/laporan | — |

> **Rekomendasi Paling Praktis untuk Laptop yang Masih Kosong (Windows):**
> Cukup instal **[Laravel Herd for Windows](https://herd.laravel.com/windows)** + **[Git](https://git-scm.com/download/win)**. Satu kali instalasi Laravel Herd langsung memasang **PHP 8.4 + Composer + Node.js** otomatis, dan karena database sudah memakai **TiDB Cloud Serverless**, masing-masing laptop **tidak perlu menginstal XAMPP atau menyalakan MySQL lokal**.

---

### B. Cara Menjalankan Paling Mudah (1 Klik untuk Windows)
> **Penting:** **JANGAN** membuka proyek ini menggunakan ekstensi **"Go Live" / Live Server VS Code (`127.0.0.1:5500`)** karena Live Server hanya untuk halaman HTML statis dan tidak bisa menjalankan PHP Laravel maupun MySQL.

Setelah melakukan `git clone https://github.com/Coaldyno/SIMRS-C-KELOMPOK7.git`:
1. Buka folder `SIMRS-C-KELOMPOK7` di **File Explorer Windows**.
2. Klik dua kali (**double-click**) file **`NYALAKAN-SIMRS.bat`**.
3. Script tersebut secara otomatis akan:
   - Mendeteksi lokasi PHP 8.3/8.4 di laptop,
   - Menjalankan `composer install` serta mengunduh sertifikat SSL koneksi **TiDB Cloud** apabila baru pertama kali dibuka,
   - Memverifikasi koneksi ke database terpusat `simrs_irj` di cloud,
   - Menyalakan server Laravel di port `8070` dan langsung membuka **`http://127.0.0.1:8070`** di browser Anda.
4. Untuk menghentikan server setelah selesai digunakan, tutup jendela CMD tersebut atau klik dua kali **`MATIKAN-SIMRS.bat`**.

### C. Langkah Manual via Terminal (Alternatif Windows / macOS / Linux)
```powershell
# 1. Clone repositori GitHub
git clone https://github.com/Coaldyno/SIMRS-C-KELOMPOK7.git
cd SIMRS-C-KELOMPOK7/backend

# 2. Jalankan setup otomatis (install paket backend, buat .env, migrasi DB, install & build frontend)
composer run setup

# 3. Isi data awal rumah sakit (akun semua role, poli, dokter, obat, ICD-10 & pasien sampel)
php artisan db:seed

# 4. Nyalakan server lokal di port khusus SIMRS (8070)
php artisan serve --port=8070
```

Buka browser ke **`http://127.0.0.1:8070`** (atau **`http://127.0.0.1:8070/apm`** untuk layar Kiosk Anjungan Mandiri).

*(Jika Anda mengubah file tampilan CSS/Blade di folder `frontend/` dan ingin mem-build ulang aset secara manual, jalankan `cd ../frontend` lalu `npm run build`).*

---

## 6. Akun Login Simulasi Multi-Role

Seluruh akun simulasi di bawah memiliki kata sandi yang sama: **`password`**

| Unit / Peran | Username | Nama Petugas pada Seeder | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Kiosk Pasien Lama** | *(Tanpa Login)* | Publik / Mandiri | `/apm` (Check-In Anjungan Mandiri) |
| **Administrator** | `admin` | Aulia (Admin & Master Data) | Master Poliklinik, Dokter, Obat & seluruh modul |
| **Loket Pendaftaran** | `loket` | Zaka (Petugas Loket IRJ) | Master Pasien (`No. RM`) & Registrasi Antrean Poli |
| **Perawat Poli** | `perawat` | Ns. Agnes, S.Kep | Pemanggilan antrean & input asesmen TTV |
| **Dokter Spesialis / Umum** | `dokter` / `dokter.umum` | dr. Hendra Wijaya, Sp.PD / dr. Ratna Sari | Pemeriksaan SOAP, ICD-10, E-Resep & Tindak Lanjut |
| **Farmasi Rawat Jalan** | `farmasi` | apt. Audrey, S.Farm | Telaah E-Resep, Etiket & Konfirmasi Obat Diserahkan |
| **Kasir & Klaim JKN** | `kasir` | Dino (Kasir & Klaim JKN) | Pembayaran Umum, Verifikasi Klaim BPJS & Laporan IRJ |
