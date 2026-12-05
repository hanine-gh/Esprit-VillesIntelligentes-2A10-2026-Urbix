<?php require __DIR__ . '/partials/head.php'; ?>
<body>
    <div id="app">
        <div id="main" class="layout-horizontal">
            
            <!-- Inclusion de la barre horizontale -->
            <?php require __DIR__ . '/partials/horizontal-header.php'; ?>

            <div class="content-wrapper container">
                <!-- C'est ici que s'affiche le contenu de ta page utilisateur (ex: user_home.php) -->
                <?= $content ?>
            </div>

            <!-- Footer -->
            <?php require __DIR__ . '/partials/footer.php'; ?>
        </div>
    </div>
<?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>