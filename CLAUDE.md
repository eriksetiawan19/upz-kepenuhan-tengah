# UPZ Kepenuhan Tengah — Aturan Project

PRD: `docs/PRD.md`. UI dari template `fl/template` Demo 1, fondasi (helper, base-ajax, komponen form, RBAC) disalin dari `fl/hrm`.

## Stack & lingkungan
- Laravel 13, PHP 8.5, MariaDB (`fl_upz`), Spatie Permission, Yajra DataTables. Tanpa Vite/npm.
- Docker: container `php85`, mount `/var/www/html/fl/baznaz`. Akses `http://baznaz.test:8085` (butuh `127.0.0.1 baznaz.test` di /etc/hosts).
  ```bash
  docker exec -w /var/www/html/fl/baznaz php85 php artisan migrate --force
  docker exec -w /var/www/html/fl/baznaz php85 php artisan db:seed --class=PermissionGroupSeeder --force
  docker exec -w /var/www/html/fl/baznaz php85 php artisan test
  ```
- Penamaan **bahasa Indonesia** untuk istilah domain: tabel, model, controller, service, request, route (nama & URL), folder view, permission, guard, variabel.
  Contoh: `periode`, `KetentuanZakat`, `PetugasMasjidService`, `zakat_fitrah.periode.*`, `/u/petugas-masjid`. Nama tabel tunggal, jadi model wajib menulis `protected $table`.
  Tetap **bahasa Inggris**:
  - Nama method mengikuti standar Laravel (`index`, `store`, `update`, `destroy`, `datatable`, `create`, `open`, ...) beserta aksi route & permission (`.index`, `.view`, `.edit`). Pengecualian: relasi Eloquent & endpoint datatable/select2 memakai nama domainnya (`masjid()`, `ketentuan()`).
  - Akhiran class (`Controller`, `Service`, `Request`, `Factory`), helper, dan tabel bawaan Laravel/Spatie (`users`, `roles`, `permissions`).
  - Kolom umum: `name`, `username`, `phone`, `description`, `status`, `is_active`, `last_login_at`, `created_at`, ... Kolom khas domain berbahasa Indonesia (`takaran_beras`, `harga_per_kg`, `ketua_takmir`).
  Komentar kode & dokumen (PRD, file ini): Bahasa Indonesia.
- Aplikasi **hanya Bahasa Indonesia**: teks UI ditulis langsung di kode, tanpa `__()` / kunci terjemahan.

## Dua guard (wajib dipahami)
- `web` = pengurus UPZ (`users`, RBAC Spatie). Area `/u/*`, plus `/datatable/*` & `/select2/*`.
- `masjid` = petugas masjid (`petugas_masjid`, model `App\Models\PetugasMasjid`, **tanpa RBAC**). Satu masjid (`masjid`, data saja, bukan akun) punya banyak petugas. Area `/m/*`.
- **Satu halaman login** `/login` untuk kedua guard (`AuthService` mengenali jenis akun). Username wajib unik di `users` + `petugas_masjid`: pakai rule `App\Rules\UniqueUsername`.
- Semua route area masjid bernama `masjid.*` (didaftarkan di `routes/web.php`, isi di `routes/masjid/_masjid.php`).
  Modul pengurus yang mengelola masjid memakai nama lain (`master.masjid.*`), jangan diawali `masjid.`.
  `FunctionHelper::guard()` membaca nama route ini untuk menentukan guard request: layout (user di header, menu, logout, profil),
  `LogHelper` (pelaku log `user_id`, atau `petugas_masjid_id` + `masjid_id`), `PasswordRequest` (`current_password:<guard>`).
- Middleware per guard: `auth:masjid`, `active:masjid`, `guest:web,masjid` (halaman login). Guest selalu diarahkan ke `/login`.
- Data milik masjid selalu dibatasi ke masjid yang login (`auth('masjid')->user()->masjid_id`), jangan percaya id masjid dari request. `auth('masjid')->id()` = id **petugas**, bukan id masjid.
- Akun boleh dipakai bila `canSignIn()`: petugas aktif **dan** masjidnya aktif (dicek saat login & middleware `active`).
- `auth()->user()` / `@can` tanpa guard = guard `web`; di area masjid pakai `auth('masjid')` atau `FunctionHelper::authUser()`.

## Backend (wajib)
- Controller tipis: pengurus di `app/Http/Controllers/User/<Modul>/`, masjid di `app/Http/Controllers/Masjid/`. Decode id (`SecurityHelper::decodeOrFail`), panggil service, balas `ResponseHelper` + `ConstantsHelper::MSG_*`. Set `$module`, `$prefix`, `$title`.
- Logika & query di `app/Services/<Modul>/`, termasuk `datatable()`. Perubahan data + `LogHelper` di dalam `DB::transaction()`.
- Validasi di `app/Http/Requests/User/<Modul>/` (atau `Masjid/`); unique pakai `->ignore()` id hasil decode.
- Error domain: lempar `AppException(pesan, kodeHttp)`; dirender otomatis jadi JSON `{status:error}`.
- ID tidak pernah keluar mentah: `SecurityHelper::encode($id)` di datatable/URL. Id opsi select2 wajib deterministik `SecurityHelper::encode($id, false)`; `decode()` biasa menerima kedua format. Buang kolom FK/relasi dengan `->removeColumn()`.
- Route modul pengurus di `routes/user/<modul>.php` dengan middleware `permission:<prefix>.<aksi>`; datatable di `routes/datatable.php` (POST, nama `datatable.<module>.<route>`); select2 di `routes/select2.php` (GET). Route masjid di `routes/masjid/`.
- Permission baru: daftarkan di `PermissionGroupSeeder::groups()` (otomatis tersinkron ke Root), menu di `MenuHelper::definition()` (pengurus) atau `MenuHelper::masjidDefinition()` (masjid).
  `group_name`/`description` permission dan `heading`/`label` menu = teks Bahasa Indonesia yang langsung tampil.
- Status = boolean/string, bukan DB ENUM. FK ke `users`/`masjid`/`petugas_masjid` tidak pernah `cascadeOnDelete`. Master pakai `softDeletes()`.
- Uang: `decimal(15,0)`/integer rupiah, tampil `FunctionHelper::moneyFormatter()`. Beras: `decimal(10,2)` kg, tampil `FunctionHelper::numberFormatter()`.

## Teks (wajib)
- Teks UI, pesan response/exception, dan teks JavaScript ditulis langsung dalam Bahasa Indonesia. Jangan pakai `__()`, `trans()`, atau `@lang`.
- Pesan CRUD umum: `ConstantsHelper::MSG_*`. Pesan khusus: `throw new AppException('Role masih dipakai oleh user, tidak bisa dihapus.', 409)`.
- Satu-satunya file bahasa: `lang/id/validation.php` (dibaca validator Laravel). Nama field baru didaftarkan di bagian `attributes`, pesan khusus di `custom`.
- `$title` controller = judul halaman yang langsung tampil (`'Data User'`).
- Keterangan log aktivitas (`LogHelper`) ditulis dalam bahasa Inggris agar seragam & bisa dicari.

## Frontend (wajib)
- Halaman pakai `<x-app-layout :web="$web">` (kedua guard); plugin per halaman lewat `@push('css_plugin')` / `@push('js_plugin')`, script lewat `@push('script')`.
- Aset template di `public/assets/{css,js,plugins}` jangan diedit; tambahan aplikasi di `public/assets/app/` (warna brand di `theme.css`).
- Request data hanya lewat `public/assets/app/js/base-ajax.js`: `ajaxGetData`, `ajaxFormSubmit`, `ajaxPostData`, `ajaxDeleteData`, `initSimpleModalCrud` / `handleAdd|Edit|Delete`. Jangan `$.ajax`/`fetch` mentah.
- Tabel: `initAjaxDataTable` (template) + `generateDropdown(row.dropdown_item)`; dropdown server-side: `select2AjaxInit`. Id tabel wajib unik per halaman (`tabel_user`, `tabel_pelaporan`): pilihan kolom tersimpan di cookie per id tabel.
- Field form & filter tabel wajib pakai komponen `resources/views/components/form/` (dipanggil tanpa prefix folder, contoh pemakaian di komentar atas tiap file):
  `x-form-input`, `x-form-input-number`, `x-form-textarea`, `x-form-select`, `x-form-select2`, `x-form-select2-ajax`, `x-form-checkbox`, `x-form-radio`, `x-form-switch`, `x-form-date`, `x-form-phone`, `x-form-map` (Leaflet, perlu `@include('app.partials.map-assets')`), `x-form-group`.
  Prop umum: `name`, `id` (default dari name), `label`, `required`, `help`, `value`, `size="sm|lg"`, `bare` (tanpa wadah, untuk filter toolbar), `wrapperClass`.
  Halaman daftar (tabel) tanpa judul/subjudul kartu: `.card-body` berisi baris tombol (`#btn_add` + `<button class="btn btn-light btn-sm" id="datatable_columns"><i class="ph ph-columns"></i>Kolom</button>` = `columnToggleTarget`) lalu `.row g-3` filter. Contoh: halaman User. Wadah `#form_group_{id}` + `.invalid-feedback` dipakai base-ajax untuk error 422.
- Modal CRUD: `x-modal-form`. Kartu ganti password: `@include('app.partials.change-password', ['action' => ...])`.
- Contoh lengkap CRUD: modul Role & User (`resources/views/app/user/pengguna/`). Halaman masjid di `resources/views/app/masjid/`.

## Verifikasi sebelum selesai
1. `php -l` file yang diubah, `php artisan route:list --except-vendor`.
2. `migrate` + seed permission bila ada perubahan skema/permission.
3. `php artisan test` (feature test untuk aturan bisnis, hak akses per guard).
