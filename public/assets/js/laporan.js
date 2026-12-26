(() => {
  'use strict';
  const { $, esc, rupiah, tanggal, link, api, run, loadingRow } = window.AHHA;
  const form = $('#report-form');
  const group = form.dataset.group;

  const format = (value, type) => {
    if (value === null || value === undefined || value === '') return '-';
    if (type === 'uang') return rupiah(value);
    if (type === 'tanggal') return tanggal(value);
    return esc(value);
  };

  function toggle() {
    const type = form.elements.jenis.value;
    form.querySelectorAll('[data-for]').forEach((el) => {
      const show = el.dataset.for.split(' ').includes(type);
      el.classList.toggle('hidden', !show);
      el.querySelectorAll('input,select').forEach((input) => { input.disabled = !show; });
    });
    const student = form.elements.id_siswa;
    student.required = type === 'per_siswa' && group === 'presensi';
    student.options[0].text = student.required ? 'Pilih siswa…' : 'Semua siswa';
  }

  async function load() {
    if (!form.reportValidity()) return;
    const query = Object.fromEntries(new FormData(form));
    $('[data-export]', form).href = link('laporan/ekspor') + '?' + new URLSearchParams({ ...query, kelompok: group });
    const table = $('#report-table');
    table.innerHTML = `<tbody>${loadingRow(1)}</tbody>`;
    await run(null, async () => {
      const rows = [];
      let page = 1;
      let report;
      let meta;
      do {
        const result = await api(`laporan/${group}`, { query: { ...query, page, per_page: 1000 } });
        report = result.data;
        meta = result.meta;
        rows.push(...report.baris);
        page += 1;
      } while (page <= meta.total_pages);

      const align = (c) => (['uang', 'angka'].includes(c.tipe) ? 'text-right' : '');
      table.innerHTML = `<thead><tr>${report.kolom.map((c) => `<th class="${align(c)}">${esc(c.label)}</th>`).join('')}</tr></thead>
        <tbody>${rows.map((r) => `<tr>${report.kolom.map((c) => `<td class="${align(c)}">${format(r[c.key], c.tipe)}</td>`).join('')}</tr>`).join('')}</tbody>`;
      $('#report-title').textContent = report.judul;
      $('#report-period').textContent = report.periode ? `Periode ${tanggal(report.periode.dari)} – ${tanggal(report.periode.sampai)}` : '';
      $('#report-summary').innerHTML = report.ringkasan.map((s) => `<span>${esc(s.label)}: <b>${format(s.nilai, s.tipe)}</b></span>`).join('');
      $('#empty').classList.toggle('hidden', rows.length > 0);
    });
  }

  async function loadStudents() {
    let page = 1;
    let pages = 1;
    const options = [];
    do {
      const { data, meta } = await api('siswa', { query: { per_page: 100, page } });
      options.push(...data.map((s) => `<option value="${s.id_siswa}">${esc(s.nama_siswa)}</option>`));
      pages = meta.total_pages;
      page += 1;
    } while (page <= pages);
    form.elements.id_siswa.insertAdjacentHTML('beforeend', options.join(''));
  }

  form.addEventListener('submit', (event) => { event.preventDefault(); load(); });
  form.elements.jenis.addEventListener('change', () => {
    toggle();
    $('#report-table').innerHTML = '';
    $('#report-summary').innerHTML = '';
    if (!(group === 'presensi' && form.elements.jenis.value === 'per_siswa')) load();
  });

  run(null, loadStudents).then(() => {
    toggle();
    if (!(group === 'presensi' && form.elements.jenis.value === 'per_siswa')) load();
  });
})();
