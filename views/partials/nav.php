<?php
// Navigation menu (public, admin or user)
defined('URBIX_TRAIN') || exit;
$cur = fn(string $p): string => $currentPage === $p ? ' aria-current="page"' : '';
?>
<nav>
    <ul>
        <li><a href="index.php?page=accueil"<?= $cur('accueil') ?>>Home</a></li>
        <?php if ($nav === 'admin'): ?>
            <li><a href="index.php?page=espace-admin"<?= $cur('espace-admin') ?>>Administration</a><ul><li><a href="index.php?page=admin"<?= $cur('admin') ?>>Dashboard</a></li><li><a href="index.php?page=trains"<?= $cur('trains') ?>>Metro management</a></li><li><a href="index.php?page=lignes"<?= $cur('lignes') ?>>Line management</a></li><li><a href="index.php?page=horaires"<?= $cur('horaires') ?>>Schedule management</a></li><li><a href="index.php?page=alertes-admin"<?= $cur('alertes-admin') ?>>Alert management</a></li></ul></li><li><a href="index.php?page=deconnexion">Log out</a></li>
        <?php elseif ($nav === 'user'): ?>
            <li><a href="index.php?page=espace-utilisateur"<?= $cur('espace-utilisateur') ?>>User space</a><ul><li><a href="index.php?page=trains-disponibles"<?= $cur('trains-disponibles') ?>>Available metros</a></li><li><a href="index.php?page=suivi-trains"<?= $cur('suivi-trains') ?>>Metro tracking</a></li><li><a href="index.php?page=network"<?= $cur('network') ?>>Lines and metros</a></li><li><a href="index.php?page=carte"<?= $cur('carte') ?>>Metro map</a></li><li><a href="index.php?page=horaires-voyageur"<?= $cur('horaires-voyageur') ?>>Metro schedules</a></li><li><a href="index.php?page=alertes"<?= $cur('alertes') ?>>Alerts and disruptions</a></li></ul></li><li><a href="index.php?page=deconnexion">Log out</a></li>
        <?php else: ?>
            <li><a href="index.php?page=connexion-utilisateur"<?= $cur('connexion-utilisateur') ?>>User login</a></li>
            <li><a href="index.php?page=connexion-admin"<?= $cur('connexion-admin') ?>>Admin login</a></li>
        <?php endif; ?>
    </ul>
</nav>

