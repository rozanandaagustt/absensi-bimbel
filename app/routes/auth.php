<?php
return [
    ['POST', '/auth/login',   [AuthController::class, 'apiLogin']],
    ['POST', '/auth/logout',  [AuthController::class, 'apiLogout']],
    ['GET',  '/auth/profile', [AuthController::class, 'profile']],
    ['GET',  '/pengaturan', [PengaturanController::class, 'show']],
    ['PUT',  '/pengaturan', [PengaturanController::class, 'update']],
    ['PUT',  '/pengaturan/password', [PengaturanController::class, 'password']],
];
