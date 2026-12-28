<?php

require_once __DIR__ . '/../models/signalement_panne.php';

class SignalementPanneController
{
    private $model;

    private $transportsAutorises = [
        'Bus',
        'Bus intelligent',
        'Métro',
        'Train',
        'Autre'
    ];

    private $gravitesAutorisees = [
        'Faible',
        'Moyenne',
        'Élevée',
        'Critique'
    ];


    // =====================================================
    // 1. CONSTRUCTEUR
    // =====================================================

    public function __construct()
    {
        $this->model = new SignalementPanne();
    }


    // =====================================================
    // 2. AFFICHER TOUS LES SIGNALEMENTS
    // =====================================================

    public function index()
    {
        return $this->model->afficherTous();
    }


    // =====================================================
    // 3. AFFICHER UN SIGNALEMENT PAR SON IDENTIFIANT
    // =====================================================

    public function afficherParId($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return false;
        }

        return $this->model->afficherParId($id);
    }


    // =====================================================
    // 4. AJOUTER UN SIGNALEMENT
    // =====================================================

    public function ajouter($donnees)
{
    $erreurs = $this->valider($donnees);

    if (!empty($erreurs)) {
        return [
            'succes' => false,
            'erreurs' => $erreurs
        ];
    }

    $donnees = $this->normaliserDonnees($donnees);

    $reference = $this->model->ajouter($donnees);

    if ($reference === false || !is_string($reference) || $reference === '') {
        return [
            'succes' => false,
            'erreurs' => [
                'Échec de l’enregistrement du signalement. Consultez le journal des erreurs PHP.'
            ]
        ];
    }

    return [
        'succes' => true,
        'message' => 'Votre signalement a été enregistré avec succès.',
        'reference' => $reference
    ];
}

    // =====================================================
    // 5. MODIFIER UN SIGNALEMENT
    // =====================================================

    public function modifier($id, $donnees)
    {
        // Vérifier l'identifiant
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant du signalement invalide.'
            ];
        }

        // Vérifier les données générales du signalement
        $erreurs = $this->valider($donnees);

        if (!empty($erreurs)) {
            return [
                'succes' => false,
                'erreurs' => $erreurs
            ];
        }

        // Normaliser les données
        $donnees = $this->normaliserDonnees($donnees);

        // Modifier uniquement les informations générales
        $succes = $this->model->modifier($id, $donnees);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La modification du signalement a échoué.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'Le signalement a été modifié avec succès.'
        ];
    }


    // =====================================================
    // 6. SUPPRIMER UN SIGNALEMENT
    // =====================================================

    public function supprimer($id)
    {
        // Vérifier l'identifiant
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant du signalement invalide.'
            ];
        }

        // Supprimer le signalement
        $succes = $this->model->supprimer($id);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La suppression du signalement a échoué.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'Le signalement a été supprimé avec succès.'
        ];
    }


    // =====================================================
    // 7. RECHERCHER UN SIGNALEMENT PAR SA REFERENCE
    // =====================================================

    public function rechercherParReference($reference)
    {
        // Vérifier le type de la référence
        if (!is_string($reference)) {
            return [
                'succes' => false,
                'message' => 'La référence saisie est invalide.'
            ];
        }

        // Nettoyer la référence
        $reference = trim($reference);

        if ($reference === '') {
            return [
                'succes' => false,
                'message' => 'Veuillez saisir une référence de signalement.'
            ];
        }

        // Rechercher le signalement
        $signalement = $this->model->afficherParReference($reference);

        if (!$signalement) {
            return [
                'succes' => false,
                'message' => 'Aucun signalement ne correspond à cette référence.'
            ];
        }

        return [
            'succes' => true,
            'signalement' => $signalement
        ];
    }

    /**
 * Analyse une panne et propose un type de panne et un niveau de gravité.
 *
 * L'analyse repose sur des règles et des mots-clés.
 * Les propositions doivent toujours être validées par l'utilisateur.
 */
public function analyserPanne($donnees)
{
    // 1. Vérifier que les données reçues sont valides.
    if (!is_array($donnees)) {
        return [
            'succes' => false,
            'message' => 'Les données transmises sont invalides.'
        ];
    }

    $description = trim($donnees['description'] ?? '');
    $typePanneActuel = trim($donnees['type_panne'] ?? '');
    $graviteActuelle = trim($donnees['gravite'] ?? '');

    if ($description === '' && $typePanneActuel === '') {
        return [
            'succes' => false,
            'message' => 'Veuillez renseigner le type de panne ou sa description.'
        ];
    }

    // 2. Préparer le texte à analyser.
    $texte = mb_strtolower(
        $typePanneActuel . ' ' . $description,
        'UTF-8'
    );

    // 3. Définir les catégories de pannes et leurs mots-clés.
    $categoriesPannes = [
        'Panne mécanique' => [
            'moteur',
            'bruit',
            'vibration',
            'courroie',
            'embrayage',
            'transmission',
            'boite de vitesse',
            'boîte de vitesse',
            'roulement'
        ],

        'Panne électrique' => [
            'batterie',
            'demarrage',
            'démarrage',
            'court-circuit',
            'fusible',
            'cablage',
            'câblage',
            'alternateur',
            'panne electrique',
            'panne électrique'
        ],

        'Panne électronique' => [
            'capteur',
            'calculateur',
            'electronique',
            'électronique',
            'ordinateur de bord',
            'systeme embarque',
            'système embarqué',
            'voyant',
            'tableau de bord'
        ],

        'Panne de freinage' => [
            'frein',
            'freinage',
            'plaquette',
            'disque de frein',
            'pedale de frein',
            'pédale de frein',
            'liquide de frein'
        ],

        'Panne pneumatique ou suspension' => [
            'pneu',
            'pneumatique',
            'crevaison',
            'suspension',
            'amortisseur',
            'direction',
            'roue'
        ],

        'Panne hydraulique' => [
            'hydraulique',
            'fuite d huile',
            'fuite d\'huile',
            'pression hydraulique',
            'verin',
            'vérin'
        ],

        'Panne de portes' => [
            'porte',
            'portes',
            'ouverture',
            'fermeture',
            'porte bloquee',
            'porte bloquée'
        ],

        'Panne de climatisation' => [
            'climatisation',
            'climatiseur',
            'ventilation',
            'chauffage'
        ],

        'Panne de signalisation' => [
            'signalisation',
            'feu de signalisation',
            'eclairage',
            'éclairage',
            'phare',
            'feu avant',
            'feu arriere',
            'feu arrière'
        ]
    ];

    // 4. Identifier la catégorie correspondant aux mots-clés.
    $typePannePropose = null;
    $motsClesDetectes = [];

    foreach ($categoriesPannes as $categorie => $motsCles) {

        foreach ($motsCles as $motCle) {

            if (strpos($texte, mb_strtolower($motCle, 'UTF-8')) !== false) {

                $typePannePropose = $categorie;
                $motsClesDetectes[] = $motCle;
            }
        }

        if ($typePannePropose !== null) {
            break;
        }
    }

    // 5. Déterminer une gravité indicative.
    $indicateursGravite = [
        'Critique' => [
            'incendie',
            'fumee',
            'fumée',
            'accident',
            'perte de freinage',
            'frein ne fonctionne plus',
            'danger imminent',
            'immobilisation totale'
        ],

        'Élevée' => [
    'panne moteur',
    'perte de puissance',
    'perd progressivement de la puissance',
    'perd de la puissance',
    'fuite importante',
    'frein defectueux',
    'frein défectueux',
    'surchauffe',
    'fumee moteur',
    'fumée moteur',
    'vehicule immobilise',
    'véhicule immobilisé'
    ],

        'Moyenne' => [
            'bruit anormal',
            'vibration',
            'dysfonctionnement',
            'voyant allume',
            'voyant allumé',
            'fuite legere',
            'fuite légère'
        ]
    ];

    $graviteProposee = 'Faible';
    $motifGravite = 'Aucun indicateur de gravité importante n’a été détecté dans la description.';

    foreach ($indicateursGravite as $niveau => $indicateurs) {

        $indicateurDetecte = null;

        foreach ($indicateurs as $indicateur) {

            if (strpos($texte, mb_strtolower($indicateur, 'UTF-8')) !== false) {
                $indicateurDetecte = $indicateur;
                break;
            }
        }

        if ($indicateurDetecte !== null) {

            $graviteProposee = $niveau;

            $motifGravite = "L'indicateur « "
                . $indicateurDetecte
                . " » a été détecté dans la description.";

            break;
        }
    }

    // 6. Préparer les justifications.
    if ($typePannePropose !== null) {

        $justificationType = 'La catégorie « '
            . $typePannePropose
            . ' » a été identifiée grâce aux mots-clés : '
            . implode(', ', $motsClesDetectes)
            . '.';

    } else {

        $typePannePropose = $typePanneActuel;

        $justificationType = 'Aucune catégorie précise n’a pu être identifiée. '
            . 'Veuillez vérifier ou compléter le type de panne.';
    }

    // 7. Retourner les propositions sans enregistrer le signalement.
    return [
        'succes' => true,

        'suggestion' => [
            'type_panne' => $typePannePropose,
            'gravite' => $graviteProposee,
            'justification_type' => $justificationType,
            'justification_gravite' => $motifGravite,
            'mots_cles_detectes' => $motsClesDetectes
        ]
    ];
}

    // =====================================================
    // 8. VALIDER UN IDENTIFIANT
    // =====================================================

    private function validerIdentifiant($id)
    {
        $idValide = filter_var(
            $id,
            FILTER_VALIDATE_INT
        );

        if ($idValide === false || $idValide <= 0) {
            return false;
        }

        return $idValide;
    }


    // =====================================================
    // 9. NORMALISER LES DONNEES
    // =====================================================

    private function normaliserDonnees($donnees)
    {
        $champsTextuels = [
            'type_transport',
            'reference_transport',
            'type_panne',
            'description',
            'localisation',
            'gravite'
        ];

        foreach ($champsTextuels as $champ) {

            if (
                isset($donnees[$champ]) &&
                is_string($donnees[$champ])
            ) {
                $donnees[$champ] = trim($donnees[$champ]);
            }
        }

        return $donnees;
    }


    // =====================================================
    // 10. VALIDER LES DONNEES DU SIGNALEMENT
    // =====================================================

    private function valider($donnees)
    {
        $erreurs = [];

        // Vérifier la structure des données
        if (!is_array($donnees)) {
            return [
                'Les données transmises sont invalides.'
            ];
        }

        // Champs obligatoires
        $champsObligatoires = [
            'type_transport' => 'Le type de transport',
            'reference_transport' => 'La référence du transport',
            'type_panne' => 'Le type de panne',
            'description' => 'La description',
            'localisation' => 'La localisation',
            'gravite' => 'La gravité'
        ];

        foreach ($champsObligatoires as $champ => $libelle) {

            if (
                !isset($donnees[$champ]) ||
                !is_string($donnees[$champ]) ||
                trim($donnees[$champ]) === ''
            ) {
                $erreurs[] = $libelle . ' est obligatoire.';
            }
        }


        // Vérifier le type de transport
        if (isset($donnees['type_transport'])) {

            if (
                !is_string($donnees['type_transport']) ||
                !in_array(
                    trim($donnees['type_transport']),
                    $this->transportsAutorises,
                    true
                )
            ) {
                $erreurs[] = 'Le type de transport sélectionné est invalide.';
            }
        }


        // Vérifier la gravité
        if (isset($donnees['gravite'])) {

            if (
                !is_string($donnees['gravite']) ||
                !in_array(
                    trim($donnees['gravite']),
                    $this->gravitesAutorisees,
                    true
                )
            ) {
                $erreurs[] = 'La gravité sélectionnée est invalide.';
            }
        }

        return $erreurs;
    }
}