<ol class="impor-langkah">
    <li><b>Unduh template</b>
        <p>Isi lembar "Data Siswa". Tarif dipilih dari daftar pilihan. Nomor HP wali dan alamat boleh kosong.</p>
        <button type="button" class="btn-secondary !gap-1" id="unduh-template"><i data-lucide="download" class="h-4 w-4"></i>Download template</button></li>
    <li><b>Pilih file yang sudah diisi</b>
        <p>Format .xlsx. Data diperiksa dulu dan belum disimpan.</p>
        <input type="file" id="file-impor" class="input" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"></li>
</ol>
<div id="impor-hasil" class="hidden" aria-live="polite">
    <p id="impor-ringkas" class="impor-ringkas"></p>
    <ul id="impor-daftar" class="impor-daftar"></ul>
</div>
<div class="mt-4 flex justify-end gap-2">
    <button type="button" class="btn-secondary" data-close>Batal</button>
    <button type="button" class="btn-primary" id="jalankan-impor" disabled>Import</button>
</div>
