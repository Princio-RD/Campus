<?php

declare(strict_types=1);

// Copier ce fichier dans public/dev_login.php pour un usage local.
if (
    PHP_SAPI !== 'cli-server'
    || getenv('CAMPUS_DEV_LOGIN') !== '1'
    || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
) {
    http_response_code(404);
    exit;
}

$comptes = [
    'gestionnaire' => ['id' => 1, 'login' => 'gestionnaire', 'role' => 'GESTIONNAIRE'],
    'vendeur1' => ['id' => 2, 'login' => 'vendeur1', 'role' => 'UTILISATEUR'],
    'vendeur2' => ['id' => 3, 'login' => 'vendeur2', 'role' => 'UTILISATEUR'],
];

$compte = $_GET['compte'] ?? 'vendeur1';
if (!is_string($compte) || !isset($comptes[$compte])) {
    http_response_code(400);
    echo 'Compte de démonstration inconnu.';
    exit;
}

session_start();
session_regenerate_id(true);
$_SESSION['user'] = $comptes[$compte];
session_write_close();

header('Content-Type: text/plain; charset=utf-8');
echo 'Session de démonstration ouverte pour ' . $compte . '.';
