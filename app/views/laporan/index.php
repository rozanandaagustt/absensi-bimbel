<div class="grid gap-5 md:grid-cols-2">
    <?php foreach ([
        ['laporan/presensi', 'Laporan Presensi', LaporanController::PRESENSI, 'calendar-check', 'bg-[#dbeafe] text-blue-800'],
        ['laporan/pembayaran', 'Laporan Pembayaran', LaporanController::PEMBAYARAN, 'wallet', 'bg-[#fce7f3] text-pink-800'],
    ] as [$path, $label, $types, $icon, $tone]): ?>
        <section>
            <div class="section-head"><h2><?= $label ?></h2></div>
            <div class="absen-buku">
                <ul class="daftar">
                    <?php foreach ($types as $key => $name): ?>
                        <li><a class="item hover:bg-slate-50" href="<?= url($path) ?>?jenis=<?= $key ?>">
                            <span class="stat-icon <?= $tone ?>"><i data-lucide="<?= $icon ?>" class="h-5 w-5"></i></span>
                            <span class="item-nama text-sm"><?= e($name) ?></span>
                            <i data-lucide="chevron-right" class="h-4 w-4 text-slate-400"></i></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endforeach; ?>
</div>
