(() => {
  'use strict';
  const { $, esc, rupiah, icons, link, api, run } = window.AHHA;
  const money = ['pemasukan_hari_ini', 'pemasukan_bulan_ini', 'tagihan_belum_lunas'];

  /** Angka berjalan naik; langsung tampil bila pengguna mengurangi animasi. */
  function countUp(el, target, format) {
    if (!target || matchMedia('(prefers-reduced-motion: reduce)').matches) { el.textContent = format(target); return; }
    const start = performance.now();
    const step = (now) => {
      const t = Math.min(1, (now - start) / 800);
      el.textContent = format(Math.round(target * (1 - (1 - t) ** 3)));
      if (t < 1) requestAnimationFrame(step);
      else el.textContent = format(target);
    };
    requestAnimationFrame(step);
  }

  async function loadBills() {
    const { data } = await api('pembayaran/tagihan', { query: { per_page: 8 } });
    $('#top-bills').innerHTML = data.map((s) => `
      <article class="card w-60 p-3">
        <a href="${link('siswa/' + s.id_siswa)}" class="flex items-center gap-2">
          <img class="h-11 w-11 shrink-0" src="${link('assets/img/anak-' + (s.jenis_kelamin === 'P' ? 'p' : 'l') + '.svg')}" alt="">
          <span class="min-w-0"><span class="block truncate font-semibold">${esc(s.nama_siswa)}</span><span class="block text-xs text-slate-500">${s.jumlah_pertemuan} pertemuan</span></span>
        </a>
        <div class="mt-2 flex items-center justify-between gap-2">
          <b class="text-amber-600">${rupiah(s.sisa_tagihan)}</b>
          <button type="button" class="btn-primary !rounded-full !px-3 !py-1 !text-xs" data-pay="${s.id_siswa}">Bayar</button>
        </div>
      </article>`).join('') || '<p class="card w-full p-6 text-center text-sm text-slate-500">Semua pertemuan sudah lunas.</p>';
  }

  const load = () => run(null, async () => {
    const [{ data }] = await Promise.all([api('dashboard'), loadBills()]);
    document.querySelectorAll('[data-stat]').forEach((el) => {
      const key = el.dataset.stat;
      countUp(el, data[key], money.includes(key) ? rupiah : String);
    });
    if (data.hari_ini.status_hari === 'libur') {
      const note = $('#holiday-note');
      note.querySelector('span').textContent = `Hari ini libur: ${data.hari_ini.nama_libur || 'tanpa keterangan'}.`;
      note.classList.replace('hidden', 'flex');
    }
    const max = Math.max(1, ...data.grafik_pemasukan.map((m) => m.total));
    $('#chart').innerHTML = data.grafik_pemasukan.map((m) => `
      <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="${rupiah(m.total)}">
        <span class="text-[10px] text-slate-500">${m.total ? (m.total >= 1000 ? Math.round(m.total / 1000) + 'rb' : m.total) : ''}</span>
        <div class="bar w-full rounded-t bg-gradient-to-t from-brand-600 to-teal-400" style="height:${Math.max(m.total ? 4 : 1, (m.total / max) * 80)}%"></div>
        <span class="text-xs text-slate-500">${esc(m.label)}</span>
      </div>`).join('');
    icons();
  });

  document.addEventListener('pembayaran:sukses', load);
  load();
})();
