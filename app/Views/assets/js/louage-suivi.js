/**
 * Module Louage : carte du suivi (repris du module Louage de l'équipe).
 * Dessine le trajet sur la route (itinéraire OSRM, ou ligne droite si indisponible)
 * et place le louage à sa position estimée. Leaflet est fourni par le projet (assets/js/vendor/leaflet).
 */
(function () {
    'use strict';
    var conteneur = document.getElementById('ls-carte');
    if (!conteneur || typeof L === 'undefined') { return; }
    var d;
    try { d = JSON.parse(conteneur.getAttribute('data-suivi')); } catch (e) { return; }

    L.Icon.Default.imagePath = document.querySelector('script[src*="vendor/leaflet/leaflet.js"]')
        .getAttribute('src').replace(/leaflet\.js.*$/, 'images/');

    var carte = L.map(conteneur, { scrollWheelZoom: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(carte);

    var iconeLouage = L.divIcon({
        className: 'louage-marqueur',
        html: '<span><i class="fas fa-shuttle-van"></i></span>',
        iconSize: [34, 34],
        iconAnchor: [17, 17]
    });

    // Trace le trajet et pose le louage à la bonne distance le long de la route
    function dessiner(points) {
        var cumul = [0];
        for (var i = 1; i < points.length; i++) {
            cumul[i] = cumul[i - 1] + L.latLng(points[i - 1]).distanceTo(L.latLng(points[i]));
        }
        var cible = cumul[cumul.length - 1] * Math.max(0, Math.min(1, d.progression || 0));
        var j = 1;
        while (j < cumul.length - 1 && cumul[j] < cible) { j++; }
        var seg = cumul[j] - cumul[j - 1];
        var f = seg > 0 ? (cible - cumul[j - 1]) / seg : 0;
        var louage = [points[j - 1][0] + (points[j][0] - points[j - 1][0]) * f,
                      points[j - 1][1] + (points[j][1] - points[j - 1][1]) * f];

        var tout = L.polyline(points, { color: '#c9cee6', weight: 5 }).addTo(carte);
        L.polyline(points.slice(0, j).concat([louage]), { color: '#3b53a8', weight: 5 }).addTo(carte);
        L.marker(points[0]).addTo(carte).bindPopup('Départ : ' + d.departVille);
        L.marker(points[points.length - 1]).addTo(carte).bindPopup('Arrivée : ' + d.arriveeVille);
        L.marker(louage, { icon: iconeLouage }).addTo(carte).bindPopup('Louage : ' + d.vehicule).openPopup();
        carte.fitBounds(tout.getBounds(), { padding: [40, 40] });
    }

    var url = 'https://router.project-osrm.org/route/v1/driving/'
        + d.depart[1] + ',' + d.depart[0] + ';' + d.arrivee[1] + ',' + d.arrivee[0]
        + '?overview=full&geometries=geojson';

    fetch(url)
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res.routes || !res.routes.length) { throw new Error('aucun itinéraire'); }
            dessiner(res.routes[0].geometry.coordinates.map(function (c) { return [c[1], c[0]]; }));
        })
        .catch(function () {
            // Sans Internet ou sans itinéraire : ligne droite entre les deux villes
            dessiner([d.depart, d.arrivee]);
        });
})();
