<?php
/**
 * Vue : formulaire d'ajout / de modification d'un compte utilisateur (backoffice, template Mazer).
 * Variables : $mode ('create'|'edit'), $u (UserModel|null), $errors, $old, $typesListe, $genres, $csrfToken
 * Aucun contrôle HTML5 (pas de required/minlength/type=email) : contrôle en JS + PHP.
 */
$isEdit = $mode === 'edit';

// Valeurs : saisies (si erreur) sinon celles de la base (modification) sinon vides (création)
$f = !empty($old) ? $old : ($isEdit ? [
    'nom'            => $u->getNom(),
    'prenom'         => $u->getPrenom(),
    'email'          => $u->getEmail(),
    'telephone'      => $u->getTelephone(),
    'date_naissance' => $u->getDateNaissance(),
    'genre'          => $u->getGenre(),
    'type_service'   => $u->getTypeService(),
] : ['type_service' => 'utilisateur_normal']);

$action = $isEdit
    ? BASE_URL . 'index.php?page=admin-user-edit&id=' . (int) $u->getId()
    : BASE_URL . 'index.php?page=admin-user-create';
?>
<div class="page-heading">
    <h3><?= $isEdit ? "Modifier l'utilisateur" : 'Ajouter un utilisateur' ?></h3>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php?page=admin-users">Utilisateurs</a></li>
            <?php if ($isEdit): ?>
                <li class="breadcrumb-item">
                    <a href="<?= BASE_URL ?>index.php?page=admin-user-show&amp;id=<?= (int) $u->getId() ?>">
                        <?= e($u->getPrenom() . ' ' . $u->getNom()) ?>
                    </a>
                </li>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Modifier' : 'Ajouter' ?></li>
        </ol>
    </nav>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0"><i class="bi bi-person-vcard-fill"></i> Informations du compte</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-light-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="user-form" data-mode="<?= $isEdit ? 'edit' : 'create' ?>" method="post" novalidate action="<?= e($action) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-nom" class="form-label">Nom</label>
                            <input type="text" id="u-nom" name="nom" class="form-control" value="<?= e($f['nom'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-prenom" class="form-label">Prénom</label>
                            <input type="text" id="u-prenom" name="prenom" class="form-control" value="<?= e($f['prenom'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-email" class="form-label">Email</label>
                            <input type="text" id="u-email" name="email" class="form-control" value="<?= e($f['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-telephone" class="form-label">Téléphone</label>
                            <input type="text" id="u-telephone" name="telephone" class="form-control" placeholder="20 000 000" value="<?= e($f['telephone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-date" class="form-label">Date de naissance</label>
                            <input type="date" id="u-date" name="date_naissance" class="form-control" value="<?= e($f['date_naissance'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-genre" class="form-label">Genre</label>
                            <select id="u-genre" name="genre" class="form-select">
                                <option value="">Choisir...</option>
                                <?php foreach ($genres as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= ($f['genre'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-type" class="form-label">Type de compte</label>
                            <select id="u-type" name="type_service" class="form-select">
                                <option value="">Choisir...</option>
                                <?php foreach ($typesListe as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= ($f['type_service'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <hr>
                    <h6 class="mb-3">
                        <i class="bi bi-lock-fill"></i> Mot de passe
                        <?php if ($isEdit): ?><small class="text-muted fw-normal">(laisser vide pour le conserver)</small><?php endif; ?>
                    </h6>

                    <div class="row">
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-password" class="form-label"><?= $isEdit ? 'Nouveau mot de passe' : 'Mot de passe' ?> (min. 8 caractères)</label>
                            <input type="password" id="u-password" name="password" class="form-control" autocomplete="new-password">
                        </div>
                        <div class="col-md-6 mb-3 auth-field">
                            <label for="u-confirm" class="form-label">Confirmer le mot de passe</label>
                            <input type="password" id="u-confirm" name="password_confirm" class="form-control" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-2">
                        <a href="<?= BASE_URL ?>index.php?page=<?= $isEdit ? 'admin-user-show&amp;id=' . (int) $u->getId() : 'admin-users' ?>"
                           class="btn btn-light-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save-fill"></i> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le compte' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
