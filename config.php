<?php
define('BASE_URL', '/ProjetSmartCity/');
define('ASSETS_URL', BASE_URL . 'app/Views/');

// Fichiers du template d'administration (Mazer) utilisé par le backoffice
define('ADMIN_ASSETS_URL', BASE_URL . 'app/Views/admin/assets/');

// Le backoffice est intégré à l'application : index.php?page=admin
// (protégé côté serveur par AuthController::requireRole('admin'))

// =====================================================================
// TICKETS EN LIGNE : tarif, e-mail (API Brevo) et paiement (API Stripe)
// MODE_TEST = false (mode réel) : le code de vérification part VRAIMENT par e-mail (Brevo)
//   et le paiement passe par Stripe. Avec une clé Stripe de TEST (sk_test_...), le paiement
//   est complet mais AUCUN argent n'est débité (carte 4242 4242 4242 4242).
// MODE_TEST = true : sans Internet ni clé ; le code s'affiche à l'écran et le paiement est simulé.
// =====================================================================
// Clés secrètes (Brevo, Stripe) : à mettre dans config.local.php, fichier IGNORÉ par Git
// (jamais de clé secrète sur GitHub). Modèle : config.local.example.php
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

defined('MODE_TEST') || define('MODE_TEST', false);

defined('TICKET_PRIX_TND') || define('TICKET_PRIX_TND', 1.500);            // prix d'un ticket, par personne (en dinars)

// E-mail : clé API Brevo (https://www.brevo.com, compte gratuit) + expéditeur VÉRIFIÉ dans Brevo
// E-mail par Gmail (prioritaire) : adresse Gmail + mot de passe d'application Google (16 lettres)
defined('SMTP_USER') || define('SMTP_USER', '');
defined('SMTP_PASS') || define('SMTP_PASS', '');
defined('SMTP_HOST') || define('SMTP_HOST', 'smtp.gmail.com');
defined('SMTP_PORT') || define('SMTP_PORT', 465);
// ou e-mail par l'API Brevo
defined('BREVO_API_KEY') || define('BREVO_API_KEY', '');
defined('MAIL_FROM') || define('MAIL_FROM', 'no-reply@urbix.tn');
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', 'Urbix Bus');

// Paiement : clé secrète Stripe en mode test (https://dashboard.stripe.com/test/apikeys), commence par sk_test_
// Stripe ne gère pas le dinar : le montant est converti en euros avec ce taux
defined('STRIPE_SECRET_KEY') || define('STRIPE_SECRET_KEY', '');
defined('TND_PAR_EUR') || define('TND_PAR_EUR', 3.40);

