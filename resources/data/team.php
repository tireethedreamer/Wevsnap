<?php

// Presentation labels only. Route names, authorized records, and aggregates must
// be supplied by the backend; these arrays grant no permissions.
return [
    'roles' => ['owner' => 'Owner', 'admin' => 'Admin', 'editor' => 'Videografer / Editor'],
    'navigation' => [
        'dashboard' => ['Dashboard', 'dashboard'],
        'monitoring' => ['Monitoring Proyek', 'monitoring'],
        'crew' => ['Manajemen Kru', 'crew'],
        'coordination' => ['Koordinasi Jadwal', 'coordination'],
        'report' => ['Laporan', 'report'],
        'calendar' => ['Kalender', 'calendar'],
        'archive' => ['Arsip', 'archive'],
        'inbox' => ['Permintaan Booking', 'booking'],
        'bookings' => ['Daftar Booking', 'booking-list'],
        'booking-create' => ['Tambah Booking', 'booking-list'],
        'assignments' => ['Penugasan Kru', 'crew'],
        'tasks' => ['Tugas Saya', 'tasks'],
        'brief' => ['Brief Produksi', 'brief'],
        'checklist' => ['Checklist', 'checklist'],
        'editing' => ['Editing & Revisi', 'editing'],
        'upload' => ['Upload Hasil', 'upload'],
        'reminder' => ['Reminder & Deadline', 'reminder'],
    ],
    'order' => [
        'owner' => ['dashboard', 'monitoring', 'crew', 'coordination', 'report', 'calendar', 'archive', 'inbox', 'bookings', 'booking-create', 'assignments'],
        'admin' => ['dashboard', 'inbox', 'bookings', 'booking-create', 'calendar', 'assignments', 'monitoring', 'crew', 'coordination', 'report', 'archive'],
        'editor' => ['dashboard', 'tasks', 'brief', 'checklist', 'editing', 'upload', 'reminder'],
    ],
    'metrics' => [
        'owner' => ['proyek_aktif' => 'Proyek aktif', 'booking_baru' => 'Booking baru', 'perlu_keputusan' => 'Perlu keputusan', 'proyek_selesai' => 'Proyek selesai'],
        'admin' => ['permintaan_baru' => 'Permintaan baru', 'booking_aktif' => 'Booking aktif', 'dp_perlu_ditinjau' => 'DP perlu ditinjau', 'nilai_paket' => 'Nilai paket (estimasi)'],
        'editor' => ['tugas_aktif' => 'Tugas aktif', 'hari_h_terdekat' => 'Hari H terdekat', 'menunggu_revisi' => 'Menunggu revisi', 'perlu_upload' => 'Perlu upload'],
    ],
];
