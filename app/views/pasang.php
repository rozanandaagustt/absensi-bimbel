<?php $title = 'Pasang Aplikasi'; require APP_PATH . '/views/layouts/header.php'; ?>
<body class="login-bg flex min-h-screen items-center justify-center p-4">
<main class="masuk-kartu pasang-kartu">
    <img src="<?= asset('img/pwa/ikon-192.png') ?>" alt="" class="pasang-ikon">
    <h1 class="text-center text-2xl font-extrabold text-[#0f2e2c]">Bimbel AHHA</h1>
    <p id="pasang-ket" class="pasang-ket" aria-live="polite">Pasang di HP atau komputer agar terbuka di jendela sendiri, tanpa baris alamat.</p>
    <button type="button" id="pasang" class="masuk-tombol" hidden>Pasang Aplikasi</button>
    <ol id="pasang-ios" class="pasang-langkah" hidden>
        <li>Buka halaman ini di <b>Safari</b>.</li>
        <li>Ketuk tombol <b>Bagikan</b> (kotak dengan panah ke atas).</li>
        <li>Pilih <b>Tambahkan ke Layar Utama</b>, lalu <b>Tambah</b>.</li>
    </ol>
    <a class="pasang-buka" href="<?= url('dashboard') ?>">Buka lewat browser saja</a>
</main>
<script src="<?= asset('js/pasang.js') ?>"></script>
</body>
</html>
