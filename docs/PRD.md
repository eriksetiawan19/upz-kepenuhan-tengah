# PRD — Aplikasi Rekap Zakat UPZ Kelurahan Kepenuhan Tengah

| | |
|---|---|
| Status | v0.2 — Fase 1 selesai; Fase 2 berjalan (Masjid, Petugas Masjid & Periode selesai); Fase 3 selesai (Pelaporan & Pembagian Asnaf) |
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
| `masjid` | Petugas masjid (satu masjid bisa punya beberapa akun petugas) | Tetap: hanya mengelola rekap milik masjidnya sendiri |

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
| **Admin UPZ** | Ketua / sekretaris UPZ | Kelola masjid & petugasnya, periode, user, role & hak akses, log aktivitas semua user (fase berikutnya: verifikasi, laporan) |
| **Operator** | Bendahara / petugas input | Dashboard & log aktivitas sendiri (fase berikutnya: input/koreksi rekap, laporan) |

Role dan hak aksesnya bisa diubah dari halaman Role & Hak Akses; role baru bisa dibuat sesuai kebutuhan.

### 3.2 Guard `masjid` (masjid)
- Satu masjid bisa punya beberapa petugas; tiap petugas punya akun sendiri, login dengan **username** (unik di antara semua petugas dan pengurus) + password.
- Petugas hanya bisa login bila akunnya aktif **dan** masjidnya aktif.
- Akun dikelola oleh pengurus UPZ di halaman Petugas Masjid (5.9), atau oleh sesama petugas di masjid yang sama (5.10). Seeder hanya membuat satu akun contoh.
- Tidak memakai RBAC: semua petugas punya hak yang sama, dan datanya dibatasi ke masjidnya sendiri.

## 4. Arsitektur

Mengikuti `projects/fl/hrm`. Aturan lengkap ada di `CLAUDE.md`. Ringkasnya:

- **Backend:** controller tipis → service (`app/Services/<Modul>`) → response `ResponseHelper` (`{status, message, data}`). Validasi di FormRequest. Perubahan data + `LogHelper` di dalam `DB::transaction()`. ID tidak pernah keluar mentah (`SecurityHelper::encode`).
- **Frontend:** halaman Blade + helper JS template (`initAjaxDataTable`, `select2AjaxInit`) + `public/assets/app/js/base-ajax.js` (`ajaxFormSubmit`, `initSimpleModalCrud`, dst.). Form wajib memakai komponen `resources/views/components/form`.
- **Dua guard dalam satu layout:** guard ditentukan dari nama route (`FunctionHelper::guard()`: `masjid.*` → `masjid`, selain itu `web`). Layout memakainya untuk user yang tampil di header, menu (`MenuHelper::appMenu()`), dan tujuan logout/profil. Karena itu modul pengurus yang mengelola masjid bernama `master.masjid.*`.

### 4.1 Struktur URL
| Bagian | Guard | Prefix URL | Prefix nama route |
|---|---|---|---|
| Login (pengurus & petugas masjid) | tamu | `/login` | `login`, `auth` |
| Aplikasi pengurus | `web` | `/u/...` | `dashboard.`, `profil.`, `master.`, `zakat_fitrah.`, `pengguna.` |
| Datatable / select2 | `web` | `/datatable/...`, `/select2/...` | `datatable.`, `select2.` |
| Aplikasi masjid | `masjid` | `/m/...` | `masjid.` |

## 5. Kebutuhan Fungsional — yang sudah dibangun

Bagian 5.1–5.7 = Fase 1, 5.8–5.11 = Fase 2.

### 5.1 Login (`/login`)
- Username atau email (petugas masjid: username saja) + password, opsi "Ingat saya".
- 5 kali gagal berturut-turut → terkunci 60 detik (per username + IP); sisa percobaan ditampilkan saat tinggal ≤ 2.
- User nonaktif tidak bisa login; user yang dinonaktifkan saat sedang login otomatis dikeluarkan pada request berikutnya.
- Waktu & IP login terakhir disimpan, login/logout dicatat di log aktivitas.

### 5.2 Login petugas masjid (`/login`)
- Halaman login sama dengan pengurus; sistem mengenali jenis akun dari username lalu membuka dashboard yang sesuai. `/m/login` dialihkan ke `/login`.
- Username unik di antara pengurus dan petugas masjid. Lockout sama dengan 5.1.
- Petugas nonaktif, atau petugas dari masjid nonaktif, ditolak dan dikeluarkan bila dinonaktifkan saat login.
- Login/logout dicatat di log aktivitas (kolom `petugas_masjid_id` dan `masjid_id`).
- Satu browser hanya untuk satu akun: logout dulu untuk berganti dari pengurus ke petugas.

### 5.3 Role & Hak Akses (`/u/role`)
- Daftar role (DataTable): nama, jumlah permission, jumlah user.
- Tambah/edit/hapus role. Role yang masih dipakai user tidak bisa dihapus. Role Root statis.
- Halaman Hak Akses: matriks checkbox per grup permission, pilih semua per grup.

### 5.4 User (`/u/user`)
- Daftar user dengan filter role & status, cari, atur kolom.
- Tambah/edit user: nama, username (unik di antara pengurus & petugas masjid), email (opsional), password (saat tambah), role (bisa lebih dari satu), status aktif.
- Reset password, hapus (soft delete). User tidak bisa menghapus/menonaktifkan dirinya sendiri; non-Root tidak bisa melihat/mengubah user Root.

### 5.5 Log Aktivitas (`/u/log-aktivitas`)
- Daftar log: waktu, pelaku (pengurus, atau petugas beserta nama masjidnya), aksi, keterangan, perangkat/browser/IP; detail perubahan (lama → baru).
- `log_aktivitas.view` hanya log milik sendiri; `log_aktivitas.view_all` semua user dan petugas masjid.

### 5.6 Profil
- Pengurus (`/u/profil`): ubah nama & email, ganti password (username hanya diubah administrator).
- Petugas masjid (`/m/profil`, dari menu user di header): lihat data akun, ganti password sendiri. Profil masjid tampil di dashboard.

### 5.7 Dashboard
- Pengurus (`/u/dashboard`): kartu sambutan.
- Masjid (`/m/dashboard`): profil masjid petugas yang login (nama, alamat, RT/RW, ketua takmir, no. HP, jumlah petugas) dan lokasinya di peta; hanya dilihat.
- Isi statistik keduanya menyusul di Fase 4.

### 5.8 Masjid (`/u/masjid`)
- Daftar masjid dengan filter status, cari, atur kolom, dan jumlah petugas; aksi "Petugas Masjid" membuka daftar petugas masjid itu.
- Tambah/edit: nama (unik di antara masjid yang belum dihapus), alamat, RT/RW, ketua takmir, no. HP, lokasi di peta, status aktif.
- Lokasi opsional: klik peta / geser penanda, atau tempel koordinat dari Google Maps. Latitude & longitude harus terisi keduanya atau kosong keduanya.
- Masjid dinonaktifkan → semua petugasnya tidak bisa login dan dikeluarkan pada request berikutnya.
- Hapus (soft delete) ditolak selama masjid masih punya petugas atau pernah punya laporan.
- Peta Sebaran Masjid (`/u/masjid/map`, izin `masjid.view`): penanda semua masjid yang punya lokasi, masjid nonaktif lebih pudar; klik penanda untuk alamat, ketua takmir, dan jumlah petugas.

### 5.9 Petugas Masjid (`/u/petugas-masjid`)
- Daftar petugas dengan filter masjid & status, cari, atur kolom; petugas aktif dari masjid nonaktif diberi tanda "Masjid nonaktif".
- Tambah/edit: masjid, nama, username (unik di antara pengurus & petugas), no. HP, password (saat tambah), status aktif. Petugas bisa dipindah ke masjid lain.
- Reset password, hapus (soft delete).

### 5.10 Petugas Masjid (`/m/petugas`)
- Petugas melihat dan mengelola akun petugas di masjidnya sendiri: tambah, edit, nonaktifkan, reset password, hapus. Data masjid lain tidak bisa dibuka.
- Masjid selalu diambil dari petugas yang login; memindahkan petugas ke masjid lain hanya oleh pengurus UPZ.
- Petugas tidak bisa menonaktifkan, menghapus, atau me-reset password akunnya sendiri (ganti password lewat Profil Saya).

### 5.11 Periode Zakat Fitrah (`/u/periode`)
- Satu menu **Periode** (masjid: **Periode Zakat**, `/m/periode`) berisi kartu per periode: status, tanggal, jumlah laporan, dan harga. Klik kartu membuka halaman periode itu dengan tab **Zakat** (5.12) dan **Asnaf** (5.13). Pelaporan dan pembagian tidak punya menu sendiri.
- Kartu terlihat bila punya salah satu izin `periode.view`, `pelaporan.view`, atau `pembagian.view`; tambah/edit/hapus tetap mengikuti `periode.*`. Masjid hanya melihat jumlah laporannya sendiri dan periode yang sudah dibuka.
- Satu periode = satu Ramadan, dibuat pengurus UPZ setahun sekali. Masjid tidak menginput periode.
- Isi: tahun Hijriah (dipilih; satu tahun hanya satu periode, unik di antara periode yang belum dihapus), tanggal buka & tutup input, takaran beras per jiwa (kg, default 2,5), dan harga padi per gantang (Rp).
- Ketentuan zakat: daftar di dalam periode (minimal satu), masing-masing nama (tidak boleh sama dalam satu periode), keterangan (opsional), dan harga beras per kg (Rp). Harga per jiwa tidak diinput: harga per kg × takaran beras per jiwa, dibulatkan ke rupiah.
- Nama periode tidak diinput, dibentuk dari tahun Hijriah: "Ramadan 1448 H / 2027".
- Form tambah terisi otomatis dari periode terakhir: tahun +1 serta salinan harga dan ketentuan zakatnya (periode lama tidak ikut berubah). Tanggal diisi manual.
- Status: **Belum Dibuka** → **Dibuka** → **Ditutup**, otomatis dari tanggal hari ini terhadap tanggal buka & tutup (keduanya termasuk), tidak disimpan. Rentang tanggal antar periode tidak boleh bertumpuk, jadi hanya satu periode dibuka pada satu waktu.
- Periode yang ditutup terkunci; untuk koreksi, buka kembali dengan memperpanjang tanggal tutup. Menutup lebih awal = memajukan tanggal tutup. Tanggal buka & tutup harus tetap mencakup tanggal semua laporan yang sudah ada di periode itu. Hanya periode yang belum dibuka dan belum punya laporan yang bisa dihapus (soft delete).
- Harga dan takaran tidak bisa diubah setelah ada laporan yang diverifikasi; ketentuan yang sudah dipakai laporan tidak bisa dihapus.

### 5.12 Pelaporan Zakat (`/m/pelaporan`, `/u/pelaporan`)
- Tambah dan edit memakai halaman sendiri (`/create`, `/{id}/edit`), bukan modal.
- Satu masjid boleh beberapa kali melapor dalam satu periode. Nomor tahap otomatis per masjid per periode. Isinya **penerimaan baru saja**, bukan kumulatif.
- Isi: tanggal laporan (sejak periode dibuka s.d. hari ini), **Zakat Fitrah** (jiwa LK & PR per ketentuan, dipisah yang dibayar uang dan beras; keduanya dinilai dengan harga ketentuan itu), **Zakat Mal** (padi: orang & gantang; tijarah, perhiasan, ternak, dll.: orang & nominal), catatan. Subtotal fitrah dan mal selalu ditampilkan terpisah. Minimal satu terisi.
- Nilai rupiah tidak disimpan, dihitung dari harga periodenya. Total nilai dirinci menjadi uang tunai (fitrah uang + zakat mal), beras (perkiraan kg = jiwa × takaran), dan padi (gantang), karena beras & padi diserahkan sebagai barang.
- Alur status: **Draf** → **Diajukan** → **Diverifikasi**, atau **Dikembalikan** dengan catatan → diperbaiki dan diajukan ulang.
- Tampilan dibuat untuk pengguna awam/lanjut usia. Di area masjid, dashboard menampilkan "Yang perlu dikerjakan" dengan satu tombol per langkah, status memakai bahasa sehari-hari (Belum Dikirim, Sedang Diperiksa UPZ, Diterima UPZ, Perlu Diperbaiki), dan aksi berikutnya (Kirim ke UPZ / Perbaiki) tampil sebagai tombol di tabel.
- Pengurus: dashboard dan tab Asnaf menampilkan langkah kerja (periksa laporan → lengkapi jumlah penerima → tetapkan pembagian) sesuai izinnya. Laporan yang perlu diperiksa berada paling atas; tombol **Periksa** membuka rincian dengan pilihan **Terima** (= verifikasi) atau **Kembalikan**. Tombol penetapan nonaktif selama masih ada syarat yang belum terpenuhi.
- Label status bagi pengurus: Belum Dikirim, Perlu Diperiksa, Diterima, Dikembalikan.
- Di form masjid tombol utamanya **Kirim ke UPZ** (simpan sekaligus ajukan, dengan konfirmasi); **Simpan Dulu** menyimpan draf.
- Petugas masjid mengisi, mengedit, mengajukan, dan menghapus laporan masjidnya sendiri selama berstatus draf/dikembalikan.
- Pengurus melihat laporan semua masjid, memverifikasi/mengembalikan, mengoreksi yang diajukan/dikembalikan, dan menginput atas nama masjid (langsung berstatus diajukan). Laporan terverifikasi terkunci; bila keliru, kembalikan dulu.
- Mengisi, mengedit, dan mengajukan hanya bisa saat periode dibuka; verifikasi tetap bisa setelah periode ditutup.
- Ringkasan di atas tabel (zakat fitrah, zakat mal, total nilai, terverifikasi) mengikuti periode yang dibuka serta filter status dan pencarian masjid.
- Penerimaan langsung di UPZ Kelurahan dicatat dengan mendaftarkannya sebagai pos di data Masjid.

### 5.13 Pembagian Asnaf (`/u/pembagian`, `/m/pembagian`)
- Daftar asnaf diatur per periode: nama, persentase dari total zakat fitrah, persentase dari total zakat mal, dan persentase voucher. Asnaf bisa ditambah, diubah, atau dihapus (selama belum ada jumlah penerimanya). Total persentase per sumber maksimal 100%.
- Isi awal menyalin periode sebelumnya; bila belum ada, memakai lembar rekapitulasi 1447 H: fakir 30% fitrah + 15% mal, miskin 70% + 49%, amil 8% mal, sabilillah 8% mal. Sisa 20% zakat mal tampil sebagai "Sisa di UPZ".
- Masjid mengisi **jumlah orang** per asnaf selama periode dibuka (bukan daftar nama). Pengurus bisa mengisi/mengoreksi untuk masjid mana pun.
- Pengingat selama pembagian belum ditetapkan: tab Zakat masjid memberi tahu bila jumlah penerimanya belum diisi (saat periode dibuka), dan tab Asnaf pengurus mencantumkan masjid yang belum mengisi. Hanya pengingat, tidak menghalangi penetapan.
- Dana asnaf dihitung dari laporan **terverifikasi** semua masjid, dibagi rata ke seluruh penerimanya, dibulatkan ke bawah ke rupiah. Nilai rupiah tidak disimpan.
- Bagian tunai dibayar masjid dari penerimaannya; bagian voucher diberikan UPZ. Disetor ke UPZ = penerimaan masjid − tunai yang dibayar masjid; bila minus, UPZ yang menambah.
- **Tetapkan Pembagian** mengunci persentase, jumlah penerima, dan laporan terverifikasi, lalu hasilnya terlihat masjid. Ditolak bila belum ada laporan terverifikasi, masih ada laporan berstatus diajukan, atau ada asnaf berdana tanpa penerima. Penetapan bisa dibatalkan.

## 6. Permission (guard `web`)

Didaftarkan di `PermissionGroupSeeder::groups()`, otomatis tersinkron ke Root.

| Grup | Permission |
|---|---|
| Masjid | `masjid.view`, `masjid.create`, `masjid.edit`, `masjid.delete` |
| Petugas Masjid | `petugas_masjid.view`, `petugas_masjid.create`, `petugas_masjid.edit`, `petugas_masjid.delete`, `petugas_masjid.reset_password` |
| Periode | `periode.view`, `periode.create`, `periode.edit`, `periode.delete` |
| Pelaporan Zakat | `pelaporan.view`, `pelaporan.create`, `pelaporan.edit`, `pelaporan.delete`, `pelaporan.verify` (termasuk mengembalikan) |
| Pembagian Asnaf | `pembagian.view`, `pembagian.edit`, `pembagian.finalize` (termasuk membatalkan) |
| Role & Hak Akses | `role.view`, `role.create`, `role.edit`, `role.delete`, `role.permission` |
| User | `user.view`, `user.create`, `user.edit`, `user.delete`, `user.reset_password` |
| Log Aktivitas | `log_aktivitas.view`, `log_aktivitas.view_all` |

Rencana fase berikutnya: `laporan.view|export`.

## 7. Data

| Tabel | Isi |
|---|---|
| `users` | Pengurus UPZ: name, username (unik), email (opsional, unik), password, is_active, last_login_at/ip, soft delete |
| `roles`, `permissions`, `model_has_*`, `role_has_permissions` | Spatie Permission (guard `web`); `permissions` ditambah `group_name`, `group_order`, `order`, `description` |
| `masjid` | Data masjid: name, alamat, rt_rw, latitude & longitude (opsional), ketua_takmir (ketua/takmir), phone, is_active, soft delete |
| `petugas_masjid` | Akun petugas masjid: masjid_id, name, username (unik, juga terhadap `users`), password, phone, is_active, last_login_at/ip, remember_token, soft delete |
| `periode` | Periode zakat fitrah: tahun_hijriah, tanggal_buka, tanggal_tutup, takaran_beras (kg, default 2,5), harga_padi (Rp, 0 = belum diisi), pembagian_ditetapkan_at, soft delete; status dihitung dari tanggal |
| `ketentuan_zakat` | Ketentuan zakat per periode: periode_id, name, description (opsional), harga_per_kg (Rp; harga per jiwa dihitung, tidak disimpan) |
| `pelaporan` | Laporan masjid: periode_id, masjid_id, tahap, tanggal, padi_orang/gantang, mal_orang/nominal, catatan, status (`draft`/`submitted`/`verified`/`returned`), catatan_verifikasi, diajukan_at, diverifikasi_at/oleh, soft delete |
| `pelaporan_fitrah` | Jiwa fitrah per ketentuan: pelaporan_id, ketentuan_zakat_id, jiwa_lk/pr (dibayar uang), beras_lk/pr (dibayar beras) |
| `asnaf` | Asnaf per periode: periode_id, name, persen_fitrah, persen_mal, persen_voucher |
| `mustahik` | Jumlah penerima: asnaf_id, masjid_id, jumlah |
| `log_aktivitas` | user_id **atau** petugas_masjid_id + masjid_id, action, description, data (JSON), platform/device/browser/ip |

## 8. Rencana Modul Zakat (Fase 2–4)

Bagian ini adalah rancangan awal yang perlu dikonfirmasi (lihat bagian 11).

### 8.1 Master (Fase 2)
- **Masjid** (`masjid.*`) — selesai, lihat 5.8.
- **Petugas Masjid** (`petugas_masjid.*`) — selesai, lihat 5.9.
- Jenis penerimaan tidak dibuat sebagai master: isian laporan mengikuti lembar rekapitulasi UPZ 1447 H, lihat 5.12.

### 8.2 Zakat Fitrah: Periode (Fase 2)
- **Periode** (`periode.*`), termasuk takaran beras & ketentuan zakat per periode — selesai, lihat 5.11.
- Modul sendiri (menu **Penerimaan Zakat**, route `zakat_fitrah.*`), bukan data master.

### 8.3 Pelaporan & rekapitulasi (Fase 3)
- **Pelaporan** (`pelaporan.*`) — selesai, lihat 5.12.
- **Pembagian asnaf** (`pembagian.*`), termasuk rekapitulasi per masjid — selesai, lihat 5.13.

### 8.4 Laporan & dashboard (Fase 4)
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
1. **Arti tahap:** diasumsikan setiap laporan berisi penerimaan baru saja (bukan kumulatif); perlu dipastikan ke pengurus UPZ.
2. **Tingkat detail input:** cukup rekap total per masjid, atau masjid juga perlu menginput daftar muzakki (nama KK, jumlah jiwa, nominal)?
3. **Penyaluran:** hitungan jatah per asnaf sudah ada (5.13). Belum diputuskan: peruntukan sisa 20% zakat mal (BAZNAS atau asnaf lain), porsi tunai/voucher fakir & miskin (judul lembar 1447 H menulis 60/40, hitungannya 100% voucher), dan apakah penyerahan ke tiap orang perlu dicatat.
4. **Periode:** diputuskan hanya Ramadan (zakat fitrah), lihat 5.11. Rekap di luar Ramadan untuk zakat mal/infak belum masuk lingkup.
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
| `/login` (petugas masjid) | `masjid-contoh` | `password` (atau nilai `MASJID_SAMPLE_PASSWORD` di `.env`) |
