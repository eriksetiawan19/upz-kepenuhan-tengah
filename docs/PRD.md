# PRD — Aplikasi Rekap Zakat UPZ Kelurahan Kepenuhan Tengah

| | |
|---|---|
| Status | v0.2 — Fase 1 selesai; Fase 2 berjalan (Masjid & Petugas Masjid selesai, Periode & Jenis penerimaan belum) |
| Tanggal | 22 Desember 2026 (diperbarui 26 Desember 2026) |
| Lokasi project | `projects/fl/baznaz` |
| Repository | `github.com/eriksetiawan19/upz-kepenuhan-tengah` |
| Template UI | `projects/fl/template` — **Demo 1** (sidebar terang), versi yang sudah diintegrasikan & diperbaiki di `projects/fl/hrm` |
| Acuan arsitektur | `projects/fl/hrm` (helper, base-ajax, komponen form, RBAC, log aktivitas) |
| Stack | Laravel 13, PHP 8.5, MariaDB (`fl_upz`), Spatie Permission, Yajra DataTables, Leaflet 1.9.4 (peta, aset lokal), tanpa Vite/npm |
| URL lokal | `http://baznaz.test:8085` (vhost `*.test` → `fl/<nama>/public` di container `php85`) |

---

## 1. Ringkasan

UPZ (Unit Pengumpul Zakat) Kelurahan Kepenuhan Tengah menghimpun zakat dari masjid-masjid di wilayah kelurahan. Setiap masjid mengumpulkan zakat dari jamaahnya (terutama zakat fitrah saat Ramadan), lalu melaporkan **rekap penerimaan** ke UPZ. Saat ini rekap dikumpulkan manual (kertas/pesan), sehingga UPZ sulit memantau masjid mana yang sudah melapor dan menghitung total kelurahan.

Aplikasi ini menjadi tempat **masjid menginput rekap penerimaan zakat** dan **pengurus UPZ memantau, memverifikasi, dan membuat laporan**. Ada dua jenis akun dengan satu halaman login:

| Guard | Pengguna | Hak akses |
|---|---|---|
| `web` | Pengurus UPZ (ketua, sekretaris, bendahara, operator) | **RBAC**: role & permission diatur dari aplikasi |
| `mosque` | Petugas masjid (satu masjid bisa punya beberapa akun petugas) | Tetap: hanya mengelola rekap milik masjidnya sendiri |

Fase 1 membangun **fondasi**: integrasi template, login kedua guard, RBAC (role, permission, user), log aktivitas, profil, dan dashboard kosong. Fase 2 dimulai dengan modul Masjid & Petugas Masjid; modul zakat menyusul (bagian 8).

## 2. Tujuan & Non-Tujuan

### Tujuan produk
1. Masjid bisa menginput rekap penerimaan zakat sendiri, kapan saja, dari HP maupun komputer.
2. UPZ melihat secara langsung masjid mana yang sudah/belum melapor pada setiap periode.
3. Total penerimaan kelurahan (uang & beras) terhitung otomatis, tanpa rekap ulang manual.
4. Laporan siap cetak/ekspor untuk dilaporkan ke BAZNAS Kabupaten.
5. Setiap perubahan data tercatat (siapa, kapan, apa) untuk akuntabilitas.

### Tujuan Fase 1
1. Project berjalan di Docker (`php85` + `mariadb`) dengan database `fl_upz`.
2. Aset template Demo 1 terpasang di `public/assets` tanpa build tool.
3. Layout Blade (`x-app-layout`, `x-auth-layout`) yang dipakai kedua guard; menu sidebar per guard, dan untuk guard `web` disaring sesuai permission.
4. Satu halaman login (`/login`) untuk pengurus UPZ dan petugas masjid, dengan remember me, lockout percobaan gagal, logout.
5. RBAC guard `web`: kelola Role, matriks Hak Akses per role, kelola User (role, status aktif, reset password).
6. Log aktivitas (insert/update/delete/login/logout) untuk kedua guard, dan halaman untuk melihatnya.
7. Dashboard kosong (kartu sambutan) dan halaman profil/ganti password untuk kedua guard.

### Non-Tujuan (seluruh produk, kecuali diputuskan lain)
- Pembayaran zakat online oleh muzakki (aplikasi hanya untuk rekap oleh masjid & UPZ).
- Akun untuk muzakki/mustahik.
- Integrasi otomatis ke SIMBA BAZNAS (laporan cukup diekspor).
- Multi-bahasa: aplikasi **hanya Bahasa Indonesia**.

## 3. Pengguna & Peran

### 3.1 Guard `web` (pengurus UPZ)
| Role awal | Untuk | Hak akses awal |
|---|---|---|
| **Root** | Pengembang / super admin | Semua permission, tidak bisa diedit atau dihapus, tidak terlihat oleh non-Root |
| **Admin UPZ** | Ketua / sekretaris UPZ | Kelola masjid & petugasnya, user, role & hak akses, log aktivitas semua user (fase berikutnya: periode, verifikasi, laporan) |
| **Operator** | Bendahara / petugas input | Dashboard & log aktivitas sendiri (fase berikutnya: input/koreksi rekap, laporan) |

Role dan hak aksesnya bisa diubah dari halaman Role & Hak Akses; role baru bisa dibuat sesuai kebutuhan.

### 3.2 Guard `mosque` (masjid)
- Satu masjid bisa punya beberapa petugas; tiap petugas punya akun sendiri, login dengan **username** (unik di antara semua petugas dan pengurus) + password.
- Petugas hanya bisa login bila akunnya aktif **dan** masjidnya aktif.
- Akun dikelola oleh pengurus UPZ di halaman Petugas Masjid (5.9), atau oleh sesama petugas di masjid yang sama (5.10). Seeder hanya membuat satu akun contoh.
- Tidak memakai RBAC: semua petugas punya hak yang sama, dan datanya dibatasi ke masjidnya sendiri.

## 4. Arsitektur

Mengikuti `projects/fl/hrm`. Aturan lengkap ada di `CLAUDE.md`. Ringkasnya:

- **Backend:** controller tipis → service (`app/Services/<Modul>`) → response `ResponseHelper` (`{status, message, data}`). Validasi di FormRequest. Perubahan data + `LogHelper` di dalam `DB::transaction()`. ID tidak pernah keluar mentah (`SecurityHelper::encode`).
- **Frontend:** halaman Blade + helper JS template (`initAjaxDataTable`, `select2AjaxInit`) + `public/assets/app/js/base-ajax.js` (`ajaxFormSubmit`, `initSimpleModalCrud`, dst.). Form wajib memakai komponen `resources/views/components/form`.
- **Dua guard dalam satu layout:** guard ditentukan dari nama route (`FunctionHelper::guard()`: `mosque.*` → `mosque`, selain itu `web`). Layout memakainya untuk user yang tampil di header, menu (`MenuHelper::appMenu()`), dan tujuan logout/profil. Karena itu modul pengurus yang mengelola masjid bernama `master.mosque.*`.

### 4.1 Struktur URL
| Bagian | Guard | Prefix URL | Prefix nama route |
|---|---|---|---|
| Login (pengurus & petugas masjid) | tamu | `/login` | `login`, `auth` |
| Aplikasi pengurus | `web` | `/u/...` | `dashboard.`, `profile.`, `master.`, `user_management.` |
| Datatable / select2 | `web` | `/datatable/...`, `/select2/...` | `datatable.`, `select2.` |
| Aplikasi masjid | `mosque` | `/m/...` | `mosque.` |

## 5. Kebutuhan Fungsional — yang sudah dibangun

Bagian 5.1–5.7 = Fase 1, 5.8–5.10 = Fase 2.

### 5.1 Login (`/login`)
- Username atau email (petugas masjid: username saja) + password, opsi "Ingat saya".
- 5 kali gagal berturut-turut → terkunci 60 detik (per username + IP); sisa percobaan ditampilkan saat tinggal ≤ 2.
- User nonaktif tidak bisa login; user yang dinonaktifkan saat sedang login otomatis dikeluarkan pada request berikutnya.
- Waktu & IP login terakhir disimpan, login/logout dicatat di log aktivitas.

### 5.2 Login petugas masjid (`/login`)
- Halaman login sama dengan pengurus; sistem mengenali jenis akun dari username lalu membuka dashboard yang sesuai. `/m/login` dialihkan ke `/login`.
- Username unik di antara pengurus dan petugas masjid. Lockout sama dengan 5.1.
- Petugas nonaktif, atau petugas dari masjid nonaktif, ditolak dan dikeluarkan bila dinonaktifkan saat login.
- Login/logout dicatat di log aktivitas (kolom `mosque_staff_id` dan `mosque_id`).
- Satu browser hanya untuk satu akun: logout dulu untuk berganti dari pengurus ke petugas.

### 5.3 Role & Hak Akses (`/u/role`)
- Daftar role (DataTable): nama, jumlah permission, jumlah user.
- Tambah/edit/hapus role. Role yang masih dipakai user tidak bisa dihapus. Role Root statis.
- Halaman Hak Akses: matriks checkbox per grup permission, pilih semua per grup.

### 5.4 User (`/u/user`)
- Daftar user dengan filter role & status, cari, atur kolom.
- Tambah/edit user: nama, username (unik di antara pengurus & petugas masjid), email (opsional), password (saat tambah), role (bisa lebih dari satu), status aktif.
- Reset password, hapus (soft delete). User tidak bisa menghapus/menonaktifkan dirinya sendiri; non-Root tidak bisa melihat/mengubah user Root.

### 5.5 Log Aktivitas (`/u/activity-log`)
- Daftar log: waktu, pelaku (pengurus, atau petugas beserta nama masjidnya), aksi, keterangan, perangkat/browser/IP; detail perubahan (lama → baru).
- `activity_log.view` hanya log milik sendiri; `activity_log.view_all` semua user dan petugas masjid.

### 5.6 Profil
- Pengurus (`/u/profile`): ubah nama & email, ganti password (username hanya diubah administrator).
- Petugas masjid (`/m/profile`, dari menu user di header): lihat data akun, ganti password sendiri. Profil masjid tampil di dashboard.

### 5.7 Dashboard
- Pengurus (`/u/dashboard`): kartu sambutan.
- Masjid (`/m/dashboard`): profil masjid petugas yang login (nama, alamat, RT/RW, ketua takmir, no. HP, jumlah petugas) dan lokasinya di peta; hanya dilihat.
- Isi statistik keduanya menyusul di Fase 4.

### 5.8 Masjid (`/u/mosque`)
- Daftar masjid dengan filter status, cari, atur kolom, dan jumlah petugas; aksi "Petugas Masjid" membuka daftar petugas masjid itu.
- Tambah/edit: nama (unik di antara masjid yang belum dihapus), alamat, RT/RW, ketua takmir, no. HP, lokasi di peta, status aktif.
- Lokasi opsional: klik peta / geser penanda, atau tempel koordinat dari Google Maps. Latitude & longitude harus terisi keduanya atau kosong keduanya.
- Masjid dinonaktifkan → semua petugasnya tidak bisa login dan dikeluarkan pada request berikutnya.
- Hapus (soft delete) ditolak selama masjid masih punya petugas.
- Peta Sebaran Masjid (`/u/mosque/map`, izin `mosque.view`): penanda semua masjid yang punya lokasi, masjid nonaktif lebih pudar; klik penanda untuk alamat, ketua takmir, dan jumlah petugas.

### 5.9 Petugas Masjid (`/u/mosque-staff`)
- Daftar petugas dengan filter masjid & status, cari, atur kolom; petugas aktif dari masjid nonaktif diberi tanda "Masjid nonaktif".
- Tambah/edit: masjid, nama, username (unik di antara pengurus & petugas), no. HP, password (saat tambah), status aktif. Petugas bisa dipindah ke masjid lain.
- Reset password, hapus (soft delete).

### 5.10 Petugas Masjid (`/m/staff`)
- Petugas melihat dan mengelola akun petugas di masjidnya sendiri: tambah, edit, nonaktifkan, reset password, hapus. Data masjid lain tidak bisa dibuka.
- Masjid selalu diambil dari petugas yang login; memindahkan petugas ke masjid lain hanya oleh pengurus UPZ.
- Petugas tidak bisa menonaktifkan, menghapus, atau me-reset password akunnya sendiri (ganti password lewat Profil Saya).

## 6. Permission (guard `web`)

Didaftarkan di `PermissionGroupSeeder::groups()`, otomatis tersinkron ke Root.

| Grup | Permission |
|---|---|
| Masjid | `mosque.view`, `mosque.create`, `mosque.edit`, `mosque.delete` |
| Petugas Masjid | `mosque_staff.view`, `mosque_staff.create`, `mosque_staff.edit`, `mosque_staff.delete`, `mosque_staff.reset_password` |
| Role & Hak Akses | `role.view`, `role.create`, `role.edit`, `role.delete`, `role.permission` |
| User | `user.view`, `user.create`, `user.edit`, `user.delete`, `user.reset_password` |
| Log Aktivitas | `activity_log.view`, `activity_log.view_all` |

Rencana fase berikutnya: `period.*`, `zakat_type.*`, `recap.view|edit|verify`, `report.view|export`.

## 7. Data

| Tabel | Isi |
|---|---|
| `users` | Pengurus UPZ: name, username (unik), email (opsional, unik), password, is_active, last_login_at/ip, soft delete |
| `roles`, `permissions`, `model_has_*`, `role_has_permissions` | Spatie Permission (guard `web`); `permissions` ditambah `group_name`, `group_order`, `order`, `description` |
| `mosques` | Data masjid: name, address, rt_rw, latitude & longitude (opsional), chairman_name (ketua/takmir), phone, is_active, soft delete |
| `mosque_staff` | Akun petugas masjid: mosque_id, name, username (unik, juga terhadap `users`), password, phone, is_active, last_login_at/ip, remember_token, soft delete |
| `activity_logs` | user_id **atau** mosque_staff_id + mosque_id, action, description, data (JSON), platform/device/browser/ip |

## 8. Rencana Modul Zakat (Fase 2–4)

Bagian ini adalah rancangan awal yang perlu dikonfirmasi (lihat bagian 11).

### 8.1 Master (Fase 2)
- **Masjid** (`mosque.*`) — selesai, lihat 5.8.
- **Petugas Masjid** (`mosque_staff.*`) — selesai, lihat 5.9.
- **Periode** (`period.*`): mis. "Ramadan 1448 H / 2027". Tanggal buka–tutup input, status (draf/dibuka/ditutup). Hanya satu periode dibuka pada satu waktu.
- **Jenis penerimaan** (`zakat_type.*`): Zakat Fitrah (beras), Zakat Fitrah (uang), Zakat Mal, Infak/Sedekah, Fidyah (beras/uang). Satuan: Rp, kg, atau liter.
- **Nilai zakat fitrah per jiwa** per periode (mis. 2,5 kg beras atau Rp sesuai SK BAZNAS Kabupaten), sebagai acuan dan untuk cek kewajaran.

### 8.2 Rekap penerimaan (Fase 3)
- Masjid mengisi satu rekap per periode: jumlah muzakki (KK), jumlah jiwa, lalu nominal per jenis penerimaan (uang dalam Rp, beras dalam kg/liter), catatan, dan lampiran foto/scan bukti (opsional).
- Alur status: **Draf** → **Diajukan** (masjid) → **Diverifikasi** (UPZ) atau **Dikembalikan** dengan catatan → masjid memperbaiki dan mengajukan ulang. Rekap yang sudah diverifikasi terkunci.
- Pengurus dengan `recap.edit` bisa menginput/mengoreksi rekap atas nama masjid (tercatat di log).

### 8.3 Laporan & dashboard (Fase 4)
- Dashboard UPZ: jumlah masjid sudah/belum melapor, total uang & beras per jenis, grafik per masjid.
- Dashboard masjid: status rekap periode aktif, riwayat rekap.
- Laporan rekap per periode: tabel per masjid dengan total, cetak dan ekspor Excel/PDF.

## 9. Kebutuhan Non-Fungsional
- **Bahasa:** UI hanya Bahasa Indonesia; teks ditulis langsung di kode, tanpa kunci terjemahan.
- **Responsif:** nyaman dipakai dari HP (pengurus masjid umumnya input lewat HP).
- **Keamanan:** password di-hash, ID terenkripsi di URL/payload, CSRF, lockout login, halaman tidak disimpan di cache browser setelah logout.
- **Koneksi:** gambar peta diambil dari server OpenStreetMap (butuh internet, untuk pemakaian ringan); bagian lain aplikasi tidak bergantung padanya.
- **Akuntabilitas:** semua perubahan data tercatat di log aktivitas.
- **Angka:** uang tanpa desimal (format Rp 1.500.000), beras dengan dua desimal (kg).

## 10. Kriteria Penerimaan Fase 1
- [x] `php artisan migrate --seed` membuat role Root/Admin UPZ/Operator, user `root`, dan satu masjid contoh beserta akun petugasnya.
- [x] Root bisa login di `/login`, membuka User, Role & Hak Akses, Log Aktivitas.
- [x] Akun petugas masjid bisa login di `/login` dan melihat dashboard & profil masjid; tidak bisa membuka `/u/...`.
- [x] User pengurus tidak bisa membuka `/m/...` tanpa login sebagai petugas masjid.
- [x] Menu sidebar pengurus hanya menampilkan halaman yang diizinkan permission-nya.
- [x] Lockout setelah 5 kali gagal, untuk kedua jenis akun.
- [x] Login/logout kedua guard tercatat di log aktivitas.
- [x] `php artisan test` hijau.

## 11. Keputusan Terbuka
1. **Rincian jenis penerimaan:** apakah daftar di 8.1 sudah sesuai format laporan BAZNAS Kabupaten Rokan Hulu? Apakah zakat fitrah beras dicatat dalam kg atau liter?
2. **Tingkat detail input:** cukup rekap total per masjid, atau masjid juga perlu menginput daftar muzakki (nama KK, jumlah jiwa, nominal)?
3. **Penyaluran:** apakah pencatatan penyaluran ke mustahik (dan hak amil) masuk lingkup aplikasi?
4. **Periode:** hanya Ramadan (zakat fitrah), atau juga rekap bulanan untuk zakat mal/infak sepanjang tahun?
5. **Verifikasi:** siapa yang memverifikasi rekap (satu orang/role tertentu), dan apakah rekap yang sudah diverifikasi masih boleh dibuka kembali?

## 12. Cara Menjalankan

```bash
# dari host
docker exec -w /var/www/html/fl/baznaz php85 php artisan migrate --seed --force
docker exec -w /var/www/html/fl/baznaz php85 php artisan test
# akses: http://baznaz.test:8085  (tambahkan "127.0.0.1 baznaz.test" di /etc/hosts bila belum)
```

Akun awal (ganti password setelah login pertama):

| Halaman | Username | Password |
|---|---|---|
| `/login` | `root` | `password` (atau nilai `ROOT_PASSWORD` di `.env`) |
| `/login` (petugas masjid) | `masjid-contoh` | `password` (atau nilai `MOSQUE_SAMPLE_PASSWORD` di `.env`) |
