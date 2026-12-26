<div id="toasts" class="pointer-events-none fixed bottom-24 right-4 lg:bottom-4 z-[60] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2" aria-live="polite"></div>
<script src="<?= asset('js/vendor/lucide.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($scripts ?? [] as $script): ?>
    <script src="<?= asset("js/$script.js") ?>"></script>
<?php endforeach; ?>
</body>
</html>
