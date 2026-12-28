<?php
// =====================================================================
// MODÈLE : copiez ce fichier en "config.local.php" (même dossier) et mettez-y VOS clés.
// config.local.php est ignoré par Git : vos clés ne partent jamais sur GitHub.
// =====================================================================

// E-mail de vérification par Gmail : adresse + mot de passe d'application
// (https://myaccount.google.com/apppasswords, validation en 2 étapes obligatoire)
define('SMTP_USER', 'votre.adresse@gmail.com');
define('SMTP_PASS', 'abcdefghijklmnop');   // 16 lettres, sans espaces

// OU e-mail par Brevo (https://www.brevo.com > SMTP & API > API Keys)
define('BREVO_API_KEY', 'xkeysib-...');
define('MAIL_FROM', 'votre.adresse@gmail.com');   // adresse ajoutée et VÉRIFIÉE dans Brevo (Senders)
define('MAIL_FROM_NAME', 'Urbix Bus');

// Paiement (https://dashboard.stripe.com/test/apikeys) : clé SECRÈTE de TEST uniquement
define('STRIPE_SECRET_KEY', 'sk_test_...');
