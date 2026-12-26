<?php
return [
    ['GET',    '/kalender',           [KalenderController::class, 'index']],
    ['POST',   '/kalender/sinkron',   [KalenderController::class, 'sync']],
    ['PUT',    '/kalender/{tanggal}', [KalenderController::class, 'update']],
    ['DELETE', '/kalender/{tanggal}', [KalenderController::class, 'reset']],
];
