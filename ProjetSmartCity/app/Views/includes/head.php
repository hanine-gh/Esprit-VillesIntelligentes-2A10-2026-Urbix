<title><?= htmlspecialchars($pageTitle ?? 'Smart City') ?></title>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
<link rel="stylesheet" href="<?= ASSETS_URL ?>assets/css/main.css?v=<?= filemtime(__DIR__ . '/../assets/css/main.css') ?>" />
<?php if (($currentPage ?? '') === 'tracking'): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<?php endif; ?>