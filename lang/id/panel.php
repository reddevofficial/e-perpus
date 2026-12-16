<?php

/*
| Teks panel petugas (Bahasa Indonesia).
|
| Hanya label navigasi, judul halaman, judul widget dan label log yang tinggal
| di sini. Tombol, filter, paginasi dan validasi sudah diterjemahkan oleh
| Filament.
*/

return [

    'login' => [
        'title' => 'Masuk area petugas',
        'form_lead' => 'Gunakan email dan kata sandi akun petugas Anda.',
        'welcome_lead' => 'Masuk dengan akun petugas untuk mengelola perpustakaan.',
        'headline' => 'Perpustakaan digital sekolah, dalam satu layar.',
        'lead' => 'Kelola buku, permintaan peminjaman, dan pengembalian dari satu tempat.',
        'help' => 'Lupa kata sandi atau belum punya akun? Hubungi administrator perpustakaan.',
        'student_link' => 'Masuk sebagai siswa',
    ],

    'dashboard' => [
        'status_both' => ':pending permintaan menunggu dan :overdue peminjaman terlambat.',
        'status_pending' => ':pending permintaan peminjaman menunggu diproses.',
        'status_overdue' => ':overdue peminjaman terlambat dikembalikan.',
        'status_clear' => 'Tidak ada permintaan yang menunggu dan tidak ada peminjaman terlambat.',
    ],

    'actions' => [
        'delete' => 'Hapus :label',
    ],

    'empty' => [
        'heading' => 'Belum ada :label',
        'description' => 'Data yang ditambahkan akan tampil di sini.',
        'filtered_heading' => 'Tidak ada :label untuk filter ini',
        'no_match_heading' => 'Tidak ada yang cocok',
        'no_match_description' => 'Ubah kata pencarian atau hapus filter yang aktif.',
    ],

    'nav' => [
        'books' => 'Buku',
        'categories' => 'Kategori',
        'authors' => 'Penulis',
        'publishers' => 'Penerbit',
        'users' => 'Akun Petugas',
        'book_copies' => 'Eksemplar Buku',
        'borrowing_requests' => 'Permintaan Peminjaman',
        'loans' => 'Peminjaman',
        'activity_logs' => 'Log Aktivitas',
        'students' => 'Data Siswa',
        'overdue_report' => 'Rekap Keterlambatan',
        'inventory_report' => 'Inventaris Buku',
        'borrowing_report' => 'Laporan Peminjaman',
        'student_history' => 'Riwayat Siswa',
        'most_borrowed' => 'Buku Paling Dipinjam',
    ],

    'labels' => [
        'category' => ['singular' => 'Kategori', 'plural' => 'Kategori'],
        'author' => ['singular' => 'Penulis', 'plural' => 'Penulis'],
        'publisher' => ['singular' => 'Penerbit', 'plural' => 'Penerbit'],
        'book' => ['singular' => 'Buku', 'plural' => 'Buku'],
        'book_copy' => ['singular' => 'Eksemplar Buku', 'plural' => 'Eksemplar Buku'],
        'borrowing_request' => ['singular' => 'Permintaan Peminjaman', 'plural' => 'Permintaan Peminjaman'],
        'loan' => ['singular' => 'Peminjaman', 'plural' => 'Peminjaman'],
        'user' => ['singular' => 'Akun Petugas', 'plural' => 'Akun Petugas'],
        'activity_log' => ['singular' => 'Log Aktivitas', 'plural' => 'Log Aktivitas'],
    ],

    'titles' => [
        'settings' => 'Pengaturan Perpustakaan',
        'students' => 'Data Siswa',
        'inventory_report' => 'Laporan Inventaris Buku',
        'most_borrowed' => 'Buku Paling Dipinjam',
        'borrowing_report' => 'Laporan Peminjaman',
        'student_history' => 'Riwayat Peminjaman Siswa',
        'overdue_report' => 'Rekap Keterlambatan Harian',
    ],

    'groups' => [
        'master_data' => 'Data Induk',
        'circulation' => 'Sirkulasi',
        'reports' => 'Laporan',
        'system' => 'Sistem',
    ],

    'widgets' => [
        'overdue_books' => 'Buku terlambat',
        'pending_requests' => 'Permintaan menunggu',
        'recent_loans' => 'Peminjaman terbaru',
        'borrowing_trend' => 'Tren peminjaman',
        'borrowing_activity' => 'Aktivitas peminjaman (6 bulan terakhir)',
        'loans_created' => 'Peminjaman dibuat',
    ],

    'stats' => [
        'book_titles' => 'Judul buku',
        'physical_copies' => 'Eksemplar fisik',
        'borrowed_copies' => 'Eksemplar dipinjam',
        'pending_requests' => 'Permintaan menunggu',
        'active_loans' => 'Peminjaman berjalan',
        'overdue_loans' => 'Peminjaman terlambat',
        'available' => ':count tersedia',
        'maintenance_and_lost' => ':maintenance dalam perbaikan · :lost hilang',
        'borrowed_today' => ':count dipinjam hari ini',
    ],

    'activity' => [
        'borrowing_request' => [
            'created' => 'Permintaan dibuat',
            'cancelled' => 'Permintaan dibatalkan',
            'rejected' => 'Permintaan ditolak',
            'expired' => 'Permintaan kedaluwarsa',
        ],
        'loan' => [
            'created' => 'Peminjaman dibuat',
        ],
        'overdue' => [
            'summary_generated' => 'Rekap keterlambatan dibuat',
        ],
    ],

];
