/* Halaman masuk: tampilkan password dan status memuat pada tombol. */
(() => {
  'use strict';
  const form = document.getElementById('form-masuk');
  const tombol = form.querySelector('.masuk-tombol');
  const teks = tombol.querySelector('.teks');
  const password = document.getElementById('password');
  const lihat = document.getElementById('lihat');
  let mengirim = false;

  lihat.addEventListener('click', () => {
    const tampil = password.type === 'password';
    password.type = tampil ? 'text' : 'password';
    lihat.setAttribute('aria-pressed', String(tampil));
    lihat.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
  });

  const atur = (memuat) => {
    mengirim = memuat;
    tombol.classList.toggle('memuat', memuat);
    teks.textContent = memuat ? 'Memeriksa…' : 'Masuk';
  };
  form.addEventListener('submit', (event) => {
    if (mengirim) event.preventDefault(); // cegah kirim ganda
    else atur(true);
  });
  // Kembali lewat tombol browser: pulihkan tombol.
  window.addEventListener('pageshow', () => atur(false));
})();
