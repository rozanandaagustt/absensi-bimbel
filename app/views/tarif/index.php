<form id="form-tarif" class="absen-buku mb-4 grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <h2 class="font-semibold sm:col-span-2 lg:col-span-4">Tambah tarif baru</h2>
    <label class="block"><span class="label">Jenis</span>
        <select class="input" name="jenis" required><option value="reguler">Reguler</option><option value="privat">Privat</option></select></label>
    <label class="block"><span class="label">Nama tarif</span><input class="input" name="nama_tarif" required maxlength="100" placeholder="Contoh: Privat 20rb"></label>
    <label class="block"><span class="label">Nominal (Rp)</span><input class="input" type="number" name="nominal" required min="1" step="any" inputmode="numeric" placeholder="20000"></label>
    <button class="btn-primary justify-center !rounded-full"><i data-lucide="plus" class="h-4 w-4"></i>Tambah</button>
</form>
<div class="absen-buku">
    <h2 class="px-4 pt-4 font-semibold">Daftar tarif</h2>
    <ul id="rows" class="daftar"></ul>
    <?php component('empty-state', ['message' => 'Belum ada tarif. Tambahkan lewat formulir di atas.']); ?>
</div>
