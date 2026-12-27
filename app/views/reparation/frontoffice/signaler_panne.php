<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Signaler une panne - URBIX</title>

    <link rel="stylesheet" href="/Projet2A10/URBIX/public/assets/css/style.css">
</head>

<body>

    <header>
        <h1>URBIX</h1>
        <p>Module Réparation — Signalement des pannes</p>
    </header>

    <main>

        <section>
            <h2>Signaler une panne</h2>

            <!-- Message de succès -->
            <?php if (!empty($message)) : ?>
                <div class="message-success">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <!-- Affichage des erreurs -->
            <?php if (!empty($erreurs)) : ?>
                <div class="message-error">
                    <h3>Veuillez corriger les erreurs suivantes :</h3>

                    <ul>
                        <?php foreach ($erreurs as $erreur) : ?>
                            <li>
                                <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <p>
                Vous avez constaté une panne sur un équipement de transport ?
                Remplissez le formulaire ci-dessous pour la signaler.
            </p>

            <form action="" method="POST">

                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="page" value="frontoffice">

                <label for="type_transport">
                    Type de transport
                </label>

                <select name="type_transport" id="type_transport" required>
                    <option value="">-- Choisir un transport --</option>

                    <option value="Bus"
                        <?= (($ancien['type_transport'] ?? '') === 'Bus') ? 'selected' : '' ?>>
                        Bus
                    </option>

                    <option value="Bus intelligent"
                        <?= (($ancien['type_transport'] ?? '') === 'Bus intelligent') ? 'selected' : '' ?>>
                        Bus intelligent
                    </option>

                    <option value="Métro"
                        <?= (($ancien['type_transport'] ?? '') === 'Métro') ? 'selected' : '' ?>>
                        Métro
                    </option>

                    <option value="Train"
                        <?= (($ancien['type_transport'] ?? '') === 'Train') ? 'selected' : '' ?>>
                        Train
                    </option>

                    <option value="Autre"
                        <?= (($ancien['type_transport'] ?? '') === 'Autre') ? 'selected' : '' ?>>
                        Autre
                    </option>
                </select>


                <label for="reference_transport">
                    Référence du transport
                </label>

                <input
                    type="text"
                    name="reference_transport"
                    id="reference_transport"
                    placeholder="Exemple : BUS-001"
                    value="<?= htmlspecialchars($ancien['reference_transport'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >


                <label for="type_panne">
                    Type de panne
                </label>

                <input
                    type="text"
                    name="type_panne"
                    id="type_panne"
                    placeholder="Exemple : Panne moteur"
                    value="<?= htmlspecialchars($ancien['type_panne'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >


                <label for="description">
                    Description de la panne
                </label>

                <textarea
                    name="description"
                    id="description"
                    rows="5"
                    placeholder="Décrivez la panne constatée..."
                    required
                ><?= htmlspecialchars($ancien['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                <div class="assistant-panne">
    <button type="button" id="analyser-panne">
        Analyser ma panne
    </button>

    <p>
        L'assistant analysera votre description et proposera
        un type de panne ainsi qu'un niveau de gravité.
    </p>

    <div id="resultat-analyse" style="display: none;">
        <h3>Résultat de l'analyse</h3>

        <p id="justification-type"></p>
        <p id="justification-gravite"></p>

        <button type="button" id="appliquer-suggestions">
            Appliquer les suggestions
        </button>
    </div>

    <div id="erreur-analyse" class="message-error" style="display: none;"></div>
</div>
                <label for="localisation">
                    Localisation
                </label>

                <input
                    type="text"
                    name="localisation"
                    id="localisation"
                    placeholder="Exemple : Station centrale"
                    value="<?= htmlspecialchars($ancien['localisation'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >


                <label for="gravite">
                    Gravité
                </label>

                <select name="gravite" id="gravite" required>
                    <option value="">-- Choisir la gravité --</option>

                    <option value="Faible"
                        <?= (($ancien['gravite'] ?? '') === 'Faible') ? 'selected' : '' ?>>
                        Faible
                    </option>

                    <option value="Moyenne"
                        <?= (($ancien['gravite'] ?? '') === 'Moyenne') ? 'selected' : '' ?>>
                        Moyenne
                    </option>

                    <option value="Élevée"
                        <?= (($ancien['gravite'] ?? '') === 'Élevée') ? 'selected' : '' ?>>
                        Élevée
                    </option>

                    <option value="Critique"
                        <?= (($ancien['gravite'] ?? '') === 'Critique') ? 'selected' : '' ?>>
                        Critique
                    </option>
                </select>


                <button type="submit">
                    Envoyer le signalement
                </button>

            </form>
        </section>

    </main>

    <script src="/Projet2A10/URBIX/public/assets/js/script.js"></script>

</body>

</html>