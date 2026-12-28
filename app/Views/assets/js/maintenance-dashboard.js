/**
 * Module Maintenance : graphiques du tableau de bord (Chart.js).
 * Script d'origine du module, déplacé dans un fichier externe (le Content-Security-Policy
 * du site bloque les scripts écrits dans la page) ; les données arrivent par des attributs data-*.
 */
(function () {
    'use strict';
    var source = document.getElementById('mnt-chart-data');
    if (!source || typeof Chart === 'undefined') { return; }
    function lire(nom) {
        try { return JSON.parse(source.getAttribute(nom) || '[]'); } catch (e) { return []; }
    }
    var evolution = document.getElementById('evolutionChart');
    if (evolution) {
        new Chart(evolution, {
            type: 'line',
            data: { labels: lire('data-labels-evolution'), datasets: [{
                label: 'Nombre de signalements', data: lire('data-valeurs-evolution'),
                borderColor: '#285c98', backgroundColor: 'rgba(40, 92, 152, 0.12)', borderWidth: 3,
                fill: true, tension: 0.35, pointRadius: 4, pointHoverRadius: 6 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
    var gravite = document.getElementById('graviteChart');
    if (gravite) {
        new Chart(gravite, {
            type: 'doughnut',
            data: { labels: lire('data-labels-gravite'), datasets: [{ data: lire('data-valeurs-gravite'),
                backgroundColor: ['#d94343', '#e99b35', '#398bc4', '#16865b'], borderWidth: 2, borderColor: '#ffffff' }] },
            options: { responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 18, usePointStyle: true } } } }
        });
    }
})();
