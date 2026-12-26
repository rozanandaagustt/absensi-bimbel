<form id="form-siswa" class="grid gap-4 sm:grid-cols-2"
      data-tarif="<?= e(json_encode($daftarTarif ?? [])) ?>">
    <input type="hidden" name="id_siswa">
    <label class="block sm:col-span-2"><span class="label">Nama siswa</span><input class="input" name="nama_siswa" required maxlength="100"></label>
    <label class="block"><span class="label">Jenis kelamin</span>
        <select class="input" name="jenis_kelamin" required><option value="">Pilih…</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label>
    <label class="block"><span class="label">Status</span>
        <select class="input" name="status_siswa" required><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label>
    <label class="block sm:col-span-2"><span class="label">Alamat (opsional)</span><textarea class="input" name="alamat" rows="2" maxlength="1000"></textarea></label>
    <label class="block"><span class="label">Nama wali</span><input class="input" name="nama_wali" required maxlength="100"></label>
    <label class="block"><span class="label">Nomor HP wali (opsional)</span><input class="input" name="no_hp_wali" inputmode="tel" pattern="\+?[0-9 \-]{8,20}" title="8-20 digit"></label>
    <label class="block"><span class="label">Jenis siswa</span>
        <select class="input" name="jenis_siswa" required><option value="reguler">Reguler</option><option value="privat">Privat</option></select></label>
    <label class="block"><span class="label">Tarif per pertemuan</span>
        <select class="input" name="id_tarif" required></select></label>
    <p class="text-xs text-slate-500 sm:col-span-2"><span id="tarif-info"></span>
        Daftar tarif diatur di <a class="font-semibold text-brand-600 underline" href="<?= url('tarif') ?>">Master Tarif</a>.</p>
    <div class="flex justify-end gap-2 sm:col-span-2">
        <button type="button" class="btn-secondary" data-close>Batal</button>
        <button class="btn-primary">Simpan</button>
    </div>
</form>
