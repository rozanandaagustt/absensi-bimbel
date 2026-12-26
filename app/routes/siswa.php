<?php
return [
    ['GET',  '/siswa',      [SiswaController::class, 'index']],
    ['GET',  '/siswa/{id}', [SiswaController::class, 'show']],
    ['POST', '/siswa',      [SiswaController::class, 'store']],
    ['PUT',  '/siswa/{id}', [SiswaController::class, 'update']],
    ['GET',  '/dashboard',  [DashboardController::class, 'data']],
];
