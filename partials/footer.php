</main>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
<?php if (!empty($extra_js)): foreach ($extra_js as $js): ?>
<script src="assets/js/<?= e($js) ?>.js?v=<?= (int)@filemtime(TL_ROOT . '/assets/js/' . $js . '.js') ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
