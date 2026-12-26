<form id="form-tanggal" class="space-y-4">
    <div>
        <p class="text-lg font-semibold" data-f="judul"></p>
        <p class="text-sm text-slate-500" data-f="sumber"></p>
    </div>
    <div class="grid grid-cols-2 gap-2">
        <label class="choice"><input type="radio" name="status_hari" value="masuk" required><span>MASUK</span></label>
        <label class="choice"><input type="radio" name="status_hari" value="libur" required><span>LIBUR</span></label>
    </div>
    <label class="block" data-f="nama-wrap"><span class="label">Keterangan libur</span>
        <input class="input" name="nama_libur" maxlength="150" placeholder="Contoh: Libur khusus bimbel"></label>
    <div class="flex flex-wrap justify-end gap-2">
        <button type="button" class="btn-secondary mr-auto hidden" data-f="reset">Kembali otomatis</button>
        <button type="button" class="btn-secondary" data-close>Cancel</button>
        <button class="btn-primary">Oke</button>
    </div>
</form>
