/**
 * "Cas de mon bus" : déclaration d'accident (espace chauffeur).
 * - zone de dépôt du constat : affiche le nom du PDF choisi, accepte le glisser-déposer ;
 * - contrôle de saisie JavaScript, mêmes règles que ChauffeurController::declarerAccident() en PHP
 *   (le PHP revérifie tout, y compris le vrai type du fichier).
 * Fichier externe : le Content-Security-Policy interdit les scripts écrits dans la page.
 */
(function () {
    'use strict';

    var form = document.getElementById('accident-form');
    if (!form) return;

    var MAX_OCTETS = 5 * 1024 * 1024;
    var input = form.elements.constat;
    var drop  = form.querySelector('.constat-drop');
    var text  = form.querySelector('.constat-drop-text');

    // ---------- Zone de dépôt du constat ----------
    function majNomFichier() {
        var f = input.files && input.files[0];
        var taille = f && f.size >= 1024 * 1024 ? (f.size / 1024 / 1024).toFixed(1) + ' Mo' : f ? Math.max(1, Math.round(f.size / 1024)) + ' Ko' : '';
        text.textContent = f ? f.name + ' (' + taille + ')' : text.getAttribute('data-default');
        drop.classList.toggle('has-file', !!f);
        effacer('constat');
    }
    input.addEventListener('change', majNomFichier);

    ['dragenter', 'dragover'].forEach(function (type) {
        drop.addEventListener(type, function (e) { e.preventDefault(); drop.classList.add('is-dragover'); });
    });
    ['dragleave', 'drop'].forEach(function (type) {
        drop.addEventListener(type, function (e) { e.preventDefault(); drop.classList.remove('is-dragover'); });
    });
    drop.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            majNomFichier();
        }
    });

    // ---------- Affichage des erreurs (un message par champ, sous le champ) ----------
    function champ(name) {
        var el = form.querySelector('[name="' + name + '"]');
        return el ? el.closest('.auth-field') : null;
    }
    function effacer(name) {
        var box = champ(name);
        if (!box) return;
        box.classList.remove('has-error');
        var old = box.querySelector('.auth-field-error');
        if (old) old.remove();
    }
    function afficher(name, message) {
        effacer(name);
        var box = champ(name);
        if (!box) return;
        box.classList.add('has-error');
        var span = document.createElement('small');
        span.className = 'auth-field-error';
        span.textContent = message;
        box.appendChild(span);
    }

    // ---------- Règles (identiques au PHP) ----------
    function valider() {
        var errors = {};
        var maintenant = new Date();
        var limite = new Date(maintenant.getTime() - 30 * 24 * 3600 * 1000);

        var date = form.elements.date_accident.value;
        var d = date ? new Date(date) : null;
        if (!d || isNaN(d.getTime())) errors.date_accident = "Indiquez la date et l'heure de l'accident.";
        else if (d > maintenant) errors.date_accident = "La date de l'accident ne peut pas être dans le futur.";
        else if (d < limite) errors.date_accident = "L'accident doit dater de moins de 30 jours.";

        var lieu = form.elements.lieu.value.trim();
        if (lieu.length < 3 || lieu.length > 150 || !/\p{L}/u.test(lieu)) errors.lieu = 'Le lieu doit contenir 3 à 150 caractères.';

        if (!form.querySelector('input[name="gravite"]:checked')) errors.gravite = "Choisissez la gravité de l'accident.";

        var desc = form.elements.description.value.trim();
        if (desc.length < 20 || desc.length > 1000 || !/\p{L}/u.test(desc)) errors.description = "Décrivez l'accident en 20 à 1000 caractères.";

        var f = input.files && input.files[0];
        if (!f) errors.constat = "Ajoutez le constat de l'accident (fichier PDF).";
        else if (!/\.pdf$/i.test(f.name) || (f.type && f.type !== 'application/pdf')) errors.constat = 'Le constat doit être un fichier PDF.';
        else if (f.size > MAX_OCTETS) errors.constat = 'Le constat ne doit pas dépasser 5 Mo.';

        return errors;
    }

    form.addEventListener('submit', function (e) {
        var errors = valider();
        var premier = null;
        ['date_accident', 'lieu', 'gravite', 'description', 'constat'].forEach(function (name) {
            if (errors[name]) {
                afficher(name, errors[name]);
                if (!premier) premier = name;
            } else {
                effacer(name);
            }
        });
        if (premier) {
            e.preventDefault();
            champ(premier).scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // L'erreur d'un champ disparaît dès qu'il est corrigé
    ['date_accident', 'lieu', 'description'].forEach(function (name) {
        form.elements[name].addEventListener('input', function () { effacer(name); });
    });
    form.querySelectorAll('input[name="gravite"]').forEach(function (r) {
        r.addEventListener('change', function () { effacer('gravite'); });
    });
})();
