<div class="absen-bar">
    <?php component('month-nav'); ?>
    <label class="absen-cari">
        <i data-lucide="search" class="h-4 w-4"></i>
        <input id="search" type="search" placeholder="Cari nama siswa" aria-label="Cari siswa">
    </label>
    <fieldset id="jenis" class="chips" aria-label="Filter jenis siswa">
        <?php foreach (['' => 'Semua jenis', 'reguler' => 'Reguler', 'privat' => 'Privat'] as $value => $label): ?>
            <label><input type="radio" name="jenis_filter" value="<?= $value ?>" <?= $value === '' ? 'checked' : '' ?>><span><?= $label ?></span></label>
        <?php endforeach; ?>
    </fieldset>
</div>
<dl class="absen-ringkas">
    <div><dt>Kehadiran bulan ini</dt><dd id="total-hadir">0</dd></div>
    <div class="tagih"><dt>Belum dibayar</dt><dd id="total-tagih">Rp 0</dd></div>
</dl>
<div class="absen-buku">
    <div id="grid-wrap" class="grid-wrap"><table id="grid" class="grid-table"></table></div>
    <?php component('empty-state', ['message' => 'Belum ada siswa aktif.']); ?>
    <div class="absen-legenda">
        <span class="legend"><b class="cell-sample cell-hadir"></b>Hadir</span>
        <span class="legend"><b class="cell-sample cell-kosong"></b>Belum presensi</span>
        <span class="legend"><b class="cell-sample cell-libur"></b>Libur</span>
        <span class="legend"><b class="cell-sample cell-izin"></b>Izin</span>
        <span class="legend"><b class="cell-sample cell-sakit"></b>Sakit</span>
        <span class="legend"><b class="cell-sample cell-alpa"></b>Alpa</span>
        <span class="legend"><i data-lucide="check-circle-2" class="h-4 w-4 text-green-600"></i>Lunas</span>
        <span class="legend"><i data-lucide="circle-alert" class="h-4 w-4 text-amber-500"></i>Sebagian</span>
        <span class="legend"><i data-lucide="wallet" class="h-4 w-4 text-slate-400"></i>Belum dibayar</span>
    </div>
</div>
<p class="mt-2 text-xs text-slate-500">Klik kotak untuk presensi. Klik tanggal di kepala tabel untuk mengubah hari menjadi MASUK atau LIBUR.</p>

<?php component('modal', ['id' => 'modal-presensi', 'title' => 'Presensi', 'body' => 'presensi/modal']); ?>
<?php component('modal', ['id' => 'modal-tanggal', 'title' => 'Pengaturan Tanggal', 'body' => 'kalender/modal']); ?>
<?php component('modal', ['id' => 'modal-bayar', 'title' => 'Pembayaran', 'body' => 'pembayaran/modal', 'wide' => true]); ?>
