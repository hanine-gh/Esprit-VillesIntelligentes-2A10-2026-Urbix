<?php
/**
 * Vue : page d'accueil Urbix (template TXT).
 * Variables : $chiffres (icone, libelle, valeur), $isLoggedIn, $currentRole, $currentTypeService
 */
$services = [
    ['fa-bus',         'Bus',         'Trajets, arrêt à la demande et ticket en ligne avec QR code.',            'trajets-disponibles',   'Voir les trajets'],
    ['fa-bicycle',     'Location',    'Vélos et trottinettes en libre-service, déverrouillage par code PIN.',      'location',              'Louer un véhicule'],
    ['fa-train',       'Train',       'Horaires, lignes, carte en direct et alertes de perturbation.',             'train-disponibles',     'Trouver un train'],
    ['fa-shuttle-van', 'Louage',      'Réservation de place et billet PDF avec QR code envoyé par e-mail.',        'louage-recherche',      'Réserver une place'],
    ['fa-car-side',    'Covoiturage', 'Trajets partagés, recommandations et avis des passagers.',                  'covoiturage',           'Partager un trajet'],
    ['fa-tools',       'Maintenance', 'Signalez une panne sur un transport et suivez sa réparation.',              'maintenance&amp;mpage=frontoffice', 'Signaler une panne'],
];
?>
<!-- Bandeau principal -->
<section id="banner">
    <div class="content">
        <h2>Toute la mobilité de votre ville, en un seul compte</h2>
        <p>Bus, train, louage, location, covoiturage et maintenance : réservez, payez et suivez vos trajets en ligne.</p>
        <?php if (!$isLoggedIn): ?>
            <a href="#auth-modal" class="button" data-auth-open>Créer un compte</a>
            <a href="#auth-modal" class="button alt" data-auth-open>Se connecter</a>
        <?php elseif ($currentRole === 'admin'): ?>
            <a href="<?= BASE_URL ?>index.php?page=admin" class="button">Espace Admin</a>
            <a href="#services" class="button alt scrolly">Voir les services</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>index.php?page=dashboard" class="button">Mon espace</a>
            <a href="<?= BASE_URL ?>index.php?page=trajets-disponibles" class="button alt">Acheter un ticket</a>
        <?php endif; ?>
    </div>
</section>

<!-- Main -->
<section id="main">
    <div class="container">
        <div class="row gtr-200">

            <?php if (!empty($chiffres)): ?>
            <!-- Chiffres en direct (calculés dans la base commune urbix_db) -->
            <div class="col-12">
                <section class="box home-chiffres" aria-label="Urbix en chiffres">
                    <h2 class="major"><span>Urbix en direct</span></h2>
                    <ul class="home-chiffres-liste">
                        <?php foreach ($chiffres as $c): ?>
                            <li>
                                <i class="fas <?= e($c['icone']) ?>" aria-hidden="true"></i>
                                <strong><?= (int) $c['valeur'] ?></strong>
                                <span><?= e($c['libelle']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            </div>
            <?php endif; ?>

            <!-- Les 6 services -->
            <div class="col-12" id="services">
                <section class="box features">
                    <h2 class="major"><span>Nos services</span></h2>
                    <div class="row home-services">
                        <?php foreach ($services as [$icone, $titre, $texte, $page, $bouton]): ?>
                            <div class="col-4 col-6-medium col-12-small">
                                <section class="home-service">
                                    <span class="home-service-icone"><i class="fas <?= e($icone) ?>" aria-hidden="true"></i></span>
                                    <h3><?= e($titre) ?></h3>
                                    <p><?= e($texte) ?></p>
                                    <a href="<?= BASE_URL ?>index.php?page=<?= $page ?>" class="button small"><?= e($bouton) ?></a>
                                </section>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

        </div>
    </div>
</section>
