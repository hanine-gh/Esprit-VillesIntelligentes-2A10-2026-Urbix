/**
 * Tickets de bus : bouton « Scanner le QR code » (caméra ou photo), lecture avec jsQR.
 * Le QR code du ticket contient l'adresse index.php?page=ticket-controle&code=… :
 * on en extrait le code et on ouvre la page de contrôle (le serveur vérifie tout : chauffeur du trajet, statut...).
 * Fichier externe : pas de script dans la page (Content-Security-Policy).
 */
(function () {
    'use strict';
    var bloc = document.getElementById('scan-ticket');
    if (!bloc || typeof jsQR === 'undefined') { return; }

    var video  = document.getElementById('scan-camera');
    var info   = document.getElementById('scan-info');
    var bouton = document.getElementById('scan-ouvrir');
    var arret  = document.getElementById('scan-arreter');
    var photo  = document.getElementById('scan-photo');
    var urlControle = bloc.getAttribute('data-url'); // .../index.php?page=ticket-controle&code=

    var canvas = document.createElement('canvas');
    var ctx    = canvas.getContext('2d', { willReadFrequently: true });
    var flux   = null;
    var trouve = false;

    // Contenu du QR → code de contrôle (32 caractères hexadécimaux), ou null
    function codeDepuis(texte) {
        var code = texte.trim();
        var m = code.match(/[?&]code=([0-9a-fA-F]{32})(?:&|$)/);
        if (m) { code = m[1]; }
        return /^[0-9a-fA-F]{32}$/.test(code) ? code.toLowerCase() : null;
    }

    function lire(source, largeur, hauteur) {
        var echelle = Math.min(1, 1200 / Math.max(largeur, hauteur));
        canvas.width  = Math.round(largeur * echelle);
        canvas.height = Math.round(hauteur * echelle);
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
        var image = ctx.getImageData(0, 0, canvas.width, canvas.height);
        var qr = jsQR(image.data, image.width, image.height);
        if (!qr || !qr.data || trouve) { return false; }
        var code = codeDepuis(qr.data);
        if (!code) {
            info.textContent = "Ce QR code n'est pas un ticket de bus Urbix.";
            return true;
        }
        trouve = true;
        info.textContent = 'Ticket trouvé, ouverture du contrôle…';
        arreter();
        window.location.href = urlControle + encodeURIComponent(code);
        return true;
    }

    function boucle() {
        if (trouve || !flux) { return; }
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            lire(video, video.videoWidth, video.videoHeight);
        }
        setTimeout(boucle, 150);
    }

    function arreter() {
        if (flux) { flux.getTracks().forEach(function (piste) { piste.stop(); }); }
        flux = null;
        video.hidden = true;
        arret.hidden = true;
        bouton.hidden = false;
    }

    bouton.addEventListener('click', function () {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            info.textContent = 'La caméra fonctionne seulement sur localhost ou en HTTPS. Utilisez une photo du QR code.';
            return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (f) {
            flux = f;
            video.srcObject = f;
            video.hidden = false;
            arret.hidden = false;
            bouton.hidden = true;
            info.textContent = 'Placez le QR code du voyageur devant la caméra.';
            return video.play().then(boucle);
        }).catch(function () {
            info.textContent = 'Caméra inaccessible. Autorisez-la dans le navigateur, ou utilisez une photo.';
        });
    });

    arret.addEventListener('click', function () {
        arreter();
        info.textContent = '';
    });

    photo.addEventListener('change', function () {
        if (!this.files[0]) { return; }
        var img = new Image();
        img.onload = function () {
            if (!lire(img, img.naturalWidth, img.naturalHeight)) {
                info.textContent = 'Aucun QR code trouvé sur cette photo. Essayez plus près et bien net.';
            }
        };
        img.onerror = function () { info.textContent = "Ce fichier n'est pas une image."; };
        // Lecture en data: URL (les adresses blob: sont bloquées par la Content-Security-Policy)
        var lecteur = new FileReader();
        lecteur.onload = function () { img.src = lecteur.result; };
        lecteur.readAsDataURL(this.files[0]);
        this.value = '';
    });
})();
