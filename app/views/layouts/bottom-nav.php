<nav class="bottom-nav no-print lg:hidden" aria-label="Navigasi utama">
    <?php foreach ([['dashboard', 'Beranda', 'house'], ['presensi', 'Presensi', 'calendar-check'], ['pembayaran', 'Bayar', 'wallet'], ['siswa', 'Siswa', 'users']] as [$key, $label, $icon]): ?>
        <a href="<?= url($key) ?>" class="bottom-item <?= ($active ?? '') === $key ? 'bottom-item-active' : '' ?>" aria-label="<?= $label ?>">
            <i data-lucide="<?= $icon ?>" class="h-6 w-6"></i>
        </a>
    <?php endforeach; ?>
    <button type="button" class="bottom-item <?= in_array($active ?? '', ['tarif', 'kalender', 'laporan', 'pengaturan'], true) ? 'bottom-item-active' : '' ?>" data-toggle-sidebar aria-label="Menu">
        <i data-lucide="layout-grid" class="h-6 w-6"></i>
    </button>
</nav>
