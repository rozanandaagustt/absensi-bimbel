<div class="grid gap-4 lg:grid-cols-2">
    <form class="absen-buku space-y-4 p-5" data-ajax-form="pengaturan" data-method="PUT">
        <h2 class="judul-panel"><span class="stat-icon bg-teal-100 text-teal-800"><i data-lucide="school" class="h-5 w-5"></i></span>Profil bimbel</h2>
        <label class="block"><span class="label">Nama bimbel</span><input class="input" name="nama_bimbel" required maxlength="100" value="<?= e($values['nama_bimbel']) ?>"></label>
        <label class="block"><span class="label">Alamat</span><input class="input" name="alamat_bimbel" maxlength="255" value="<?= e($values['alamat_bimbel']) ?>"></label>
        <label class="block"><span class="label">Telepon</span><input class="input" name="telepon_bimbel" maxlength="20" value="<?= e($values['telepon_bimbel']) ?>"></label>
        <label class="block"><span class="label">Tarif default siswa baru (Rp)</span><input class="input" type="number" min="0" step="500" name="tarif_default" required value="<?= e($values['tarif_default']) ?>"></label>
        <button class="btn-primary w-full justify-center !rounded-full">Simpan</button>
    </form>
    <form class="absen-buku space-y-4 self-start p-5" data-ajax-form="pengaturan/password" data-method="PUT" data-reset>
        <h2 class="judul-panel"><span class="stat-icon bg-amber-100 text-amber-800"><i data-lucide="key-round" class="h-5 w-5"></i></span>Ganti password</h2>
        <label class="block"><span class="label">Password lama</span><input class="input" type="password" name="password_lama" required autocomplete="current-password"></label>
        <label class="block"><span class="label">Password baru (min. 8 karakter)</span><input class="input" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <label class="block"><span class="label">Ulangi password baru</span><input class="input" type="password" name="konfirmasi" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <button class="btn-primary w-full justify-center !rounded-full">Ubah password</button>
    </form>
</div>
