<?php
/**
 * Vue : déclarations d'accident des bus (backoffice, template Mazer).
 * Variables : $accidents (AccidentModel[]), $statut (filtre), $statuts, $gravites, $compteurs, $flash, $csrfToken
 */
$badgeStatut  = ['nouvelle' => 'bg-light-danger text-danger', 'en_cours' => 'bg-light-warning text-warning', 'cloturee' => 'bg-light-success text-success'];
$badgeGravite = ['leger' => 'bg-success', 'moyen' => 'bg-warning', 'grave' => 'bg-danger'];
$nomGravite   = ['leger' => 'Léger', 'moyen' => 'Moyen', 'grave' => 'Grave'];
$total        = array_sum($compteurs);
?>
<div class="page-heading">
    <h3><i class="bi bi-cone-striped text-danger"></i> Accidents</h3>
    <p class="text-subtitle text-muted mb-0">Réclamations des chauffeurs après un accident, avec le constat en PDF.</p>
</div>

<div class="page-content">
    <?php if ($flash): ?>
        <div class="alert alert-light-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <!-- Compteurs = filtres -->
    <section class="row">
        <?php
        $cartes = [
            ''         => ['Toutes', $total, 'bi-list-ul', 'primary'],
            'nouvelle' => ['Nouvelles', $compteurs['nouvelle'], 'bi-bell-fill', 'danger'],
            'en_cours' => ['En cours', $compteurs['en_cours'], 'bi-hourglass-split', 'warning'],
            'cloturee' => ['Clôturées', $compteurs['cloturee'], 'bi-check-circle-fill', 'success'],
        ];
        ?>
        <?php foreach ($cartes as $key => [$label, $n, $icon, $color]): ?>
            <div class="col-6 col-lg-3">
                <a href="<?= BASE_URL ?>index.php?page=admin-accidents<?= $key !== '' ? '&amp;statut=' . e($key) : '' ?>" class="text-decoration-none">
                    <div class="card <?= $statut === $key ? 'border border-2 border-' . $color : '' ?>">
                        <div class="card-body py-3 d-flex align-items-center gap-3">
                            <span class="btn btn-light-<?= $color ?> rounded-circle"><i class="bi <?= $icon ?>"></i></span>
                            <div>
                                <h6 class="text-muted mb-0"><?= e($label) ?></h6>
                                <h4 class="mb-0"><?= (int) $n ?></h4>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <?php if (empty($accidents)): ?>
                    <p class="text-muted text-center my-4">
                        <i class="bi bi-shield-check fs-3 d-block mb-2"></i>
                        <?= $statut !== '' ? 'Aucune déclaration avec ce statut.' : 'Aucun accident déclaré pour le moment.' ?>
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bus / chauffeur</th>
                                <th>Lieu &amp; réclamation</th>
                                <th>Gravité</th>
                                <th>Constat</th>
                                <th>Statut</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($accidents as $a): ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <strong><?= e(date('d/m/Y', strtotime($a->getDateAccident()))) ?></strong><br>
                                        <small class="text-muted"><?= e(date('H:i', strtotime($a->getDateAccident()))) ?></small>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>index.php?page=admin-bus-show&amp;id=<?= (int) $a->getBusId() ?>">
                                            <span class="badge bg-dark"><?= e($a->getBusMatricule()) ?></span>
                                        </a><br>
                                        <small><?= $a->getChauffeurNom() !== null
                                                ? e($a->getChauffeurPrenom() . ' ' . $a->getChauffeurNom())
                                                : '<em class="text-muted">chauffeur supprimé</em>' ?></small>
                                    </td>
                                    <td style="max-width: 360px">
                                        <strong><i class="bi bi-geo-alt-fill text-danger"></i> <?= e($a->getLieu()) ?></strong>
                                        <p class="mb-0 small text-muted"><?= nl2br(e($a->getDescription())) ?></p>
                                    </td>
                                    <td><span class="badge <?= $badgeGravite[$a->getGravite()] ?? 'bg-secondary' ?>"><?= e($nomGravite[$a->getGravite()] ?? $a->getGravite()) ?></span></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>index.php?page=accident-constat&amp;id=<?= (int) $a->getId() ?>"
                                           target="_blank" rel="noopener" class="btn btn-sm btn-light-danger" title="<?= e($a->getConstatNom()) ?>">
                                            <i class="bi bi-file-earmark-pdf-fill"></i> PDF
                                        </a>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= BASE_URL ?>index.php?page=admin-accident-statut" class="d-flex gap-1">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $a->getId() ?>">
                                            <select name="statut" class="form-select form-select-sm">
                                                <?php foreach ($statuts as $value => $label): ?>
                                                    <option value="<?= e($value) ?>" <?= $a->getStatut() === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-primary" title="Enregistrer"><i class="bi bi-check-lg"></i></button>
                                        </form>
                                        <span class="badge <?= $badgeStatut[$a->getStatut()] ?? '' ?> mt-1"><?= e($statuts[$a->getStatut()] ?? '') ?></span>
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
