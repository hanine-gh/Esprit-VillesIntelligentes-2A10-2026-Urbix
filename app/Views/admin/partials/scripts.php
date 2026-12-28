<script src="<?= ADMIN_ASSETS_URL ?>static/js/components/dark.js"></script>
<script src="<?= ADMIN_ASSETS_URL ?>extensions/perfect-scrollbar/perfect-scrollbar.min.js"></script>
<script src="<?= ADMIN_ASSETS_URL ?>compiled/js/app.js"></script>

<!-- Même contrôle de saisie JS que le frontoffice + confirmation des suppressions -->
<script src="<?= ASSETS_URL ?>assets/js/auth-validation.js"></script>
<script src="<?= ADMIN_ASSETS_URL ?>js/trajet-validation.js"></script>
<script src="<?= ASSETS_URL ?>assets/js/modules-validation.js"></script>
<script src="<?= ADMIN_ASSETS_URL ?>js/admin.js"></script>
<!-- Scripts propres à la page (ex : graphiques du module Maintenance) -->
<?php foreach (($extraJs ?? []) as $script): ?>
<script src="<?= ASSETS_URL . e($script) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . $script) ?>"></script>
<?php endforeach; ?>
