<?php $title = 'Login'; require APP_PATH . '/views/layouts/header.php'; ?>
<body class="login-bg flex min-h-screen items-center justify-center overflow-x-hidden p-4">
<span class="gelembung"></span><span class="gelembung"></span><span class="gelembung"></span><span class="gelembung"></span>
<main class="relative grid w-full max-w-4xl items-center gap-4 md:grid-cols-2 md:gap-10">
    <div class="text-center text-white">
        <img src="<?= asset('img/belajar.svg') ?>" alt="Anak sedang belajar" class="mx-auto w-full max-w-[14rem] md:max-w-md">
        <p class="hidden text-2xl font-bold md:block">Belajar ceria, administrasi rapi.</p>
        <p class="hidden text-teal-100 md:block">Presensi, pembayaran, dan laporan dalam satu tempat.</p>
    </div>
    <div class="masuk-kartu <?= $error ? 'gagal' : '' ?>">
        <img src="<?= asset('img/logo.png') ?>" alt="" class="masuk-logo">
        <h1 class="text-center text-2xl font-extrabold text-[#0f2e2c]">Bimbel AHHA</h1>
        <p class="mb-5 text-center text-sm text-slate-500">Masuk sebagai admin</p>
        <?php if ($error): ?><div><?php component('alert', ['type' => 'error', 'message' => $error]); ?></div><?php endif; ?>
        <form id="form-masuk" method="post" action="<?= url('login') ?>" class="space-y-3">
            <input type="hidden" name="_csrf" value="<?= e(Auth::csrfToken()) ?>">
            <label class="masuk-isian">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.400 3.600-7 8-7s8 2.600 8 7"/></svg>
                <input name="username" value="<?= e($username) ?>" placeholder=" " required maxlength="50" autocomplete="username" autocapitalize="none" autofocus>
                <span>Username</span>
            </label>
            <label class="masuk-isian">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>
                <input id="password" type="password" name="password" placeholder=" " required maxlength="200" autocomplete="current-password">
                <span>Password</span>
                <button type="button" id="lihat" aria-label="Tampilkan password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="coret" d="M4 4l16 16"/></svg>
                </button>
            </label>
            <button class="masuk-tombol">
                <span class="teks">Masuk</span>
                <svg class="panah" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                <i class="putar" aria-hidden="true"></i>
            </button>
        </form>
        <a class="pasang-link mt-4 block text-center text-sm font-bold text-[#17625f] underline" href="<?= url('pasang') ?>">Pasang aplikasi di HP</a>
    </div>
    <p class="text-center text-xs text-white/60 md:col-span-2">Created by <b class="font-bold text-white/90">OGE TEAM</b></p>
</main>
<script src="<?= asset('js/login.js') ?>"></script>
</body>
</html>
