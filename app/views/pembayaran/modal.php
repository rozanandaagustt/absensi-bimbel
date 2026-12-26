<form id="form-bayar" class="space-y-4">
    <p class="text-lg font-semibold" data-f="nama"></p>
    <div class="flex flex-wrap items-end gap-2">
        <label class="block"><span class="label">Periode dari</span><input type="date" class="input" name="dari"></label>
        <label class="block"><span class="label">sampai</span><input type="date" class="input" name="sampai"></label>
        <span class="pb-2 text-xs text-slate-500">Kosong = semua tagihan</span>
    </div>
    <div class="grid grid-cols-3 gap-2 text-center text-sm">
        <div class="rounded-lg bg-slate-100 p-2"><p class="text-slate-500">Total tagihan</p><p class="font-bold" data-f="total"></p></div>
        <div class="rounded-lg bg-green-50 p-2"><p class="text-slate-500">Sudah dibayar</p><p class="font-bold" data-f="dibayar"></p></div>
        <div class="rounded-lg bg-amber-50 p-2"><p class="text-slate-500">Sisa tagihan</p><p class="font-bold" data-f="sisa"></p></div>
    </div>
    <div>
        <label class="mb-1 flex items-center gap-2 text-sm font-medium"><input type="checkbox" data-f="semua"> Pilih semua pertemuan belum lunas</label>
        <div class="max-h-52 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200" data-f="daftar"></div>
    </div>
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="block"><span class="label">Nominal pembayaran (Rp)</span><input type="number" class="input" name="jumlah_bayar" min="1" step="any" required>
            <span class="mt-1 block text-xs text-slate-500">Terpilih: <b data-f="terpilih"></b>. Nominal lebih kecil dialokasikan dari tanggal terlama.</span></label>
        <label class="block"><span class="label">Cara bayar</span>
            <select class="input" name="metode_pembayaran"><option value="harian">Harian</option><option value="sekaligus">Sekaligus</option></select></label>
    </div>
    <label class="block"><span class="label">Catatan (opsional)</span><input class="input" name="keterangan" maxlength="500"></label>
    <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" data-close>Batal</button>
        <button class="btn-primary" data-f="konfirmasi">Konfirmasi Pembayaran</button>
    </div>
</form>
