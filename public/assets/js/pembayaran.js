/* Modal pembayaran (dipakai beberapa halaman), daftar tagihan, dan riwayat. */
(() => {
  'use strict';
  const { $, esc, rupiah, tanggal, icons, link, toast, api, run, pagination, openModal, closeModal, debounce, celebrate } = window.AHHA;
  const form = $('#form-bayar');

  if (form) {
    const field = (name) => $(`[data-f="${name}"]`, form);
    let studentId = 0;
    let items = [];
    let idempotency = '';

    // getRandomValues tetap tersedia saat diakses lewat http://IP-LAN.
    const newKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('');
    const checked = () => [...field('daftar').querySelectorAll('input:checked')].map((c) => Number(c.value));

    function recalc() {
      const ids = checked();
      const total = items.filter((i) => ids.includes(i.id_presensi)).reduce((sum, i) => sum + i.sisa, 0);
      field('terpilih').textContent = `${ids.length} pertemuan, ${rupiah(total)}`;
      field('semua').checked = items.length > 0 && ids.length === items.length;
      form.elements.jumlah_bayar.value = total || '';
      form.elements.jumlah_bayar.max = total || 0;
      form.elements.metode_pembayaran.value = ids.length > 1 ? 'sekaligus' : 'harian';
      field('konfirmasi').disabled = !ids.length;
      idempotency = newKey();
    }

    async function loadBill(onlyId) {
      field('daftar').innerHTML = '<p class="p-4 text-center text-sm text-slate-400">Memuat…</p>';
      field('konfirmasi').disabled = true;
      await run(null, async () => {
        const { data } = await api('pembayaran/tagihan', { query: { id_siswa: studentId, dari: form.elements.dari.value, sampai: form.elements.sampai.value } });
        items = data.pertemuan;
        field('nama').textContent = data.siswa.nama_siswa;
        field('total').textContent = rupiah(data.total_tagihan);
        field('dibayar').textContent = rupiah(data.sudah_dibayar);
        field('sisa').textContent = rupiah(data.sisa_tagihan);
        field('daftar').innerHTML = items.map((i) => `
          <label class="flex items-center gap-3 px-3 py-2 text-sm hover:bg-slate-50">
            <input type="checkbox" value="${i.id_presensi}" ${!onlyId || onlyId === i.id_presensi ? 'checked' : ''}>
            <span class="flex-1">${tanggal(i.tanggal, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })}
              ${i.dibayar ? `<span class="block text-xs text-amber-600">sudah dibayar ${rupiah(i.dibayar)}</span>` : ''}</span>
            <b>${rupiah(i.sisa)}</b>
          </label>`).join('') || '<p class="p-4 text-center text-sm text-slate-400">Tidak ada tagihan pada periode ini.</p>';
        recalc();
      });
    }

    window.ModalBayar = {
      open(id, onlyId) {
        studentId = id;
        form.reset();
        openModal('modal-bayar');
        loadBill(onlyId);
      },
    };

    field('daftar').addEventListener('change', recalc);
    field('semua').addEventListener('change', (event) => {
      field('daftar').querySelectorAll('input').forEach((c) => { c.checked = event.target.checked; });
      recalc();
    });
    form.elements.dari.addEventListener('change', () => loadBill());
    form.elements.sampai.addEventListener('change', () => loadBill());
    form.elements.jumlah_bayar.addEventListener('input', () => { idempotency = newKey(); });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const tombol = event.submitter;
      const amount = Number(form.elements.jumlah_bayar.value);
      if (!await window.AHHA.konfirmasi({ jenis: 'bayar', judul: 'Catat pembayaran?', nilai: rupiah(amount), pesan: 'Transaksi tidak dapat dibatalkan dari aplikasi.', aksi: 'Ya, catat' })) return;
      run(tombol, async () => {
        const result = await api('pembayaran', {
          method: 'POST',
          body: {
            id_siswa: studentId, id_presensi: checked(), jumlah_bayar: form.elements.jumlah_bayar.value,
            metode_pembayaran: form.elements.metode_pembayaran.value, keterangan: form.elements.keterangan.value,
            kunci_idempoten: idempotency,
          },
        });
        closeModal('modal-bayar');
        celebrate();
        toast(`${result.message} (${result.data.kode_pembayaran})`);
        document.dispatchEvent(new CustomEvent('pembayaran:sukses'));
      });
    });

    document.addEventListener('click', (event) => {
      const button = event.target.closest('[data-pay]');
      if (button) window.ModalBayar.open(Number(button.dataset.pay));
    });
  }

  const billTable = $('#bill-table');
  const historyTable = $('#history-table');
  if (!billTable && !historyTable) return;

  const rows = $('#rows');
  let page = 1;
  let request = 0;

  async function load() {
    const ticket = ++request;
    rows.innerHTML = '<li class="memuat">Memuat…</li>';
    await run(null, async () => {
      const query = { cari: $('#search').value, page };
      if (historyTable) { query.dari = $('#from').value; query.sampai = $('#to').value; }
      const { data, meta } = await api(billTable ? 'pembayaran/tagihan' : 'pembayaran', { query });
      if (ticket !== request) return;
      if (!data.length && page > 1) { page -= 1; return load(); }
      rows.innerHTML = data.map((r) => billTable ? `
        <li class="item">
          <img class="avatar" src="${link('assets/img/anak-' + (r.jenis_kelamin === 'P' ? 'p' : 'l') + '.svg')}" alt="">
          <div class="item-isi">
            <a class="item-nama" href="${link('siswa/' + r.id_siswa)}">${esc(r.nama_siswa)}</a>
            <p>${r.jumlah_pertemuan} pertemuan${r.sudah_dibayar > 0 ? `, dibayar ${rupiah(r.sudah_dibayar)}` : ''}</p>
            ${r.sudah_dibayar > 0 ? `<div class="meter"><span style="width:${Math.round(100 * r.sudah_dibayar / r.total_tagihan)}%"></span></div>` : ''}
          </div>
          <div class="item-angka">
            <b class="text-amber-600">${rupiah(r.sisa_tagihan)}</b>
            <button type="button" class="btn-primary !rounded-full" data-pay="${r.id_siswa}">Bayar</button>
          </div>
        </li>` : `
        <li class="item">
          <span class="avatar warna-0" aria-hidden="true"><i data-lucide="receipt" class="h-4 w-4"></i></span>
          <div class="item-isi">
            <a class="item-nama" href="${link('pembayaran/' + r.id_pembayaran)}">${esc(r.nama_siswa)}</a>
            <p>${tanggal(r.tanggal_pembayaran)} ${esc(r.tanggal_pembayaran.slice(11, 16))}, <span class="capitalize">${esc(r.metode_pembayaran)}</span></p>
            <p>${esc(r.kode_pembayaran)}</p>
          </div>
          <div class="item-angka"><b>${rupiah(r.jumlah_bayar)}</b></div>
        </li>`).join('');
      $('#total-siswa').textContent = meta.total;
      $('#grand-total').textContent = rupiah(meta.total_nominal);
      $('#empty').classList.toggle('hidden', data.length > 0);
      pagination($('#pagination'), meta, (next) => { page = next; load(); });
      icons();
    });
  }

  const restart = () => { page = 1; load(); };
  $('#search').addEventListener('input', debounce(restart));
  if (historyTable) {
    $('#from').addEventListener('change', restart);
    $('#to').addEventListener('change', restart);
  }
  document.addEventListener('pembayaran:sukses', load);
  load();
})();
