# Vendor Bundles

Isi bundle vendor. File di folder `plugins/` **tidak diedit manual**. Untuk update, unduh ulang file resmi lalu gabungkan sesuai urutan di bawah.

## global/plugins.bundle.css

| Urutan | Paket | Versi | Sumber | Lisensi |
|---|---|---|---|---|
| 1 | Bootstrap CSS | 5.3.3 | `bootstrap@5.3.3/dist/css/bootstrap.min.css` | MIT |
| 2 | Phosphor Icons (regular) | 2.1.1 | `@phosphor-icons/web@2.1.1/src/regular/style.css` | MIT |
| 3 | Phosphor Icons (duotone) | 2.1.1 | `@phosphor-icons/web@2.1.1/src/duotone/style.css` | MIT |
| 4 | Phosphor Icons (fill) | 2.1.1 | `@phosphor-icons/web@2.1.1/src/fill/style.css` | MIT |
| 5 | Select2 CSS | 4.1.0-rc.0 | `select2@4.1.0-rc.0/dist/css/select2.min.css` | MIT |
| 6 | flatpickr CSS | 4.6.13 | `flatpickr@4.6.13/dist/flatpickr.min.css` | MIT |

Catatan Phosphor: CSS-nya di-minify, path font diubah dari `./X.woff2` menjadi `fonts/X.woff2`, dan hanya format `woff2` + `woff` yang disertakan. File font ada di `global/fonts/`.

## global/plugins.bundle.js

| Urutan | Paket | Versi | Sumber | Lisensi |
|---|---|---|---|---|
| 1 | jQuery | 3.7.1 | `jquery@3.7.1/dist/jquery.min.js` | MIT |
| 2 | Bootstrap JS (bundle, termasuk Popper) | 5.3.3 | `bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js` | MIT |
| 3 | Select2 | 4.1.0-rc.0 | `select2@4.1.0-rc.0/dist/js/select2.min.js` | MIT |
| 4 | Select2 bahasa Indonesia | 4.1.0-rc.0 | `select2@4.1.0-rc.0/dist/js/i18n/id.js` | MIT |
| 5 | flatpickr | 4.6.13 | `flatpickr@4.6.13/dist/flatpickr.min.js` | MIT |
| 6 | flatpickr bahasa Indonesia | 4.6.13 | `flatpickr@4.6.13/dist/l10n/id.js` | MIT |

Antar file dipisah dengan `;` dan baris baru.

## custom/tagify/

| File | Paket | Versi | Sumber | Lisensi |
|---|---|---|---|---|
| `tagify.bundle.css` | Tagify | 4.17.9 | `@yaireo/tagify@4.17.9/dist/tagify.css` | MIT |
| `tagify.bundle.js` | Tagify | 4.17.9 | `@yaireo/tagify@4.17.9/dist/tagify.min.js` | MIT |

## custom/summernote/

| File | Paket | Versi | Sumber | Lisensi |
|---|---|---|---|---|
| `summernote.bundle.css` | Summernote (Bootstrap 5) | 0.9.1 | `summernote@0.9.1/dist/summernote-bs5.min.css` | MIT |
| `summernote.bundle.js` | Summernote (Bootstrap 5) + bahasa Indonesia | 0.9.1 | `summernote@0.9.1/dist/summernote-bs5.min.js` + `dist/lang/summernote-id-ID.min.js` | MIT |
| `font/summernote.woff2`, `font/summernote.woff` | Font ikon Summernote | 0.9.1 | `summernote@0.9.1/dist/font/` | MIT |

Catatan Summernote: butuh jQuery & Bootstrap JS dari bundle global. Di `@font-face` CSS-nya hanya `woff2` + `woff` yang disisakan (referensi `eot`/`ttf` dihapus).

## custom/datatables/

| Urutan | Paket | Versi | Sumber | Lisensi |
|---|---|---|---|---|
| 1 | DataTables | 2.3.8 | `datatables.net@2.3.8/js/dataTables.min.js` | MIT |
| 2 | DataTables Bootstrap 5 | 2.3.8 | `datatables.net-bs5@2.3.8/js/dataTables.bootstrap5.min.js` | MIT |
| 3 | Responsive | 3.0.8 | `datatables.net-responsive@3.0.8/js/dataTables.responsive.min.js` | MIT |
| 4 | Responsive Bootstrap 5 | 3.0.8 | `datatables.net-responsive-bs5@3.0.8/js/responsive.bootstrap5.min.js` | MIT |

`datatables.bundle.css` = `datatables.net-bs5@2.3.8/css/dataTables.bootstrap5.min.css` + `datatables.net-responsive-bs5@3.0.8/css/responsive.bootstrap5.min.css`.

Catatan DataTables: tetap di major 2.x (sama dengan keuangan-new, 2.1.8) agar opsi & format response kompatibel; 3.x belum dipakai. Bahasa Indonesia ditulis langsung di `app.bundle.js` (`APP_DT_LANGUAGE`), bukan file JSON, agar jalan dari `file://`.

## custom/apexcharts/

| File | Paket | Versi | Sumber | Lisensi |
|---|---|---|---|---|
| `apexcharts.bundle.js` | ApexCharts | 4.7.0 | `apexcharts@4.7.0/dist/apexcharts.min.js` | MIT |
| `apexcharts.bundle.css` | ApexCharts | 4.7.0 | `apexcharts@4.7.0/dist/apexcharts.css` | MIT |

Catatan ApexCharts: **dikunci di 4.7.0, versi MIT terakhir.** Mulai 5.x lisensinya dual-license (gratis hanya untuk organisasi dengan pendapatan/anggaran < US$2 juta per tahun; di atas itu wajib beli lisensi). Karena template dipakai di banyak project klien, jangan upgrade ke ≥5 tanpa memastikan lisensinya. Locale Indonesia ditulis langsung di `app.bundle.js` (`AppChart`).

## Belum ditambahkan (rencana)

- **Global:** SweetAlert2
- **Custom:** Dropzone, FormRepeater, Fancybox, Lottie

Semua diunduh dari `https://cdn.jsdelivr.net/npm/<paket>@<versi>/...`.

## custom/sweetalert2/ (khusus project HRM)

| File | Paket | Versi | Sumber | Lisensi |
|---|---|---|---|---|
| `sweetalert2.bundle.js` | SweetAlert2 (termasuk CSS) | 11.14.5 | `sweetalert2@11.14.5/dist/sweetalert2.all.min.js` | MIT |

Dimuat di semua halaman (layout) karena dipakai `base-ajax.js`. Skin di `public/assets/app/app.css`.
