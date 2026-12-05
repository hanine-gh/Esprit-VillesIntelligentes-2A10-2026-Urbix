<?php
require __DIR__ . '/partials/head.php';
?>
<div id="app">
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <div id="main">
        <?php require __DIR__ . '/partials/header.php'; ?>
        <?= $content ?>
        <?php require __DIR__ . '/partials/footer.php'; ?>
    </div>
</div>
<?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>