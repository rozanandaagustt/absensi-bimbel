<div class="absen-bar mb-3">
    <?php component('month-nav'); ?>
    <button type="button" class="btn-primary !rounded-full" id="sync"><i data-lucide="refresh-cw" class="h-4 w-4"></i>Sinkronkan Hari Libur</button>
</div>
<div class="absen-buku p-2 sm:p-4">
    <div class="grid grid-cols-7 gap-1 border-b-2 border-[#0f4845] pb-2 text-center text-xs font-semibold text-slate-500">
        <?php foreach (NAMA_HARI as $day): ?><span><?= mb_substr($day, 0, 3) ?></span><?php endforeach; ?>
    </div>
    <div id="calendar" class="mt-2 grid grid-cols-7 gap-1"></div>
</div>
<p id="sync-info" class="mt-2 text-xs text-slate-500"></p>
<section class="mt-4">
    <div class="section-head"><h2>Libur bulan ini</h2></div>
    <div class="absen-buku"><ul id="holiday-list" class="daftar"></ul></div>
</section>
<?php component('modal', ['id' => 'modal-tanggal', 'title' => 'Pengaturan Tanggal', 'body' => 'kalender/modal']); ?>
