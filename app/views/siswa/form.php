<form id="form-siswa" class="grid gap-4 sm:grid-cols-2" data-default-tarif="<?= e((float) ($tarifDefault ?? 15000)) ?>"
      data-tarif="<?= e(json_encode($daftarTarif ?? [])) ?>">
    <input type="hidden" name="id_siswa">
    <label class="block sm:col-span-2"><span class="label">Nama siswa</span><input class="input" name="nama_siswa" required maxlength="100"></label>
    <label class="block"><span class="label">Jenis kelamin</span>
        <select class="input" name="jenis_kelamin" required><option value="">Pilih…</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label>
    <label class="block"><span class="label">Status</span>
        <select class="input" name="status_siswa" required><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label>
    <label class="block sm:col-span-2"><span class="label">Alamat</span><textarea class="input" name="alamat" rows="2" required maxlength="1000"></textarea></label>
    <label class="block"><span class="label">Nama wali</span><input class="input" name="nama_wali" required maxlength="100"></label>
    <label class="block"><span class="label">Nomor HP wali</span><input class="input" name="no_hp_wali" required inputmode="tel" pattern="\+?[0-9 \-]{8,20}" title="8-20 digit"></label>
    <label class="block"><span class="label">Jenis siswa</span>
        <select class="input" name="jenis_siswa" required><option value="reguler">Reguler</option><option value="privat">Privat</option></select></label>
    <label class="block"><span class="label">Tarif</span>
        <select class="input" name="id_tarif" required></select></label>
    <label class="block sm:col-span-2"><span class="label">Tarif per pertemuan (Rp)</span><input class="input read-only:bg-slate-100" type="number" name="tarif_pertemuan" required min="0" step="any">
        <span class="mt-1 block text-xs text-slate-500">Daftar tarif diatur di menu Master Tarif. Perubahan tarif hanya berlaku untuk presensi baru.</span></label>
    <div class="flex justify-end gap-2 sm:col-span-2">
        <button type="button" class="btn-secondary" data-close>Batal</button>
        <button class="btn-primary">Simpan</button>
    </div>
</form>
