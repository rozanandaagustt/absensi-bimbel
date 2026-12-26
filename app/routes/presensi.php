<?php
return [
    ['GET',    '/presensi',      [PresensiController::class, 'index']],
    ['POST',   '/presensi',      [PresensiController::class, 'store']],
    ['PUT',    '/presensi/{id}', [PresensiController::class, 'update']],
    ['DELETE', '/presensi/{id}', [PresensiController::class, 'destroy']],
];
