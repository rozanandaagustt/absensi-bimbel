<?php
$menu = [
    ['dashboard', 'Dashboard', 'layout-dashboard'],
    ['siswa', 'Data Siswa', 'users'],
    ['tarif', 'Master Tarif', 'tags'],
    ['presensi', 'Presensi Bulanan', 'calendar-check'],
    ['pembayaran', 'Pembayaran', 'wallet'],
    ['kalender', 'Kalender', 'calendar-days'],
    ['laporan', 'Laporan', 'file-bar-chart'],
    ['pengaturan', 'Pengaturan', 'settings'],
];
?>
<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-slate-900/50 lg:hidden" data-toggle-sidebar></div>
<aside id="sidebar" class="no-print fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-brand-700 text-teal-50 transition-transform lg:translate-x-0">
    <button type="button" class="pegangan lg:hidden" data-toggle-sidebar aria-label="Tutup menu"></button>
    <div class="menu-kepala flex h-16 items-center gap-3 px-5">
        <img src="<?= asset('img/logo.png') ?>" alt="" class="h-9 w-9 rounded-lg">
        <span class="font-semibold text-white">Bimbel AHHA</span>
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        <?php foreach ($menu as [$key, $label, $icon]): ?>
            <a href="<?= url($key) ?>" class="nav-link <?= ($active ?? '') === $key ? 'nav-link-active' : '' ?>">
                <i data-lucide="<?= $icon ?>" class="h-5 w-5"></i><?= e($label) ?>
            </a>
        <?php endforeach; ?>
        <a href="<?= url('pasang') ?>" class="nav-link pasang-link"><i data-lucide="download" class="h-5 w-5"></i>Pasang Aplikasi</a>
    </nav>
    <form method="post" action="<?= url('logout') ?>" class="border-t border-white/10 p-3">
        <input type="hidden" name="_csrf" value="<?= e(Auth::csrfToken()) ?>">
        <button class="nav-link w-full"><i data-lucide="log-out" class="h-5 w-5"></i>Keluar</button>
    </form>
</aside>
