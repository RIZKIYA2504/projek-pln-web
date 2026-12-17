<?php

return [
    // Berapa backup otomatis yang disimpan (yang lebih lama dihapus). Backup manual tidak pernah dihapus otomatis.
    'simpan_harian'   => (int) env('BACKUP_SIMPAN_HARIAN', 14),    // backup database (.sql), tiap hari 02:00
    'simpan_mingguan' => (int) env('BACKUP_SIMPAN_MINGGUAN', 4),   // backup database + berkas (.zip), tiap Minggu 02:30

    // Opsional tapi SANGAT disarankan: folder LAIN (disk eksternal / folder yang disinkronkan ke cloud / NAS)
    // tempat setiap backup otomatis juga disalin. Backup yang hanya ada di server ikut hilang bila server rusak.
    'salin_ke'        => env('BACKUP_SALIN_KE'),
];
