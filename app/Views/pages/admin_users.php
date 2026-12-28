<?php
/**
 * Vue : liste des comptes utilisateurs (backoffice, template Mazer).
 * Variables : $users (UserModel[]), $search, $type, $typesListe (types que l'admin peut gérer), $flash,
 *             $genres, $typesService, $csrfToken
 */
?>
<div class="page-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h3>Utilisateurs</h3>
            <p class="text-subtitle text-muted mb-0">Consulter, ajouter, modifier et supprimer les comptes utilisateurs.</p>
        </div>
        <a href="<?= BASE_URL ?>index.php?page=admin-user-create" class="btn btn-primary">
            <i class="bi bi-person-plus-fill"></i> Ajouter un utilisateur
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

    <section class="section">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h4 class="card-title mb-0">
                    Comptes utilisateurs <span class="badge bg-light-primary text-primary"><?= count($users) ?></span>
                </h4>
                <form method="get" action="<?= BASE_URL ?>index.php" class="d-flex flex-wrap gap-2">
                    <input type="hidden" name="page" value="admin-users">
                    <select name="type" class="form-select" style="width:auto" aria-label="Filtrer par type de compte">
                        <option value="">Tous les types</option>
                        <?php foreach ($typesListe as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="q" class="form-control" style="width:auto;min-width:240px" placeholder="Rechercher (nom, email, téléphone)"
                           value="<?= e($search) ?>">
                    <button type="submit" class="btn btn-light-primary" title="Rechercher"><i class="bi bi-search"></i></button>
                    <?php if ($search !== '' || $type !== ''): ?>
                        <a href="<?= BASE_URL ?>index.php?page=admin-users" class="btn btn-light-secondary" title="Effacer">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card-body">
                <?php if (empty($users)): ?>
                    <p class="text-muted text-center my-4">
                        <?= ($search !== '' || $type !== '') ? 'Aucun utilisateur ne correspond à votre recherche.' : 'Aucun utilisateur pour le moment.' ?>
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-lg mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Utilisateur</th>
                                    <th>Email</th>
                                    <th>Téléphone</th>
                                    <th>Type de compte</th>
                                    <th>Inscrit le</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar avatar-md bg-primary me-3">
                                                    <span class="avatar-content text-white">
                                                        <?= e(mb_strtoupper(mb_substr($u->getPrenom(), 0, 1) . mb_substr($u->getNom(), 0, 1))) ?>
                                                    </span>
                                                </div>
                                                <p class="font-bold mb-0"><?= e($u->getPrenom() . ' ' . $u->getNom()) ?></p>
                                            </div>
                                        </td>
                                        <td><?= e($u->getEmail()) ?></td>
                                        <td><?= e($u->getTelephone()) ?></td>
                                        <td>
                                            <span class="badge bg-light-info text-info"><?= e($typesService[$u->getTypeService()] ?? '—') ?></span>
                                        </td>
                                        <td><?= $u->getCreatedAt() ? e(date('d/m/Y', strtotime($u->getCreatedAt()))) : '—' ?></td>
                                        <td class="text-end text-nowrap">
                                            <a href="<?= BASE_URL ?>index.php?page=admin-user-show&amp;id=<?= (int) $u->getId() ?>"
                                               class="btn btn-sm btn-light-info" title="Consulter"><i class="bi bi-eye-fill"></i></a>
                                            <a href="<?= BASE_URL ?>index.php?page=admin-user-edit&amp;id=<?= (int) $u->getId() ?>"
                                               class="btn btn-sm btn-light-warning" title="Modifier"><i class="bi bi-pencil-fill"></i></a>
                                            <form method="post" action="<?= BASE_URL ?>index.php?page=admin-user-delete" class="d-inline"
                                                  data-confirm="Supprimer définitivement le compte de <?= e($u->getPrenom() . ' ' . $u->getNom()) ?> ? Ses demandes et tickets seront aussi supprimés.">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                                                <button type="submit" class="btn btn-sm btn-light-danger" title="Supprimer">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
