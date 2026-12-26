<div id="student-detail" data-id="<?= (int) $siswa['id_siswa'] ?>">
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="<?= url('siswa') ?>" class="btn-secondary"><i data-lucide="arrow-left" class="h-4 w-4"></i>Kembali</a>
        <button type="button" class="btn-secondary ml-auto" id="edit-student"><i data-lucide="pencil" class="h-4 w-4"></i>Edit</button>
        <button type="button" class="btn-secondary !text-red-600" id="delete-student" aria-label="Hapus siswa" title="Hapus siswa"><i data-lucide="trash-2" class="h-4 w-4"></i><span class="hidden sm:inline">Hapus</span></button>
        <button type="button" class="btn-primary" data-pay="<?= (int) $siswa['id_siswa'] ?>"><i data-lucide="wallet" class="h-4 w-4"></i>Bayar</button>
    </div>
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-1">
            <img class="mb-3 h-20 w-20" src="<?= asset('img/anak-' . ($siswa['jenis_kelamin'] === 'P' ? 'p' : 'l') . '.svg') ?>" alt="">
            <h2 class="text-xl font-extrabold"><?= e($siswa['nama_siswa']) ?></h2>
            <span class="badge <?= $siswa['status_siswa'] === 'aktif' ? 'badge-green' : 'badge-slate' ?>"><?= e($siswa['status_siswa']) ?></span>
            <span class="badge <?= $siswa['jenis_siswa'] === 'privat' ? 'badge-violet' : 'badge-blue' ?>"><?= e($siswa['jenis_siswa']) ?></span>
            <dl class="mt-4 space-y-3 text-sm">
                <?php foreach ([
                    'Jenis kelamin' => $siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan',
                    'Alamat' => $siswa['alamat'], 'Nama wali' => $siswa['nama_wali'], 'Nomor HP wali' => $siswa['no_hp_wali'],
                    'Jenis siswa' => ucfirst($siswa['jenis_siswa']),
                    'Tarif per pertemuan' => rupiah($siswa['tarif_pertemuan']),
                ] as $label => $value): ?>
                    <div><dt class="text-slate-500"><?= $label ?></dt><dd class="font-medium"><?= nl2br(e($value !== '' ? $value : '-')) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </section>
        <div class="space-y-4 lg:col-span-2">
            <dl class="absen-ringkas ringkas-3 !my-0">
                <?php foreach (['total_tagihan' => 'Total tagihan', 'sudah_dibayar' => 'Sudah dibayar', 'sisa_tagihan' => 'Sisa'] as $key => $label): ?>
                    <div<?= $key === 'sisa_tagihan' ? ' class="tagih"' : '' ?>><dt><?= $label ?></dt><dd data-detail="<?= $key ?>">…</dd></div>
                <?php endforeach; ?>
            </dl>
            <div class="card p-4"><h3 class="mb-2 font-semibold">Rekap kehadiran (semua waktu)</h3><div id="attendance" class="flex flex-wrap gap-2"></div></div>
            <div class="card overflow-hidden">
                <h3 class="px-4 pt-4 font-semibold">Transaksi terakhir</h3>
                <div class="overflow-x-auto"><table class="table"><thead><tr><th>Kode</th><th>Waktu</th><th class="text-right">Nominal</th></tr></thead><tbody id="history"></tbody></table></div>
            </div>
        </div>
    </div>
</div>
<?php component('modal', ['id' => 'modal-siswa', 'title' => 'Edit Siswa', 'body' => 'siswa/form', 'data' => ['daftarTarif' => $daftarTarif], 'wide' => true]); ?>
<?php component('modal', ['id' => 'modal-bayar', 'title' => 'Pembayaran', 'body' => 'pembayaran/modal', 'wide' => true]); ?>
