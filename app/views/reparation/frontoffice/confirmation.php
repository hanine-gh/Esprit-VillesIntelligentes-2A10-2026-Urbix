<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Confirmation du signalement - URBIX</title>

    <link rel="stylesheet" href="/Projet2A10/URBIX/public/assets/css/style.css">
</head>

<body>

    <header>
        <h1>URBIX</h1>
        <p>Module Réparation — Confirmation du signalement</p>
    </header>

    <main>

        <section>

            <?php if (!empty($signalement)) : ?>

                <h2>Signalement enregistré avec succès</h2>

                <div class="message-success">
                    Votre signalement a bien été enregistré.
                </div>

                <p>
                    Conservez précieusement la référence ci-dessous.
                    Elle vous permettra de suivre l'évolution de votre signalement.
                </p>

                <div class="reference-signalement">

                    <h3>Votre référence de signalement</h3>

                    <p>
                        <strong>
                            <?= htmlspecialchars(
                                $signalement['reference_signalement'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </strong>
                    </p>

                </div>

                <h3>Récapitulatif du signalement</h3>

                <table>

                    <tr>
                        <th>Type de transport</th>
                        <td>
                            <?= htmlspecialchars(
                                $signalement['type_transport'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Référence du transport</th>
                        <td>
                            <?= htmlspecialchars(
                                $signalement['reference_transport'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Type de panne</th>
                        <td>
                            <?= htmlspecialchars(
                                $signalement['type_panne'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Localisation</th>
                        <td>
                            <?= htmlspecialchars(
                                $signalement['localisation'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Gravité</th>
                        <td>
                            <?= htmlspecialchars(
                                $signalement['gravite'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Statut</th>
                        <td>
                            <?= htmlspecialchars(
                                $signalement['statut'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>

                </table>

                <p>
                    Vous pourrez consulter l'état de votre signalement
                    à tout moment depuis la page de suivi.
                </p>

                <a href="index.php?page=suivre">
                    Suivre mon signalement
                </a>

                <br><br>

                <a href="index.php?page=frontoffice">
                    Signaler une autre panne
                </a>

            <?php else : ?>

                <h2>Signalement introuvable</h2>

                <div class="message-error">
                    <?= htmlspecialchars(
                        $message ?? 'La référence du signalement est invalide.',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <a href="index.php?page=frontoffice">
                    Retour au formulaire de signalement
                </a>

            <?php endif; ?>

        </section>

    </main>

    <script src="/Projet2A10/URBIX/public/assets/js/script.js"></script>

</body>

</html>