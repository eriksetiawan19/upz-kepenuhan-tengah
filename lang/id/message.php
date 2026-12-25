<?php

/*
 * Pesan response/exception. ConstantsHelper::MSG_* menunjuk ke sini; __('message.role.in_use').
 */

return [
    // CRUD
    'crud.success.add' => 'Berhasil menambahkan data',
    'crud.success.edit' => 'Berhasil memperbarui data',
    'crud.success.delete' => 'Berhasil menghapus data',
    'crud.success.process' => 'Berhasil memproses data',
    'crud.success.find' => 'Data ditemukan',
    'crud.success.save' => 'Berhasil menyimpan data',
    'crud.failed.add' => 'Gagal menambahkan data',
    'crud.failed.edit' => 'Gagal memperbarui data',
    'crud.failed.delete' => 'Gagal menghapus data',
    'crud.failed.process' => 'Gagal memproses data',
    'crud.failed.find' => 'Data tidak ditemukan',
    'crud.failed.save' => 'Gagal menyimpan data',

    // Error
    'error.general' => 'Terjadi kesalahan',
    'error.forbidden' => 'Anda tidak memiliki akses ke halaman/aksi ini.',
    'error.not_found' => 'Halaman yang anda cari tidak ada atau sudah dipindahkan.',
    'error.expired' => 'Sesi halaman sudah habis. Silakan muat ulang lalu coba lagi.',
    'error.server' => 'Ada masalah di server. Silakan coba beberapa saat lagi.',

    // Auth
    'auth.success' => 'Berhasil login',
    'auth.failed' => 'Username/email atau password salah.',
    'auth.attempts_left' => 'Sisa :count percobaan.',
    'auth.throttle' => 'Terlalu banyak percobaan gagal. Coba lagi dalam :seconds detik.',
    'auth.inactive' => 'Akun anda nonaktif, hubungi administrator.',
    'auth.deactivated' => 'Akun anda sudah dinonaktifkan, hubungi administrator.',

    // Masjid
    'mosque.has_staff' => 'Masjid masih memiliki petugas, tidak bisa dihapus. Hapus petugasnya dulu atau nonaktifkan masjidnya.',

    // Manajemen pengguna & profil
    'role.static' => 'Role :role tidak bisa diubah.',
    'role.in_use' => 'Role masih dipakai oleh user, tidak bisa dihapus.',
    'role.not_found' => 'Role tidak ditemukan.',
    'role.cannot_assign' => 'Anda tidak bisa memberikan role :role.',
    'user.cannot_deactivate_self' => 'Anda tidak bisa menonaktifkan akun sendiri.',
    'user.cannot_delete_self' => 'Anda tidak bisa menghapus akun sendiri.',
    'permission_saved' => 'Hak akses berhasil disimpan',
    'password_reset' => 'Password berhasil direset',
    'password_changed' => 'Password berhasil diganti',
];
