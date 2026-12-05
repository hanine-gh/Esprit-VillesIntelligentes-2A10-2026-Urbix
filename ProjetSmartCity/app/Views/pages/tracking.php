<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Suivez votre louage</h2>
          <p>Saisissez le numéro de série de votre louage pour suivre sa progression sur la carte.</p>

          <form action="<?= BASE_URL ?>index.php" method="get">
            <input type="hidden" name="page" value="tracking" />
            <div class="row gtr-uniform">
              <div class="col-8 col-12-small">
                <label for="serie">Numéro de série du louage</label>
                <input type="text" id="serie" name="serie" value="<?= htmlspecialchars($serie ?? '') ?>" placeholder="Ex : 123 TU 4567" />
              </div>
              <div class="col-4 col-12-small">
                <ul class="actions">
                  <li><input type="submit" value="Rechercher" class="button large" /></li>
                </ul>
              </div>
            </div>
          </form>

          <?php if (!empty($error)): ?>
            <p><?= htmlspecialchars($error) ?></p>
          <?php elseif ($selection === null): ?>
            <p>Aucun louage sélectionné. Saisissez un numéro de série pour lancer le suivi.</p>
          <?php elseif ($selection['position'] === null): ?>
            <p>Coordonnées GPS indisponibles pour ce trajet.</p>
          <?php else: ?>
            <ul class="divided">
              <li>Trajet : <?= htmlspecialchars($selection['departVille'] . ' vers ' . $selection['arriveeVille']) ?></li>
              <li>Véhicule : <?= $selection['vehicule'] ? htmlspecialchars($selection['vehicule']) : 'Non assigné' ?></li>
              <li>Chauffeur : <?= $selection['chauffeur'] ? htmlspecialchars($selection['chauffeur']) : 'Non assigné' ?></li>
              <li>Départ prévu : <?= $selection['departPlan'] ? htmlspecialchars($selection['departPlan']) : 'Non planifié' ?></li>
              <li>Heure d'arrivée estimée : <?= $selection['eta'] ? htmlspecialchars($selection['eta']) : 'Non planifiée' ?></li>
            </ul>

            <div style="margin:0 0 16px;">
              <div style="height:10px;background:#e6e9f5;border-radius:6px;overflow:hidden;">
                <div style="height:100%;width:<?= (int) round($selection['progress'] * 100) ?>%;background:#5a73d6;"></div>
              </div>
              <p style="margin:6px 0 0;font-size:.9rem;">Progression : <?= (int) round($selection['progress'] * 100) ?> % du trajet.</p>
            </div>

            <div id="tracking-map" style="height:480px;width:100%;border-radius:6px;border:1px solid #ddd;"></div>

            <script>
              window.trackData = <?= json_encode([
                'departVille'  => $selection['departVille'],
                'arriveeVille' => $selection['arriveeVille'],
                'vehicule'     => $selection['vehicule'],
                'departCoord'  => $selection['depart'],
                'arriveeCoord' => $selection['arrivee'],
                'progress'     => $selection['progress'],
              ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

              document.addEventListener('DOMContentLoaded', function () {
                if (typeof L === 'undefined' || !window.trackData) { return; }
                var d = window.trackData;

                var map = L.map('tracking-map', { scrollWheelZoom: false });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                  maxZoom: 19,
                  attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                }).addTo(map);

                var depart  = [d.departCoord[0], d.departCoord[1]];
                var arrivee = [d.arriveeCoord[0], d.arriveeCoord[1]];

                var carIcon = L.divIcon({
                  className: '',
                  html: '<div style="background:#5a73d6;color:#fff;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.4);border:2px solid #fff;">'
                      + '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.5 16c-.83 0-1.5-.67-1.5-1.5S5.67 13 6.5 13s1.5.67 1.5 1.5S7.33 16 6.5 16zm11 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zM5 11l1.5-4.5h11L19 11H5z"/></svg>'
                      + '</div>',
                  iconSize: [34, 34],
                  iconAnchor: [17, 17]
                });

                // Dessine le trajet le long des routes et pose le louage dessus
                function renderRoute(latlngs) {
                  var cum = [0];
                  for (var i = 1; i < latlngs.length; i++) {
                    cum[i] = cum[i - 1] + L.latLng(latlngs[i - 1]).distanceTo(L.latLng(latlngs[i]));
                  }
                  var total  = cum[cum.length - 1];
                  var target = total * Math.max(0, Math.min(1, d.progress || 0));

                  var j = 1;
                  while (j < cum.length - 1 && cum[j] < target) { j++; }
                  var seg  = cum[j] - cum[j - 1];
                  var frac = seg > 0 ? (target - cum[j - 1]) / seg : 0;
                  var car  = L.latLng(
                    latlngs[j - 1][0] + (latlngs[j][0] - latlngs[j - 1][0]) * frac,
                    latlngs[j - 1][1] + (latlngs[j][1] - latlngs[j - 1][1]) * frac
                  );

                  var full = L.polyline(latlngs, { color: '#c9cee6', weight: 5 }).addTo(map);
                  var done = latlngs.slice(0, j).concat([[car.lat, car.lng]]);
                  L.polyline(done, { color: '#5a73d6', weight: 5 }).addTo(map);

                  L.marker(latlngs[0]).addTo(map).bindPopup('Départ : ' + d.departVille);
                  L.marker(latlngs[latlngs.length - 1]).addTo(map).bindPopup('Arrivée : ' + d.arriveeVille);
                  L.marker(car, { icon: carIcon }).addTo(map)
                    .bindPopup('Louage' + (d.vehicule ? ' : ' + d.vehicule : '')).openPopup();

                  map.fitBounds(full.getBounds(), { padding: [40, 40] });
                }

                // Itinéraire routier réel (OSRM) : le louage reste sur la route, pas dans le vide
                var osrm = 'https://router.project-osrm.org/route/v1/driving/'
                  + depart[1] + ',' + depart[0] + ';' + arrivee[1] + ',' + arrivee[0]
                  + '?overview=full&geometries=geojson';

                fetch(osrm)
                  .then(function (r) { return r.json(); })
                  .then(function (res) {
                    if (!res.routes || !res.routes.length) { throw new Error('no route'); }
                    renderRoute(res.routes[0].geometry.coordinates.map(function (c) { return [c[1], c[0]]; }));
                  })
                  .catch(function () {
                    // Repli si l'itinéraire est indisponible : ligne droite entre les deux villes
                    renderRoute([depart, arrivee]);
                  });
              });
            </script>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</section>
