<div id="month-nav" class="flex flex-wrap items-center gap-2">
    <button type="button" class="btn-secondary" data-step="-1" aria-label="Bulan sebelumnya"><i data-lucide="chevron-left" class="h-4 w-4"></i></button>
    <select class="input !w-auto" data-month aria-label="Bulan">
        <?php foreach (NAMA_BULAN as $number => $name): ?>
            <option value="<?= $number ?>" <?= $number === (int) date('n') ? 'selected' : '' ?>><?= $name ?></option>
        <?php endforeach; ?>
    </select>
    <select class="input !w-auto" data-year aria-label="Tahun">
        <?php for ($y = (int) date('Y') - 5; $y <= (int) date('Y') + 2; $y++): ?>
            <option <?= $y === (int) date('Y') ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
    </select>
    <button type="button" class="btn-secondary" data-step="1" aria-label="Bulan berikutnya"><i data-lucide="chevron-right" class="h-4 w-4"></i></button>
</div>
