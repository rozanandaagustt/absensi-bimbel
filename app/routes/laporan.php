<?php
return [
    ['GET', '/laporan/presensi',   [LaporanController::class, 'presensi']],
    ['GET', '/laporan/pembayaran', [LaporanController::class, 'pembayaran']],
];
