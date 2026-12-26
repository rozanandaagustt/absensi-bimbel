<div class="daftar-bar">
    <label class="absen-cari">
        <i data-lucide="search" class="h-4 w-4"></i>
        <input id="search" type="search" placeholder="Cari nama, wali, atau nomor HP" aria-label="Cari">
    </label>
    <fieldset id="status" class="chips" aria-label="Filter status">
        <?php foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', '' => 'Semua'] as $value => $label): ?>
            <label><input type="radio" name="status" value="<?= $value ?>" <?= $value === 'aktif' ? 'checked' : '' ?>><span><?= $label ?></span></label>
        <?php endforeach; ?>
    </fieldset>
    <fieldset id="jenis" class="chips" aria-label="Filter jenis siswa">
        <?php foreach (['' => 'Semua jenis', 'reguler' => 'Reguler', 'privat' => 'Privat'] as $value => $label): ?>
            <label><input type="radio" name="jenis_filter" value="<?= $value ?>" <?= $value === '' ? 'checked' : '' ?>><span><?= $label ?></span></label>
        <?php endforeach; ?>
    </fieldset>
    <div class="ml-auto flex gap-2">
        <button type="button" class="btn-secondary !gap-1 !rounded-full !px-3" id="import-student"><i data-lucide="file-up" class="h-4 w-4"></i>Import Excel</button>
        <button type="button" class="btn-primary !gap-1 !rounded-full !px-3" id="add-student"><i data-lucide="plus" class="h-4 w-4"></i>Tambah Siswa</button>
    </div>
</div>
<div class="absen-buku">
    <ul id="rows" class="daftar"></ul>
    <?php component('empty-state', ['message' => 'Siswa tidak ditemukan.']); ?>
    <?php component('pagination'); ?>
</div>
<?php component('modal', ['id' => 'modal-siswa', 'title' => 'Data Siswa', 'body' => 'siswa/form', 'data' => ['daftarTarif' => $daftarTarif], 'wide' => true]); ?>
<?php component('modal', ['id' => 'modal-impor', 'title' => 'Import Siswa dari Excel', 'body' => 'siswa/impor', 'wide' => true]); ?>
