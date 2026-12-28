<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Backoffice | Urbix') ?></title>

    <link rel="icon" type="image/png" href="<?= ASSETS_URL ?>images/favicon.png">
    <link rel="stylesheet" href="<?= ADMIN_ASSETS_URL ?>compiled/css/app.css">
    <link rel="stylesheet" href="<?= ADMIN_ASSETS_URL ?>compiled/css/app-dark.css">
    <link rel="stylesheet" href="<?= ADMIN_ASSETS_URL ?>compiled/css/iconly.css">
    <?php foreach (($extraCss ?? []) as $feuille): ?>
    <link rel="stylesheet" href="<?= ASSETS_URL . e($feuille) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . $feuille) ?>">
    <?php endforeach; ?>
</head>
<body>
    <script src="<?= ADMIN_ASSETS_URL ?>static/js/initTheme.js"></script>
