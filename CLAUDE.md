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
- Penamaan **bahasa Inggris**: file, folder, class, namespace, variabel (PHP & JS), id elemen, kolom DB, route, permission, guard.
  Komentar kode & dokumen (PRD, file ini): Bahasa Indonesia.
- Aplikasi **hanya Bahasa Indonesia**, tetapi teks UI tidak ditulis langsung di kode: pakai kunci terjemahan di `lang/id`.

## Dua guard (wajib dipahami)
- `web` = pengurus UPZ (`users`, RBAC Spatie). Area `/u/*`, plus `/datatable/*` & `/select2/*`.
- `mosque` = petugas masjid (`mosque_staff`, model `App\Models\MosqueStaff`, **tanpa RBAC**). Satu masjid (`mosques`, data saja, bukan akun) punya banyak petugas. Area `/mosque/*`.
- **Satu halaman login** `/login` untuk kedua guard (`AuthService` mengenali jenis akun). Username wajib unik di `users` + `mosque_staff`: pakai rule `App\Rules\UniqueUsername`.
- Semua route area masjid bernama `mosque.*` (didaftarkan di `routes/web.php`, isi di `routes/mosque/_mosque.php`).
  Modul pengurus yang mengelola masjid memakai nama lain (`master.mosque.*`), jangan diawali `mosque.`.
  `FunctionHelper::guard()` membaca nama route ini untuk menentukan guard request: layout (user di header, menu, logout, profil),
  `LogHelper` (pelaku log `user_id`, atau `mosque_staff_id` + `mosque_id`), `PasswordRequest` (`current_password:<guard>`).
- Middleware per guard: `auth:mosque`, `active:mosque`, `guest:web,mosque` (halaman login). Guest selalu diarahkan ke `/login`.
- Data milik masjid selalu dibatasi ke masjid yang login (`auth('mosque')->user()->mosque_id`), jangan percaya id masjid dari request. `auth('mosque')->id()` = id **petugas**, bukan id masjid.
- Akun boleh dipakai bila `canSignIn()`: petugas aktif **dan** masjidnya aktif (dicek saat login & middleware `active`).
- `auth()->user()` / `@can` tanpa guard = guard `web`; di area masjid pakai `auth('mosque')` atau `FunctionHelper::authUser()`.

## Backend (wajib)
- Controller tipis: pengurus di `app/Http/Controllers/User/<Modul>/`, masjid di `app/Http/Controllers/Mosque/`. Decode id (`SecurityHelper::decodeOrFail`), panggil service, balas `ResponseHelper` + `ConstantsHelper::MSG_*`. Set `$module`, `$prefix`, `$title`.
- Logika & query di `app/Services/<Modul>/`, termasuk `datatable()`. Perubahan data + `LogHelper` di dalam `DB::transaction()`.
- Validasi di `app/Http/Requests/User/<Modul>/` (atau `Mosque/`); unique pakai `->ignore()` id hasil decode.
- Error domain: lempar `AppException(pesan, kodeHttp)`; dirender otomatis jadi JSON `{status:error}`.
- ID tidak pernah keluar mentah: `SecurityHelper::encode($id)` di datatable/URL. Id opsi select2 wajib deterministik `SecurityHelper::encode($id, false)`; `decode()` biasa menerima kedua format. Buang kolom FK/relasi dengan `->removeColumn()`.
- Route modul pengurus di `routes/user/<modul>.php` dengan middleware `permission:<prefix>.<aksi>`; datatable di `routes/datatable.php` (POST, nama `datatable.<module>.<route>`); select2 di `routes/select2.php` (GET). Route masjid di `routes/mosque/`.
- Permission baru: daftarkan di `PermissionGroupSeeder::groups()` (otomatis tersinkron ke Root), menu di `MenuHelper::definition()` (pengurus) atau `MenuHelper::mosqueDefinition()` (masjid).
  `group_name`/`description` permission dan `heading`/`label` menu = teks Inggris yang jadi kunci terjemahan (`lang/id/permission.php`, `lang/id/app.php`).
- Status = boolean/string, bukan DB ENUM. FK ke `users`/`mosques`/`mosque_staff` tidak pernah `cascadeOnDelete`. Master pakai `softDeletes()`.
- Uang: `decimal(15,0)`/integer rupiah, tampil `FunctionHelper::moneyFormatter()`. Beras: `decimal(10,2)` kg, tampil `FunctionHelper::numberFormatter()`.

## Teks & terjemahan (wajib)
- `lang/id/app.php` teks UI, kunci = teks Inggris: `__('app.Add User')`, `__('app.Minimum :count characters', ['count' => 8])`.
- `lang/id/message.php` pesan response/exception: `ConstantsHelper::MSG_*`, `throw new AppException(__('message.role.in_use'), 409)`.
- `lang/id/permission.php` grup & deskripsi permission; `lang/id/validation.php` bagian `attributes` (nama field) & `custom`.
- `lang/id/js.php` teks JavaScript: `__('Delete data?')` di base-ajax/script halaman (`window.APP_LANG`).
- `LocalizationTest` memastikan setiap `__('app.X')` di kode dan setiap permission punya terjemahan.
- `$title` controller = kunci (`'app.Users'`), diterjemahkan layout; jangan `__()` di constructor.
- Keterangan log aktivitas (`LogHelper`) ditulis dalam bahasa Inggris agar seragam & bisa dicari.

## Frontend (wajib)
- Halaman pakai `<x-app-layout :web="$web">` (kedua guard); plugin per halaman lewat `@push('css_plugin')` / `@push('js_plugin')`, script lewat `@push('script')`.
- Aset template di `public/assets/{css,js,plugins}` jangan diedit; tambahan aplikasi di `public/assets/app/` (warna brand di `theme.css`).
- Request data hanya lewat `public/assets/app/js/base-ajax.js`: `ajaxGetData`, `ajaxFormSubmit`, `ajaxPostData`, `ajaxDeleteData`, `initSimpleModalCrud` / `handleAdd|Edit|Delete`. Jangan `$.ajax`/`fetch` mentah.
- Tabel: `initAjaxDataTable` (template) + `generateDropdown(row.dropdown_item)`; dropdown server-side: `select2AjaxInit`.
- Field form & filter tabel wajib pakai komponen `resources/views/components/form/` (dipanggil tanpa prefix folder, contoh pemakaian di komentar atas tiap file):
  `x-form-input`, `x-form-input-number`, `x-form-textarea`, `x-form-select`, `x-form-select2`, `x-form-select2-ajax`, `x-form-checkbox`, `x-form-radio`, `x-form-switch`, `x-form-date`, `x-form-phone`, `x-form-map` (Leaflet, perlu `@include('app.partials.map-assets')`), `x-form-group`.
  Prop umum: `name`, `id` (default dari name), `label`, `required`, `help`, `value`, `size="sm|lg"`, `bare` (tanpa wadah, untuk filter toolbar), `wrapperClass`.
  Halaman daftar (tabel) tanpa judul/subjudul kartu: `.card-body` berisi baris tombol (`#btn_add` + `<button class="btn btn-light btn-sm" id="datatable_columns">` = `columnToggleTarget`) lalu `.row g-3` filter. Contoh: halaman User. Wadah `#form_group_{id}` + `.invalid-feedback` dipakai base-ajax untuk error 422.
- Modal CRUD: `x-modal-form`. Kartu ganti password: `@include('app.partials.change-password', ['action' => ...])`.
- Contoh lengkap CRUD: modul Role & User (`resources/views/app/user/user-management/`). Halaman masjid di `resources/views/app/mosque/`.

## Verifikasi sebelum selesai
1. `php -l` file yang diubah, `php artisan route:list --except-vendor`.
2. `migrate` + seed permission bila ada perubahan skema/permission.
3. `php artisan test` (feature test untuk aturan bisnis, hak akses per guard & kelengkapan terjemahan).
