<?php
$isHome = ($active ?? '') === 'dashboard';
$hasBill = (bool) Database::value('SELECT EXISTS(SELECT 1 FROM (' . Presensi::SQL_TAGIHAN . ') t WHERE t.sisa > 0)');
$userName = Auth::user()['nama'] ?? '';
?>
<header class="no-print app-header sticky top-0 z-30 flex h-20 items-center gap-3 px-4 lg:h-16 lg:px-8 <?= $isHome ? '' : 'rounded-b-3xl lg:rounded-none' ?>">
    <?php if ($isHome): ?>
        <div class="flex min-w-0 items-center gap-2 lg:hidden">
            <i data-lucide="map-pin" class="h-6 w-6 shrink-0"></i>
            <div class="min-w-0">
                <p class="truncate text-xs opacity-70"><?= e(Pengaturan::get('nama_bimbel', config('nama'))) ?></p>
                <p class="truncate text-sm font-semibold"><?= e(tanggal_id(date('Y-m-d'), true)) ?></p>
            </div>
        </div>
        <h1 class="hidden text-lg font-semibold lg:block">Dashboard</h1>
    <?php else: ?>
        <h1 class="truncate text-lg font-semibold"><?= e($title ?? '') ?></h1>
    <?php endif; ?>
    <div class="ml-auto flex items-center gap-2 text-sm">
        <span class="mr-2 hidden text-slate-500 lg:inline"><?= e(tanggal_id(date('Y-m-d'), true)) ?></span>
        <a href="<?= url('pembayaran') ?>" class="header-btn relative" aria-label="Tagihan belum lunas" title="Tagihan belum lunas">
            <i data-lucide="bell" class="h-5 w-5"></i>
            <?php if ($hasBill): ?><span class="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-amber-400"></span><?php endif; ?>
        </a>
        <a href="<?= url('pengaturan') ?>" class="flex items-center gap-2 font-medium" title="Pengaturan akun">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-300 font-bold text-amber-900 ring-2 ring-white"><?= e(mb_strtoupper(mb_substr($userName, 0, 1))) ?></span>
            <span class="hidden lg:inline"><?= e($userName) ?></span>
        </a>
    </div>
</header>
