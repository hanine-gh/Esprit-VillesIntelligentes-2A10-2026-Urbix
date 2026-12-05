<?php $currentPage = $currentPage ?? ''; ?>
<!-- Header -->
<header id="header">
    <div class="logo container">
        <div>
            <h1><a href="<?= BASE_URL ?>index.php?page=home" id="logo">Urbix</a></h1>
            <p>Gestion des louages Smart City</p>
        </div>
    </div>
</header>

<!-- Nav -->
<nav id="nav">
    <ul>
        <li class="<?= navActive('home', $currentPage) ?>"><a href="<?= BASE_URL ?>index.php?page=home">Accueil</a></li>
        <li class="<?= navActive('car', $currentPage) ?>"><a href="<?= BASE_URL ?>index.php?page=car">Voiture</a></li>
        <li class="<?= navActive('covoiturage', $currentPage) ?>"><a href="<?= BASE_URL ?>index.php?page=covoiturage">Covoiturage</a></li>
        <li class="<?= navActive('louages', $currentPage) ?>"><a href="<?= BASE_URL ?>index.php?page=louages">Louage</a>
            <ul>
                <li><a href="<?= BASE_URL ?>index.php?page=louages">Tarifs</a></li>
                <li><a href="<?= BASE_URL ?>index.php?page=search">Rechercher</a></li>
                <li><a href="<?= BASE_URL ?>index.php?page=stations">Stations</a></li>
                <li><a href="<?= BASE_URL ?>index.php?page=tracking">Suivi</a></li>
                <li><a href="<?= BASE_URL ?>index.php?page=my-reservations">Réservations</a></li>
                <li><a href="<?= BASE_URL ?>index.php?page=reclamation">Réclamation</a></li>
            </ul>
        </li>
        <li class="<?= navActive('metro', $currentPage) ?>"><a href="<?= BASE_URL ?>index.php?page=metro">Métro</a></li>
        <li class="<?= navActive('location-voitures', $currentPage) ?>"><a href="<?= BASE_URL ?>index.php?page=location-voitures">Location</a></li>
        <li class="<?= navActive('mecanique', $currentPage) ?>"><a href="<?= BASE_URL ?>index.php?page=mecanique">Mécanique</a></li>
        <li><a href="<?= BACKOFFICE_URL ?>index.php?page=login">Espace Admin</a></li>
    </ul>
</nav>
