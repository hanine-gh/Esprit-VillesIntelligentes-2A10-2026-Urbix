<?php
/**
 * Vue : "Cas de mon bus" — le chauffeur signale l'état de son bus attitré (frontoffice).
 * Variables : $bus (BusModel|null), $errors, $old, $success, $statuts, $csrfToken,
 *             $accidents (AccidentModel[]), $accErrors, $accOld, $gravites, $accStatuts
 * Aucun contrôle HTML5 : contrôle de saisie en JS (trajet-validation.js) + PHP.
 */
?>
<section id="main">
    <div class="container">
        <div class="auth-card wide">
            <h2 class="auth-title">Cas de mon bus</h2>

            <?php if (!$bus): ?>
                <div class="trajet-empty">
                    <i class="fas fa-bus"></i>
                    <p>Aucun bus ne vous est attribué pour le moment.<br>
                       Votre administrateur vous attribuera un bus attitré.</p>
                </div>
            <?php else: ?>
                <p class="auth-subtitle">
                    <strong><?= e($bus->getMatricule()) ?></strong> — <?= e($bus->getMarque() . ' ' . $bus->getModele()) ?>,
                    <?= (int) $bus->getCapacite() ?> places
                    <?php if ($bus->getEtatMajAt()): ?>
                        <br><small>Dernier signalement : <?= e(date('d/m/Y à H:i', strtotime($bus->getEtatMajAt()))) ?></small>
                    <?php endif; ?>
                </p>

                <?php if ($success): ?>
                    <div class="auth-alert auth-alert-success"><?= e($success) ?></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="auth-alert auth-alert-error">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="bus-case-form" method="post" novalidate action="<?= BASE_URL ?>index.php?page=mon-bus">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="auth-field">
                        <label for="bc-statut">État du bus</label>
                        <select id="bc-statut" name="statut">
                            <option value="">Choisir...</option>
                            <?php foreach ($statuts as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= ($old['statut'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="auth-field">
                        <label for="bc-commentaire">Description du problème <small>(obligatoire si le bus n'est pas disponible)</small></label>
                        <textarea id="bc-commentaire" name="etat_commentaire" rows="4"
                                  placeholder="Ex : pneu avant droit crevé, climatisation en panne..."><?= e($old['etat_commentaire'] ?? '') ?></textarea>
                    </div>

                    <div class="auth-actions">
                        <button type="submit" class="auth-btn auth-btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=mes-missions" class="auth-btn auth-btn-secondary">Retour aux missions</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($bus): ?>
            <?php
            $accErrors = $accErrors ?? [];
            $accClass  = ['nouvelle' => 'acc-badge-new', 'en_cours' => 'acc-badge-progress', 'cloturee' => 'acc-badge-done'];
            $gravIcon  = ['leger' => 'fa-car-side', 'moyen' => 'fa-tools', 'grave' => 'fa-ambulance'];
            ?>
            <!-- ===================== Déclarer un accident ===================== -->
            <div class="auth-card wide accident-card" id="accident">
                <div class="accident-head">
                    <span class="accident-icon"><i class="fas fa-car-crash"></i></span>
                    <div>
                        <h2 class="auth-title">Déclarer un accident</h2>
                        <p class="accident-lead">Bus <strong><?= e($bus->getMatricule()) ?></strong> — votre réclamation et le constat
                            sont transmis à l'administrateur. Un accident moyen ou grave immobilise le bus automatiquement.</p>
                    </div>
                </div>

                <?php if ($accErrors): ?>
                    <div class="auth-alert auth-alert-error">
                        <ul>
                            <?php foreach ($accErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="accident-form" method="post" enctype="multipart/form-data" novalidate
                      action="<?= BASE_URL ?>index.php?page=mon-bus#accident">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="form" value="accident">

                    <div class="auth-row">
                        <div class="auth-field">
                            <label for="acc-date">Date et heure de l'accident</label>
                            <input type="datetime-local" id="acc-date" name="date_accident"
                                   value="<?= e($accOld['date_accident'] ?? '') ?>">
                        </div>
                        <div class="auth-field">
                            <label for="acc-lieu">Lieu</label>
                            <input type="text" id="acc-lieu" name="lieu" placeholder="Ex : rond-point de l'Ariana"
                                   value="<?= e($accOld['lieu'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="auth-field">
                        <label>Gravité</label>
                        <div class="gravite-choices">
                            <?php foreach ($gravites as $value => $label): ?>
                                <label class="gravite-choice gravite-<?= e($value) ?>">
                                    <input type="radio" name="gravite" value="<?= e($value) ?>" <?= ($accOld['gravite'] ?? '') === $value ? 'checked' : '' ?>>
                                    <span><i class="fas <?= $gravIcon[$value] ?>"></i> <?= e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="acc-description">Réclamation / description de l'accident</label>
                        <textarea id="acc-description" name="description" rows="5"
                                  placeholder="Ce qui s'est passé, les dégâts, les personnes impliquées..."><?= e($accOld['description'] ?? '') ?></textarea>
                    </div>

                    <div class="auth-field">
                        <label for="acc-constat">Constat de l'accident <small>(PDF, 5 Mo max)</small></label>
                        <label class="constat-drop" for="acc-constat">
                            <i class="fas fa-file-pdf"></i>
                            <span class="constat-drop-text" data-default="Cliquez ou glissez le constat ici">Cliquez ou glissez le constat ici</span>
                            <small>Format accepté : .pdf</small>
                        </label>
                        <input type="file" id="acc-constat" name="constat" accept="application/pdf,.pdf" class="constat-input">
                    </div>

                    <div class="auth-actions">
                        <button type="submit" class="auth-btn accident-submit"><i class="fas fa-paper-plane"></i> Envoyer la déclaration</button>
                    </div>
                </form>
            </div>

            <!-- ===================== Mes déclarations ===================== -->
            <div class="auth-card wide">
                <h2 class="auth-title">Mes déclarations d'accident</h2>
                <?php if (empty($accidents)): ?>
                    <div class="trajet-empty">
                        <i class="fas fa-shield-alt"></i>
                        <p>Aucun accident déclaré. Bonne route !</p>
                    </div>
                <?php else: ?>
                    <div class="accident-list">
                        <?php foreach ($accidents as $a): ?>
                            <article class="accident-item gravite-border-<?= e($a->getGravite()) ?>">
                                <div class="accident-item-main">
                                    <strong><i class="fas <?= $gravIcon[$a->getGravite()] ?? 'fa-car-crash' ?>"></i>
                                        <?= e(date('d/m/Y à H:i', strtotime($a->getDateAccident()))) ?> — <?= e($a->getLieu()) ?></strong>
                                    <small><?= e($gravites[$a->getGravite()] ?? $a->getGravite()) ?> · bus <?= e($a->getBusMatricule()) ?></small>
                                    <p><?= nl2br(e($a->getDescription())) ?></p>
                                </div>
                                <div class="accident-item-side">
                                    <span class="acc-badge <?= $accClass[$a->getStatut()] ?? '' ?>"><?= e($accStatuts[$a->getStatut()] ?? $a->getStatut()) ?></span>
                                    <a class="constat-link" target="_blank" rel="noopener"
                                       href="<?= BASE_URL ?>index.php?page=accident-constat&amp;id=<?= (int) $a->getId() ?>">
                                        <i class="fas fa-file-pdf"></i> Voir le constat
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
