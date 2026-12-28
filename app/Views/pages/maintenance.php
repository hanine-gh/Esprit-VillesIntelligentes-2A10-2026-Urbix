<?php
/**
 * Vue : page du module Maintenance affichée dans le design du site.
 * Variables : $contenu (HTML produit par les vues d'origine du module, déjà échappé par celles-ci),
 *             $front (bool), $titre, $mpage
 */
?>
<?php if ($front): ?>
<section class="wrapper style1">
    <div class="container">
        <nav class="mnt-subnav" aria-label="Maintenance">
            <a href="<?= BASE_URL ?>index.php?page=maintenance&amp;mpage=accueil" class="<?= $mpage === 'accueil' ? 'active' : '' ?>"><i class="fas fa-tools"></i> Accueil maintenance</a>
            <a href="<?= BASE_URL ?>index.php?page=maintenance&amp;mpage=frontoffice" class="<?= $mpage === 'frontoffice' ? 'active' : '' ?>"><i class="fas fa-exclamation-triangle"></i> Signaler une panne</a>
            <a href="<?= BASE_URL ?>index.php?page=maintenance&amp;mpage=suivre" class="<?= $mpage === 'suivre' ? 'active' : '' ?>"><i class="fas fa-search"></i> Suivre un signalement</a>
        </nav>
        <div class="mnt mnt-front">
            <?= $contenu ?>
        </div>
    </div>
</section>
<?php else: ?>
<div class="page-heading">
    <h3><?= e($titre) ?></h3>
    <p class="text-subtitle text-muted">Module Maintenance — pannes, ordres de réparation et techniciens.</p>
</div>
<div class="page-content">
    <div class="mnt mnt-back">
        <?= $contenu ?>
    </div>
</div>
<?php endif; ?>
