<?php
// Common page frame: head, menu, then the page content
defined('URBIX_TRAIN') || exit;
?>
<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?></title>
        <link rel="stylesheet" href="public/css/style.css">
    </head>

    <body<?= $bodyClass !== '' ? ' class="' . htmlspecialchars($bodyClass) . '"' : '' ?>>

        <input type="checkbox" id="theme-toggle" class="theme-toggle">
        <label for="theme-toggle" class="theme-switch" title="Day / night mode"><span class="sr-only">Day / night mode</span></label>

        <?php require __DIR__ . '/partials/nav.php'; ?>

        <?= $content ?>

        <script src="public/js/controle.js"></script>

    </body>

</html>

