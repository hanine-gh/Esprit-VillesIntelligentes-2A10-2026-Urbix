<?php
// Popup de connexion / inscription (seule interface d'authentification du site).
// Les formulaires sont envoyés en POST au routeur (page=login / page=register).
// Après traitement, le contrôleur revient ici : la popup s'ouvre toute seule
// sur le bon onglet avec les messages ($authPopup).
// Variables fournies par Controller::render() : $csrfToken, $genres, $typesService, $authPopup
$popupTab     = $authPopup['tab'] ?? 'register';
$popupErrors  = $authPopup['errors'] ?? [];
$popupOld     = $authPopup['old'] ?? [];
$popupSuccess = $authPopup['success'] ?? null;
$popupInfo    = $authPopup['info'] ?? null;
?>
<div id="auth-modal" class="auth-modal<?= $authPopup ? ' is-open' : '' ?>">
    <a href="#" class="auth-backdrop" aria-label="Fermer la fenêtre"></a>

    <div class="auth-dialog" role="dialog" aria-labelledby="auth-modal-title">
        <a href="#" class="auth-close" aria-label="Fermer">&times;</a>

        <h2 id="auth-modal-title" class="auth-title">Bienvenue</h2>
        <p class="auth-subtitle">Connectez-vous ou créez un compte.</p>

        <?php $ongletConnexion = in_array($popupTab, ['login', 'forgot', 'reset'], true); ?>
        <input class="auth-tab-input" type="radio" name="auth-tab" id="auth-tab-login" <?= $ongletConnexion ? 'checked' : '' ?>>
        <input class="auth-tab-input" type="radio" name="auth-tab" id="auth-tab-signin" <?= !$ongletConnexion ? 'checked' : '' ?>>

        <div class="auth-tabs">
            <label for="auth-tab-login" class="auth-tab-label auth-tab-login-label">Connexion</label>
            <label for="auth-tab-signin" class="auth-tab-label auth-tab-signin-label">Inscription</label>
        </div>

        <div class="auth-panels">
            <!-- ===== CONNEXION ===== -->
            <div class="auth-panel auth-panel-login">
            <?php if (in_array($popupTab, ['forgot', 'reset'], true)): ?>
                <!-- ===== MOT DE PASSE OUBLIÉ ===== -->
                <h3 class="auth-verify-title">Mot de passe oublié</h3>
                <?php if ($popupSuccess): ?>
                    <div class="auth-alert auth-alert-success"><?= e($popupSuccess) ?></div>
                <?php endif; ?>
                <?php if ($popupInfo): ?>
                    <div class="auth-alert auth-alert-info"><?= e($popupInfo) ?></div>
                <?php endif; ?>
                <?php if (!empty($popupErrors)): ?>
                    <div class="auth-alert auth-alert-error">
                        <ul>
                            <?php foreach ($popupErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($popupTab === 'reset' && !empty($_SESSION['reinit_mdp']['email'])): ?>
                    <!-- Étape 2 : code reçu + nouveau mot de passe -->
                    <p class="auth-verify-text">Saisissez le code reçu à <strong><?= e($_SESSION['reinit_mdp']['email']) ?></strong> et choisissez un nouveau mot de passe.</p>
                    <form id="auth-reset-form" method="post" novalidate action="<?= BASE_URL ?>index.php?page=password-reset">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <div class="auth-field">
                            <label for="auth-reset-code">Code reçu par e-mail</label>
                            <input type="text" id="auth-reset-code" name="code" class="auth-code-input" inputmode="numeric"
                                   autocomplete="one-time-code" placeholder="000000">
                        </div>
                        <div class="auth-row">
                            <div class="auth-field">
                                <label for="auth-reset-password">Nouveau mot de passe (min. 8 caractères)</label>
                                <input type="password" id="auth-reset-password" name="password" autocomplete="new-password">
                            </div>
                            <div class="auth-field">
                                <label for="auth-reset-confirm">Confirmer le mot de passe</label>
                                <input type="password" id="auth-reset-confirm" name="password_confirm" autocomplete="new-password">
                            </div>
                        </div>
                        <div class="auth-actions">
                            <button type="submit" class="auth-btn auth-btn-primary">Changer mon mot de passe</button>
                        </div>
                    </form>
                    <form method="post" action="<?= BASE_URL ?>index.php?page=password-resend" class="auth-verify-resend">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="auth-btn auth-btn-secondary">Renvoyer le code</button>
                        <a href="<?= BASE_URL ?>index.php?page=password-annuler" class="auth-switch-link">Retour à la connexion</a>
                    </form>
                <?php else: ?>
                    <!-- Étape 1 : adresse e-mail du compte -->
                    <p class="auth-verify-text">Saisissez l'adresse e-mail de votre compte : nous vous enverrons un code pour choisir un nouveau mot de passe.</p>
                    <form id="auth-forgot-form" method="post" novalidate action="<?= BASE_URL ?>index.php?page=password-forgot">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <div class="auth-field">
                            <label for="auth-forgot-email">Email</label>
                            <input type="text" id="auth-forgot-email" name="email" placeholder="vous@exemple.com"
                                   value="<?= e($popupOld['email'] ?? '') ?>">
                        </div>
                        <div class="auth-actions">
                            <button type="submit" class="auth-btn auth-btn-primary">Recevoir un code</button>
                            <a href="<?= BASE_URL ?>index.php?page=password-annuler" class="auth-btn auth-btn-secondary">Retour</a>
                        </div>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($popupTab === 'login'): ?>
                    <?php if ($popupSuccess): ?>
                        <div class="auth-alert auth-alert-success"><?= e($popupSuccess) ?></div>
                    <?php endif; ?>
                    <?php if ($popupInfo): ?>
                        <div class="auth-alert auth-alert-info"><?= e($popupInfo) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($popupErrors)): ?>
                        <div class="auth-alert auth-alert-error">
                            <ul>
                                <?php foreach ($popupErrors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <form id="auth-login-form" method="post" novalidate action="<?= BASE_URL ?>index.php?page=login">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="auth-field">
                        <label for="auth-login-email">Email</label>
                        <input type="text" id="auth-login-email" name="email" placeholder="vous@exemple.com"
                               value="<?= $popupTab === 'login' ? e($popupOld['email'] ?? '') : '' ?>">
                    </div>

                    <div class="auth-field">
                        <label for="auth-login-password">Mot de passe</label>
                        <input type="password" id="auth-login-password" name="password" placeholder="Mot de passe">
                    </div>

                    <div class="auth-actions">
                        <button type="submit" class="auth-btn auth-btn-primary">Se connecter</button>
                        <a href="#" class="auth-btn auth-btn-secondary">Annuler</a>
                    </div>
                </form>

                <p class="auth-switch-link"><a href="<?= BASE_URL ?>index.php?page=password-forgot">Mot de passe oublié ?</a></p>
                <label for="auth-tab-signin" class="auth-switch">Créer un compte</label>
            <?php endif; ?>
            </div>

            <!-- ===== INSCRIPTION ===== -->
            <?php $old = $popupTab === 'register' ? $popupOld : []; ?>
            <div class="auth-panel auth-panel-signin">
            <?php if ($popupTab === 'verify' && !empty($_SESSION['inscription']['donnees']['email'])): ?>
                <!-- ===== VÉRIFICATION DE L'ADRESSE E-MAIL (2e étape de l'inscription) ===== -->
                <h3 class="auth-verify-title">Vérifiez votre adresse e-mail</h3>
                <p class="auth-verify-text">Saisissez le code à 6 chiffres envoyé à <strong><?= e($_SESSION['inscription']['donnees']['email']) ?></strong>.
                    Votre compte sera créé après la vérification.</p>
                <?php if ($popupSuccess): ?>
                    <div class="auth-alert auth-alert-success"><?= e($popupSuccess) ?></div>
                <?php endif; ?>
                <?php if ($popupInfo): ?>
                    <div class="auth-alert auth-alert-info"><?= e($popupInfo) ?></div>
                <?php endif; ?>
                <?php if (!empty($popupErrors)): ?>
                    <div class="auth-alert auth-alert-error">
                        <ul>
                            <?php foreach ($popupErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="auth-verify-form" method="post" novalidate action="<?= BASE_URL ?>index.php?page=register-verify">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <div class="auth-field">
                        <label for="auth-verify-code">Code de vérification</label>
                        <input type="text" id="auth-verify-code" name="code" class="auth-code-input" inputmode="numeric"
                               autocomplete="one-time-code" placeholder="000000">
                    </div>
                    <div class="auth-actions">
                        <button type="submit" class="auth-btn auth-btn-primary">Vérifier et créer mon compte</button>
                    </div>
                </form>

                <form method="post" action="<?= BASE_URL ?>index.php?page=register-resend" class="auth-verify-resend">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="auth-btn auth-btn-secondary">Renvoyer le code</button>
                    <a href="<?= BASE_URL ?>index.php?page=register-modifier" class="auth-switch-link">Modifier mes informations</a>
                </form>
            <?php else: ?>
                <?php if ($popupTab === 'register' && !empty($popupErrors)): ?>
                    <div class="auth-alert auth-alert-error">
                        <ul>
                            <?php foreach ($popupErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="auth-register-form" method="post" novalidate action="<?= BASE_URL ?>index.php?page=register">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="auth-row">
                        <div class="auth-field">
                            <label for="auth-last-name">Nom</label>
                            <input type="text" id="auth-last-name" name="nom" placeholder="Nom"
                                   value="<?= e($old['nom'] ?? '') ?>">
                        </div>
                        <div class="auth-field">
                            <label for="auth-first-name">Prénom</label>
                            <input type="text" id="auth-first-name" name="prenom" placeholder="Prénom"
                                   value="<?= e($old['prenom'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="auth-signin-email">Email</label>
                        <input type="text" id="auth-signin-email" name="email" placeholder="vous@exemple.com"
                               value="<?= e($old['email'] ?? '') ?>">
                    </div>

                    <div class="auth-row">
                        <div class="auth-field">
                            <label for="auth-birthdate">Date de naissance</label>
                            <input type="date" id="auth-birthdate" name="date_naissance"
                                   value="<?= e($old['date_naissance'] ?? '') ?>">
                        </div>
                        <div class="auth-field">
                            <label for="auth-gender">Genre</label>
                            <select id="auth-gender" name="genre">
                                <option value="">Choisir...</option>
                                <?php foreach ($genres as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= ($old['genre'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="auth-phone">Numéro de téléphone</label>
                        <input type="text" id="auth-phone" name="telephone" placeholder="20 000 000"
                               value="<?= e($old['telephone'] ?? '') ?>">
                    </div>

                    <div class="auth-field">
                        <label for="auth-type-service">Type de compte</label>
                        <select id="auth-type-service" name="type_service">
                            <option value="">Choisir un type...</option>
                            <?php foreach ($typesService as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= ($old['type_service'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="auth-row">
                        <div class="auth-field">
                            <label for="auth-password">Mot de passe (min. 8 caractères)</label>
                            <input type="password" id="auth-password" name="password">
                        </div>
                        <div class="auth-field">
                            <label for="auth-password-confirm">Confirmer le mot de passe</label>
                            <input type="password" id="auth-password-confirm" name="password_confirm">
                        </div>
                    </div>

                    <div class="auth-actions">
                        <button type="submit" class="auth-btn auth-btn-primary">S'inscrire</button>
                        <a href="#" class="auth-btn auth-btn-secondary">Annuler</a>
                    </div>
                </form>

                <label for="auth-tab-login" class="auth-switch">Déjà un compte ? Se connecter</label>
            <?php endif; ?>
            </div>
        </div>
    </div>
</div>
