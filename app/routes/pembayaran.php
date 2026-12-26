<?php
return [
    ['GET',  '/pembayaran',         [PembayaranController::class, 'index']],
    ['GET',  '/pembayaran/tagihan', [PembayaranController::class, 'tagihan']],
    ['GET',  '/pembayaran/{id}',    [PembayaranController::class, 'show']],
    ['POST', '/pembayaran',         [PembayaranController::class, 'store']],
];
