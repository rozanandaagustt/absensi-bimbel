<?php // Variabel: $id, $title, $body (nama view), $wide (opsional), $data (opsional) ?>
<dialog id="<?= e($id) ?>" class="modal <?= !empty($wide) ? 'modal-wide' : '' ?>">
    <div class="modal-kepala">
        <h2><?= e($title) ?></h2>
        <button type="button" class="btn-icon" data-close aria-label="Tutup"><i data-lucide="x" class="h-4 w-4"></i></button>
    </div>
    <div class="p-5"><?php view($body, $data ?? [], false); ?></div>
</dialog>
