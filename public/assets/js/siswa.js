(() => {
  'use strict';
  const { $, esc, rupiah, tanggal, icons, link, toast, api, run, loadingRow, pagination, openModal, closeModal, debounce } = window.AHHA;
  const form = $('#form-siswa');
  const rows = $('#rows');
  const detail = $('#student-detail');
  let page = 1;
  let students = [];

  const daftarTarif = JSON.parse(form.dataset.tarif || '[]');
  let dibuka = null;

  /** Isi pilihan tarif sesuai jenis siswa. Tarif nonaktif hanya tampil bila sedang dipakai siswa ini. */
  function pilihanTarif(terpilih) {
    const jenis = form.elements.jenis_siswa.value;
    const cocok = daftarTarif.filter((t) => t.jenis === jenis && (t.status_tarif === 'aktif' || t.id_tarif === dibuka?.id_tarif));
    form.elements.id_tarif.innerHTML = `<option value="">${cocok.length ? 'Pilih tarif…' : 'Belum ada tarif ' + jenis}</option>`
      + cocok.map((t) => `<option value="${t.id_tarif}">${esc(t.nama_tarif)} (${rupiah(t.nominal)})</option>`).join('');
    form.elements.id_tarif.value = cocok.some((t) => t.id_tarif === terpilih) ? terpilih : '';
    // Siswa lama yang belum memakai Master Tarif.
    $('#tarif-info').textContent = dibuka && !dibuka.id_tarif ? `Tarif saat ini ${rupiah(dibuka.tarif_pertemuan)}, belum dari daftar.` : '';
  }

  form.elements.jenis_siswa.addEventListener('change', () => pilihanTarif(null));

  function openForm(student) {
    dibuka = student;
    form.reset();
    form.elements.id_siswa.value = '';
    if (student) {
      for (const [key, value] of Object.entries(student)) {
        if (form.elements[key]) form.elements[key].value = value;
      }
    }
    pilihanTarif(student?.id_tarif ?? null);
    openModal('modal-siswa');
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    run(event.submitter, async () => {
      const body = Object.fromEntries(new FormData(form));
      const id = body.id_siswa;
      delete body.id_siswa;
      const result = await api(id ? `siswa/${id}` : 'siswa', { method: id ? 'PUT' : 'POST', body });
      closeModal('modal-siswa');
      toast(result.message);
      if (detail) location.reload();
      else load();
    });
  });

  async function load() {
    rows.innerHTML = '<li class="memuat">Memuat…</li>';
    await run(null, async () => {
      const { data, meta } = await api('siswa', { query: { cari: $('#search').value, status: $('#status input:checked').value, jenis: $('#jenis input:checked').value, page } });
      if (!data.length && page > 1) { page -= 1; return load(); }
      students = data;
      rows.innerHTML = data.map((s) => `
        <li class="item">
          <img class="avatar" src="${link('assets/img/anak-' + (s.jenis_kelamin === 'P' ? 'p' : 'l') + '.svg')}" alt="">
          <div class="item-isi">
            <a class="item-nama" href="${link('siswa/' + s.id_siswa)}">${esc(s.nama_siswa)}</a>
            <span class="badge ${s.jenis_siswa === 'privat' ? 'badge-violet' : 'badge-blue'}">${esc(s.jenis_siswa)}</span>
            ${s.status_siswa === 'nonaktif' ? '<span class="badge badge-slate">Nonaktif</span>' : ''}
            <p>${esc(s.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan')}, wali ${esc(s.nama_wali)}</p>
            ${s.no_hp_wali ? `<p>${esc(s.no_hp_wali)}</p>` : ''}
          </div>
          <div class="item-angka">
            <b class="${s.sisa_tagihan ? 'text-amber-600' : 'text-emerald-600'}">${s.sisa_tagihan ? rupiah(s.sisa_tagihan) : 'Lunas'}</b>
            <small>Tarif ${rupiah(s.tarif_pertemuan)}</small>
          </div>
          <div class="item-aksi">
            <a class="btn-icon" href="${link('siswa/' + s.id_siswa)}" title="Detail" aria-label="Detail"><i data-lucide="eye" class="h-4 w-4"></i></a>
            <button type="button" class="btn-icon" data-edit="${s.id_siswa}" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></button>
            <button type="button" class="btn-icon" data-toggle="${s.id_siswa}" title="${s.status_siswa === 'aktif' ? 'Nonaktifkan' : 'Aktifkan'}" aria-label="${s.status_siswa === 'aktif' ? 'Nonaktifkan' : 'Aktifkan'}">
              <i data-lucide="${s.status_siswa === 'aktif' ? 'user-x' : 'user-check'}" class="h-4 w-4"></i></button>
            <button type="button" class="btn-icon !text-red-600" data-delete="${s.id_siswa}" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
          </div>
        </li>`).join('');
      $('#empty').classList.toggle('hidden', data.length > 0);
      pagination($('#pagination'), meta, (next) => { page = next; load(); });
      icons();
    });
  }

  async function loadDetail() {
    const id = detail.dataset.id;
    await run(null, async () => {
      const [{ data: student }, { data: history }] = await Promise.all([
        api(`siswa/${id}`),
        api('pembayaran', { query: { id_siswa: id, per_page: 10 } }),
      ]);
      students = [student];
      detail.querySelectorAll('[data-detail]').forEach((el) => { el.textContent = rupiah(student[el.dataset.detail]); });
      $('#attendance').innerHTML = Object.entries(student.rekap_kehadiran)
        .map(([status, count]) => `<span class="badge badge-slate">${esc(status)}: ${count}</span>`).join('');
      $('#history').innerHTML = history.map((t) => `
        <tr><td><a class="text-brand-700 hover:underline" href="${link('pembayaran/' + t.id_pembayaran)}">${esc(t.kode_pembayaran)}</a></td>
        <td>${tanggal(t.tanggal_pembayaran)}</td><td class="text-right">${rupiah(t.jumlah_bayar)}</td></tr>`).join('')
        || '<tr><td colspan="3" class="text-center text-slate-400">Belum ada transaksi.</td></tr>';
    });
  }

  /** Konfirmasi hapus permanen. Riwayat hanya ikut terhapus bila dicentang. */
  async function hapusSiswa(id, tombol, setelah) {
    const s = await run(tombol, async () => (await api(`siswa/${id}`)).data);
    if (!s) return;
    const presensi = Object.values(s.rekap_kehadiran).reduce((a, b) => a + b, 0);
    const riwayat = presensi > 0 || s.jumlah_pembayaran > 0;
    const ya = await window.AHHA.konfirmasi({
      jenis: 'hapus',
      judul: 'Hapus siswa?',
      nilai: s.nama_siswa,
      pesan: riwayat
        ? `Ikut terhapus: ${presensi} presensi dan ${s.jumlah_pembayaran} pembayaran (${rupiah(s.total_dibayarkan)}). Laporan pemasukan ikut berkurang dan data tidak bisa dikembalikan.`
        : 'Siswa ini belum punya riwayat. Data tidak bisa dikembalikan.',
      centang: riwayat ? 'Hapus juga semua riwayat' : '',
      aksi: 'Hapus permanen',
    });
    if (!ya) return;
    await run(tombol, async () => {
      toast((await api(`siswa/${id}`, { method: 'DELETE', body: { hapus_riwayat: riwayat } })).message);
      await setelah();
    });
  }

  if (detail) {
    $('#delete-student').addEventListener('click', (event) => hapusSiswa(detail.dataset.id, event.currentTarget,
      () => { location.href = window.AHHA.link('siswa'); }));
    $('#edit-student').addEventListener('click', () => students[0] && openForm(students[0]));
    document.addEventListener('pembayaran:sukses', loadDetail);
    loadDetail();
    return;
  }

  $('#add-student').addEventListener('click', () => openForm(null));
  document.addEventListener('siswa:diimpor', () => { page = 1; load(); });
  $('#search').addEventListener('input', debounce(() => { page = 1; load(); }));
  $('#status').addEventListener('change', () => { page = 1; load(); });
  $('#jenis').addEventListener('change', () => { page = 1; load(); });
  rows.addEventListener('click', async (event) => {
    const edit = event.target.closest('[data-edit]');
    const toggle = event.target.closest('[data-toggle]');
    const hapus = event.target.closest('[data-delete]');
    if (hapus) return hapusSiswa(Number(hapus.dataset.delete), hapus, load);
    if (edit) openForm(students.find((s) => s.id_siswa === Number(edit.dataset.edit)));
    if (toggle) {
      const student = students.find((s) => s.id_siswa === Number(toggle.dataset.toggle));
      const next = student.status_siswa === 'aktif' ? 'nonaktif' : 'aktif';
      const off = next === 'nonaktif';
      if (!await window.AHHA.konfirmasi({ jenis: off ? 'awas' : 'status', judul: off ? 'Nonaktifkan siswa?' : 'Aktifkan siswa?', nilai: student.nama_siswa, pesan: 'Riwayat presensi dan pembayaran tetap tersimpan.', aksi: off ? 'Nonaktifkan' : 'Aktifkan' })) return;
      run(toggle, async () => {
        toast((await api(`siswa/${student.id_siswa}`, { method: 'PUT', body: { status_siswa: next } })).message);
        await load();
      });
    }
  });
  // Pencarian dari Beranda: /siswa?cari=...
  const initial = new URLSearchParams(location.search).get('cari');
  if (initial) { $('#search').value = initial; $('#status input[value=""]').checked = true; }
  load();
})();
