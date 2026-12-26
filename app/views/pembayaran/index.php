<div class="daftar-bar">
    <label class="absen-cari">
        <i data-lucide="search" class="h-4 w-4"></i>
        <input id="search" type="search" placeholder="Cari nama siswa" aria-label="Cari">
    </label>
    <a href="<?= url('pembayaran/riwayat') ?>" class="btn-secondary !rounded-full"><i data-lucide="history" class="h-4 w-4"></i>Riwayat Transaksi</a>
</div>
<dl class="absen-ringkas">
    <div><dt>Siswa dengan tagihan</dt><dd id="total-siswa">0</dd></div>
    <div class="tagih"><dt>Total belum dibayar</dt><dd id="grand-total">Rp 0</dd></div>
</dl>
<div class="absen-buku" id="bill-table">
    <ul id="rows" class="daftar"></ul>
    <?php component('empty-state', ['message' => 'Tidak ada tagihan. Semua pertemuan sudah lunas.']); ?>
    <?php component('pagination'); ?>
</div>
<?php component('modal', ['id' => 'modal-bayar', 'title' => 'Pembayaran', 'body' => 'pembayaran/modal', 'wide' => true]); ?>
