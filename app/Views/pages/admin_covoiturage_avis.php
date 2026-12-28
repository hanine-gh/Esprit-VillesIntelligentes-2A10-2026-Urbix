<?php
/**
 * Vue : backoffice Covoiturage — modération des avis sur les conducteurs (template Mazer).
 * Variables : $avis, $flash, $csrfToken
 */
$erreurs = [];
?>
<div class="page-heading">
    <h3>Covoiturage : avis</h3>
    <p class="text-subtitle text-muted">Modérer les avis laissés par les passagers sur les conducteurs.</p>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Liste des avis</h4></div>
            <div class="card-body">
                <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                <?php if (empty($avis)): ?>
                    <p class="text-muted text-center my-4">Aucun avis.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-lg mb-0 align-middle">
                            <thead>
                                <tr><th>Note</th><th>Commentaire</th><th>Conducteur</th><th>Auteur</th><th>Trajet</th><th>Date</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($avis as $a): ?>
                                    <tr>
                                        <td class="text-nowrap text-warning">
                                            <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi <?= $i <= $a->getNote() ? 'bi-star-fill' : 'bi-star' ?>"></i><?php endfor; ?>
                                        </td>
                                        <td><?= $a->getCommentaire() ? e($a->getCommentaire()) : '<span class="text-muted">—</span>' ?></td>
                                        <td class="font-bold"><?= e($a->getConducteurNom()) ?></td>
                                        <td><?= e($a->getAuteurNom()) ?></td>
                                        <td><?= e($a->getTrajetLibelle()) ?></td>
                                        <td class="text-nowrap"><?= e(dateHeure($a->getDateAvis())) ?></td>
                                        <td class="text-end">
                                            <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-avis-delete" class="d-inline"
                                                  data-confirm="Supprimer cet avis ?">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $a->getId() ?>">
                                                <button type="submit" class="btn btn-sm btn-light-danger" title="Supprimer"><i class="bi bi-trash-fill"></i></button>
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
