(() => {
  'use strict';
  const { $, esc, rupiah, icons, toast, api, run } = window.AHHA;
  const form = $('#form-tarif');
  const rows = $('#rows');
  let daftar = [];

  async function load() {
    await run(null, async () => {
      daftar = (await api('tarif')).data;
      rows.innerHTML = daftar.map((t) => {
        const aktif = t.status_tarif === 'aktif';
        const aksi = aktif ? 'Nonaktifkan' : 'Aktifkan';
        return `
        <li class="item">
          <span class="badge ${t.jenis === 'privat' ? 'badge-violet' : 'badge-blue'}">${esc(t.jenis)}</span>
          <div class="item-isi">
            <span class="item-nama">${esc(t.nama_tarif)}</span>
            <p>Dipakai ${t.jumlah_siswa} siswa</p>
          </div>
          <div class="item-angka">
            <b>${rupiah(t.nominal)}</b>
            <span class="badge ${aktif ? 'badge-green' : 'badge-slate'}">${esc(t.status_tarif)}</span>
          </div>
          <div class="item-aksi">
            <button type="button" class="btn-icon ${aktif ? '!text-red-600' : '!text-emerald-600'}" data-id="${t.id_tarif}" title="${aksi}" aria-label="${aksi}">
              <i data-lucide="${aktif ? 'ban' : 'rotate-ccw'}" class="h-4 w-4"></i></button>
          </div>
        </li>`;
      }).join('');
      $('#empty').classList.toggle('hidden', daftar.length > 0);
      icons();
    });
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    run(event.submitter, async () => {
      toast((await api('tarif', { method: 'POST', body: Object.fromEntries(new FormData(form)) })).message);
      form.elements.nama_tarif.value = '';
      form.elements.nominal.value = '';
      await load();
    });
  });

  rows.addEventListener('click', async (event) => {
    const tombol = event.target.closest('[data-id]');
    if (!tombol) return;
    const t = daftar.find((x) => x.id_tarif === Number(tombol.dataset.id));
    const next = t.status_tarif === 'aktif' ? 'nonaktif' : 'aktif';
    if (next === 'nonaktif' && !await window.AHHA.konfirmasi({ judul: 'Nonaktifkan tarif?', nilai: t.nama_tarif, pesan: 'Siswa yang sudah memakainya tidak berubah.', aksi: 'Nonaktifkan' })) return;
    run(tombol, async () => {
      toast((await api(`tarif/${t.id_tarif}`, { method: 'PUT', body: { status_tarif: next } })).message);
      await load();
    });
  });

  load();
})();
