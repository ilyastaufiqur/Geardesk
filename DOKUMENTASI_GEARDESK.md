# GearDesk — Sistem Helpdesk Ticketing Terintegrasi QR Code Aset IT

Dokumentasi lengkap aplikasi web internal **GearDesk** (dibangun dengan **CodeIgniter 4.7.x**, **PHP 8.2–8.5**, **MySQL/MariaDB**, dan **Bootstrap 5**).

---

## 1. Fungsi & Tujuan Aplikasi

**GearDesk** adalah aplikasi web monolitik untuk mengelola pelaporan gangguan IT, permintaan dukungan teknis, penugasan teknisi, pengukuran SLA (*Service Level Agreement*), inventaris aset IT berbasis QR Code, dan rekam jejak perbaikan aset dalam satu sistem terpusat.

### Manfaat Utama
- **Kanal Pelaporan Resmi:** Menggantikan pelaporan informal (chat/telepon) dengan nomor tiket unik yang dapat dilacak.
- **Identifikasi Aset Cepat via QR Code:** Karyawan cukup memindai QR Code pada perangkat IT menggunakan kamera browser (`html5-qrcode`) atau memilih/mengetik kode aset manual.
- **Penugasan Transparan & Anti Double-Claim:** Satu tiket hanya memiliki satu PIC (*Person in Charge*) aktif pada satu waktu dengan penguncian transaksi database (`FOR UPDATE` + unique virtual index).
- **Pengukuran SLA Konsisten:** Menghitung *Response SLA* dan *Resolution SLA* secara terpisah berdasarkan jam kerja efektif, jam istirahat, hari libur nasional, *Pending pause*, dan *policy snapshot*.
- **Riwayat Perawatan Aset & Audit Trail:** Tiket berstatus *Resolved* otomatis masuk ke histori perbaikan aset, dan seluruh perubahan penting tercatat di `activity_logs`.

### Ruang Lingkup MVP (Tidak Termasuk di Versi Ini)
Sesuai PRD v1.0, fitur berikut sengaja berada di luar ruang lingkup MVP (kandidat V2/Future): integrasi Email/WhatsApp, approval penggantian aset, eskalasi otomatis, multi-teknisi per tiket, knowledge base/FAQ, survei kepuasan, depresiasi aset, AI, monitoring jaringan, aplikasi mobile native, stok spare-part, ERP/LDAP.

---

## 2. Spesifikasi Teknologi

| Komponen | Teknologi |
|---|---|
| Backend Framework | CodeIgniter `^4.7` (`autoRoute = false`), PHP `8.2–8.5` (teruji pada PHP `8.4.28`) |
| Database | MySQL / MariaDB (`InnoDB`, `utf8mb4_general_ci`, Foreign Keys & Indexes) |
| Frontend | Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, Tom Select `2.3.1`, Plus Jakarta Sans |
| QR Code | Server-side SVG (`chillerlan/php-qrcode` `^6.0`), Browser scanner (`html5-qrcode`) |
| Ekspor Laporan | `.xlsx` (`phpoffice/phpspreadsheet` `^5.12`), `.pdf` (`dompdf/dompdf` `^3.1`) |
| Automated Testing | PHPUnit `^10.5.16` |

---

## 3. Cara Menjalankan Aplikasi

### A. Prasyarat
- XAMPP (Apache + MySQL/MariaDB + PHP 8.2+) atau web server setara dengan ekstensi PHP `mysqli`, `intl`, `mbstring`, `gd`, `fileinfo`, `zip`.
- Composer (jika menginstal ulang dependensi `vendor/`).

### B. Konfigurasi Database & Environment
1. Pastikan modul **Apache** dan **MySQL** di XAMPP dalam keadaan **Running**.
2. Pastikan file `.env` di root proyek (`c:\xampp\htdocs\geardesk\.env`) mengarah ke database yang benar:
   ```ini
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost/geardesk/public/'

   database.default.hostname = localhost
   database.default.database = geardesk
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   database.default.port = 3306
   ```
   *(Catatan: Untuk menjalankan `php spark serve`, ubah atau sesuaikan `app.baseURL` ke `http://localhost:8080/`.)*

### C. Instalasi Baru (Fresh Database)
Jika menjalankan di database kosong baru:
```powershell
composer install
php spark migrate
php spark db:seed DatabaseSeeder
```
`DatabaseSeeder` menjalankan `InitialSystemSeeder` yang menyiapkan:
- 3 Role (`admin`, `technician`, `employee`) beserta 8 Permission
- 4 Kategori Tiket default (`HW`, `SW`, `NET`, `NON-AST`)
- Pengaturan SLA default (`sla_break_window = 12:00-13:00`, `sla_at_risk_threshold_pct = 25`, `sla_pause_scope = resolution_only`, `business_calendar_scope = global`)
- Akun Administrator awal (`admin@geardesk.local` / `Admin@12345`)

### D. Mengakses Aplikasi di Browser
- **Via XAMPP Apache:** Buka [http://localhost/geardesk/public/login](http://localhost/geardesk/public/login)
- **Via Built-in Server CLI:** Jalankan `php spark serve`, lalu buka `http://localhost:8080/login`

### E. Perintah CLI Penting (`spark`)
| Perintah | Fungsi |
|---|---|
| `php spark tickets:autoclose` | Menutup otomatis tiket `Resolved` yang melewati batas konfirmasi 2 hari kerja secara idempoten. |
| `php spark loadtest:seed` | Menghasilkan dataset uji performa (default: 1.500 aset dan 5.000 tiket). |
| `php vendor/bin/phpunit` | Menjalankan seluruh automated test suite (memerlukan database test `geardesk_test` / konfigurasi di `phpunit.dist.xml`). |

---

## 4. Daftar Akun, Username/Email & Password

### A. Akun Aktif pada Database Lokal (`geardesk`)

#### 1. Role: **Technician** (Siap Uji)
| Nama | Email (Username Login) | Password |
|---|---|---|
| Budi Santoso | `budi.santoso@geardesk.local` | `Password@123` |
| Rina Wijaya | `rina.wijaya@geardesk.local` | `Password@123` |
| Teknisi IT | `teknisi@geardesk.local` | *(sesuai password yang dibuat sebelumnya)* |
| Saya Teknisi | `saya@teknisi.com` | *(sesuai password yang dibuat sebelumnya)* |

#### 2. Role: **Employee** (Siap Uji)
| Nama | Email (Username Login) | Password |
|---|---|---|
| Agus Pratama | `agus.pratama@geardesk.local` | `Password@123` |
| Dewi Lestari | `dewi.lestari@geardesk.local` | `Password@123` |
| Hendra Kusuma | `hendra.kusuma@geardesk.local` | `Password@123` |
| Siti Rahma | `siti.rahma@geardesk.local` | `Password@123` |
| Karyawan Uji | `karyawan@geardesk.local` | *(sesuai password yang dibuat sebelumnya)* |

#### 3. Role: **Admin**
| Nama | Email (Username Login) | Password |
|---|---|---|
| Ilyas Taufiqur Rahman | `admin@geardesk.com` | *(sesuai password yang Anda tetapkan saat pembuatan akun)* |

### B. Akun Default Fresh Install (`InitialSystemSeeder`)
Jika melakukan instalasi baru dengan `php spark db:seed DatabaseSeeder`:
- **Email:** `admin@geardesk.local`
- **Password:** `Admin@12345`

### C. Daftar Kode Aset Dummy untuk Uji Scan QR
- `AST-IT-00001` (ThinkPad T14 Gen 4)
- `AST-IT-001` (Laptop Operasional IT)
- `AST-IT-00002` s.d. `AST-IT-00010` (Printer, Desktop, Monitor, Access Point, Switch, UPS, Proyektor, Laptop, Multifunction)

---

## 5. Peran, Hak Akses (RBAC) & Matriks Fitur

Semua pemeriksaan izin dilakukan di server melalui `AuthFilter`, `RoleFilter`, `PermissionFilter`, serta validasi di *Service Layer*.

| Fitur / Aksi | Admin | Technician | Employee |
|---|:---:|:---:|:---:|
| Kelola User, Organisasi, Lokasi, Kategori, Aset, QR, SLA | Ya | Tidak | Tidak |
| Lihat Audit Log & Data Arsip + Pulihkan (*Restore*) | Ya | Tidak | Tidak |
| Lihat Seluruh Antrean Tiket | Ya | Ya | Tidak (hanya milik sendiri) |
| Buat Tiket (QR / Manual) | Ya *(termasuk atas nama user lain)* | Ya | Ya |
| Assign PIC ke Teknisi | Ya | Transfer PIC | Tidak |
| Self-Assign (*Ambil Tiket*) | Tidak | Ya | Tidak |
| Ubah Prioritas (Alasan Wajib) | Ya | Ya | Tidak |
| Pending / Resume (Alasan Wajib untuk Pending) | Monitoring saja | Ya (hanya PIC aktif) | Tidak |
| Resolve (Diagnosis, Tindakan, Solusi Wajib) | **Tidak** | Ya (hanya PIC aktif) | Tidak |
| Konfirmasi Selesai / Reopen (maks 1x dalam 2 hari kerja) | Tidak | Tidak | Ya (hanya tiket sendiri) |
| Laporan & Ekspor XLSX/PDF | Seluruh laporan | Tiket & performa sendiri | Riwayat tiket sendiri |

---

## 6. Penjelasan Lengkap Setiap Fitur & Menu

### 6.1 Autentikasi & Keamanan (`/login`, `/logout`)
- Login menggunakan **Email** dan **Password** (`password_verify()`).
- Dilengkapi tombol **show/hide password** (ikon mata) di halaman login maupun modal tambah/edit user.
- Setelah login sukses, **Session ID diregenerasi** (`$session->regenerate(true)`) untuk mencegah *session fixation*, dan seluruh halaman dilindungi filter `auth` serta `csrf` global.
- Tab browser menampilkan ikon logo **GearDesk** (`public/favicon.svg` & `public/favicon.ico`).

### 6.2 Scan QR Code Aset (`/scan`, `/scan/{kode_aset}`)
- QR Code hanya berisi URL `/scan/{kode_aset}` (tanpa data sensitif atau token autentikasi).
- Jika pengguna belum login saat memindai QR, `intended_url` yang sudah disanitasi (anti *open redirect*) disimpan di session, diarahkan ke `/login`, lalu otomatis dikembalikan ke `/scan/{kode_aset}` setelah login.
- Mendukung pemindaian kamera browser via **`html5-qrcode`** serta fallback **input kode aset manual**.
- endpoint lookup dilindungi *rate limiter* (maks. 60 permintaan/menit per user+IP).
- Aset berstatus `inactive`, `maintenance`, atau `disposed` tidak dapat dibuatkan tiket baru melalui QR.

### 6.3 Ticketing & Lifecycle (`/tickets`, `/tickets/create`, `/tickets/{id}`)
1. **Buat Tiket (`/tickets/create`):**
   - Mendukung pembuatan tiket dari hasil scan QR maupun manual.
   - Field **Aset Terkait** memakai *searchable dropdown* (Tom Select) dengan opsi eksplisit `-- Gangguan Non-Aset (Tidak Terkait Perangkat) --`. Jika memilih aset, lokasi otomatis di-snapshot dari ruangan aset; jika non-aset, pelapor memilih ruangan & detail lokasi.
   - Admin dapat memilih **Atas Nama Pelapor** untuk membuat tiket mewakili karyawan.
   - Mendukung unggah **maksimal 3 foto** (maks. **2 MB/foto**, format `JPG/JPEG/PNG/WEBP` yang diverifikasi MIME-nya di server dan disimpan di folder non-public `writable/uploads/tickets/`).
2. **Alur Status Tiket:**
   - `Open`: Tiket baru masuk antrean (`current_assignee_id = null`, prioritas awal `medium`).
   - `In Progress`: Saat Admin melakukan *Assign* atau Teknisi melakukan *Self-Assign* (**Ambil Tiket**).
   - `Pending`: PIC aktif menjeda penanganan dengan alasan wajib (*Resolution SLA* di-pause). Klik **Resume** untuk melanjutkan sisa SLA.
   - `Resolved`: PIC aktif wajib mengisi **Diagnosis**, **Tindakan**, dan **Solusi**. Setiap penyelesaian tersimpan sebagai episode baru pada `ticket_resolutions` (tidak menimpa episode sebelumnya).
   - `Closed`: Employee mengklik **Konfirmasi Selesai** atau otomatis ditutup oleh `php spark tickets:autoclose` setelah melewati 2 hari kerja efektif (`confirmation_deadline_at`).
   - `Reopen`: Employee dapat membuka kembali tiket `Resolved` **maksimal 1 kali** sebelum `confirmation_deadline_at` berakhir dengan alasan wajib; sisa SLA dilanjutkan (bukan reset penuh).

### 6.4 Aturan SLA (`/admin/sla` & `SlaCalculatorService`)
- **Response SLA** & **Resolution SLA** dihitung terpisah.
- **Target Default:**
  - `Critical / Urgent`: Response 30 menit | Resolution 240 menit (4 jam kerja)
  - `High`: Response 60 menit (1 jam kerja) | Resolution 480 menit (8 jam kerja)
  - `Medium`: Response 120 menit (2 jam kerja) | Resolution 960 menit (16 jam kerja)
  - `Low`: Response 240 menit (4 jam kerja) | Resolution 1.440 menit (24 jam kerja)
- **Kalender Kerja Final (keputusan `OQ-01`–`OQ-05`):**
  - Hari kerja: Senin–Jumat `08.00–17.00` (8 jam kerja efektif/hari), istirahat `12.00–13.00` (`OQ-01`).
  - Ambang status *At Risk*: sisa waktu `<= 25%` (`OQ-02`).
  - Pending hanya menjeda *Resolution SLA*, *Response SLA* tetap berjalan (`OQ-03`).
  - Hari libur nasional dikelola manual oleh Admin di `/admin/sla` (`OQ-04`) dan berlaku global organisasi (`OQ-05`).
- **Snapshot & Perubahan Prioritas:** Setiap tiket menyimpan salinan kebijakan (`policy_snapshot`) saat dibuat. Jika prioritas diubah, deadline dihitung ulang dari `target baru - waktu aktif yang sudah terpakai`.
- **Manajemen Jam Kerja:** Admin dapat mengubah target kebijakan SLA, jam kerja/istirahat harian (`business_hours`), serta menambah/menghapus hari libur nasional (`business_holidays`).

### 6.5 Notifikasi In-App (`/notifications`)
- Notifikasi otomatis dikirim untuk tiket baru, assignment/transfer, komentar baru, perubahan status/prioritas, resolved, reopen, dan auto-close.
- Mendukung tandai baca per notifikasi maupun tandai baca semua.

### 6.6 Dashboard, Laporan & Ekspor (`/dashboard`, `/reports`)
- **Dashboard per Role:** Ringkasan tiket, status SLA (*On Track*, *At Risk*, *Breached*, *Met*), tren bulanan, dan daftar aset bermasalah sesuai hak akses role.
- **4 Tab Laporan:**
  1. *Ticket Report* (filter tanggal, status, prioritas, kategori, teknisi, gedung, ruangan)
  2. *Technician Performance* (jumlah ditangani, resolved, overdue, rata-rata response/resolution, SLA compliance %)
  3. *Asset Report* (inventaris, total tiket per aset, indikasi gangguan berulang, rekomendasi penggantian)
  4. *Audit Report* (filter tanggal, aktor, kata kunci aksi, entitas)
- **Ekspor Asli:** Menghasilkan file `.xlsx` (**PhpSpreadsheet**) dan `.pdf` (**Dompdf**, A4 landscape) yang mengikuti filter dan hak akses tampilan layar.

### 6.7 Master Organisasi, Lokasi, Kategori, Aset & User
- **Organisasi & Kategori (`/admin/organization`):** CRUD & arsip untuk **Departemen**, **Gedung**, **Lantai**, **Ruangan**, **Kategori Aset**, dan **Kategori Tiket** (departemen independen dari lokasi fisik).
- **Master Aset (`/admin/assets`):** CRUD & arsip aset, pindah ruangan (tercatat di `asset_location_histories`), cetak/unduh label QR SVG (`/admin/assets/{id}/qr-label`, `/qr-download`), dan **Riwayat Perbaikan Aset** otomatis dari tiket `Resolved`/`Closed`.
- **Manajemen User (`/admin/users`):** CRUD user, ubah role, aktif/nonaktifkan akun (langsung menghentikan sesi aktif via `AuthFilter`), dan arsip akun.

### 6.8 Audit Log (`/admin/audit-logs`) & Data Arsip (`/admin/archives`)
- **Audit Log:** Menampilkan hingga 200 catatan aktivitas terbaru (*immutable*, tidak bisa diubah/dihapus dari UI) dengan filter tanggal, aktor, entitas, aksi, dan pencarian bebas.
- **Data Arsip:** Menampilkan seluruh data terarsip (`deleted_at IS NOT NULL`) dari 8 entitas master (Aset, User, Departemen, Gedung, Lantai, Ruangan, Kategori Aset, Kategori Tiket) lengkap dengan tombol **Pulihkan (*Restore*)** yang tercatat di Audit Log.

---

## 7. Struktur Direktori Utama

```text
geardesk/
├── app/
│   ├── Commands/           # AutoCloseTickets.php, SeedLoadTestData.php
│   ├── Config/             # Routes.php, Routing.php, Filters.php, Cookie.php
│   ├── Controllers/        # Auth, Dashboard, Scan, Ticket, Attachment, Notification, Report
│   │   └── Admin/          # Asset, Archive, AuditLog, Organization, QrLabel, Sla, User
│   ├── Database/
│   │   ├── Migrations/     # 9 file migrasi skema & constraint
│   │   └── Seeds/          # DatabaseSeeder, InitialSystemSeeder
│   ├── Filters/            # AuthFilter, RoleFilter, PermissionFilter
│   ├── Models/             # 20+ Model entitas
│   ├── Services/           # TicketService, AssignmentService, SlaCalculatorService,
│   │                       # QrCodeService, AssetHistoryService, NotificationService,
│   │                       # ReportService, AuditLogService
│   └── Views/              # Layout & halaman Bootstrap 5
├── public/                 # index.php, favicon.svg, favicon.ico
├── tests/                  # Feature & Unit tests (PHPUnit)
└── writable/uploads/tickets/  # Penyimpanan lampiran foto non-public
```

---

## 8. Checklist Persiapan Deployment Produksi

Saat memindahkan aplikasi ke server produksi (HTTPS):
1. Ubah `CI_ENVIRONMENT = production` di `.env` dan sesuaikan `app.baseURL` ke domain HTTPS produksi.
2. Aktifkan **PHP OPcache** (`opcache.enable=1`) di konfigurasi PHP server.
3. Ubah `public bool $secure = true;` pada `app/Config/Cookie.php`.
4. Pastikan folder `writable/` memiliki izin tulis yang sesuai dan tidak dapat diakses langsung dari web.
5. Pasang cron / Task Scheduler untuk menjalankan `php spark tickets:autoclose` secara berkala (misalnya setiap 15–30 menit).
