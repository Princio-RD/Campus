<?php

require_once __DIR__ . '/../models/Paiement.php';
require_once __DIR__ . '/../controllers/PaiementController.php';

$executerPaiement = static function (callable $action) use ($executerIavo, $app): void {
    $executerIavo(static function (PDO $pdo) use ($action, $app): void {
        $action(new PaiementController($app, new Paiement($pdo)));
    }, true, 'paiements');
};

$router->get('/paiements', fn () => $executerPaiement(fn (PaiementController $c) => $c->liste()));
$router->get('/paiements/nouveau', fn () => $executerPaiement(fn (PaiementController $c) => $c->formulaire()));
$router->post('/paiements/nouveau', fn () => $executerPaiement(fn (PaiementController $c) => $c->enregistrer()));

$basePaiement = '/paiements/@id:[0-9]+';
$router->get($basePaiement, fn ($id) => $executerPaiement(fn (PaiementController $c) => $c->detail((int) $id)));
$router->get($basePaiement . '/annuler', fn ($id) => $executerPaiement(fn (PaiementController $c) => $c->detail((int) $id, true)));
$router->post($basePaiement . '/annuler', fn ($id) => $executerPaiement(fn (PaiementController $c) => $c->annuler((int) $id)));
