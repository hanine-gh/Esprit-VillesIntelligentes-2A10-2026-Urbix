<?php
function navActive(string $page, string $currentPage): string {
    return $page === $currentPage ? 'current' : '';
}

// Traduit les statuts stockés en base (les valeurs techniques restent en anglais)
function statutFr(?string $statut): string {
    $map = [
        'Pending'                => 'En attente',
        'Confirmed'              => 'Confirmée',
        'Cancellation requested' => 'Annulation demandée',
        'Cancelled'              => 'Annulée',
        'Open'                   => 'Ouverte',
        'Resolved'               => 'Résolue',
        'Available'              => 'Disponible',
        'In service'             => 'En service',
        'Unavailable'            => 'Indisponible',
        'Active'                 => 'Actif',
        'Inactive'               => 'Inactif',
    ];
    return $map[$statut] ?? (string) $statut;
}
