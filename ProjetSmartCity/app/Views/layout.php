<!DOCTYPE HTML>
<html lang="fr">
<head>
    <?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body class="<?= htmlspecialchars($bodyClass) ?>">
    <div id="page-wrapper">

        <?php require __DIR__ . '/includes/navbar.php'; ?>

        <?= $content ?>

        <?php require __DIR__ . '/includes/footer.php'; ?>

    </div>

    <?php require __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>