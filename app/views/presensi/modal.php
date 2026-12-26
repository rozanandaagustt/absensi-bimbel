<form id="form-presensi" class="space-y-4">
    <dl class="grid grid-cols-2 gap-3 text-sm">
        <div><dt class="text-slate-500">Siswa</dt><dd class="font-semibold" data-f="nama"></dd></div>
        <div><dt class="text-slate-500">Tanggal</dt><dd class="font-semibold" data-f="tanggal"></dd></div>
        <div><dt class="text-slate-500">Tarif pertemuan</dt><dd class="font-semibold" data-f="tarif"></dd></div>
        <div><dt class="text-slate-500">Pembayaran</dt><dd data-f="bayar"></dd></div>
    </dl>
    <p class="hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" data-f="info"></p>
    <fieldset class="space-y-4" data-f="fields">
        <legend class="label">Status kehadiran</legend>
        <div class="grid grid-cols-4 gap-2">
            <?php foreach (STATUS_KEHADIRAN as $status): ?>
                <label class="choice"><input type="radio" name="status_kehadiran" value="<?= $status ?>" required><span><?= ucfirst($status) ?></span></label>
            <?php endforeach; ?>
        </div>
        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-300 p-3" data-f="bayar-wrap">
            <input type="checkbox" name="bayar" class="h-5 w-5 accent-green-600">
            <span class="text-sm font-semibold" data-f="bayar-label"></span>
        </label>
    </fieldset>
    <div class="flex flex-wrap justify-end gap-2">
        <button type="button" class="btn-danger mr-auto hidden" data-f="hapus">Hapus</button>
        <button type="button" class="btn-secondary" data-close>Tutup</button>
        <button class="btn-primary" data-f="simpan">Simpan</button>
    </div>
</form>
