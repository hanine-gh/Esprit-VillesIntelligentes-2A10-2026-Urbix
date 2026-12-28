/* Module Maintenance (réparations) : contrôle de saisie et assistant de diagnostic.
   Code d'origine du module, adapté à l'intégration (URL du site). */
(() => {
    'use strict';

    const TRANSPORTS_AUTORISES = [
        'Bus',
        'Bus intelligent',
        'Métro',
        'Train',
        'Autre'
    ];

    const GRAVITES_AUTORISEES = [
        'Faible',
        'Moyenne',
        'Élevée',
        'Critique'
    ];

    const ETATS_INTERVENTION_AUTORISES = [
        'En attente',
        'Non réparée',
        'Réparée'
    ];

    function obtenirAction(formulaire) {
        const champAction = formulaire.querySelector('input[name="action"]');
        return champAction ? champAction.value : null;
    }

    function estFormulaireConcerne(formulaire) {
        const action = obtenirAction(formulaire);

        return [
            'ajouter',
            'modifier',
            'ajouter_intervention',
            'modifier_intervention'
        ].includes(action);
    }

    function afficherErreur(champ, message) {
        champ.setCustomValidity(message);
    }

    function effacerErreur(champ) {
        champ.setCustomValidity('');
    }

    function obtenirValeur(champ) {
        return typeof champ.value === 'string'
            ? champ.value.trim()
            : '';
    }

    function validerChampTexte(formulaire, nomChamp, libelle) {
        const champ = formulaire.querySelector(`[name="${nomChamp}"]`);

        if (!champ) {
            return true;
        }

        effacerErreur(champ);

        if (obtenirValeur(champ) === '') {
            afficherErreur(champ, `${libelle} est obligatoire.`);
            return false;
        }

        return true;
    }

    function validerSelect(formulaire, nomChamp, valeursAutorisees, message) {
        const champ = formulaire.querySelector(`[name="${nomChamp}"]`);

        if (!champ) {
            return true;
        }

        effacerErreur(champ);

        const valeur = champ.value.trim();

        if (!valeursAutorisees.includes(valeur)) {
            afficherErreur(champ, message);
            return false;
        }

        return true;
    }

    function dateLocaleValide(valeur) {
        if (typeof valeur !== 'string') {
            return false;
        }

        const correspondance = valeur.match(
            /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})(?::(\d{2}))?$/
        );

        if (!correspondance) {
            return false;
        }

        const annee = Number(correspondance[1]);
        const mois = Number(correspondance[2]);
        const jour = Number(correspondance[3]);
        const heure = Number(correspondance[4]);
        const minute = Number(correspondance[5]);

        const seconde = correspondance[6] === undefined
            ? 0
            : Number(correspondance[6]);

        const date = new Date(
            annee,
            mois - 1,
            jour,
            heure,
            minute,
            seconde
        );

        return (
            date.getFullYear() === annee &&
            date.getMonth() === mois - 1 &&
            date.getDate() === jour &&
            date.getHours() === heure &&
            date.getMinutes() === minute &&
            date.getSeconds() === seconde &&
            mois >= 1 &&
            mois <= 12 &&
            jour >= 1 &&
            jour <= 31 &&
            heure >= 0 &&
            heure <= 23 &&
            minute >= 0 &&
            minute <= 59 &&
            seconde >= 0 &&
            seconde <= 59
        );
    }

    function validerDateIntervention(formulaire) {
        const champ = formulaire.querySelector('[name="date_intervention"]');

        if (!champ) {
            return true;
        }

        effacerErreur(champ);

        const valeur = obtenirValeur(champ);

        if (valeur === '') {
            afficherErreur(
                champ,
                'La date de l’intervention est obligatoire.'
            );
            return false;
        }

        if (!dateLocaleValide(champ.value)) {
            afficherErreur(
                champ,
                'Veuillez saisir une date d’intervention valide.'
            );
            return false;
        }

        return true;
    }

    function validerSignalement(formulaire) {
        let valide = true;

        valide = validerSelect(
            formulaire,
            'type_transport',
            TRANSPORTS_AUTORISES,
            'Veuillez sélectionner un type de transport valide.'
        ) && valide;

        valide = validerChampTexte(
            formulaire,
            'reference_transport',
            'La référence du transport'
        ) && valide;

        valide = validerChampTexte(
            formulaire,
            'type_panne',
            'Le type de panne'
        ) && valide;

        valide = validerChampTexte(
            formulaire,
            'description',
            'La description'
        ) && valide;

        valide = validerChampTexte(
            formulaire,
            'localisation',
            'La localisation'
        ) && valide;

        valide = validerSelect(
            formulaire,
            'gravite',
            GRAVITES_AUTORISEES,
            'Veuillez sélectionner un niveau de gravité valide.'
        ) && valide;

        return valide;
    }

    function validerIntervention(formulaire) {
        let valide = true;

        valide = validerDateIntervention(formulaire) && valide;

        valide = validerChampTexte(
            formulaire,
            'diagnostic',
            'Le diagnostic'
        ) && valide;

        valide = validerChampTexte(
            formulaire,
            'actions_reparation',
            'Les actions de réparation'
        ) && valide;

        valide = validerSelect(
            formulaire,
            'etat_intervention',
            ETATS_INTERVENTION_AUTORISES,
            'Veuillez sélectionner un état d’intervention valide.'
        ) && valide;

        valide = validerChampTexte(
            formulaire,
            'resultat_intervention',
            'Le résultat de l’intervention'
        ) && valide;

        return valide;
    }

    function validerFormulaire(formulaire) {
        const action = obtenirAction(formulaire);

        switch (action) {
            case 'ajouter':
            case 'modifier':
                return validerSignalement(formulaire);

            case 'ajouter_intervention':
            case 'modifier_intervention':
                return validerIntervention(formulaire);

            default:
                return true;
        }
    }
    
    // ============================================
// ASSISTANT INTELLIGENT DE DECLARATION DE PANNE
// ============================================

function initialiserAssistantPanne() {

    const boutonAnalyser = document.getElementById('analyser-panne');
    const boutonAppliquer = document.getElementById('appliquer-suggestions');

    const resultatAnalyse = document.getElementById('resultat-analyse');
    const erreurAnalyse = document.getElementById('erreur-analyse');

    const justificationType = document.getElementById('justification-type');
    const justificationGravite = document.getElementById('justification-gravite');

    const champTypePanne = document.getElementById('type_panne');
    const champDescription = document.getElementById('description');
    const champGravite = document.getElementById('gravite');

    if (
        !boutonAnalyser ||
        !boutonAppliquer ||
        !resultatAnalyse ||
        !erreurAnalyse
    ) {
        return;
    }

    let suggestions = null;

    // Analyse de la panne
    boutonAnalyser.addEventListener('click', async () => {

        const formulaire = boutonAnalyser.closest('form');

        if (!formulaire) {
            return;
        }

        const description = champDescription.value.trim();
        const typePanne = champTypePanne.value.trim();

        if (description === '' && typePanne === '') {
            erreurAnalyse.textContent =
                'Veuillez renseigner le type de panne ou sa description.';

            erreurAnalyse.style.display = 'block';
            resultatAnalyse.style.display = 'none';

            return;
        }

        boutonAnalyser.disabled = true;
        boutonAnalyser.textContent = 'Analyse en cours...';

        erreurAnalyse.style.display = 'none';
        resultatAnalyse.style.display = 'none';

        try {

            const donnees = new FormData(formulaire);

            // Remplacer l'action d'enregistrement par l'action d'analyse.
            donnees.set('action', 'analyser_panne');
            donnees.set('mpage', 'frontoffice');

            const reponse = await fetch(window.location.pathname + '?page=maintenance', {
                method: 'POST',
                body: donnees
            });

            if (!reponse.ok) {
                throw new Error('Erreur lors de la communication avec le serveur.');
            }

            const resultat = await reponse.json();

            if (!resultat.succes) {
                throw new Error(
                    resultat.message || 'Impossible d’analyser cette panne.'
                );
            }

            suggestions = resultat.suggestion;

            // Afficher les justifications de l'analyse.
            justificationType.textContent =
                'Type de panne proposé : ' +
                suggestions.type_panne +
                '. ' +
                suggestions.justification_type;

            justificationGravite.textContent =
                'Gravité proposée : ' +
                suggestions.gravite +
                '. ' +
                suggestions.justification_gravite;

            resultatAnalyse.style.display = 'block';

        } catch (erreur) {

            erreurAnalyse.textContent = erreur.message;
            erreurAnalyse.style.display = 'block';

        } finally {

            boutonAnalyser.disabled = false;
            boutonAnalyser.textContent = 'Analyser ma panne';

        }

    });

    // Appliquer les suggestions dans les champs du formulaire.
    boutonAppliquer.addEventListener('click', () => {

        if (!suggestions) {
            return;
        }

        champTypePanne.value = suggestions.type_panne;
        champGravite.value = suggestions.gravite;

        // Déclencher les événements pour actualiser les validations.
        champTypePanne.dispatchEvent(new Event('input', { bubbles: true }));
        champGravite.dispatchEvent(new Event('change', { bubbles: true }));

        resultatAnalyse.style.display = 'none';

    });

}

    function initialiserValidation() {
        document.querySelectorAll('form').forEach((formulaire) => {
            if (!estFormulaireConcerne(formulaire)) {
                return;
            }

            formulaire.addEventListener('input', (evenement) => {
                if (evenement.target.matches('input, textarea, select')) {
                    effacerErreur(evenement.target);
                }
            });

            formulaire.addEventListener('change', (evenement) => {
                if (evenement.target.matches('input, textarea, select')) {
                    effacerErreur(evenement.target);
                }
            });

            formulaire.addEventListener('submit', (evenement) => {
                const valide = validerFormulaire(formulaire);

                if (!valide) {
                    evenement.preventDefault();

                    const premierChampInvalide = formulaire.querySelector(':invalid');

                    if (premierChampInvalide) {
                        premierChampInvalide.focus();
                        premierChampInvalide.reportValidity();
                    }

                    return;
                }

                formulaire.querySelectorAll(
                    'input[type="text"], textarea'
                ).forEach((champ) => {
                    champ.value = champ.value.trim();
                });
            });
        });
        initialiserAssistantPanne();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialiserValidation);
    } else {
        initialiserValidation();
    }

})();
