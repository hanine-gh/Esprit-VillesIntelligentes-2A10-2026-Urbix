<script src="<?= ASSETS_URL ?>assets/js/jquery.min.js"></script>
<script src="<?= ASSETS_URL ?>assets/js/jquery.dropotron.min.js"></script>
<script src="<?= ASSETS_URL ?>assets/js/jquery.scrolly.min.js"></script>
<script src="<?= ASSETS_URL ?>assets/js/browser.min.js"></script>
<script src="<?= ASSETS_URL ?>assets/js/breakpoints.min.js"></script>
<script src="<?= ASSETS_URL ?>assets/js/util.js"></script>
<script src="<?= ASSETS_URL ?>assets/js/main.js"></script>
<?php if (($currentPage ?? '') === 'tracking'): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>