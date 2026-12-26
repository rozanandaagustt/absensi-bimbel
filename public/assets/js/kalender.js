/* Modal MASUK/LIBUR (dipakai halaman presensi dan kalender) serta halaman kalender. */
(() => {
  'use strict';
  const { $, esc, tanggal, icons, toast, api, run, openModal, closeModal, monthPicker } = window.AHHA;
  const form = $('#form-tanggal');
  const field = (name) => $(`[data-f="${name}"]`, form);
  let current = null;
  let onSaved = () => {};

  const toggleName = () => field('nama-wrap').classList.toggle('hidden', form.elements.status_hari.value !== 'libur');

  window.ModalTanggal = {
    open(day, callback) {
      current = day;
      onSaved = callback;
      form.reset();
      field('judul').textContent = tanggal(day.tanggal, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
      field('sumber').textContent = day.sumber === 'admin' ? 'Diatur manual oleh admin' : 'Pengaturan otomatis';
      field('reset').classList.toggle('hidden', day.sumber !== 'admin');
      form.elements.status_hari.value = day.status_hari;
      form.elements.nama_libur.value = day.nama_libur || '';
      toggleName();
      openModal('modal-tanggal');
    },
  };

  async function save(button, options) {
    await run(button, async () => {
      const result = await api(`kalender/${current.tanggal}`, options);
      closeModal('modal-tanggal');
      toast(result.message);
      onSaved(result.data);
    });
  }

  form.addEventListener('change', toggleName);
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const status = form.elements.status_hari.value;
    save(event.submitter, { method: 'PUT', body: { status_hari: status, nama_libur: status === 'libur' ? form.elements.nama_libur.value : '' } });
  });
  field('reset').addEventListener('click', (event) => save(event.currentTarget, { method: 'DELETE' }));

  const calendar = $('#calendar');
  if (!calendar) return;

  let month;
  let year;
  let days = [];
  let request = 0;

  async function load() {
    const ticket = ++request;
    calendar.innerHTML = '<p class="col-span-7 py-8 text-center text-slate-400">Memuat…</p>';
    await run(null, async () => {
      const { data, meta } = await api('kalender', { query: { bulan: month, tahun: year } });
      if (ticket !== request) return;
      days = data;
      const offset = new Date(year, month - 1, 1).getDay();
      const todayDate = new Date();
      const today = [todayDate.getFullYear(), todayDate.getMonth() + 1, todayDate.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
      calendar.innerHTML = '<span></span>'.repeat(offset) + data.map((d, i) => `
        <button type="button" class="cal-day ${d.status_hari === 'libur' ? 'is-libur' : ''} ${d.tanggal === today ? 'is-today' : ''}" data-index="${i}" title="${esc(d.nama_libur || 'Masuk')}">
          <b>${i + 1}${d.sumber === 'admin' ? ' *' : ''}</b><span>${esc(d.status_hari === 'libur' ? d.nama_libur : '')}</span>
        </button>`).join('');
      $('#holiday-list').innerHTML = data.filter((d) => d.status_hari === 'libur' && d.jenis_libur !== 'akhir_pekan').map((d) =>
        `<li class="item"><span class="tgl">${Number(d.tanggal.slice(8))}</span>
          <div class="item-isi"><span class="item-nama">${esc(d.nama_libur)}</span><p>${tanggal(d.tanggal, { weekday: 'long', day: 'numeric', month: 'long' })}, ${esc(d.jenis_libur.replace('_', ' '))}</p></div></li>`).join('')
        || '<li class="memuat">Tidak ada libur di luar akhir pekan.</li>';
      const sync = meta.sinkronisasi;
      const source = { api: 'API', cadangan: 'data cadangan lokal', kosong: 'belum tersedia (hanya akhir pekan)' };
      $('#sync-info').textContent = sync
        ? `Data libur ${year}: ${source[sync.sumber]}, ${sync.jumlah} tanggal, diperbarui ${new Date(sync.waktu * 1000).toLocaleString('id-ID')}. Tanda * = diatur admin.`
        : `Data libur ${year} belum disinkronkan. Tekan tombol Sinkronkan.`;
      icons();
    });
  }

  calendar.addEventListener('click', (event) => {
    const button = event.target.closest('[data-index]');
    if (button) window.ModalTanggal.open(days[button.dataset.index], load);
  });
  $('#sync').addEventListener('click', (event) => run(event.currentTarget, async () => {
    const result = await api('kalender/sinkron', { method: 'POST', body: { tahun: year } });
    toast(result.message, result.data.sumber === 'kosong' ? 'error' : 'success');
    await load();
  }));
  monthPicker($('#month-nav'), (m, y) => { month = m; year = y; load(); });
})();
