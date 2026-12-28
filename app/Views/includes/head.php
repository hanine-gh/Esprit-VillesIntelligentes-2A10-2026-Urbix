<title><?= htmlspecialchars($pageTitle ?? 'Urbix') ?></title>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
<link rel="icon" type="image/png" href="<?= ASSETS_URL ?>images/favicon.png" />
<link rel="stylesheet" href="<?= ASSETS_URL ?>assets/css/main.css?v=4" />
<!-- ?v=date de modification : le navigateur recharge le CSS dès qu'il change (pas besoin de Ctrl+F5) -->
<link rel="stylesheet" href="<?= ASSETS_URL ?>assets/css/auth.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/auth.css') ?>" />
<?php foreach (($extraCss ?? []) as $feuille): ?>
<link rel="stylesheet" href="<?= ASSETS_URL . e($feuille) ?>?v=<?= (int) @filemtime(__DIR__ . '/../' . $feuille) ?>" />
<?php endforeach; ?>
