/* Utilitas bersama: API, notifikasi, modal, paginasi. */
window.AHHA = (() => {
  'use strict';
  const base = document.body.dataset.base || '';
  let csrf = document.body.dataset.csrf || '';

  const $ = (selector, root = document) => root.querySelector(selector);
  const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');
  const tanggal = (iso, options = { day: 'numeric', month: 'short', year: 'numeric' }) =>
    iso ? new Date(iso.slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', options) : '-';
  const icons = () => window.lucide && window.lucide.createIcons();
  const link = (path) => `${base}/${path}`;

  function toast(message, type = 'success') {
    const el = document.createElement('div');
    el.className = `pointer-events-auto rounded-lg px-4 py-3 text-sm text-white shadow-lg ${type === 'error' ? 'bg-red-600' : 'bg-slate-900'}`;
    el.textContent = message;
    // Toast harus tampil di atas dialog yang sedang terbuka.
    const open = document.querySelector('dialog[open]');
    let box = $('#toasts');
    if (open) {
      box = $('.toast-dialog', open);
      if (!box) {
        box = document.createElement('div');
        box.className = 'toast-dialog fixed bottom-4 right-4 z-10 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2';
        open.appendChild(box);
      }
    }
    box.appendChild(el);
    setTimeout(() => el.remove(), 4500);
  }

  async function api(path, { method = 'GET', body, query } = {}) {
    const params = query ? '?' + new URLSearchParams(Object.entries(query).filter(([, v]) => v !== '' && v != null)) : '';
    const headers = { Accept: 'application/json' };
    if (method !== 'GET') headers['X-CSRF-Token'] = csrf;
    if (body) headers['Content-Type'] = 'application/json';
    let response;
    try {
      response = await fetch(`${base}/ajax/${path}${params}`, { method, headers, body: body ? JSON.stringify(body) : undefined, credentials: 'same-origin' });
    } catch {
      throw new Error('Tidak dapat terhubung ke server.');
    }
    const result = await response.json().catch(() => null);
    if (response.status === 401) {
      location.href = link('login');
    }
    if (!response.ok || !result?.success) {
      throw new Error(result?.message || `Permintaan gagal (${response.status}).`);
    }
    if (result.data?.csrf) csrf = result.data.csrf;
    return result;
  }

  /** Menonaktifkan tombol selama proses dan menampilkan kesalahan. */
  async function run(button, task) {
    if (button?.disabled) return;
    if (button) button.disabled = true;
    try {
      return await task();
    } catch (error) {
      toast(error.message, 'error');
    } finally {
      if (button) button.disabled = false;
    }
  }

  const loadingRow = (cols) => `<tr><td colspan="${cols}" class="py-8 text-center text-slate-400">Memuat…</td></tr>`;

  function pagination(container, meta, onPage) {
    container.innerHTML = meta.total
      ? `<span>${meta.total} data · halaman ${meta.page} dari ${meta.total_pages}</span>
         <span class="flex gap-2">
           <button type="button" class="btn-secondary" data-page="${meta.page - 1}" ${meta.page <= 1 ? 'disabled' : ''}>Sebelumnya</button>
           <button type="button" class="btn-secondary" data-page="${meta.page + 1}" ${meta.page >= meta.total_pages ? 'disabled' : ''}>Berikutnya</button>
         </span>`
      : '';
    container.onclick = (event) => {
      const button = event.target.closest('[data-page]');
      if (button) onPage(Number(button.dataset.page));
    };
  }

  /** Centang hijau beranimasi setelah pembayaran tersimpan. */
  function celebrate() {
    const el = document.createElement('div');
    el.className = 'sukses';
    el.innerHTML = '<svg viewBox="0 0 100 100"><circle cx="50" cy="50" r="46" fill="#22c55e"/><path d="M28 52 l15 15 l30 -32" fill="none" stroke="#fff" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    // Di dalam dialog yang terbuka bila ada, agar tidak tertutup lapisan dialog.
    (document.querySelector('dialog[open]') || document.body).appendChild(el);
    setTimeout(() => el.remove(), 1700);
  }

  const openModal = (id) => { const d = document.getElementById(id); d.showModal(); return d; };
  const closeModal = (id) => document.getElementById(id).close();

  const GAYA_TANYA = {
    bayar: ['wallet', 'btn-primary'],
    hapus: ['trash-2', 'btn-danger'],
    awas: ['triangle-alert', 'btn-danger'],
    status: ['user-check', 'btn-primary'],
  };

  /** Pengganti confirm() bawaan. Menghasilkan true hanya bila tombol aksi ditekan. */
  function konfirmasi({ judul, pesan, aksi, nilai = '', jenis = 'awas', centang = '' }) {
    if ($('.modal-tanya')) return Promise.resolve(false);
    const [ikon, kelas] = GAYA_TANYA[jenis];
    const d = document.createElement('dialog');
    d.className = `modal modal-tanya tanya-${jenis}`;
    d.setAttribute('aria-labelledby', 'tanya-judul');
    d.setAttribute('aria-describedby', 'tanya-pesan');
    d.innerHTML = `
      <div class="tanya-ikon"><i data-lucide="${ikon}"></i></div>
      <h2 id="tanya-judul">${esc(judul)}</h2>
      ${nilai ? `<p class="tanya-nilai">${esc(nilai)}</p>` : ''}
      <p id="tanya-pesan">${esc(pesan)}</p>
      ${centang ? `<label class="tanya-centang"><input type="checkbox"><span>${esc(centang)}</span></label>` : ''}
      <div class="tanya-tombol">
        <button type="button" class="btn-secondary" value="" autofocus>Batal</button>
        <button type="button" class="${kelas}" value="ya" ${centang ? 'disabled' : ''}>${esc(aksi)}</button>
      </div>`;
    document.body.appendChild(d);
    icons();
    // Tombol aksi baru aktif setelah pilihan dicentang.
    $('input[type="checkbox"]', d)?.addEventListener('change', (event) => { $('[value="ya"]', d).disabled = !event.target.checked; });
    return new Promise((resolve) => {
      d.addEventListener('click', (event) => {
        const tombol = event.target.closest('button');
        if (tombol) d.close(tombol.value);
        else if (event.target === d) d.close(''); // ketuk area gelap = batal
      });
      d.addEventListener('close', () => { d.remove(); resolve(d.returnValue === 'ya'); });
      d.returnValue = '';
      d.showModal();
    });
  }

  function debounce(fn, wait = 300) {
    let timer;
    return (...args) => { clearTimeout(timer); timer = setTimeout(() => fn(...args), wait); };
  }

  /** Navigasi bulan/tahun; memanggil onChange(bulan, tahun). */
  function monthPicker(root, onChange) {
    const month = $('[data-month]', root);
    const year = $('[data-year]', root);
    const emit = () => onChange(Number(month.value), Number(year.value));
    root.addEventListener('change', emit);
    root.addEventListener('click', (event) => {
      const button = event.target.closest('[data-step]');
      if (!button) return;
      const date = new Date(Number(year.value), Number(month.value) - 1 + Number(button.dataset.step), 1);
      if (![...year.options].some((o) => Number(o.value) === date.getFullYear())) return;
      month.value = date.getMonth() + 1;
      year.value = date.getFullYear();
      emit();
    });
    emit();
  }

  document.addEventListener('click', (event) => {
    if (event.target.closest('[data-close]')) event.target.closest('dialog')?.close();
    if (event.target.closest('[data-print]')) window.print();
    if (event.target.closest('[data-toggle-sidebar]')) {
      $('#sidebar').classList.toggle('-translate-x-full');
      $('#sidebar-backdrop').classList.toggle('hidden');
    }
  });

  document.querySelectorAll('[data-ajax-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      run(event.submitter, async () => {
        const result = await api(form.dataset.ajaxForm, { method: form.dataset.method || 'POST', body: Object.fromEntries(new FormData(form)) });
        toast(result.message);
        if ('reset' in form.dataset) {
          form.reset();
          // Token CSRF diperbarui setelah password diganti.
          document.querySelectorAll('input[name="_csrf"]').forEach((input) => { input.value = csrf; });
        }
      });
    });
  });

  icons();
  return { celebrate, konfirmasi, $, esc, rupiah, tanggal, icons, link, toast, api, run, loadingRow, pagination, openModal, closeModal, debounce, monthPicker };
})();
