<?php

return [
    'title' => [
        '401' => 'Perlu masuk terlebih dahulu',
        '403' => 'Anda tidak punya akses',
        '404' => 'Halaman tidak ditemukan',
        '419' => 'Sesi Anda sudah berakhir',
        '429' => 'Terlalu banyak permintaan',
        '500' => 'Ada gangguan di server',
        '503' => 'Sedang dalam perawatan',
        'default' => 'Terjadi kesalahan',
    ],

    'message' => [
        '401' => 'Halaman ini hanya bisa dibuka setelah Anda masuk. Silakan masuk dengan NIPD dan tanggal lahir Anda.',
        '403' => 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Hubungi petugas perpustakaan bila menurut Anda ini sebuah kekeliruan.',
        '404' => 'Alamat yang Anda buka tidak tersedia. Mungkin tautannya sudah berubah, atau buku yang Anda cari sudah dihapus dari katalog.',
        '419' => 'Halaman terlalu lama dibiarkan terbuka sehingga token keamanannya kedaluwarsa. Muat ulang halaman lalu coba lagi.',
        '429' => 'Permintaan Anda terlalu sering dalam waktu singkat. Tunggu sebentar, lalu coba lagi.',
        '500' => 'Sistem gagal menyelesaikan permintaan Anda. Data Anda aman — silakan muat ulang, dan hubungi petugas bila masalahnya berulang.',
        '503' => 'Perpustakaan sedang diperbarui. Silakan kembali beberapa saat lagi.',
        'default' => 'Permintaan Anda tidak dapat diproses. Silakan coba lagi atau hubungi petugas perpustakaan.',
    ],

    'action' => [
        'home' => 'Ke beranda',
        'retry' => 'Muat ulang',
        'dashboard' => 'Buka dashboard',
        'sign_in' => 'Masuk area siswa',
        'hint' => 'Kode kesalahan :code · bila masalah berlanjut, hubungi petugas perpustakaan.',
    ],

];
