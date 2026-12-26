<?php $style = ($type ?? '') === 'error' ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-800'; ?>
<div class="no-print mb-4 flex items-start gap-2 rounded-lg border px-4 py-3 text-sm <?= $style ?>" role="alert">
    <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i><span><?= e($message) ?></span>
</div>
