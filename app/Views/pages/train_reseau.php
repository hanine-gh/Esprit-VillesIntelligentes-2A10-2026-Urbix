<?php
/**
 * Vue : Train — lignes du réseau et trains de chaque ligne (frontoffice).
 * Variables : $toutes, $lignes (TrainLigneModel[]), $choix (0 = toutes), $trains (TrainModel[])
 */
$classeEtat = ['En service' => 'auth-alert-success', 'Perturbée' => 'auth-alert-info', 'Interrompue' => 'auth-alert-error'];
?>
<section id="main">
    <div class="container">
        <div class="row gtr-200">
            <div class="col-12">
                <section class="box">
                    <h2 class="major"><span>Lignes et trains</span></h2>
                    <form method="get" action="<?= BASE_URL ?>index.php">
                        <input type="hidden" name="page" value="train-reseau">
                        <div class="row gtr-uniform">
                            <div class="col-6 col-12-small">
                                <label for="tr-ligne">Ligne</label>
                                <select id="tr-ligne" name="ligne">
                                    <option value="0">Toutes les lignes</option>
                                    <?php foreach ($toutes as $l): ?>
                                        <option value="<?= (int) $l->getId() ?>" <?= $choix === $l->getId() ? 'selected' : '' ?>><?= e($l->getNom()) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <ul class="actions">
                                    <li><input type="submit" value="Afficher" class="button" /></li>
                                    <li><a href="<?= BASE_URL ?>index.php?page=train-carte" class="button alt">Voir la carte en direct</a></li>
                                </ul>
                            </div>
                        </div>
                    </form>
                </section>
            </div>

            <?php foreach ($lignes as $l): ?>
                <?php $trainsLigne = array_filter($trains, fn($t) => $t->getLigneId() === $l->getId()); ?>
                <div class="col-12">
                    <section class="box">
                        <h2 class="major"><span><?= e($l->getNom()) ?></span></h2>
                        <p class="auth-alert <?= $classeEtat[$l->getEtat()] ?? 'auth-alert-info' ?>">État de la ligne : <strong><?= e($l->getEtat()) ?></strong></p>
                        <p><strong>Stations :</strong> <?= e(implode(' → ', $l->getItineraire())) ?></p>
                        <?php if (!$trainsLigne): ?>
                            <p>Aucun train sur cette ligne.</p>
                        <?php else: ?>
                            <div class="table-wrapper">
                                <table>
                                    <thead><tr><th>Numéro du train</th><th>Station de début</th><th>Capacité</th><th>État</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($trainsLigne as $t): ?>
                                            <tr>
                                                <td>Train <?= e($t->getNumero()) ?></td>
                                                <td><?= e($t->getStationDebut()) ?></td>
                                                <td><?= (int) $t->getCapacite() ?> places</td>
                                                <td><?= e($t->getEtat()) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
