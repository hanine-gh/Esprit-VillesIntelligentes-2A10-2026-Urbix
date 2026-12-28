<?php
use App\Controllers\HomeController;
use App\Controllers\LeftSidebarController;
use App\Controllers\AuthController;
use App\Controllers\DriverController;
use App\Controllers\UserAdminController;
use App\Controllers\MaintenanceController;
use App\Controllers\TrajetController;
use App\Controllers\StationController;
use App\Controllers\ChauffeurController;
use App\Controllers\BusController;
use App\Controllers\VoyageurController;
use App\Controllers\AccidentController;
use App\Controllers\TicketController;
use App\Controllers\MobiliteController;
use App\Controllers\MobiliteAdminController;
use App\Controllers\TrainVoyageurController;
use App\Controllers\TrainAdminController;
use App\Controllers\TrainController;
use App\Controllers\TrainLigneController;
use App\Controllers\TrainHoraireController;
use App\Controllers\TrainAlerteController;
use App\Controllers\LouageController;
use App\Controllers\LouageAdminController;
use App\Controllers\CovoiturageController;
use App\Controllers\CovoiturageAdminController;

return [
    'home'          => [HomeController::class, 'index'],
    'left-sidebar'  => [LeftSidebarController::class, 'index'],

    // Authentification
    'register'      => [AuthController::class, 'registerAction'],
    'register-verify'   => [AuthController::class, 'registerVerifyAction'],
    'register-resend'   => [AuthController::class, 'registerResendAction'],
    'register-modifier' => [AuthController::class, 'registerModifierAction'],
    'password-forgot'   => [AuthController::class, 'passwordForgotAction'],
    'password-reset'    => [AuthController::class, 'passwordResetAction'],
    'password-resend'   => [AuthController::class, 'passwordResendAction'],
    'password-annuler'  => [AuthController::class, 'passwordAnnulerAction'],
    'login'         => [AuthController::class, 'loginAction'],
    'logout'        => [AuthController::class, 'logoutAction'],

    // Espace utilisateur (rôle user = frontoffice)
    'dashboard'      => [AuthController::class, 'dashboardAction'],
    'profile-update' => [AuthController::class, 'profileUpdateAction'],

    // Espace voyageur (utilisateur normal) : trajets disponibles + demandes de STOP
    'trajets-disponibles'   => [VoyageurController::class, 'trajetsAction'],
    'demande-stop'          => [VoyageurController::class, 'demandeAction'],
    'mes-demandes'          => [VoyageurController::class, 'demandesAction'],
    'demande-stop-annuler'  => [VoyageurController::class, 'annulerAction'],

    // Espace chauffeur de bus (frontoffice) : ses trajets + ajout de stations
    'mes-missions'        => [ChauffeurController::class, 'missionsAction'],
    'mon-bus'             => [ChauffeurController::class, 'busCaseAction'],
    'mes-trajets'         => [ChauffeurController::class, 'trajetsAction'],
    'mes-trajets-station' => [ChauffeurController::class, 'stationCreateAction'],
    'demandes-passagers'  => [ChauffeurController::class, 'demandesAction'],
    'demande-repondre'    => [ChauffeurController::class, 'repondreAction'],

    // Espace administrateur (rôle admin uniquement = backoffice)
    'admin'         => [AuthController::class, 'adminAction'],

    // Backoffice : gestion des chauffeurs de bus (CRUD, admin uniquement)
    // Gestion des comptes utilisateurs (CRUD admin)
    'admin-users'         => [UserAdminController::class, 'indexAction'],
    'admin-user-show'     => [UserAdminController::class, 'showAction'],
    'admin-user-create'   => [UserAdminController::class, 'createAction'],
    'admin-user-edit'     => [UserAdminController::class, 'editAction'],
    'admin-user-delete'   => [UserAdminController::class, 'deleteAction'],

    'admin-drivers'       => [DriverController::class, 'indexAction'],
    'admin-driver-show'   => [DriverController::class, 'showAction'],
    'admin-driver-create' => [DriverController::class, 'createAction'],
    'admin-driver-edit'   => [DriverController::class, 'editAction'],
    'admin-driver-delete' => [DriverController::class, 'deleteAction'],

    // Backoffice : trajets attribués aux chauffeurs (CRUD, admin uniquement)
    'admin-trajets'       => [TrajetController::class, 'indexAction'],
    'admin-trajet-show'   => [TrajetController::class, 'showAction'],
    'admin-trajet-create' => [TrajetController::class, 'createAction'],
    'admin-trajet-edit'   => [TrajetController::class, 'editAction'],
    'admin-trajet-delete' => [TrajetController::class, 'deleteAction'],

    // Backoffice : flotte de bus (CRUD + attribution, admin uniquement)
    'admin-buses'      => [BusController::class, 'indexAction'],
    'admin-bus-show'   => [BusController::class, 'showAction'],
    'admin-bus-create' => [BusController::class, 'createAction'],
    'admin-bus-edit'   => [BusController::class, 'editAction'],
    'admin-bus-delete' => [BusController::class, 'deleteAction'],

    // Backoffice : déclarations d'accident des bus (admin) + constat PDF (admin ou chauffeur concerné)
    'admin-accidents'       => [AccidentController::class, 'indexAction'],
    'admin-accident-statut' => [AccidentController::class, 'statutAction'],
    'accident-constat'      => [AccidentController::class, 'constatAction'],

    // Tickets en ligne : achat (voyageur) -> code e-mail -> paiement -> ticket QR ; contrôle (admin / chauffeur)
    'ticket-acheter'         => [TicketController::class, 'acheterAction'],
    'ticket-email'           => [TicketController::class, 'emailAction'],
    'ticket-email-renvoyer'  => [TicketController::class, 'renvoyerAction'],
    'ticket-paiement'        => [TicketController::class, 'paiementAction'],
    'ticket-stripe'          => [TicketController::class, 'stripeAction'],
    'ticket-stripe-retour'   => [TicketController::class, 'stripeRetourAction'],
    'ticket-annuler'         => [TicketController::class, 'annulerAction'],
    'mes-tickets'            => [TicketController::class, 'mesTicketsAction'],
    'ticket-voir'            => [TicketController::class, 'voirAction'],
    'ticket-controle'        => [TicketController::class, 'controleAction'],
    'ticket-valider'         => [TicketController::class, 'validerAction'],
    'tickets-chauffeur'      => [TicketController::class, 'chauffeurAction'],
    'admin-tickets'          => [TicketController::class, 'adminIndexAction'],

    // Backoffice : stations d'un trajet (admin uniquement)
    'admin-station-create' => [StationController::class, 'createAction'],
    'admin-station-edit'   => [StationController::class, 'editAction'],
    'admin-station-delete' => [StationController::class, 'deleteAction'],

    // =====================================================================
    // MODULES INTÉGRÉS (frontoffice : utilisateur connecté / backoffice : admin)
    // =====================================================================

    // Location (moto, trottinette, vélo)
    'location'           => [MobiliteController::class, 'indexAction'],
    'location-reserver'  => [MobiliteController::class, 'reserverAction'],
    'location-demarrer'  => [MobiliteController::class, 'demarrerAction'],
    'location-prolonger' => [MobiliteController::class, 'prolongerAction'],
    'location-incident'  => [MobiliteController::class, 'incidentAction'],
    'location-terminer'  => [MobiliteController::class, 'terminerAction'],
    'location-annuler'   => [MobiliteController::class, 'annulerAction'],

    'admin-location'                    => [MobiliteAdminController::class, 'indexAction'],
    'admin-location-vehicule-ajouter'   => [MobiliteAdminController::class, 'ajouterVehiculeAction'],
    'admin-location-vehicule-tarif'     => [MobiliteAdminController::class, 'tarifAction'],
    'admin-location-vehicule-statut'    => [MobiliteAdminController::class, 'statutAction'],
    'admin-location-vehicule-supprimer' => [MobiliteAdminController::class, 'supprimerVehiculeAction'],
    'admin-location-cloturer'           => [MobiliteAdminController::class, 'cloturerAction'],
    'admin-location-supprimer'          => [MobiliteAdminController::class, 'supprimerLocationAction'],
    'admin-location-purger'             => [MobiliteAdminController::class, 'purgerAction'],

    // Train
    'train-disponibles' => [TrainVoyageurController::class, 'disponiblesAction'],
    'train-suivi'       => [TrainVoyageurController::class, 'suiviAction'],
    'train-horaires'    => [TrainVoyageurController::class, 'horairesAction'],
    'train-reseau'        => [TrainVoyageurController::class, 'reseauAction'],
    'train-carte'         => [TrainVoyageurController::class, 'carteAction'],
    'train-alertes'     => [TrainVoyageurController::class, 'alertesAction'],

    'admin-train'               => [TrainAdminController::class, 'indexAction'],
    'admin-train-trains'        => [TrainController::class, 'indexAction'],
    'admin-train-train-delete'  => [TrainController::class, 'deleteAction'],
    'admin-train-lignes'        => [TrainLigneController::class, 'indexAction'],
    'admin-train-ligne-delete'  => [TrainLigneController::class, 'deleteAction'],
    'admin-train-horaires'      => [TrainHoraireController::class, 'indexAction'],
    'admin-train-horaire-delete'=> [TrainHoraireController::class, 'deleteAction'],
    'admin-train-alertes'       => [TrainAlerteController::class, 'indexAction'],
    'admin-train-alerte-delete' => [TrainAlerteController::class, 'deleteAction'],

    // Louage
    'louage-recherche'           => [LouageController::class, 'rechercheAction'],
    'louage-resultats'           => [LouageController::class, 'resultatsAction'],
    'louage-details'             => [LouageController::class, 'detailsAction'],
    'louage-reservation'         => [LouageController::class, 'reservationAction'],
    'louage-stations'            => [LouageController::class, 'stationsAction'],
    'louage-suivi'               => [LouageController::class, 'suiviAction'],
    'louage-mes-reservations'    => [LouageController::class, 'mesReservationsAction'],
    'louage-billet'       => [LouageController::class, 'billetAction'],
    'louage-billet-email' => [LouageController::class, 'billetEmailAction'],
    'louage-reclamation'  => [LouageController::class, 'reclamationAction'],
    'louage-reservation-annuler' => [LouageController::class, 'annulerAction'],

    'admin-louage'                     => [LouageAdminController::class, 'dashboardAction'],
    'admin-louage-vehicules'           => [LouageAdminController::class, 'vehiculesAction'],
    'admin-louage-vehicule-delete'     => [LouageAdminController::class, 'vehiculeDeleteAction'],
    'admin-louage-chauffeurs'          => [LouageAdminController::class, 'chauffeursAction'],
    'admin-louage-chauffeur-delete'    => [LouageAdminController::class, 'chauffeurDeleteAction'],
    'admin-louage-stations'            => [LouageAdminController::class, 'stationsAction'],
    'admin-louage-station-delete'      => [LouageAdminController::class, 'stationDeleteAction'],
    'admin-louage-trajets'             => [LouageAdminController::class, 'routesAction'],
    'admin-louage-trajet-delete'       => [LouageAdminController::class, 'routeDeleteAction'],
    'admin-louage-horaires'            => [LouageAdminController::class, 'horairesAction'],
    'admin-louage-horaire-delete'      => [LouageAdminController::class, 'horaireDeleteAction'],
    'admin-louage-reservations'        => [LouageAdminController::class, 'reservationsAction'],
    'admin-louage-reservation-statut'  => [LouageAdminController::class, 'reservationStatutAction'],
    'admin-louage-prix'                => [LouageAdminController::class, 'prixAction'],
    'admin-louage-prix-delete'         => [LouageAdminController::class, 'prixDeleteAction'],
    'admin-louage-reclamations'        => [LouageAdminController::class, 'reclamationsAction'],
    'admin-louage-reclamation-resoudre'=> [LouageAdminController::class, 'reclamationResoudreAction'],
    'admin-louage-billet'       => [LouageAdminController::class, 'billetAction'],
    'admin-louage-billet-email' => [LouageAdminController::class, 'billetEmailAction'],
    'admin-louage-controle'     => [LouageAdminController::class, 'controleAction'],
    'admin-louage-notification'        => [LouageAdminController::class, 'notificationAction'],

    // Covoiturage
    'covoiturage'              => [CovoiturageController::class, 'indexAction'],
    'covoiturage-accepter'     => [CovoiturageController::class, 'accepterAction'],
    'covoiturage-annuler'      => [CovoiturageController::class, 'annulerAction'],
    'covoiturage-reservations' => [CovoiturageController::class, 'reservationsAction'],
    // Covoiturage : backoffice (super admin)
    'admin-covoiturage'                     => [CovoiturageAdminController::class, 'indexAction'],
    'admin-covoiturage-trajet-save'         => [CovoiturageAdminController::class, 'trajetSaveAction'],
    'admin-covoiturage-trajet-statut'       => [CovoiturageAdminController::class, 'trajetStatutAction'],
    'admin-covoiturage-trajet-delete'       => [CovoiturageAdminController::class, 'trajetDeleteAction'],
    'admin-covoiturage-reservations'        => [CovoiturageAdminController::class, 'reservationsAction'],
    'admin-covoiturage-reservation-annuler' => [CovoiturageAdminController::class, 'reservationAnnulerAction'],
    'admin-covoiturage-reservation-delete'  => [CovoiturageAdminController::class, 'reservationDeleteAction'],
    'admin-covoiturage-vehicules'           => [CovoiturageAdminController::class, 'vehiculesAction'],
    'admin-covoiturage-vehicule-save'       => [CovoiturageAdminController::class, 'vehiculeSaveAction'],
    'admin-covoiturage-vehicule-delete'     => [CovoiturageAdminController::class, 'vehiculeDeleteAction'],
    'admin-covoiturage-avis'                => [CovoiturageAdminController::class, 'avisAction'],
    'admin-covoiturage-avis-delete'         => [CovoiturageAdminController::class, 'avisDeleteAction'],

    // Module Maintenance (réparations) : une seule entrée, le module lit &mpage=...
    // (front : utilisateur connecté ; backoffice : super admin)
    'maintenance'         => [MaintenanceController::class, 'indexAction'],
];
