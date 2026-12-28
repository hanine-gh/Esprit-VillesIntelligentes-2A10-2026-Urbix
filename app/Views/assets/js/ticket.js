/**
 * Tickets en ligne (espace voyageur) — fichier externe (le Content-Security-Policy interdit le JS dans la page).
 * - formulaire d'achat : prix total en direct + contrôle de saisie ;
 * - code e-mail : 6 chiffres ;
 * - paiement simulé : mise en forme de la carte + contrôle (Luhn, MM/AA, CVV), mêmes règles qu'en PHP ;
 * - ticket : dessin du QR code (bibliothèque qrcode-generator, MIT) et impression.
 * Le PHP revérifie tout : le JS sert seulement au confort de l'utilisateur.
 */
(function () {
    'use strict';

    var SV = window.SmartValidation;
    function val(form, name) { return form.elements[name] ? form.elements[name].value.trim() : ''; }

    // ---------- Achat : prix total en direct ----------
    var achat = document.getElementById('ticket-buy-form');
    if (achat) {
        var prix = parseFloat(achat.getAttribute('data-prix'));
        var pct = parseInt(achat.getAttribute('data-reduction'), 10) || 0;   // réduction fidélité (affichage ; le PHP recalcule)
        var total = document.getElementById('ticket-total');
        var brut = document.getElementById('ticket-brut');
        var nb = achat.elements.nb_personnes;
        var dt = function (v) { return v.toFixed(3).replace('.', ',') + ' DT'; };
        var majTotal = function () {
            var n = parseInt(nb.value, 10);
            var b = n >= 1 && n <= 10 ? n * prix : 0;
            if (brut) brut.textContent = dt(b);
            total.textContent = dt(Math.round(b * (100 - pct) * 10) / 1000);
        };
        if (nb && nb.type !== 'hidden') nb.addEventListener('input', majTotal);
        majTotal();

        if (SV) SV.attach(achat, function (form) {
            var errors = {};
            if (form.elements.date_voyage && form.elements.date_voyage.type !== 'hidden') {
                var d = val(form, 'date_voyage');
                var today = new Date(); today.setHours(0, 0, 0, 0);
                var max = new Date(today.getTime()); max.setDate(max.getDate() + 30);
                var dd = d ? new Date(d + 'T00:00:00') : null;
                if (!dd || isNaN(dd.getTime())) errors.date_voyage = 'Choisissez la date du voyage.';
                else if (dd < today || dd > max) errors.date_voyage = "Entre aujourd'hui et dans 30 jours.";
            }
            if (form.elements.nb_personnes && form.elements.nb_personnes.type !== 'hidden') {
                var n = val(form, 'nb_personnes');
                if (!/^\d+$/.test(n) || +n < 1 || +n > 10) errors.nb_personnes = 'De 1 à 10 personnes.';
            }
            return errors;
        });
    }

    // ---------- Code reçu par e-mail ----------
    var otp = document.getElementById('ticket-otp-form');
    if (otp) {
        var champ = otp.elements.code;
        champ.addEventListener('input', function () { champ.value = champ.value.replace(/\D/g, '').slice(0, 6); });
        if (SV) SV.attach(otp, function (form) {
            return /^\d{6}$/.test(val(form, 'code')) ? {} : { code: 'Le code contient 6 chiffres.' };
        });
    }

    // ---------- Paiement simulé ----------
    function luhn(num) {
        var somme = 0, double = false;
        for (var i = num.length - 1; i >= 0; i--) {
            var c = +num.charAt(i);
            if (double) { c *= 2; if (c > 9) c -= 9; }
            somme += c; double = !double;
        }
        return somme % 10 === 0;
    }

    var pay = document.getElementById('ticket-pay-form');
    if (pay) {
        var numero = pay.elements.numero, exp = pay.elements.expiration, cvc = pay.elements.cvc;
        var apercu = document.getElementById('card-preview-number');
        var apercuNom = document.getElementById('card-preview-name');
        var apercuExp = document.getElementById('card-preview-exp');

        numero.addEventListener('input', function () {
            var d = numero.value.replace(/\D/g, '').slice(0, 19);
            numero.value = d.replace(/(.{4})/g, '$1 ').trim();
            if (apercu) apercu.textContent = (d + '•'.repeat(Math.max(0, 16 - d.length))).replace(/(.{4})/g, '$1 ').trim();
        });
        exp.addEventListener('input', function () {
            var d = exp.value.replace(/\D/g, '').slice(0, 4);
            exp.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
            if (apercuExp) apercuExp.textContent = exp.value || 'MM/AA';
        });
        cvc.addEventListener('input', function () { cvc.value = cvc.value.replace(/\D/g, '').slice(0, 4); });
        pay.elements.titulaire.addEventListener('input', function () {
            if (apercuNom) apercuNom.textContent = pay.elements.titulaire.value.toUpperCase() || 'NOM DU TITULAIRE';
        });

        // Boutons "carte de test" : remplissent le formulaire
        document.querySelectorAll('[data-test-card]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                numero.value = btn.getAttribute('data-test-card');
                numero.dispatchEvent(new Event('input'));
                var y = (new Date().getFullYear() + 3) % 100;
                exp.value = '12/' + (y < 10 ? '0' + y : y);
                exp.dispatchEvent(new Event('input'));
                cvc.value = '123';
            });
        });

        if (SV) SV.attach(pay, function (form) {
            var errors = {};
            var nom = val(form, 'titulaire');
            if (nom.length < 3 || nom.length > 60 || !/^\p{L}[\p{L} '\-]+$/u.test(nom)) errors.titulaire = 'Nom du titulaire invalide (3 à 60 lettres).';

            var n = val(form, 'numero').replace(/\D/g, '');
            if (n.length < 13 || n.length > 19 || !luhn(n)) errors.numero = 'Numéro de carte invalide.';

            var m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(val(form, 'expiration'));
            if (!m) errors.expiration = "Date d'expiration au format MM/AA.";
            else {
                var fin = new Date(2000 + +m[2], +m[1], 0, 23, 59, 59); // dernier jour du mois
                if (fin < new Date()) errors.expiration = 'Cette carte a expiré.';
            }
            if (!/^\d{3,4}$/.test(val(form, 'cvc'))) errors.cvc = 'CVV : 3 ou 4 chiffres.';
            return errors;
        });
    }

    // ---------- Ticket : QR code + impression ----------
    var qrBox = document.getElementById('ticket-qr');
    if (qrBox && window.qrcode) {
        var qr = window.qrcode(0, 'M');          // version automatique, correction d'erreur moyenne
        qr.addData(qrBox.getAttribute('data-qr'));
        qr.make();
        qrBox.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
    }
    var print = document.getElementById('ticket-print');
    if (print) print.addEventListener('click', function () { window.print(); });
})();
