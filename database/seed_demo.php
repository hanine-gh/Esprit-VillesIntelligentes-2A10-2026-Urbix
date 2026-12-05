<?php
// =====================================================
// Jeu de données de démonstration aléatoire pour la base « smartcity ».
// Usage : php database/seed_demo.php
// Ré-exécutable : vide les tables de démonstration puis les régénère.
// =====================================================

$pdo = new PDO('mysql:host=localhost;dbname=smartcity;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

function pick(array $items) {
    return $items[array_rand($items)];
}

// ---------- Listes de base ----------
$prenoms = ['Ahmed', 'Mohamed', 'Sami', 'Youssef', 'Ali', 'Karim', 'Nizar', 'Hatem', 'Bilel', 'Anis',
            'Walid', 'Rami', 'Seif', 'Aymen', 'Amine', 'Habib', 'Moez', 'Chokri', 'Slim', 'Tarek'];
$noms    = ['Ben Ali', 'Trabelsi', 'Gharbi', 'Bouazizi', 'Mansouri', 'Jaziri', 'Chaabane', 'Mejri',
            'Ferchichi', 'Hamdi', 'Khelifi', 'Bouhlel', 'Nasri', 'Sassi', 'Ayari', 'Zaidi', 'Belhaj',
            'Karoui', 'Riahi', 'Sellami'];

$modeles = [
    ['Fiat Ducato', 8], ['Mercedes Sprinter', 9], ['Peugeot Boxer', 8], ['Renault Master', 9],
    ['Citroën Jumper', 8], ['Toyota HiAce', 14], ['Iveco Daily', 15], ['Ford Transit', 9],
    ['Volkswagen Crafter', 9], ['Renault Trafic', 8],
];

// ---------- 1. Nettoyage des tables de démonstration ----------
$pdo->exec('DELETE FROM louage_reservations');
$pdo->exec('DELETE FROM louage_reclamations');
$pdo->exec('DELETE FROM louage_notifications');
$pdo->exec('DELETE FROM louage_horaires');
$pdo->exec('DELETE FROM louage_clients');

// ---------- 2. Stations (villes) ----------
$villesGare = ['Tunis', 'Sousse', 'Sfax', 'Nabeul', 'Monastir', 'Bizerte', 'Kairouan', 'Gabes'];
$villesExtra = ['Hammamet', 'Mahdia', 'Gafsa', 'Tozeur', 'Djerba', 'Tataouine', 'Kasserine',
                'Beja', 'Jendouba', 'Zaghouan', 'Medenine', 'La Marsa'];

$insStation = $pdo->prepare('INSERT IGNORE INTO louage_stations (nom, ville, adresse) VALUES (?, ?, ?)');
foreach (array_merge($villesGare, $villesExtra) as $ville) {
    $insStation->execute(["Station $ville", $ville, "Centre, $ville"]);
}

$stations = [];
foreach ($pdo->query('SELECT id, ville FROM louage_stations ORDER BY id') as $row) {
    $stations[$row['ville']] = (int) $row['id']; // une ville -> une station (première trouvée)
}

// ---------- 3. Chauffeurs ----------
$insChauffeur = $pdo->prepare('INSERT IGNORE INTO louage_chauffeurs (nom, telephone, permis, statut) VALUES (?, ?, ?, ?)');
for ($i = 0; $i < 16; $i++) {
    $nom = pick($prenoms) . ' ' . pick($noms);
    $insChauffeur->execute([
        $nom,
        '2' . mt_rand(1000000, 9999999),
        'TN-' . mt_rand(100000, 999999),
        pick(['Active', 'Active', 'Active', 'Inactive']),
    ]);
}

$chauffeurs = $pdo->query('SELECT id FROM louage_chauffeurs')->fetchAll(PDO::FETCH_COLUMN);

// ---------- 4. Véhicules (louages) ----------
$insVehicule = $pdo->prepare('INSERT IGNORE INTO louage_vehicules (immatriculation, modele, capacite, chauffeur_id, statut) VALUES (?, ?, ?, ?, ?)');
for ($i = 0; $i < 18; $i++) {
    [$modele, $capacite] = pick($modeles);
    $insVehicule->execute([
        mt_rand(100, 999) . ' TU ' . mt_rand(1000, 9999),
        $modele,
        $capacite,
        $chauffeurs ? pick($chauffeurs) : null,
        pick(['Available', 'Available', 'In service', 'Unavailable']),
    ]);
}

$vehicules = $pdo->query('SELECT id, capacite FROM louage_vehicules')->fetchAll(PDO::FETCH_ASSOC);

// ---------- 5. Trajets (routes) + prix ----------
$insRoute = $pdo->prepare('INSERT IGNORE INTO louage_routes (station_depart_id, station_arrivee_id, prix) VALUES (?, ?, ?)');

$paires = [];
// Grille complète entre les villes principales (les deux sens)
for ($i = 0; $i < count($villesGare); $i++) {
    for ($j = 0; $j < count($villesGare); $j++) {
        if ($i !== $j) {
            $paires[] = [$villesGare[$i], $villesGare[$j]];
        }
    }
}
// Tunis <-> chaque ville secondaire (les deux sens)
foreach ($villesExtra as $ville) {
    $paires[] = ['Tunis', $ville];
    $paires[] = [$ville, 'Tunis'];
}

$nbRoutes = 0;
foreach ($paires as [$dep, $arr]) {
    if (!isset($stations[$dep], $stations[$arr])) {
        continue;
    }
    $prix = round(mt_rand(500, 3500) / 100, 2);
    $insRoute->execute([$stations[$dep], $stations[$arr], $prix]);
    $nbRoutes++;
}

$routes = $pdo->query('SELECT id FROM louage_routes')->fetchAll(PDO::FETCH_COLUMN);

// ---------- 6. Horaires (départs planifiés sur 14 jours) ----------
$insHoraire = $pdo->prepare('INSERT INTO louage_horaires (route_id, vehicule_id, depart_at, arrivee_at) VALUES (?, ?, ?, ?)');
$horaireIds = [];
foreach ($routes as $routeId) {
    $nb = mt_rand(1, 3);
    for ($k = 0; $k < $nb; $k++) {
        $jour = mt_rand(0, 13);
        $depart = new DateTime('today');
        $depart->modify("+$jour days");
        $depart->setTime(mt_rand(6, 18), pick([0, 15, 30, 45]));

        $arrivee = clone $depart;
        $arrivee->modify('+' . mt_rand(30, 180) . ' minutes');

        $vehicule = $vehicules ? pick($vehicules) : null;
        $insHoraire->execute([
            $routeId,
            $vehicule ? $vehicule['id'] : null,
            $depart->format('Y-m-d H:i:s'),
            $arrivee->format('Y-m-d H:i:s'),
        ]);
        $horaireIds[] = [(int) $pdo->lastInsertId(), $vehicule ? (int) $vehicule['capacite'] : null];
    }
}

// ---------- 7. Clients ----------
$insClient = $pdo->prepare('INSERT INTO louage_clients (nom_complet, email, telephone, mot_de_passe) VALUES (?, ?, ?, ?)');
$hash = password_hash('client123', PASSWORD_DEFAULT);
$clientIds = [];
for ($i = 1; $i <= 20; $i++) {
    $prenom = pick($prenoms);
    $nom    = pick($noms);
    $insClient->execute([
        "$prenom $nom",
        "client$i@urbix.tn",
        '2' . mt_rand(1000000, 9999999),
        $hash,
    ]);
    $clientIds[] = (int) $pdo->lastInsertId();
}

// ---------- 8. Réservations ----------
$insResa = $pdo->prepare('INSERT INTO louage_reservations (horaire_id, client_id, passager, telephone, places, statut) VALUES (?, ?, ?, ?, ?, ?)');
$statutResa = ['Pending', 'Confirmed', 'Confirmed', 'Cancellation requested', 'Cancelled'];
$nbResa = 0;
foreach ($horaireIds as [$horaireId, $capacite]) {
    if (mt_rand(1, 100) > 55) {
        continue; // tous les départs n'ont pas de réservation
    }
    $maxPlaces = $capacite ? max(1, intdiv($capacite, 3)) : 3;
    $nb = mt_rand(1, 3);
    $pris = 0;
    for ($k = 0; $k < $nb; $k++) {
        $places = mt_rand(1, 2);
        if ($capacite && $pris + $places > $capacite - 1) {
            break;
        }
        $pris += $places;
        $insResa->execute([
            $horaireId,
            $clientIds ? pick($clientIds) : null,
            pick($prenoms) . ' ' . pick($noms),
            '2' . mt_rand(1000000, 9999999),
            $places,
            pick($statutResa),
        ]);
        $nbResa++;
    }
}

// ---------- 9. Réclamations ----------
$sujets = ['Retard du départ', 'Confort du véhicule', 'Prix du billet', 'Comportement du chauffeur',
           'Propreté', 'Gestion des bagages', 'Itinéraire', 'Climatisation'];
$messages = [
    'Le départ a eu plus de trente minutes de retard.',
    'Le véhicule était trop ancien et peu confortable.',
    'Le prix appliqué ne correspondait pas à celui affiché.',
    'Le chauffeur a roulé trop vite sur une partie du trajet.',
    'La propreté du louage laissait à désirer.',
    'Les bagages ont été mal rangés et abîmés.',
    'Le trajet a emprunté un itinéraire plus long que prévu.',
    'La climatisation ne fonctionnait pas pendant le voyage.',
];
$insRec = $pdo->prepare('INSERT INTO louage_reclamations (passager, sujet, message, statut) VALUES (?, ?, ?, ?)');
for ($i = 0; $i < 20; $i++) {
    $insRec->execute([
        pick($prenoms) . ' ' . pick($noms),
        pick($sujets),
        pick($messages),
        pick(['Open', 'Open', 'Resolved']),
    ]);
}

// ---------- 10. Notifications ----------
$notifs = [
    'Nouvel horaire ajouté sur la ligne Tunis - Sousse.',
    'Prix du billet Sfax - Gabes mis à jour.',
    'Maintenance programmée sur le véhicule 123 TU 4567.',
    'Rappel : vérifier les permis des chauffeurs ce mois-ci.',
    'Deux nouvelles réclamations à traiter.',
    'La ligne Tunis - Djerba est temporairement renforcée.',
    'Nouveau chauffeur ajouté à la flotte.',
    'Période de forte affluence prévue ce week-end.',
    'Un véhicule est passé en statut Indisponible.',
    'Mise à jour des tarifs pour la saison estivale.',
];
$insNotif = $pdo->prepare('INSERT INTO louage_notifications (message) VALUES (?)');
for ($i = 0; $i < 15; $i++) {
    $insNotif->execute([pick($notifs)]);
}

// ---------- Résumé ----------
$tables = ['louage_stations', 'louage_chauffeurs', 'louage_vehicules', 'louage_routes',
           'louage_horaires', 'louage_clients', 'louage_reservations', 'louage_reclamations',
           'louage_notifications'];
echo "Données de démonstration générées :\n";
foreach ($tables as $t) {
    $n = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    printf("  %-22s %d\n", $t, $n);
}
echo "Terminé.\n";
