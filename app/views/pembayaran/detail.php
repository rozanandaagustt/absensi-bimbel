<div class="no-print mb-4 flex gap-2">
    <a href="<?= url('pembayaran/riwayat') ?>" class="btn-secondary"><i data-lucide="arrow-left" class="h-4 w-4"></i>Kembali</a>
    <button type="button" class="btn-primary ml-auto" data-print><i data-lucide="printer" class="h-4 w-4"></i>Cetak</button>
</div>
<div class="card mx-auto max-w-xl p-6">
    <div class="border-b border-slate-200 pb-3 text-center">
        <p class="text-lg font-bold"><?= e($bimbel['nama']) ?></p>
        <p class="text-sm text-slate-500"><?= e($bimbel['alamat']) ?> · <?= e($bimbel['telepon']) ?></p>
        <p class="mt-2 font-semibold">BUKTI PEMBAYARAN</p>
    </div>
    <dl class="my-4 grid grid-cols-2 gap-y-2 text-sm">
        <dt class="text-slate-500">Kode</dt><dd class="text-right font-medium"><?= e($trx['kode_pembayaran']) ?></dd>
        <dt class="text-slate-500">Waktu</dt><dd class="text-right"><?= e(tanggal_id($trx['tanggal_pembayaran']) . ' ' . substr($trx['tanggal_pembayaran'], 11, 5)) ?></dd>
        <dt class="text-slate-500">Siswa</dt><dd class="text-right"><?= e($trx['nama_siswa']) ?></dd>
        <dt class="text-slate-500">Cara bayar</dt><dd class="text-right"><?= e(ucfirst($trx['metode_pembayaran'])) ?></dd>
        <dt class="text-slate-500">Admin</dt><dd class="text-right"><?= e($trx['nama_admin']) ?></dd>
        <?php if ($trx['keterangan']): ?><dt class="text-slate-500">Catatan</dt><dd class="text-right"><?= e($trx['keterangan']) ?></dd><?php endif; ?>
    </dl>
    <table class="table">
        <thead><tr><th>Pertemuan</th><th class="text-right">Tarif</th><th class="text-right">Dibayar</th></tr></thead>
        <tbody>
        <?php foreach ($trx['detail'] as $item): ?>
            <tr><td><?= e(tanggal_id($item['tanggal'], true)) ?></td><td class="text-right"><?= rupiah($item['tarif_saat_presensi']) ?></td><td class="text-right"><?= rupiah($item['jumlah_dibayar']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr class="font-bold"><td colspan="2" class="px-4 py-3">Total</td><td class="px-4 py-3 text-right"><?= rupiah($trx['jumlah_bayar']) ?></td></tr></tfoot>
    </table>
</div>
