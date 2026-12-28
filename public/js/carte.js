// Map: stations, lines, moving metros and your position
var GPS = {
    'Ariana': [36.8625, 10.1956],
    'Centre Ville': [36.8008, 10.1800],
    'Bab Saadoun': [36.8093, 10.1610],
    'Le Bardo': [36.8092, 10.1340],
    'Cité El Khadra': [36.8333, 10.1870]
};
var DUREE = 30; // secondes entre deux stations (simulation)

var carte = L.map('carte').setView([36.825, 10.17], 13);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(carte);

Object.keys(GPS).forEach(function (nom) {
    L.circleMarker(GPS[nom], { radius: 5 }).bindTooltip(nom).addTo(carte);
});
Object.values(LIGNES).forEach(function (l) {
    l.stations = l.stations.filter(function (s) { return GPS[s]; });
    L.polyline(l.stations.map(function (s) { return GPS[s]; })).addTo(carte);
});

var metros = METROS.map(function (m) {
    var ligne = LIGNES[m.ligne];
    var depart = Math.max(0, ligne.stations.indexOf(m.station));
    var bouge = m.etat === 'In service' && ligne.etat !== 'Suspended' && ligne.stations.length > 1;
    var point = GPS[ligne.stations[depart]] || GPS['Centre Ville'];
    var marqueur = L.marker(point).bindTooltip('', { permanent: true }).addTo(carte);
    var li = document.createElement('li');
    document.getElementById('liste').appendChild(li);
    return { m: m, ligne: ligne, depart: depart, bouge: bouge, marqueur: marqueur, li: li };
});

// Move the metros every second
function animer() {
    var temps = Date.now() / 1000 / DUREE;
    metros.forEach(function (o) {
        var s = o.ligne.stations, texte;
        if (o.bouge) {
            var n = s.length - 1;
            var p = (o.depart + temps) % (2 * n);       // aller puis retour
            var retour = p > n;
            var x = retour ? 2 * n - p : p;
            var i = Math.min(Math.floor(x), n - 1);
            var a = GPS[s[i]], b = GPS[s[i + 1]], f = x - i;
            o.marqueur.setLatLng([a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f]);
            texte = 'to ' + s[retour ? i : i + 1];
        } else {
            texte = 'stopped (' + o.m.station + ')';
        }
        texte = 'Metro ' + o.m.numero + ' ' + texte;
        o.marqueur.setTooltipContent(texte);
        o.li.textContent = texte + ' - line ' + o.ligne.nom;
    });
}
animer();
setInterval(animer, 1000);

var info = document.getElementById('ma-position'), moi = null;
if (navigator.geolocation) {
    navigator.geolocation.watchPosition(function (p) {
        var ici = [p.coords.latitude, p.coords.longitude];
        if (!moi) {
            moi = L.circleMarker(ici, { radius: 10, color: 'red', fillOpacity: 0.8 }).bindTooltip('You are here').addTo(carte);
            carte.setView(ici, 13);
        }
        moi.setLatLng(ici);
        info.textContent = '';
    }, function () {
        info.textContent = 'Position unavailable: allow location in the browser.';
    });
} else {
    info.textContent = 'Location is not available.';
}
