<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>URBIX - Module Réparation</title>

    <link rel="stylesheet" href="/Projet2A10/URBIX/public/assets/css/style.css">
</head>
<body>

    <!-- EN-TÊTE -->
    <header>
        <h1>URBIX</h1>
        <p>Module Réparation — Signalement des pannes</p>
    </header>

    <main>

        <!-- FORMULAIRE D'AJOUT -->
        <section>

            <h2>Signaler une panne</h2>

            <!-- Message de confirmation -->
            <?php if (!empty($message)) : ?>

                <p>
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </p>

            <?php endif; ?>

            <!-- Affichage des erreurs -->
            <?php if (!empty($erreurs)) : ?>

                <div>
                    <h3>Erreurs à corriger :</h3>

                    <ul>
                        <?php foreach ($erreurs as $erreur) : ?>

                            <li>
                                <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                            </li>

                        <?php endforeach; ?>
                    </ul>
                </div>

            <?php endif; ?>

            <form action="index.php?action=ajouter" method="POST">

                <!-- Moyen de transport -->
                <div>
                    <label for="type_transport">
                        Moyen de transport :
                    </label>

                    <select name="type_transport" id="type_transport">
                        <option value="">Choisir un transport</option>
                        <option value="Bus">Bus</option>
                        <option value="Bus intelligent">Bus intelligent</option>
                        <option value="Métro">Métro</option>
                        <option value="Train">Train</option>
                        <option value="Autre">Autre</option>
                    </select>
                </div>

                <!-- Référence du transport -->
                <div>
                    <label for="reference_transport">
                        Référence du transport :
                    </label>

                    <input
                        type="text"
                        name="reference_transport"
                        id="reference_transport"
                    >
                </div>

                <!-- Type de panne -->
                <div>
                    <label for="type_panne">
                        Type de panne :
                    </label>

                    <input
                        type="text"
                        name="type_panne"
                        id="type_panne"
                    >
                </div>

                <!-- Description -->
                <div>
                    <label for="description">
                        Description :
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        rows="4"
                        cols="40"
                    ></textarea>
                </div>

                <!-- Localisation -->
                <div>
                    <label for="localisation">
                        Localisation :
                    </label>

                    <input
                        type="text"
                        name="localisation"
                        id="localisation"
                    >
                </div>

                <!-- Gravité -->
                <div>
                    <label for="gravite">
                        Gravité :
                    </label>

                    <select name="gravite" id="gravite">
                        <option value="">Choisir la gravité</option>
                        <option value="Faible">Faible</option>
                        <option value="Moyenne">Moyenne</option>
                        <option value="Élevée">Élevée</option>
                        <option value="Critique">Critique</option>
                    </select>
                </div>

                <!-- Bouton d'ajout -->
                <button type="submit">
                    Envoyer le signalement
                </button>

            </form>

        </section>


        <!-- LISTE DES SIGNALEMENTS -->
        <section>

            <h2>Liste des signalements</h2>

            <?php if (empty($signalements)) : ?>

                <p>Aucun signalement enregistré.</p>

            <?php else : ?>

                <table>

                    <!-- EN-TÊTE DU TABLEAU -->
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Transport</th>
                            <th>Référence</th>
                            <th>Type de panne</th>
                            <th>Localisation</th>
                            <th>Gravité</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <!-- DONNÉES DU TABLEAU -->
                    <tbody>

                        <?php foreach ($signalements as $signalement) : ?>

                            <tr>

                                <!-- ID -->
                                <td>
                                    <?= (int) $signalement['id'] ?>
                                </td>

                                <!-- Transport -->
                                <td>
                                    <?= htmlspecialchars(
                                        $signalement['type_transport'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Référence -->
                                <td>
                                    <?= htmlspecialchars(
                                        $signalement['reference_transport'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Type de panne -->
                                <td>
                                    <?= htmlspecialchars(
                                        $signalement['type_panne'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Localisation -->
                                <td>
                                    <?= htmlspecialchars(
                                        $signalement['localisation'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Gravité -->
                                <td>
                                    <?= htmlspecialchars(
                                        $signalement['gravite'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Statut -->
                                <td>
                                    <?= htmlspecialchars(
                                        $signalement['statut'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Date -->
                                <td>
                                    <?= htmlspecialchars(
                                        $signalement['date_signalement'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- ACTIONS -->
                                <td>

                                    <!-- Bouton Modifier -->
                                    <a
                                        href="index.php?action=modifier&id=<?= (int) $signalement['id'] ?>"
                                    >
                                        Modifier
                                    </a>

                                    <!-- Bouton Supprimer -->
                                    <form
                                        action="index.php?action=supprimer"
                                        method="POST"
                                        style="display:inline;"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $signalement['id'] ?>"
                                        >

                                        <button type="submit">
                                            Supprimer
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>