<!-- Banner ringkas: menyatu dengan header pada ponsel -->
<section class="hero -mx-4 -mt-4 rounded-b-3xl px-4 pb-4 text-white lg:m-0 lg:px-6 lg:py-4">
    <form action="<?= url('siswa') ?>" method="get" role="search" class="relative lg:max-w-md">
        <i data-lucide="search" class="pointer-events-none absolute left-4 top-3 h-5 w-5 text-slate-400"></i>
        <input type="search" name="cari" class="w-full rounded-full border-0 bg-white/95 py-2.5 pl-12 pr-4 text-sm text-slate-800 focus:outline-none focus:ring-4 focus:ring-white/30" placeholder="Cari siswa atau wali…" aria-label="Cari siswa">
    </form>
    <div class="mt-3 flex items-center justify-between gap-3">
        <p class="min-w-0 text-lg font-extrabold leading-tight lg:text-2xl">Presensi rapi, sekali ketuk!</p>
        <img src="<?= asset('img/kelas.svg') ?>" alt="" class="w-24 shrink-0 lg:w-32">
    </div>
</section>

<?php if (password_verify('admin123', Auth::user()['password'] ?? '')): ?>
    <div class="mt-4"><?php component('alert', ['type' => 'warning', 'message' => 'Anda masih memakai password bawaan. Segera ganti di menu Pengaturan.']); ?></div>
<?php endif; ?>
<section class="mt-4">
    <div class="section-head"><h2>Hari Ini</h2><a href="<?= url('presensi') ?>">Isi presensi <i data-lucide="chevron-right" class="h-4 w-4"></i></a></div>
    <div id="holiday-note" class="mb-3 hidden items-center gap-3 rounded-2xl bg-red-50 px-4 py-2 text-sm font-medium text-red-800">
        <img src="<?= asset('img/libur.svg') ?>" alt="" class="w-14 shrink-0"><span></span>
    </div>
    <div class="grid grid-cols-3 gap-2 lg:gap-3">
        <?php foreach ([
            ['hadir_hari_ini', 'Hadir', 'bg-green-100'], ['belum_presensi', 'Belum presensi', 'bg-slate-100'], ['pemasukan_hari_ini', 'Pemasukan', 'bg-sky-100'],
        ] as [$key, $label, $tone]): ?>
            <div class="card stat min-w-0 p-3">
                <span class="stat-icon !h-11 !w-11 overflow-hidden <?= $tone ?>"><img src="<?= asset('img/stat-' . $key . '.svg') ?>" alt="" class="h-full w-full"></span>
                <p class="mt-2 text-xs text-slate-500"><?= $label ?></p>
                <p class="truncate text-lg font-extrabold lg:text-2xl" data-stat="<?= $key ?>">…</p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mt-5">
    <div class="section-head"><h2>Tagihan Teratas</h2><a href="<?= url('pembayaran') ?>">Lihat semua <i data-lucide="chevron-right" class="h-4 w-4"></i></a></div>
    <div id="top-bills" class="carousel"></div>
</section>

<section class="mt-5">
    <div class="section-head"><h2>Ringkasan</h2></div>
    <div class="absen-buku">
        <ul class="daftar">
            <?php foreach ([
                ['siswa_aktif', 'Siswa aktif', 'bg-teal-100'], ['pemasukan_bulan_ini', 'Pemasukan bulan ini', 'bg-emerald-100'], ['tagihan_belum_lunas', 'Tagihan belum lunas', 'bg-amber-100'],
            ] as [$key, $label, $tone]): ?>
                <li class="item stat-baris">
                    <span class="stat-icon !h-11 !w-11 overflow-hidden <?= $tone ?>"><img src="<?= asset('img/stat-' . $key . '.svg') ?>" alt="" class="h-full w-full"></span>
                    <span class="text-sm text-slate-600"><?= $label ?></span>
                    <b class="text-lg" data-stat="<?= $key ?>">…</b>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="mt-5">
    <div class="section-head"><h2>Menu Lain</h2></div>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ([['tarif', 'Master Tarif', 'hijau'], ['kalender', 'Kalender', 'ungu'], ['laporan', 'Laporan', 'biru'], ['pengaturan', 'Pengaturan', 'abu']] as [$path, $label, $warna]): ?>
            <a href="<?= url($path) ?>" class="menu-tile menu-<?= $warna ?>">
                <span class="menu-icon"><img src="<?= asset('img/menu-' . $path . '.svg') ?>" alt="" class="h-full w-full"></span>
                <span class="min-w-0 flex-1 leading-tight"><?= $label ?></span>
                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0"></i>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="card mt-5 p-4">
    <h2 class="mb-4 font-semibold">Pemasukan 6 bulan terakhir</h2>
    <div id="chart" class="flex h-52 items-end gap-2"></div>
</section>
<?php component('modal', ['id' => 'modal-bayar', 'title' => 'Pembayaran', 'body' => 'pembayaran/modal', 'wide' => true]); ?>
