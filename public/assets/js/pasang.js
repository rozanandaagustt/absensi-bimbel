(() => {
  'use strict';
  const tombol = document.getElementById('pasang');
  const ket = document.getElementById('pasang-ket');
  const ua = navigator.userAgent;
  const ios = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  // Browser di dalam aplikasi lain (Instagram, Facebook, dll.) tidak bisa memasang.
  const dalamAplikasi = /Instagram|FBAN|FBAV|Line\/|; wv\)/.test(ua);
  let acara = null;
  let tunggu = 0;

  const tulis = (teks) => { ket.textContent = teks; };

  if (window.matchMedia('(display-mode: standalone)').matches || navigator.standalone) {
    tulis('Anda sudah memakai aplikasinya.');
    document.querySelector('.pasang-buka').textContent = 'Buka Beranda';
    return;
  }
  if (ios) {
    document.getElementById('pasang-ios').hidden = false;
    return;
  }
  tombol.hidden = false;
  if (dalamAplikasi) {
    tulis('Halaman ini terbuka di dalam aplikasi lain. Buka di Chrome untuk memasang.');
    tombol.textContent = 'Buka di Chrome';
    tombol.addEventListener('click', () => {
      location.href = `intent://${location.host}${location.pathname}#Intent;scheme=https;package=com.android.chrome;end`;
    });
    return;
  }

  // Chrome baru memberi izin setelah halaman diketuk dan dilihat sekitar 30 detik.
  tombol.disabled = true;
  tombol.textContent = 'Menyiapkan…';
  tulis('Tunggu sekitar 30 detik sambil membiarkan halaman ini terbuka, dan ketuk layar sekali.');
  tunggu = setTimeout(() => {
    tombol.hidden = true;
    tulis('Tombol pasang tidak muncul. Mungkin aplikasinya sudah terpasang, cek layar utama HP. Kalau belum, buka menu ⋮ di Chrome lalu pilih "Instal aplikasi".');
  }, 45000);

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    clearTimeout(tunggu);
    acara = event;
    tombol.hidden = false;
    tombol.disabled = false;
    tombol.textContent = 'Pasang Aplikasi';
    tulis('Siap dipasang.');
  });
  tombol.addEventListener('click', async () => {
    if (!acara) return;
    const dipakai = acara;
    acara = null;
    tombol.disabled = true;
    await dipakai.prompt();
    const { outcome } = await dipakai.userChoice;
    tombol.hidden = true;
    tulis(outcome === 'accepted'
      ? 'Sedang dipasang. Sebentar lagi ikonnya muncul di layar utama HP.'
      : 'Pemasangan dibatalkan. Muat ulang halaman untuk mencoba lagi.');
  });
  window.addEventListener('appinstalled', () => {
    clearTimeout(tunggu);
    tombol.hidden = true;
    tulis('Sudah terpasang. Buka dari ikon Bimbel AHHA di layar utama HP.');
  });
})();
