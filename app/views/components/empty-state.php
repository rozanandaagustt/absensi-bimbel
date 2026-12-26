<div id="<?= e($id ?? 'empty') ?>" class="hidden px-4 py-12 text-center text-slate-500">
    <img src="<?= asset('img/kosong.svg') ?>" alt="" class="mx-auto mb-2 w-36">
    <p><?= e($message ?? 'Belum ada data.') ?></p>
</div>
