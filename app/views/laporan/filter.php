<?php $selected = isset($_GET['jenis']) && isset($types[$_GET['jenis']]) ? $_GET['jenis'] : array_key_first($types); ?>
<form id="report-form" class="no-print absen-buku filter-laporan mb-4" data-group="<?= e($group) ?>">
    <label><span class="label">Jenis laporan</span>
        <select class="input" name="jenis">
            <?php foreach ($types as $key => $name): ?><option value="<?= $key ?>" <?= $key === $selected ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
        </select></label>
    <label data-for="bulanan"><span class="label">Bulan</span>
        <select class="input" name="bulan"><?php foreach (NAMA_BULAN as $n => $name): ?><option value="<?= $n ?>" <?= $n === (int) date('n') ? 'selected' : '' ?>><?= $name ?></option><?php endforeach; ?></select></label>
    <label data-for="bulanan per_bulan"><span class="label">Tahun</span><input class="input w-28" type="number" name="tahun" value="<?= date('Y') ?>" min="2000" max="2100" required></label>
    <label data-for="per_siswa transaksi"><span class="label">Siswa</span><select class="input" name="id_siswa"><option value="">Semua siswa</option></select></label>
    <label data-for="<?= $group === 'presensi' ? 'per_siswa' : 'per_siswa transaksi pemasukan' ?>"><span class="label">Dari</span><input class="input" type="date" name="dari" value="<?= date('Y-m-01') ?>"></label>
    <label data-for="<?= $group === 'presensi' ? 'per_siswa' : 'per_siswa transaksi pemasukan' ?>"><span class="label">Sampai</span><input class="input" type="date" name="sampai" value="<?= date('Y-m-t') ?>"></label>
    <div class="filter-aksi">
    <button class="btn-primary !rounded-full">Tampilkan</button>
    <a class="btn-secondary ml-auto !rounded-full" data-export href="#"><i data-lucide="download" class="h-4 w-4"></i>Ekspor CSV</a>
    <button type="button" class="btn-secondary !rounded-full" data-print><i data-lucide="printer" class="h-4 w-4"></i>Cetak</button>
    </div>
</form>
<div class="absen-buku laporan-hasil">
    <div class="px-4 pt-4"><h2 class="font-semibold" id="report-title"></h2><p class="text-sm text-slate-500" id="report-period"></p></div>
    <div class="overflow-x-auto"><table class="table" id="report-table"></table></div>
    <?php component('empty-state', ['message' => 'Tidak ada data untuk filter ini.']); ?>
    <div id="report-summary" class="flex flex-wrap gap-4 border-t border-slate-200 px-4 py-3 text-sm"></div>
</div>
