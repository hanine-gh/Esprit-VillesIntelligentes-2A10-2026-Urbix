/**
 * Module Train : carte des lignes, des trains en mouvement (simulation) et de la position du voyageur.
 * Repris du module Train (carte.js) : Leaflet est fourni par le projet (assets/js/vendor/leaflet),
 * les données arrivent par les attributs data-* de #tc-carte.
 */
(function () {
    'use strict';
    var conteneur = document.getElementById('tc-carte');
    if (!conteneur || typeof L === 'undefined') { return; }

    function lire(nom) {
        try { return JSON.parse(conteneur.getAttribute(nom) || '{}'); } catch (e) { return {}; }
    }
    var LIGNES = lire('data-lignes');
    var TRAINS = lire('data-trains');
    if (!Array.isArray(TRAINS)) { TRAINS = []; }

    var GPS = {
        'Ariana': [36.8625, 10.1956],
        'Centre Ville': [36.8008, 10.1800],
        'Bab Saadoun': [36.8093, 10.1610],
        'Le Bardo': [36.8092, 10.1340],
        'Cité El Khadra': [36.8333, 10.1870]
    };
    var DUREE = 30; // secondes entre deux stations (simulation)

    L.Icon.Default.imagePath = conteneur.ownerDocument.querySelector('script[src*="vendor/leaflet/leaflet.js"]')
        .getAttribute('src').replace(/leaflet\.js.*$/, 'images/');

    var carte = L.map(conteneur).setView([36.825, 10.17], 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(carte);

    Object.keys(GPS).forEach(function (nom) {
        L.circleMarker(GPS[nom], { radius: 5 }).bindTooltip(nom).addTo(carte);
    });
    Object.keys(LIGNES).forEach(function (id) {
        var l = LIGNES[id];
        l.stations = (l.stations || []).filter(function (s) { return GPS[s]; });
        L.polyline(l.stations.map(function (s) { return GPS[s]; }),
            { color: l.etat === 'Interrompue' ? '#c0392b' : (l.etat === 'Perturbée' ? '#e99b35' : '#3388ff') }).addTo(carte);
    });

    var liste = document.getElementById('tc-liste');
    var trains = TRAINS.filter(function (t) { return LIGNES[t.ligne]; }).map(function (t) {
        var ligne = LIGNES[t.ligne];
        var depart = Math.max(0, ligne.stations.indexOf(t.station));
        var bouge = t.etat === 'En circulation' && ligne.etat !== 'Interrompue' && ligne.stations.length > 1;
        var point = GPS[ligne.stations[depart]] || GPS['Centre Ville'];
        var marqueur = L.marker(point).bindTooltip('', { permanent: true }).addTo(carte);
        var li = document.createElement('li');
        liste.appendChild(li);
        return { t: t, ligne: ligne, depart: depart, bouge: bouge, marqueur: marqueur, li: li };
    });

    // Déplace les trains chaque seconde (aller puis retour sur la ligne)
    function animer() {
        var temps = Date.now() / 1000 / DUREE;
        trains.forEach(function (o) {
            var s = o.ligne.stations, texte;
            if (o.bouge) {
                var n = s.length - 1;
                var p = (o.depart + temps) % (2 * n);
                var retour = p > n;
                var x = retour ? 2 * n - p : p;
                var i = Math.min(Math.floor(x), n - 1);
                var a = GPS[s[i]], b = GPS[s[i + 1]], f = x - i;
                o.marqueur.setLatLng([a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f]);
                texte = 'vers ' + s[retour ? i : i + 1];
            } else {
                texte = "à l'arrêt (" + o.t.station + ')';
            }
            texte = 'Train ' + o.t.numero + ' ' + texte;
            o.marqueur.setTooltipContent(texte);
            o.li.textContent = texte + ' — ' + o.ligne.nom;
        });
    }
    animer();
    setInterval(animer, 1000);

    // Position du voyageur (géolocalisation du navigateur)
    var info = document.getElementById('tc-position'), moi = null;
    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(function (p) {
            var ici = [p.coords.latitude, p.coords.longitude];
            if (!moi) {
                moi = L.circleMarker(ici, { radius: 10, color: 'red', fillOpacity: 0.8 }).bindTooltip('Vous êtes ici').addTo(carte);
                carte.setView(ici, 13);
            }
            moi.setLatLng(ici);
            info.hidden = true;
        }, function () {
            info.textContent = 'Position indisponible : autorisez la localisation dans le navigateur.';
        });
    } else {
        info.textContent = "La localisation n'est pas disponible sur ce navigateur.";
    }
})();
