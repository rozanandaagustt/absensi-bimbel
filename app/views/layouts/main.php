<?php require __DIR__ . '/header.php'; ?>
<body class="bg-slate-50 text-slate-800" data-base="<?= e(base_path_url()) ?>" data-csrf="<?= e(Auth::csrfToken()) ?>">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="min-w-0 lg:pl-64">
    <?php require __DIR__ . '/navbar.php'; ?>
    <main class="p-4 pb-28 lg:p-8">
        <?php if (password_verify('admin123', Auth::user()['password'] ?? '') && !in_array($active ?? '', ['pengaturan', 'dashboard'], true)): ?>
            <?php component('alert', ['type' => 'warning', 'message' => 'Anda masih memakai password bawaan. Segera ganti di menu Pengaturan.']); ?>
        <?php endif; ?>
        <?= $content ?>
        <p class="no-print mt-8 text-center text-xs text-slate-400">Created by <b class="font-bold text-slate-500">OGE TEAM</b></p>
    </main>
</div>
<?php require __DIR__ . '/bottom-nav.php'; ?>
<?php require __DIR__ . '/footer.php'; ?>
