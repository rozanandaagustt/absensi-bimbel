<?php
return [
    ['GET',  '/tarif',      [TarifController::class, 'index']],
    ['POST', '/tarif',      [TarifController::class, 'store']],
    ['PUT',  '/tarif/{id}', [TarifController::class, 'update']],
];
