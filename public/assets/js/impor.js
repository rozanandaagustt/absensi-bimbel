(() => {
  'use strict';
  const { $, esc, icons, toast, api, run, openModal, closeModal } = window.AHHA;
  const file = $('#file-impor');
  const hasil = $('#impor-hasil');
  const tombol = $('#jalankan-impor');
  const KOLOM = { namasiswa: 'nama_siswa', jeniskelamin: 'jenis_kelamin', tarif: 'tarif', namawali: 'nama_wali', nohpwali: 'no_hp_wali', alamat: 'alamat' };
  const STATUS = { siap: ['badge-green', 'Siap'], lewati: ['badge-slate', 'Dilewati'], salah: ['badge-amber', 'Perlu diperbaiki'] };
  let data = [];
  let tiket = 0;

  function reset() {
    tiket += 1;
    data = [];
    file.value = '';
    hasil.classList.add('hidden');
    tombol.disabled = true;
    tombol.textContent = 'Import';
  }

  $('#import-student').addEventListener('click', () => { reset(); openModal('modal-impor'); icons(); });

  $('#unduh-template').addEventListener('click', (event) => run(event.currentTarget, async () => {
    const { data: info } = await api('siswa/impor');
    const tarif = info.pilihan_tarif;
    if (!tarif.length) throw new Error('Tambahkan tarif aktif di Master Tarif dulu.');
    const petunjuk = [
      `Isi data mulai baris 2 di lembar "Data Siswa", maksimal ${info.maks} siswa.`,
      'Jangan mengubah judul kolom.',
      'Jenis kelamin: L atau P.',
      'Tarif: pilih dari daftar. Jenis siswa mengikuti tarif.',
      'Nomor HP wali dan alamat boleh kosong.',
    ];
    const blob = window.XlsxMini.buat([
      {
        nama: 'Data Siswa',
        lebar: [28, 24, 34, 24, 22, 40],
        baris: [['Nama Siswa', 'Jenis Kelamin (L/P)', 'Tarif', 'Nama Wali', 'No HP Wali (opsional)', 'Alamat (opsional)']],
        validasi: [
          { range: `B2:B${info.maks + 1}`, formula: '"L,P"' },
          { range: `C2:C${info.maks + 1}`, formula: `'Pilihan'!$A$2:$A$${tarif.length + 1}` },
        ],
      },
      {
        nama: 'Pilihan',
        lebar: [34, 4, 62],
        baris: [['Daftar Tarif', '', 'Petunjuk'], ...Array.from({ length: Math.max(tarif.length, petunjuk.length) }, (_, i) => [tarif[i] || '', '', petunjuk[i] || ''])],
      },
    ]);
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'template-siswa-ahha.xlsx';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 30000);
  }));

  /** Ubah baris Excel menjadi data siswa berdasarkan judul kolom. */
  function petakan(rows) {
    const bersih = (s) => String(s || '').toLowerCase().replace(/\(.*?\)/g, '').replace(/[^a-z]/g, '');
    const judul = rows.findIndex((r) => r.sel.some((s) => bersih(s) === 'namasiswa'));
    const kolom = judul < 0 ? [] : Array.from(rows[judul].sel, (s) => KOLOM[bersih(s)]);
    if (!['nama_siswa', 'jenis_kelamin', 'tarif', 'nama_wali'].every((k) => kolom.includes(k))) {
      throw new Error('Judul kolom tidak cocok. Pakai template yang diunduh dari sini.');
    }
    return rows.slice(judul + 1)
      .map((r) => {
        const row = { baris: r.nomor };
        kolom.forEach((k, i) => { if (k) row[k] = r.sel[i] || ''; });
        return row;
      })
      .filter((row) => Object.values(KOLOM).some((k) => row[k]));
  }

  function tampilkan(info, nama) {
    $('#impor-ringkas').textContent = `${nama}: ${info.siap} siap diimpor, ${info.dilewati} dilewati, ${info.salah} perlu diperbaiki.`;
    // Yang bermasalah ditaruh di atas.
    const urut = [...info.baris].sort((a, b) => (a.status === 'siap') - (b.status === 'siap'));
    $('#impor-daftar').innerHTML = urut.map((b) => `
      <li><span class="text-slate-400">Baris ${b.baris}</span><b>${esc(b.nama_siswa || '(tanpa nama)')}</b>
        <span class="badge ${STATUS[b.status][0]}">${STATUS[b.status][1]}</span>
        ${b.pesan ? `<small>${esc(b.pesan)}</small>` : ''}</li>`).join('');
    hasil.classList.remove('hidden');
    tombol.disabled = !info.siap;
    tombol.textContent = info.siap ? `Import ${info.siap} siswa` : 'Import';
  }

  file.addEventListener('change', async () => {
    const pilihan = file.files[0];
    if (!pilihan) return;
    reset();
    const nomor = tiket;
    await run(null, async () => {
      if (!/\.xlsx$/i.test(pilihan.name)) throw new Error('Pilih file .xlsx. File .xls atau .csv belum didukung.');
      if (pilihan.size > 2 * 1024 * 1024) throw new Error('File terlalu besar (maksimal 2 MB).');
      let rows;
      try {
        rows = petakan(await window.XlsxMini.baca(await pilihan.arrayBuffer(), 'Data Siswa'));
      } catch (error) {
        throw error instanceof TypeError ? new Error('File Excel tidak bisa dibaca.') : error;
      }
      const { data: info } = await api('siswa/impor', { method: 'POST', body: { baris: rows, simpan: false } });
      if (nomor !== tiket) return;
      data = rows;
      tampilkan(info, pilihan.name);
    });
  });

  tombol.addEventListener('click', async () => {
    if (!data.length || tombol.disabled) return;
    tombol.disabled = true;
    try {
      const result = await api('siswa/impor', { method: 'POST', body: { baris: data, simpan: true } });
      closeModal('modal-impor');
      toast(result.message);
      document.dispatchEvent(new CustomEvent('siswa:diimpor'));
    } catch (error) {
      toast(error.message, 'error');
      tombol.disabled = false;
    }
  });
})();
