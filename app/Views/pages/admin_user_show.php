<?php
/**
 * Vue : fiche détaillée d'un compte utilisateur (backoffice, template Mazer).
 * Variables : $u (UserModel), $activite (demandes, tickets, tickets_payes, depense), $flash,
 *             $genres, $typesService, $csrfToken
 * L'id n'est jamais affiché (il sert seulement dans les liens et formulaires).
 */
$naissance = $u->getDateNaissance();
$age       = $naissance ? (new DateTime($naissance))->diff(new DateTime('today'))->y : null;
$nomComplet = $u->getPrenom() . ' ' . $u->getNom();
?>
<div class="page-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h3>Détails de l'utilisateur</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php?page=admin-users">Utilisateurs</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($nomComplet) ?></li>
                </ol>
            </nav>
        </div>
        <a href="<?= BASE_URL ?>index.php?page=admin-users" class="btn btn-light-secondary">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>
</div>

<div class="page-content">
    <?php if ($flash): ?>
        <div class="alert alert-light-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <section class="row">
        <!-- Carte d'identité -->
        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-body text-center py-4">
                    <div class="avatar avatar-xl bg-primary mb-3">
                        <span class="avatar-content text-white fs-3">
                            <?= e(mb_strtoupper(mb_substr($u->getPrenom(), 0, 1) . mb_substr($u->getNom(), 0, 1))) ?>
                        </span>
                    </div>
                    <h4 class="mb-1"><?= e($nomComplet) ?></h4>
                    <p class="text-muted mb-2"><?= e($u->getEmail()) ?></p>
                    <span class="badge bg-light-info text-info"><?= e($typesService[$u->getTypeService()] ?? '—') ?></span>

                    <div class="d-grid gap-2 mt-4">
                        <a href="<?= BASE_URL ?>index.php?page=admin-user-edit&amp;id=<?= (int) $u->getId() ?>" class="btn btn-warning">
                            <i class="bi bi-pencil-fill"></i> Modifier
                        </a>
                        <form method="post" action="<?= BASE_URL ?>index.php?page=admin-user-delete"
                              data-confirm="Supprimer définitivement le compte de <?= e($nomComplet) ?> ? Ses demandes et tickets seront aussi supprimés.">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                            <button type="submit" class="btn btn-danger w-100"><i class="bi bi-trash-fill"></i> Supprimer</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toutes les informations -->
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-header"><h4 class="card-title mb-0">Informations personnelles</h4></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><h6 class="text-muted mb-1">Nom</h6><p class="fw-bold mb-0"><?= e($u->getNom()) ?></p></div>
                        <div class="col-md-6"><h6 class="text-muted mb-1">Prénom</h6><p class="fw-bold mb-0"><?= e($u->getPrenom()) ?></p></div>
                        <div class="col-md-6"><h6 class="text-muted mb-1">Email</h6><p class="fw-bold mb-0"><?= e($u->getEmail()) ?></p></div>
                        <div class="col-md-6"><h6 class="text-muted mb-1">Téléphone</h6><p class="fw-bold mb-0"><?= e($u->getTelephone()) ?></p></div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-1">Date de naissance</h6>
                            <p class="fw-bold mb-0">
                                <?= $naissance ? e(date('d/m/Y', strtotime($naissance))) : '—' ?>
                                <?php if ($age !== null): ?><span class="text-muted fw-normal">(<?= (int) $age ?> ans)</span><?php endif; ?>
                            </p>
                        </div>
                        <div class="col-md-6"><h6 class="text-muted mb-1">Genre</h6><p class="fw-bold mb-0"><?= e($genres[$u->getGenre()] ?? '—') ?></p></div>
                        <div class="col-md-6"><h6 class="text-muted mb-1">Type de compte</h6><p class="fw-bold mb-0"><?= e($typesService[$u->getTypeService()] ?? '—') ?></p></div>
                        <div class="col-md-6"><h6 class="text-muted mb-1">Rôle</h6><p class="mb-0"><span class="badge bg-light-primary text-primary">Utilisateur</span></p></div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-1">Inscrit le</h6>
                            <p class="fw-bold mb-0"><?= $u->getCreatedAt() ? e(date('d/m/Y à H:i', strtotime($u->getCreatedAt()))) : '—' ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Activité Bus du compte -->
    <?php if (!empty($activite)): ?>
    <section class="row">
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body px-4 py-4-5">
                <h6 class="text-muted font-semibold">Demandes de STOP</h6>
                <h4 class="font-extrabold mb-0"><?= (int) $activite['demandes'] ?></h4>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body px-4 py-4-5">
                <h6 class="text-muted font-semibold">Tickets créés</h6>
                <h4 class="font-extrabold mb-0"><?= (int) $activite['tickets'] ?></h4>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body px-4 py-4-5">
                <h6 class="text-muted font-semibold">Tickets payés</h6>
                <h4 class="font-extrabold mb-0"><?= (int) $activite['tickets_payes'] ?></h4>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card"><div class="card-body px-4 py-4-5">
                <h6 class="text-muted font-semibold">Total dépensé</h6>
                <h4 class="font-extrabold mb-0"><?= e(number_format((float) $activite['depense'], 3, ',', ' ')) ?> DT</h4>
            </div></div>
        </div>
    </section>
    <?php endif; ?>
</div>
