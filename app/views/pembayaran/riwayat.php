<div class="daftar-bar">
    <label class="absen-cari">
        <i data-lucide="search" class="h-4 w-4"></i>
        <input id="search" type="search" placeholder="Cari nama atau kode" aria-label="Cari">
    </label>
    <a href="<?= url('pembayaran') ?>" class="btn-secondary !rounded-full"><i data-lucide="arrow-left" class="h-4 w-4"></i>Tagihan</a>
</div>
<div class="mt-3 grid grid-cols-2 gap-2 sm:max-w-sm">
    <label><span class="label">Dari</span><input type="date" id="from" class="input"></label>
    <label><span class="label">Sampai</span><input type="date" id="to" class="input"></label>
</div>
<dl class="absen-ringkas">
    <div><dt>Transaksi</dt><dd id="total-siswa">0</dd></div>
    <div><dt>Total sesuai filter</dt><dd id="grand-total">Rp 0</dd></div>
</dl>
<div class="absen-buku" id="history-table">
    <ul id="rows" class="daftar"></ul>
    <?php component('empty-state', ['message' => 'Belum ada transaksi.']); ?>
    <?php component('pagination'); ?>
</div>
