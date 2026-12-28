/**
 * Module Louage : lecture du QR code d'un billet (caméra ou photo) avec jsQR.
 * Repris du module Louage de l'équipe, dans un fichier externe (Content-Security-Policy).
 * Quand un QR code est lu, son contenu (le code du billet) est envoyé au serveur qui le vérifie.
 */
(function () {
    'use strict';
    var video  = document.getElementById('lc-camera');
    var info   = document.getElementById('lc-info');
    var bouton = document.getElementById('lc-ouvrir');
    var photo  = document.getElementById('lc-photo');
    var form   = document.getElementById('lc-form');
    if (!video || !form || typeof jsQR === 'undefined') { return; }

    var canvas = document.createElement('canvas');
    var ctx    = canvas.getContext('2d', { willReadFrequently: true });
    var envoye = false;

    // Cherche un QR code dans une image ou une vidéo ; envoie le formulaire si trouvé
    function lire(source, largeur, hauteur) {
        var echelle = Math.min(1, 1200 / Math.max(largeur, hauteur));
        canvas.width  = Math.round(largeur * echelle);
        canvas.height = Math.round(hauteur * echelle);
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
        var image = ctx.getImageData(0, 0, canvas.width, canvas.height);
        var qr    = jsQR(image.data, image.width, image.height);
        if (!qr || !qr.data || envoye) { return false; }
        envoye = true;
        document.getElementById('lc-code').value = qr.data;
        form.submit();
        return true;
    }

    function boucle() {
        if (envoye) { return; }
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            lire(video, video.videoWidth, video.videoHeight);
        }
        setTimeout(boucle, 150);
    }

    bouton.addEventListener('click', function () {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            info.textContent = 'La caméra fonctionne seulement sur localhost ou en HTTPS. Utilisez une photo ou saisissez le code.';
            return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (flux) {
            video.srcObject = flux;
            video.hidden = false;
            bouton.hidden = true;
            info.textContent = 'Placez le QR code devant la caméra.';
            return video.play().then(boucle);
        }).catch(function () {
            info.textContent = 'Caméra inaccessible. Autorisez-la dans le navigateur, ou utilisez une photo.';
        });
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
    });
})();
