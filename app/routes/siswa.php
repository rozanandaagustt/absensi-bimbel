<?php
return [
    ['GET',  '/siswa',      [SiswaController::class, 'index']],
    ['GET',  '/siswa/impor', [SiswaController::class, 'imporInfo']], // sebelum /siswa/{id}
    ['POST', '/siswa/impor', [SiswaController::class, 'impor']],
    ['GET',  '/siswa/{id}', [SiswaController::class, 'show']],
    ['POST', '/siswa',      [SiswaController::class, 'store']],
    ['PUT',  '/siswa/{id}', [SiswaController::class, 'update']],
    ['DELETE', '/siswa/{id}', [SiswaController::class, 'destroy']],
    ['GET',  '/dashboard',  [DashboardController::class, 'data']],
];
