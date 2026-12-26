(() => {
  'use strict';
  const { link, $, esc, rupiah, tanggal, icons, toast, api, run, openModal, closeModal, debounce, monthPicker, celebrate } = window.AHHA;
  const grid = $('#grid');
  const form = $('#form-presensi');
  const field = (name) => $(`[data-f="${name}"]`, form);
  const BARIS_MIN = 8;
  const LETTER = { hadir: '', izin: 'I', sakit: 'S', alpa: 'A' };
  const PAY = {
    lunas: ['check-circle-2', 'text-green-600', 'Lunas'],
    sebagian: ['circle-alert', 'text-amber-500', 'Sebagian dibayar'],
    belum: ['wallet', 'text-slate-400', 'Belum dibayar'],
  };
  let data = null;
  let month;
  let year;
  let selected = null;
  let records = new Map();
  let request = 0;

  const key = (student, date) => `${student}|${date}`;

  async function load({ keepScroll = true } = {}) {
    const ticket = ++request;
    const wrap = $('#grid-wrap');
    const scroll = [wrap.scrollLeft, wrap.scrollTop];
    wrap.classList.add('opacity-50');
    await run(null, async () => {
      const result = await api('presensi', { query: { bulan: month, tahun: year, cari: $('#search').value, jenis: $('#jenis input:checked').value, per_page: 500 } });
      if (ticket !== request) return;
      const before = data && data.bulan === result.data.bulan && data.tahun === result.data.tahun ? records : null;
      data = result.data;
      records = new Map(data.presensi.map((p) => [key(p.id_siswa, p.tanggal), p]));
      render();
      // Sorot kotak yang baru berubah.
      if (before) records.forEach((p, k) => {
        const old = before.get(k);
        if (!old || old.status_kehadiran !== p.status_kehadiran || old.status_pembayaran !== p.status_pembayaran) {
          $(`[data-student="${p.id_siswa}"][data-date="${p.tanggal}"]`, grid)?.classList.add('baru');
        }
      });
      if (keepScroll) [wrap.scrollLeft, wrap.scrollTop] = scroll;
      else {
        // Gulir ke hari ini saat pertama membuka bulan berjalan.
        const today = $('.day-head.is-today', grid);
        wrap.scrollLeft = today ? Math.max(0, today.parentElement.offsetLeft - wrap.clientWidth / 2) : 0;
      }
      if (result.meta.total > data.siswa.length) toast(`Menampilkan ${data.siswa.length} dari ${result.meta.total} siswa. Gunakan pencarian.`);
    });
    wrap.classList.remove('opacity-50');
  }

  /** Kolom akhir: total tagihan siswa (semua bulan) dan tombol Bayar Semua. */
  function billCell(s) {
    if (s.sisa_tagihan <= 0) return '<td class="col-bayar text-slate-400">Tidak ada</td>';
    const inMonth = data.presensi.filter((p) => p.id_siswa === s.id_siswa).reduce((sum, p) => sum + p.sisa, 0);
    const other = s.sisa_tagihan - inMonth;
    return `<td class="col-bayar">
      <b class="block text-amber-600">${rupiah(s.sisa_tagihan)}</b>
      ${other > 0 ? `<small class="block text-slate-500">${rupiah(other)} dari bulan lain</small>` : ''}
      <button type="button" class="btn-primary mt-1 !px-3 !py-1 !text-xs" data-pay="${s.id_siswa}">Bayar Semua</button></td>`;
  }

  const jenisTag = (jenis) => (jenis === 'privat'
    ? '<span class="tag-jenis badge-violet">Privat</span>'
    : '<span class="tag-jenis badge-blue">Reguler</span>');

  /** Baris kosong agar tinggi tabel tetap walau siswanya sedikit. */
  function emptyRows(filled) {
    const days = data.kalender.map((d) => `<td class="${d.status_hari === 'libur' ? 'td-libur' : ''} ${d.tanggal === data.hari_ini ? 'td-today' : ''}"><span class="cell"></span></td>`).join('');
    return `<tr class="baris-isi" aria-hidden="true"><th class="col-nama"><span class="siswa"><span class="avatar"></span><span><span class="block">&nbsp;</span><small>&nbsp;</small></span></span></th>${days}<td class="col-bayar"></td></tr>`
      .repeat(Math.max(0, BARIS_MIN - filled));
  }

  function render() {
    const head = data.kalender.map((d, i) => `
      <th class="${d.status_hari === 'libur' ? 'td-libur' : ''}"><button type="button" class="day-head ${d.status_hari === 'libur' ? 'is-libur' : ''} ${d.tanggal === data.hari_ini ? 'is-today' : ''}"
        data-day="${i}" title="${esc(d.nama_libur || d.hari)}"><small>${d.hari.slice(0, 3)}</small>${i + 1}</button></th>`).join('');

    const body = data.siswa.map((s) => `
      <tr><th class="col-nama"><span class="siswa"><img class="avatar" src="${link('assets/img/anak-' + (s.jenis_kelamin === 'P' ? 'p' : 'l') + '.svg')}" alt="">
        <span class="min-w-0"><span class="block">${esc(s.nama_siswa)}</span><small class="ket-siswa">${jenisTag(s.jenis_siswa)}<span>${s.status_siswa === 'nonaktif' ? 'Nonaktif, ' : ''}${data.presensi.filter((p) => p.id_siswa === s.id_siswa && p.status_kehadiran === 'hadir').length} hadir</span></small></span></span></th>
      ${data.kalender.map((d) => {
        const p = records.get(key(s.id_siswa, d.tanggal));
        const off = d.status_hari === 'libur';
        const cls = off ? 'libur' : (p ? p.status_kehadiran : 'kosong');
        const pay = p && PAY[p.status_pembayaran];
        const mark = p ? (LETTER[p.status_kehadiran] || (off ? 'H' : '')) : '';
        const label = [s.nama_siswa, tanggal(d.tanggal), off ? `Libur: ${d.nama_libur || ''}` : '', p ? p.status_kehadiran : 'belum presensi', pay ? pay[2] : ''].filter(Boolean).join(', ');
        return `<td class="${off ? 'td-libur' : ''} ${d.tanggal === data.hari_ini ? 'td-today' : ''}"><button type="button" class="cell cell-${cls}" data-student="${s.id_siswa}" data-date="${d.tanggal}" title="${esc(label)}" aria-label="${esc(label)}">
          ${mark}${pay ? `<span class="cell-pay"><i data-lucide="${pay[0]}" class="${pay[1]}"></i></span>` : ''}</button></td>`;
      }).join('')}${billCell(s)}</tr>`).join('');

    grid.innerHTML = `<thead><tr><th class="col-nama">Nama Siswa</th>${head}<th class="col-bayar">Belum Dibayar</th></tr></thead><tbody>${body}${emptyRows(data.siswa.length)}</tbody>`;
    $('#total-hadir').textContent = data.presensi.filter((p) => p.status_kehadiran === 'hadir').length;
    $('#total-tagih').textContent = rupiah(data.siswa.reduce((sum, s) => sum + s.sisa_tagihan, 0));
    $('#empty').classList.toggle('hidden', data.siswa.length > 0);
    icons();
  }

  function openCell(idSiswa, date) {
    const student = data.siswa.find((s) => s.id_siswa === idSiswa);
    const day = data.kalender.find((d) => d.tanggal === date);
    const record = records.get(key(idSiswa, date));
    selected = { student, day, record };

    let block = '';
    if (day.status_hari === 'libur') block = `Libur: ${day.nama_libur || 'tanpa keterangan'}. Presensi dinonaktifkan.`;
    else if (date > data.hari_ini) block = 'Tanggal ini belum tiba.';
    else if (!record && student.status_siswa !== 'aktif') block = 'Siswa nonaktif tidak dapat dipresensi.';

    form.reset();
    field('nama').textContent = student.nama_siswa;
    field('tanggal').textContent = tanggal(date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    field('tarif').textContent = rupiah(record ? record.tarif_saat_presensi : student.tarif_pertemuan);
    let payment = '<span class="text-slate-400">Belum ada presensi</span>';
    if (record) {
      payment = record.status_pembayaran === 'tidak_ditagih'
        ? '<span class="badge badge-slate">Tidak ditagih</span>'
        : `<span class="badge ${record.status_pembayaran === 'lunas' ? 'badge-green' : 'badge-amber'}">${esc(PAY[record.status_pembayaran][2])}</span>
           <div class="text-xs text-slate-500">Dibayar ${rupiah(record.dibayar)}, sisa ${rupiah(record.sisa)}</div>`;
    }
    field('bayar').innerHTML = payment;
    field('info').textContent = block;
    field('info').classList.toggle('hidden', !block);
    field('fields').disabled = Boolean(block);
    field('simpan').classList.toggle('hidden', Boolean(block));
    field('hapus').classList.toggle('hidden', Boolean(block) || !record || record.dibayar > 0);
    form.elements.status_kehadiran.value = record ? record.status_kehadiran : (block ? '' : 'hadir');
    const paid = record?.status_pembayaran === 'lunas';
    const due = record && record.status_kehadiran === 'hadir' ? record.sisa : (record?.tarif_saat_presensi ?? student.tarif_pertemuan);
    selected.due = paid ? 0 : due;
    form.elements.bayar.checked = paid;
    form.elements.bayar.disabled = paid;
    field('bayar-label').textContent = paid ? 'Sudah lunas' : `Sudah bayar ${rupiah(due)}`;
    togglePay();
    openModal('modal-presensi');
  }

  /** Centang hanya berlaku untuk status hadir. */
  function togglePay() {
    field('bayar-wrap').classList.toggle('hidden', form.elements.status_kehadiran.value !== 'hadir');
  }

  async function finish(result, paid = false) {
    closeModal('modal-presensi');
    if (paid) celebrate();
    toast(result.message);
    await load();
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const tombol = event.submitter;
    const { student, day, record } = selected;
    const status = form.elements.status_kehadiran.value;
    const pay = status === 'hadir' && selected.due > 0 && form.elements.bayar.checked;
    if (pay && !await window.AHHA.konfirmasi({ jenis: 'bayar', judul: 'Catat pembayaran?', nilai: rupiah(selected.due), pesan: `Dari ${student.nama_siswa}. Pembayaran tidak dapat dibatalkan dari aplikasi.`, aksi: 'Ya, catat' })) return;
    const body = { status_kehadiran: status, bayar: pay };
    run(tombol, async () => finish(record
      ? await api(`presensi/${record.id_presensi}`, { method: 'PUT', body })
      : await api('presensi', { method: 'POST', body: { ...body, id_siswa: student.id_siswa, tanggal: day.tanggal } }), pay));
  });
  field('hapus').addEventListener('click', async (event) => {
    const tombol = event.currentTarget; // currentTarget hilang setelah await
    if (!await window.AHHA.konfirmasi({ jenis: 'hapus', judul: 'Hapus presensi?', pesan: `Presensi ${selected.student.nama_siswa} pada tanggal ini akan dihapus.`, aksi: 'Hapus' })) return;
    run(tombol, async () => finish(await api(`presensi/${selected.record.id_presensi}`, { method: 'DELETE' })));
  });

  form.addEventListener('change', togglePay);

  // Event delegation untuk seluruh tabel.
  grid.addEventListener('click', (event) => {
    const cell = event.target.closest('[data-student]');
    const head = event.target.closest('[data-day]');
    if (cell) openCell(Number(cell.dataset.student), cell.dataset.date);
    if (head) window.ModalTanggal.open(data.kalender[head.dataset.day], () => load());
  });

  document.addEventListener('pembayaran:sukses', () => load());
  $('#search').addEventListener('input', debounce(() => load()));
  $('#jenis').addEventListener('change', () => load());
  monthPicker($('#month-nav'), (m, y) => { month = m; year = y; load({ keepScroll: false }); });
})();
