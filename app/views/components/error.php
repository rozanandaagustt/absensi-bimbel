<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kesalahan · Bimbel AHHA</title>
<link rel="stylesheet" href="<?= asset('css/output.css') ?>"></head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 p-4">
    <div class="card max-w-md p-8 text-center">
        <p class="text-4xl font-bold text-slate-300"><?= (int) $status ?></p>
        <p class="my-4 text-slate-700"><?= e($message) ?></p>
        <a class="btn-primary" href="<?= url('dashboard') ?>">Kembali ke Dashboard</a>
    </div>
</body>
</html>
