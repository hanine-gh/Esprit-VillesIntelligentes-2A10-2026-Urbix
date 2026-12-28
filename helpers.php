<?php
// Small functions used by the views

// Protect text before showing it (XSS)
function e(?string $texte): string {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Keep the chosen option selected
function selected($valeur, $choix): string {
    return (string) $valeur === (string) $choix ? ' selected' : '';
}

// Show errors or a success message
function messages(array $erreurs, string $message = ''): string {
    if (!$erreurs && $message === '') {
        return '';
    }
    $lignes = $erreurs ?: [$message];
    return '<p id="message">' . implode('<br>', array_map('e', $lignes)) . '</p>';
}
