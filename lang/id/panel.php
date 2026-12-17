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

    'trash' => [
        'trash' => 'Sampah',
        'back' => 'Kembali ke data',
        'without' => 'Tanpa sampah',
        'with' => 'Data dan sampah',
        'only' => 'Hanya sampah',
        'deleted_at' => 'Masuk sampah',
        'moved' => 'Dipindahkan ke Sampah',
        'purged' => 'Dihapus selamanya',
        'failed' => 'Tidak dapat diproses. Muat ulang halaman, lalu coba lagi.',
        'delete_heading' => 'Pindahkan :label ke Sampah?',
        'delete_description' => 'Data masih bisa dipulihkan dari Sampah.',
        'delete_selected' => 'Pindahkan ke Sampah',
        'delete_selected_description' => 'Data masih bisa dipulihkan dari Sampah. Data yang belum boleh dihapus akan dilewati beserta alasannya.',
        'restore' => 'Pulihkan',
        'restore_heading' => 'Pulihkan :label?',
        'restore_description' => 'Data kembali tampil di tabel dan bisa dipakai lagi.',
        'restore_selected' => 'Pulihkan yang dipilih',
        'purge' => 'Hapus selamanya',
        'purge_heading' => 'Hapus :label selamanya?',
        'purge_description' => 'Data hilang dari sistem dan tidak bisa dipulihkan lagi.',
        'purge_copy_description' => 'Eksemplar hilang dari sistem dan tidak bisa dipulihkan lagi. Riwayat peminjamannya tetap tersimpan.',
        'purge_selected' => 'Hapus selamanya yang dipilih',
        'type_to_confirm' => 'Ketik :word untuk menghapus',
        'confirmation_wrong' => 'Ketik :word dengan huruf besar.',
        'blocked_heading' => ':label belum bisa diproses',
        'understood' => 'Mengerti',
        'cancel' => 'Batal',
        'show_copies' => 'Lihat eksemplar',
        'show_trashed_copies' => 'Lihat eksemplar di Sampah',
        'in_trash' => ':title (ada di Sampah, pulihkan dari sana)',
        'unique' => 'Sudah dipakai data lain. Periksa juga isi Sampah.',
        'book_has_copies' => 'Buku ini masih punya :count eksemplar. Hapus semua eksemplarnya dulu, baru bukunya bisa dihapus.',
        'book_has_borrowed_copies' => 'Buku ini masih punya :count eksemplar, :borrowed di antaranya sedang dipinjam. Catat pengembaliannya, hapus semua eksemplarnya, baru bukunya bisa dihapus.',
        'book_has_trashed_copies' => 'Buku ini masih punya :count eksemplar, termasuk yang ada di Sampah. Hapus selamanya semua eksemplarnya dulu.',
        'copy_borrowed' => 'Eksemplar ini sedang dipinjam :student (:loan). Setelah pengembaliannya dicatat, eksemplar bisa dihapus.',
        'copy_of_trashed_book' => 'Buku ":title" masih di Sampah. Pulihkan bukunya dulu, baru eksemplarnya.',
        'own_account' => 'Anda tidak bisa menghapus akun Anda sendiri.',
        'student_has_loans' => 'Siswa ini masih meminjam :count buku. Catat pengembaliannya dulu.',
        'staff_has_history' => 'Petugas ini tercatat di riwayat peminjaman atau pengembalian, jadi akunnya tidak bisa dihapus selamanya. Biarkan di Sampah.',
    ],

    'empty' => [
        'trash_heading' => 'Sampah kosong',
        'trash_description' => 'Data yang dihapus menunggu di sini sampai dipulihkan atau dihapus selamanya.',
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
        'visits' => 'Pengunjung',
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
        'visit' => ['singular' => 'Pengunjung', 'plural' => 'Pengunjung'],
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
        'visit' => [
            'recorded' => 'Kunjungan dicatat',
        ],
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
