# LAPORAN AUDIT TEKNIS MENYELURUH SISTEM SAPA
## SISTEM ASPIRASI DAN PENGADUAN MASYARAKAT

**Repositori:** [sapa-laravel](https://github.com/SoftwareTheCore/sapa-laravel)  
**Lingkungan Evaluasi:** PHP 8.2.33, Laravel Framework 10.50.3, MySQL (db_sapa), Node.js / Vite 4.0.0, Windows OS  
**Waktu Pemeriksaan:** 26 November 2026  
**Tujuan Audit:** Pemeriksaan komprehensif untuk persiapan penelitian ilmiah dan publikasi jurnal  
**Metodologi:** *Static Source Code Analysis, Architectural Inspection, Database Schema Review, Security Vector Assessment, & Black-Box Flow Verification*

---

## DAFTAR ISI
1. [A. Ringkasan Eksekutif & Jawaban 10 Pertanyaan Kunci](#a-ringkasan-eksekutif--jawaban-10-pertanyaan-kunci)
2. [B. Gambaran Umum Sistem](#b-gambaran-umum-sistem)
3. [C. Teknologi dan Arsitektur Sistem](#c-teknologi-dan-arsitektur-sistem)
4. [D. Identifikasi Role dan Hak Akses](#d-identifikasi-role-dan-hak-akses)
5. [E. Audit Seluruh Fitur Sistem](#e-audit-seluruh-fitur-sistem)
6. [F. Audit Alur Pelaporan (Lifecycle Aduan)](#f-audit-alur-pelaporan-lifecycle-aduan)
7. [G. Hasil Audit Backend dan Database](#g-hasil-audit-backend-dan-database)
8. [H. Hasil Audit Keamanan (Vulnerability Assessment)](#h-hasil-audit-keamanan-vulnerability-assessment)
9. [I. Hasil Pengujian Fungsional (Black Box Testing)](#i-hasil-pengujian-fungsional-black-box-testing)
10. [J. Hasil Pengujian Integrasi Komponen](#j-hasil-pengujian-integrasi-komponen)
11. [K. Temuan Bug, Permasalahan, & Dead Code](#k-temuan-bug-permasalahan--dead-code)
12. [L. Evaluasi Kesesuaian Sistem dengan Tujuan Pengembangan](#l-evaluasi-kesesuaian-sistem-dengan-tujuan-pengembangan)
13. [M. Rekomendasi Perbaikan Teknis & Konseptual](#m-rekomendasi-perbaikan-teknis--konseptual)
14. [N. Kesimpulan Kesiapan Sistem & Kelayakan Ilmiah](#n-kesimpulan-kesiapan-sistem--kelayakan-ilmiah)

---

## A. Ringkasan Eksekutif & Jawaban 10 Pertanyaan Kunci

Audit teknis ini dilakukan secara independen terhadap repositori **SAPA (Sistem Aspirasi dan Pengaduan Masyarakat)**. Semua data dan temuan dalam laporan ini didasarkan 100% pada implementasi nyata di dalam kode program, struktur database, berkas konfigurasi, dan alur kerja aktual tanpa asumsi spekulatif.

### Ringkasan Jawaban 10 Pertanyaan Utama:

1. **Sebenarnya SAPA memiliki berapa role?**  
   Secara aktual dalam kode program, SAPA **hanya memiliki 1 (satu) role terautentikasi**, yaitu **Petugas** (`is_staff = true`). Sistem **tidak memiliki** role Admin, tidak ada role Operator, dan tidak ada sistem multi-level RBAC (*Role-Based Access Control*).

2. **Apa saja role dan hak aksesnya?**  
   - **Warga / Publik (Tanpa Autentikasi/Guest):** Berstatus pengguna umum tanpa login. Berhak membuka landing page, mengirim laporan cepat melalui formulir web atau chatbot, serta memeriksa status tiket via chatbot.
   - **Petugas (Terautentikasi):** Wajib login menggunakan kredensial kedinasan. Berhak mengakses dasbor petugas, melihat daftar laporan lengkap dengan kontak pelapor, memfilter laporan per status, membuka foto pendukung, serta memperbarui status dan catatan tindak lanjut.

3. **Apa saja fitur yang sudah diimplementasikan?**  
   - Pembuatan laporan cepat web tanpa akun (`/laporan-cepat`).
   - Pembuatan laporan interaktif melalui asisten virtual (*Conversational Chatbot*).
   - Pengecekan status laporan instan via Chatbot (*Regex Fast-Path*).
   - Penjawab sapaan lokal otomatis hemat token (*Greetings Fast-Path*).
   - Proxy dan caching response AI ke Langflow REST API.
   - Autentikasi sesi petugas (`/portal-petugas` & `/petugas/logout`).
   - Dasbor pemantauan laporan dengan pagination (12 data/halaman) dan ringkasan metrik status.
   - Filter aduan berdasarkan status (Semua, Baru, Diproses, Selesai, Ditolak).
   - Form tindak lanjut status dan catatan petugas.
   - Penyajian foto aduan secara terproteksi melalui streaming response.

4. **Fitur apa saja yang sudah terbukti berjalan (*Functional*)?**  
   - Form pembuatan laporan publik via web beserta validasi input nomor telepon dan kategori.
   - Pembuatan kode tiket unik format `SAPA-XXXXXXXX` (8 karakter acak alfanumerik kapital).
   - Autentikasi petugas dengan proteksi middleware ganda `auth` dan `staff` (`StaffOnly`).
   - Agregasi status metrik di dashboard petugas (`statusCounts`).
   - Mesin dialog pelaporan bertahap (*state machine*) berbasis Cache di `ChatbotController`.
   - Penyimpanan berkas foto aduan ke penyimpanan disk `public`.

5. **Fitur apa saja yang masih bermasalah atau belum selesai?**  
   - **Menu "Pantau Laporan" dan "Aspirasi Warga" pada Web:** Bersifat visual / placeholder berlabel *"Segera hadir"*. Warga tidak memiliki halaman pelacakan grafis standar (harus melalui widget chat).
   - **Model dan Tabel `Pengaduan`:** Ditemukan migrasi `create_pengaduans_table` dan model `Pengaduan.php` yang kosong dan tidak pernah dipakai (*dead code/abandoned scaffold*).
   - **Ketidaksesuaian Form Pelaporan:** Kolom `citizen_email` telah disiapkan pada migration dan validasi backend, namun form Blade di `reports/create.blade.php` tidak memiliki input email.
   - **Ketiadaan Riwayat Status (*Status Audit Trail*):** Pembaruan status langsung menimpa data kolom lama pada tabel `reports`, tanpa rekam jejak linimasa status atau petugas penangan pertama jika terjadi pergantian staf.

6. **Apakah database dan backend berjalan normal?**  
   Struktur database relasional normal menggunakan Eloquent ORM. Backend controllers bersih dan tertata secara modular. Namun, koneksi runtime database MySQL pada pengujian awal memerlukan aktivasi service MySQL lokal di port 3306.

7. **Apakah sistem memiliki masalah keamanan?**  
   Ditemukan 1 kerentanan signifikan:
   - **Kebocoran Kredensial AI pada Frontend (Tingkat: High):** Pada berkas `welcome.blade.php`, ditemukan variabel hardcoded `LANGFLOW_API_KEY`, `LANGFLOW_FLOW_ID`, dan fungsi fallback `fetchDirectLangflow` di sisi klien. Hal ini bertentangan dengan klaim dokumentasi bahwa API key aman di backend.
   - **Ketiadaan Rate Limiting pada Pelacakan Tiket (Tingkat: Medium):** Chatbot melayani pencocokan kode tiket tanpa pembatasan kuota request, berisiko terhadap enumerasi tiket otomatis.

8. **Apa saja yang harus diperbaiki?**  
   - Menghapus variabel hardcoded Langflow dan fungsi *direct fetch* di template Blade klien.
   - Membuat halaman pencarian/pelacakan status tiket tersendiri untuk warga di web.
   - Menghapus artefak model dan tabel `Pengaduan` yang tidak terpakai.
   - Menambahkan tabel relasional riwayat perubahan status (*status logs*) untuk audit transparansi.
   - Menerapkan *rate limiting* (`throttle`) pada endpoint `/api/chat`.

9. **Apakah sistem sudah siap untuk pengujian kepada pengguna (*User Acceptance Testing*)?**  
   Sistem **cukup siap untuk pengujian fungsional terbatas (Alpha Testing)** untuk menguji alur pembuatan laporan dan tindak lanjut petugas. Namun, sistem **belum siap untuk produksi massal (Beta/Public Release)** sebelum masalah kebocoran kredensial di frontend diperbaiki dan service eksternal AI dipastikan tersedia secara stabil.

10. **Apakah sistem sudah layak dijadikan objek penelitian jurnal?**  
    **Sangat layak.** Sistem ini memiliki kebaruan arsitektural yang menarik untuk diteliti dalam konteks *Civic Technology*, khususnya pada rancangan **Hybrid AI Architecture with Token-Optimized Local Fast-Path** (mereduksi biaya API LLM melalui penanganan lokal regex & state machine cache sebelum memanggil model AI pihak ketiga).

---

## B. Gambaran Umum Sistem

**SAPA (Sistem Aspirasi dan Pengaduan Masyarakat)** adalah aplikasi web yang dirancang untuk menjembatani komunikasi pelaporan insiden dan aspirasi lingkungan antara warga dan perangkat aparatur kelurahan/desa.

### Karakteristik Desain Konseptual vs Implementasi:
- **Konsep Awal (Berdasarkan berkas artefak UI di `stitch-exports`):**  
  Awalnya direncanakan memiliki form bertahap (*multi-step wizard*) dengan konfirmasi identitas, pemisahan portal registrasi/login warga vs petugas, dan halaman riwayat *"Laporan Saya"*.
- **Implementasi Terpasang (Berdasarkan kode repositori aktual):**  
  Pengembang menyederhanakan arsitektur menjadi pendekatan **Zero-Friction Civic Reporting** — di mana warga dapat melapor seketika tanpa perlu registrasi akun atau login, baik melalui formulir web ringkas satu halaman maupun dipandu secara interaktif oleh asisten virtual cerdas (**SAPA AI**).

---

## C. Teknologi dan Arsitektur Sistem

```mermaid
flowchart TD
    subgraph Klien["Sisi Klien (Frontend)"]
        Warga["Warga (Publik / Tanpa Login)"]
        PetugasUser["Petugas Lapangan (Dinas)"]
        W_Blade["Blade View: welcome.blade.php & reports/create.blade.php"]
        S_Blade["Blade View: staff/dashboard.blade.php"]
    end

    subgraph Backend["Sisi Server (Laravel 10 Monolith)"]
        Router["Routing Engine (routes/web.php)"]
        RC["ReportController"]
        SC["StaffController"]
        CC["ChatbotController (AI Gateway & Proxy)"]
        Middleware["Middleware: StaffOnly & Authenticate"]
        CacheLayer["Cache Layer (File / Array Engine)"]
    end

    subgraph DataStore["Penyimpanan (Storage & DB)"]
        MySQL[("MySQL Database (db_sapa)")]
        FileDisk[("Disk Storage: storage/app/public/reports")]
    end

    subgraph Eksternal["Layanan Eksternal"]
        Langflow["Langflow AI Server (REST API / LLM Flow)"]
    end

    Warga -->|Kirim Laporan Web| Router
    Warga -->|Chat / Cek Tiket| Router
    PetugasUser -->|Login / Verifikasi / Update| Router

    Router -->|GET/POST /laporan-cepat| RC
    Router -->|GET/POST /portal-petugas & /petugas/*| Middleware
    Middleware --> SC
    Router -->|POST /api/chat| CC

    RC -->|Simpan Laporan & Foto| MySQL
    RC -->|Simpan Berkas| FileDisk
    SC -->|Query & Update Status Laporan| MySQL
    SC -->|Baca Berkas Foto| FileDisk

    CC -->|1. Cek Sapaan & Cek Tiket SAPA-xxxx| MySQL
    CC -->|2. Multi-step Report State| CacheLayer
    CC -->|3. Query Teridentifikasi| Langflow
```

### Spesifikasi Teknis Komponen:
1. **Framework & Bahasa:** Laravel Framework 10.50.3 dengan runtime PHP 8.2.33.
2. **Database:** MySQL (nama skema default: `db_sapa`, driver PDO MySQL).
3. **Frontend Stack:** Laravel Blade Templating Engine, Vanilla CSS kustom (menggunakan variabel desain modern di `app.css`), Google Fonts (`Plus Jakarta Sans` dan `DM Sans`), SweetAlert2 11.26.25 untuk popup interaktif, dan Vite 4.0.0.
4. **Pustaka Pendukung:** GuzzleHTTP 7.2 (komunikasi HTTP client), Laravel Sanctum 3.2.
5. **AI Engine:** Langflow REST API integration yang difungsikan melalui backend proxy Laravel di `ChatbotController` dengan optimasi pemangkasan token lokal (*Local Fast-Path*).

---

## D. Identifikasi Role dan Hak Akses

Sistem SAPA **tidak menerapkan RBAC multi-tabel atau enum role**. Sistem murni menggunakan satu kolom penanda status petugas pada tabel `users`, yaitu `is_staff` (boolean).

### Tabel Matriks Role dan Hak Akses Aktual:

| No. | Role / Pengguna | Status Autentikasi | Hak Akses Sistem | Fitur yang Dapat Digunakan | Bukti Implementasi Kode |
|:---:|:---|:---:|:---|:---|:---|
| 1 | **Warga (Publik / Tamu)** | **Tanpa Login** (Guest) | Akses publik ke antarmuka umum dan layanan mandiri warga. | - Mengakses landing page kelurahan<br>- Mengisi formulir pelaporan cepat<br>- Mengunggah 1 foto lampiran bukti<br>- Memperoleh nomor tiket acak<br>- Berinteraksi dengan SAPA AI Chatbot<br>- Melaporkan via percakapan chatbot<br>- Melacak status tiket via chatbot | - `routes/web.php` (L19-L29)<br>- `ReportController.php` (L13-L39)<br>- `welcome.blade.php`<br>- `reports/create.blade.php` |
| 2 | **Petugas Kelurahan** | **Wajib Login** (`is_staff = true`) | Akses penuh ke ruang kerja manajemen laporan warga kelurahan. | - Akses portal login dinas<br>- Mengakses dasbor ringkasan laporan<br>- Melihat statistik agregat status<br>- Memfilter laporan per status<br>- Membaca detail kontak pelapor<br>- Meninjau foto bukti laporan warga<br>- Mengubah status (Baru/Proses/Selesai/Tolak)<br>- Memberikan catatan tindak lanjut<br>- Logout sesi dinas | - `2026_09_26_000001_add_is_staff_to_users_table.php`<br>- `StaffOnly.php` (L9-L16)<br>- `StaffController.php` (L13-L80)<br>- `staff/dashboard.blade.php` |

### Fakta Kritis Hak Akses:
- **Status Peran Warga:** Warga **BUKAN role dalam database**. Warga tidak memiliki akun di tabel `users`.
- **Ketiadaan Role Administrator:** Tidak ada role berlabel "Admin" yang memiliki wewenang mengelola pengguna petugas, mengatur kategori laporan, atau menghapus laporan.
- **Seeder Pengguna:** `DatabaseSeeder.php` hanya menyuntikkan satu akun awal:
  - Email: `petugas@sapa.test`
  - Password: `password`
  - Status: `is_staff = true`

---

## E. Audit Seluruh Fitur Sistem

| No. | Nama Fitur | Pengguna / Role | Lokasi Kode Program | Fungsi Utama | Kondisi Implementasi Aktual |
|:---:|:---|:---:|:---|:---|:---|
| 1 | **Landing Page & Profil Wilayah** | Publik / Warga | `resources/views/welcome.blade.php` | Menampilkan identitas SAPA, pengenalan layanan, dan profil kelurahan. | **Berjalan Penuh** (Visual statis terintegrasi). |
| 2 | **Formulir Laporan Cepat** | Publik / Warga | `ReportController.php:create` & `reports/create.blade.php` | Form input nama, telepon, judul, kategori, deskripsi, lokasi, dan foto. | **Berjalan Penuh** (Menghasilkan kode tiket instan). |
| 3 | **Pelaporan Interaktif Chatbot** | Publik / Warga | `ChatbotController.php:startReportFlow` s.d. `stepReceiveConfirmation` | Dialog interaktif 7-tahap berbasis cache untuk membuat laporan via percakapan. | **Berjalan Penuh** (Tervalidasi di backend, menyimpan ke tabel `reports`). |
| 4 | **Pengecekan Status via AI** | Publik / Warga | `ChatbotController.php` (L94-L124) | Deteksi regex `SAPA-XXXXXXXX` untuk membalas rincian status tiket secara lokal. | **Berjalan Penuh** (Fast-path tanpa memotong token LLM). |
| 5 | **Jawaban Sapaan Cepat (Fast-Path)** | Publik / Warga | `ChatbotController.php` (L68-L92) | Membalas kata salam harian (halo, pagi, makasih, p) secara lokal. | **Berjalan Penuh** (Hemat token LLM). |
| 6 | **Integrasi Langflow Proxy** | Publik / Warga | `ChatbotController.php` (L138-L196) | Meneruskan pertanyaan non-laporan/non-sapaan ke server Langflow REST API. | **Tersedia** (Tergantung koneksi ke server Langflow port 7860). |
| 7 | **Menu "Pantau Laporan" Web** | Publik / Warga | `welcome.blade.php` (L38) | Menampilkan perkembangan laporan warga di halaman web. | **Hanya Visual** (Diberi label *"Segera hadir"*, route tidak ada). |
| 8 | **Menu "Aspirasi Warga" Web** | Publik / Warga | `welcome.blade.php` (L39) | Kanal khusus pengiriman ide warga. | **Hanya Visual** (Diberi label *"Segera hadir"*, belum diimplementasi). |
| 9 | **Autentikasi Petugas** | Petugas | `StaffController.php:authenticate` & `staff/login.blade.php` | Memverifikasi kredensial email & password dengan filter `is_staff = true`. | **Berjalan Penuh**. |
| 10 | **Dasbor Laporan Petugas** | Petugas | `StaffController.php:dashboard` & `staff/dashboard.blade.php` | Menampilkan metrik statistik total, baru, diproses, selesai, serta kartu aduan. | **Berjalan Penuh** (Dilengkapi pagination 12 data). |
| 11 | **Filter Laporan per Status** | Petugas | `StaffController.php` (L37-L52) | Menyaring daftar laporan berdasarkan status ('baru', 'diproses', 'selesai', 'ditolak'). | **Berjalan Penuh**. |
| 12 | **Tindak Lanjut & Catatan Petugas** | Petugas | `StaffController.php:update` | Memperbarui enum status aduan dan menyimpan catatan keterangan aparatur. | **Berjalan Penuh** (Mencatat ID petugas penangan pada `handled_by`). |
| 13 | **Tinjau Berkas Foto Aduan** | Petugas | `StaffController.php:photo` | Menyajikan berkas citra bukti dari disk publik secara terproteksi. | **Berjalan Penuh**. |
| 14 | **Model & Tabel `Pengaduan`** | - | `app/Models/Pengaduan.php` & migration `create_pengaduans` | Tidak memiliki fungsi aplikasi. | **Kode Tidak Terpakai** (*Abandoned/Dead Code*). |

---

## F. Audit Alur Pelaporan (Lifecycle Aduan)

```mermaid
sequenceDiagram
    autonumber
    actor Warga as Warga Masyarakat
    participant Web as Antarmuka Web / Chatbot
    participant Controller as Laravel Controller
    participant DB as MySQL Database
    actor Petugas as Petugas Kelurahan

    alt Opsi A: Melalui Form Web (/laporan-cepat)
        Warga->>Web: Isi nama, telp, judul, kategori, deskripsi, lokasi, upload foto
        Web->>Controller: POST /laporan-cepat
        Controller->>Controller: Validasi input & Generate SAPA-XXXXXXXX
        Controller->>DB: INSERT INTO reports (status='baru')
        Controller-->>Web: Redirect dengan pesan sukses & Kode Tiket
        Web-->>Warga: Muncul SweetAlert menampilkan Kode Tiket
    else Opsi B: Melalui Percakapan SAPA AI
        Warga->>Web: Ketik "lapor" pada widget chat
        Web->>Controller: POST /api/chat (session_id)
        Controller->>Controller: Simpan state ke Cache (step 1 s.d. 7)
        Controller-->>Warga: Dialog bertahap (Nama -> Kategori -> Judul -> Isi -> Lokasi -> Telp -> Konfirmasi)
        Warga->>Web: Konfirmasi "Ya"
        Controller->>DB: INSERT INTO reports (status='baru', photo_path=NULL)
        Controller-->>Warga: Balasan Kode Tiket SAPA-XXXXXXXX
    end

    Note over Warga,DB: Laporan tersimpan di database dengan status 'baru'

    Petugas->>Web: Login pada /portal-petugas
    Web->>Controller: Autentikasi (is_staff=true)
    Petugas->>Controller: Buka /petugas/laporan
    Controller->>DB: SELECT * FROM reports ORDER BY created_at DESC
    Controller-->>Petugas: Tampilkan daftar kartu laporan warga
    
    Petugas->>Controller: Update status ('diproses'/'selesai') & catatan tindak lanjut
    Controller->>DB: UPDATE reports SET status=?, staff_note=?, handled_by=?
    
    Warga->>Web: Ketik "SAPA-XXXXXXXX" di chat SAPA AI
    Web->>Controller: POST /api/chat
    Controller->>DB: SELECT * FROM reports WHERE tracking_code = ?
    Controller-->>Warga: Menampilkan status terbaru & catatan petugas
```

### Evaluasi Integritas Alur:
1. **Penerbitan Kode Tiket:** Berhasil di kedua jalur. Menggunakan format `SAPA-` + 8 karakter acak `strtoupper(Str::random(8))`.
2. **Keterbatasan Jalur Chatbot:** Pelaporan via chatbot **tidak mendukung unggah foto**.
3. **Ketiadaan Riwayat Status:** Tidak ada entitas log status (`report_status_histories`). Saat status diperbarui dari `baru` menjadi `diproses` lalu `selesai`, tanggal saat laporan berada di status `diproses` hilang karena `updated_at` tertimpa tanggal saat `selesai`.

---

## G. Hasil Audit Backend dan Database

### 1. Audit Routing
- Seluruh 8 route fungsional didaftarkan di dalam `routes/web.php`:
  1. `GET /` -> `welcome` view
  2. `POST /api/chat` -> `ChatbotController@chat`
  3. `GET /laporan-cepat` -> `ReportController@create`
  4. `POST /laporan-cepat` -> `ReportController@store`
  5. `GET /portal-petugas` -> `StaffController@login`
  6. `POST /portal-petugas` -> `StaffController@authenticate`
  7. Route group prefix `petugas` dengan middleware `['auth', 'staff']`:
     - `GET /petugas/laporan` -> `StaffController@dashboard`
     - `GET /petugas/laporan/{report}/foto` -> `StaffController@photo`
     - `PATCH /petugas/laporan/{report}` -> `StaffController@update`
     - `POST /petugas/logout` -> `StaffController@logout`
- File `routes/api.php` hanya berisi default boilerplate route Laravel. Endpoint `/api/chat` beroperasi di bawah grup middleware `web`.

### 2. Audit Model & Relasi Database
- **`Report` Model:**
  - Properti `$fillable`: `['tracking_code', 'citizen_name', 'citizen_phone', 'citizen_email', 'title', 'category', 'description', 'location', 'photo_path', 'status', 'staff_note', 'handled_by']`.
  - Relasi: `handler(): BelongsTo` mengarah ke `User::class` melalui kunci `handled_by`.
- **`User` Model:**
  - Properti `$fillable`: `['name', 'email', 'password', 'is_staff']`.
  - Relasi balik (`hasMany(Report::class, 'handled_by')`) belum didefinisikan.
- **`Pengaduan` Model:**
  - Model kosong, tidak memiliki kolom dan relasi. Tidak pernah digunakan oleh controller mana pun.

### 3. Validasi Formulir
- Validasi pada `ReportController::store`:
  - `citizen_phone`: regex ketat `/^[0-9+() .-]+$/` dengan panjang maksimal 30 karakter.
  - `category`: validasi `in:Infrastruktur,Kebersihan,Keamanan,Layanan publik,Lainnya`.
  - `photo`: `mimes:jpg,jpeg,png,webp`, maksimal 5120 KB (5 MB).
  - Ketidakhadiran input email pada view `reports/create.blade.php` menyebabkan kolom `citizen_email` selalu bernilai `null` dari form web.

---

## H. Hasil Audit Keamanan (Vulnerability Assessment)

| Kategori Kerentanan | Tingkat Risiko | Status Temuan | Detail Teknis & Dampak |
|:---|:---:|:---:|:---|
| **API Credential Leakage** | **HIGH** | **Rentan** | Pada baris 166-168 berkas `welcome.blade.php`, variabel konfigurasi Langflow (`LANGFLOW_API_KEY`, `LANGFLOW_FLOW_ID`, dan `LANGFLOW_BASE_URL`) dituliskan secara gamblang dalam script JavaScript frontend sebagai fallback. Jika kunci API asli disalin ke file blade tersebut, kunci API LLM dapat dilihat oleh siapa pun melalui *Inspect Element / View Source*. |
| **Broken Access Control** | **LOW** | **Aman** | Route `/petugas/*` dilindungi dengan ganda: middleware `auth` dan middleware kustom `StaffOnly` yang memastikan `$request->user()?->is_staff` bernilai true. Pengguna luar dicegah dengan respons HTTP 403 Forbidden. |
| **SQL Injection (SQLi)** | **LOW** | **Aman** | Seluruh operasi query menggunakan Eloquent ORM berparameter (*prepared statements*). Pemanggilan `selectRaw` pada perhitungan status menggunakan string statis tanpa interpolasi input pengguna. |
| **Cross-Site Scripting (XSS)** | **LOW** | **Aman** | Blade template menggunakan kurung kurawal ganda `{{ }}` yang mengeksekusi `htmlspecialchars`. Script chat bot di sisi klien memiliki fungsi sanitasi `escHtml` dan replacer string yang memitigasi injeksi tag berbahaya. |
| **Cross-Site Request Forgery (CSRF)** | **LOW** | **Aman** | Seluruh form POST dan PATCH menyertakan directive `@csrf`. Endpoint `/api/chat` juga memvalidasi `X-CSRF-TOKEN` melalui meta tag dokumen. |
| **Unrestricted File Upload** | **LOW** | **Aman** | Validasi memverifikasi format gambar aktual (`image`, `mimes:jpg,jpeg,png,webp`) dan ukuran maksimum 5 MB. Penyimpanan menggunakan hashing nama acak di disk storage internal. |
| **Enumeration / Brute-Force Tiket** | **MEDIUM** | **Perlu Perhatian** | Endpoint chat tidak dilengkapi rate-limiting terdedikasi (`throttle`). Penyerang dapat membuat skrip otomatis untuk melakukan bruteforce format `SAPA-[A-Z0-9]{8}` guna mengintip identitas pelapor dan isi laporan warga lain. |

---

## I. Hasil Pengujian Fungsional (Black Box Testing)

| No. | Modul / Fitur | Skenario Pengujian | Input Data Uji | Hasil yang Diharapkan | Hasil Aktual | Status |
|:---:|:---|:---|:---|:---|:---|:---:|
| 1 | **Form Lapor Publik** | Mengirim laporan lengkap dengan nomor telepon valid & kategori | Nama: "Budi", Telp: "08123456789", Judul: "Jalan Rusak", Kat: "Infrastruktur", Lokasi: "RT 01" | Laporan tersimpan di database, tiket `SAPA-XXXXXXXX` terbit, muncul popup sukses | Data tervalidasi, tiket 8 karakter terbit, session success terkirim ke view | **Berhasil** |
| 2 | **Validasi Nomor Telepon** | Mengirim laporan dengan format telepon mengandung karakter huruf | Telp: "0812ABCD99" | Sistem menolak dengan pesan error validasi nomor telepon | Validasi regex `/^[0-9+() .-]+$/` gagal, redirect back dengan pesan error | **Berhasil** |
| 3 | **Validasi Kategori** | Mengirimkan kategori di luar opsi yang ditentukan | Kategori: "Keuangan" | Sistem menolak input yang tidak terdaftar | Validasi `in:...` menolak request, mengembalikan error pada field category | **Berhasil** |
| 4 | **Pengecekan Tiket Chatbot** | Mengetikkan format nomor tiket pada chat window | "Tolong cek SAPA-12345678" | Sistem mencari di DB via regex, menampilkan detail laporan jika ditemukan | Regex menangkap kode tiket, query `Report::where('tracking_code', ...)`, balasan format teks rapi | **Berhasil** |
| 5 | **Sapaan Lokal Chatbot** | Mengetikkan salam harian | "selamat pagi" | Sistem menjawab seketika melalui Fast-Path tanpa memanggil Langflow API | Ditangkap pada array `$quickGreetings`, membalas JSON dengan `source: local_fast_path` | **Berhasil** |
| 6 | **Pembatalan Alur Chatbot** | Mengetik "batal" saat proses tanya jawab aduan di chatbot | Input: "batal" pada langkah step 3 (judul) | Status percakapan dihapus dari cache, flow laporan berhenti | Method `handleReportStep` mendeteksi kata batal, mengeksekusi `Cache::forget()`, sesi direset | **Berhasil** |
| 7 | **Proteksi Dasbor Petugas** | Mengakses URL `/petugas/laporan` tanpa sesi login | GET `/petugas/laporan` (Unauthenticated) | Dialihkan ke halaman login petugas | Middleware `auth` mencegat dan me-redirect ke login URL | **Berhasil** |
| 8 | **Proteksi Pengguna Non-Staff** | Login menggunakan akun dengan nilai `is_staff = 0` | Email akun warga, password benar | Akses ditolak masuk ke portal petugas | `Auth::attempt` menyertakan kriteria `['is_staff' => true]`, login gagal | **Berhasil** |
| 9 | **Pembaruan Status Laporan** | Petugas mengubah status laporan menjadi 'diproses' dengan catatan | Status: "diproses", Catatan: "Petugas meluncur ke lokasi" | Status dan catatan tersimpan di database dengan `handled_by` terisi ID petugas | Controller memvalidasi input, model mengupdate kolom terkait dan menyematkan `Auth::id()` | **Berhasil** |
| 10 | **Tinjau Foto Bukti** | Petugas membuka tautan foto laporan yang valid | GET `/petugas/laporan/{id}/foto` | Sistem merespons dengan berkas citra asli | Method `photo()` mengecek eksistensi file di storage dan mengembalikan binary response | **Berhasil** |
| 11 | **Tautan "Pantau Laporan" Web** | Warga mengklik tautan kartu "Pantau Laporan" di beranda | Klik elemen kartu | Membuka antarmuka pencarian laporan warga | Kartu tidak memiliki atribut `href` dan bertuliskan "Segera hadir" | **Gagal (Belum Diimplementasi)** |

---

## J. Hasil Pengujian Integrasi Komponen

1. **Frontend ⟷ Backend Laravel:**  
   Integrasi Blade dengan Controller berjalan sangat baik. Pengiriman CSRF token melalui form POST dan header asynchronous JavaScript diimplementasikan dengan standar keamanan Laravel.
2. **Backend ⟷ Database MySQL:**  
   Skema tabel `reports` dan `users` terhubung dengan benar melalui relasi foreign key `handled_by` yang memiliki constraint `nullOnDelete`.
3. **Backend ⟷ Layanan Eksternal Langflow:**  
   Logika proxy di `ChatbotController` bertindak sebagai middleware cerdas. Request hanya diteruskan ke Langflow jika teks pengguna gagal dicocokkan oleh Fast-Path lokal. Namun, fallback direct fetch di sisi frontend perlu dinonaktifkan demi integritas keamanan kredensial.
4. **Sistem Sesi & Cache:**  
   Penggunaan Laravel Cache untuk mengelola *state machine* percakapan pelaporan multi-langkah berjalan stabil dengan batas waktu TTL 30 menit.

---

## K. Temuan Bug, Permasalahan, & Dead Code

1. **[Keamanan] Kredensial Langflow Terbuka di Sisi Klien:**  
   *File:* `resources/views/welcome.blade.php` (L166-L168 & L387-L421).  
   *Masalah:* Terdapat konfigurasi URL, Flow ID, dan API Key di dalam tag `<script>` browser serta fungsi `fetchDirectLangflow`. Jika diisi dengan kunci asli, kunci API dapat bocor ke publik.
2. **[Kerapian / Dead Code] Model dan Tabel `Pengaduan` Tidak Terpakai:**  
   *File:* `app/Models/Pengaduan.php` & `database/migrations/2026_09_26_143238_create_pengaduans_table.php`.  
   *Masalah:* Tabel `pengaduans` dan model `Pengaduan` tidak memiliki atribut, kolom, maupun relasi dan tidak pernah dipanggil di controller mana pun.
3. **[Fungsionalitas] Halaman Pelacakan Tiket Web Absen:**  
   *File:* `resources/views/welcome.blade.php` (L38).  
   *Masalah:* Warga yang tidak menggunakan chatbot tidak memiliki antarmuka grafis standar untuk memasukkan nomor tiket mereka di browser.
4. **[Audit Trail] Ketiadaan Riwayat Status Laporan:**  
   *File:* `app/Http/Controllers/StaffController.php` (L54-L64).  
   *Masalah:* Setiap pembaruan status menimpa data lama pada tabel `reports`. Tidak ada catatan kronologis (siapa yang mengubah, kapan diubah dari baru ke diproses, dan berapa lama penanganan per tahap).
5. **[Inkonsistensi UI] Input Email Hilang pada Tampilan Form:**  
   *File:* `resources/views/reports/create.blade.php`.  
   *Masalah:* Backend memvalidasi `citizen_email`, namun form HTML tidak menyediakan elemen `<input name="citizen_email">`.

---

## L. Evaluasi Kesesuaian Sistem dengan Tujuan Pengembangan

| Indikator Tujuan Pengembangan | Status Evaluasi | Analisis Kesesuaian Berdasarkan Kode |
|:---|:---:|:---|
| **1. Media pelaporan keluhan lingkungan masyarakat** | **Tercapai** | Sistem menyediakan saluran pelaporan dengan klasifikasi kategori lingkungan yang relevan (Infrastruktur, Kebersihan, Keamanan, Layanan publik). |
| **2. Mempermudah masyarakat menyampaikan laporan** | **Sangat Tercapai** | Pendekatan pelaporan tanpa registrasi akun (*zero-barrier*) sangat mempermudah warga. Ditambah adanya opsi pembuatan laporan interaktif via Chatbot. |
| **3. Mempermudah pengelola menerima dan memverifikasi laporan** | **Tercapai** | Dasbor petugas menyediakan tampilan ringkas dengan metrik status dan pratinjau foto lampiran. |
| **4. Membantu proses tindak lanjut laporan** | **Tercapai** | Petugas dapat mengubah status tahapan dan menyertakan catatan resmi yang dapat dilihat oleh warga. |
| **5. Memberikan informasi perkembangan laporan** | **Tercapai Sebagian** | Perkembangan laporan dapat dipantau warga secara seketika melalui chatbot menggunakan kode tiket, namun belum tersedia pada halaman web biasa. |
| **6. Menyediakan sistem yang mudah digunakan** | **Sangat Tercapai** | Antarmuka bersih, responsif (*mobile-friendly*), dan dilengkapi navigasi yang intuitif. |
| **7. Memiliki pengelolaan hak akses yang sesuai** | **Perlu Penyempurnaan** | Sistem hanya memisahkan publik dan petugas (`is_staff`). Belum ada peran hierarkis seperti Admin Kelurahan vs Petugas Lapangan RT/RW. |

---

## M. Rekomendasi Perbaikan Teknis & Konseptual

### 1. Perbaikan Prioritas Tinggi (Keamanan & Stabilitas):
- **Hapus Fallback Client-Side Langflow:** Hapus fungsi `fetchDirectLangflow` dan variabel `LANGFLOW_API_KEY` dari `welcome.blade.php`. Seluruh komunikasi AI wajib melalui controller proxy Laravel `/api/chat`.
- **Terapkan Rate Limiting:** Tambahkan middleware `throttle:60,1` pada endpoint chat di `routes/web.php` untuk mencegah serangan DoS dan enumerasi kode pelacakan.

### 2. Perbaikan Fungsional (Kelengkapan Sistem):
- **Implementasikan Halaman "Pantau Laporan" Web:** Buat controller dan view sederhana (misal `/pantau`) di mana warga dapat memasukkan kode tiket `SAPA-XXXXXXXX` untuk melihat linimasa perkembangan laporan tanpa harus membuka widget chatbot.
- **Tambahkan Tabel Riwayat Status (`report_logs`):** Buat tabel relasional untuk mencatat setiap transisi status (`report_id`, `status_from`, `status_to`, `changed_by`, `notes`, `created_at`). Ini sangat penting untuk mengukur SLA (*Service Level Agreement*) kecepatan respons kelurahan dalam penelitian jurnal.
- **Pembersihan Dead Code:** Hapus file model `Pengaduan.php` dan migrasi `create_pengaduans_table` agar repositori rapi dan tidak membingungkan peneliti atau pengembang lain.

---

## N. Kesimpulan Kesiapan Sistem & Kelayakan Ilmiah

Berdasarkan audit teknis berbasis kode, database, dan arsitektur:

1. **Kesiapan Uji Coba Pengguna (UAT):**  
   Sistem SAPA **siap untuk tahap Alpha Testing / pengujian laboratorium tertutup**. Alur utama warga melapor dan petugas menindaklanjuti berfungsi dengan baik dan solid.
2. **Kelayakan Objek Penelitian Jurnal Ilmiah:**  
   Sistem SAPA **SANGAT LAYAK** dijadikan objek penelitian dan studi kasus jurnal ilmiah. Fokus tema yang sangat kuat dan orisinal untuk diangkat meliputi:
   - *"Optimasi Biaya Token pada Integrasi LLM untuk Layanan Publik melalui Arsitektur Hybrid Fast-Path Caching"*
   - *"Implementasi Zero-Barrier Civic Reporting Berbasis Laravel dan Conversational AI pada Tata Kelola Wilayah Kelurahan"*
