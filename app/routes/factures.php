<?php

require_once __DIR__ . '/../models/Facture.php';
require_once __DIR__ . '/../controllers/FactureController.php';

$executerFacture = static function (callable $action, bool $gestionnaire = false) use ($executerIavo, $app): void {
    $executerIavo(static function (PDO $pdo, array $utilisateur) use ($action, $app): void {
        $action(new FactureController($app, new Facture($pdo, $utilisateur), $utilisateur));
    }, $gestionnaire, 'factures');
};

$router->get('/factures', fn () => $executerFacture(fn (FactureController $c) => $c->liste()));
$router->get('/factures/nouveau/@commande:[0-9]+',
    fn ($commande) => $executerFacture(fn (FactureController $c) => $c->generation((int) $commande), true));
$router->post('/factures/nouveau/@commande:[0-9]+',
    fn ($commande) => $executerFacture(fn (FactureController $c) => $c->generer((int) $commande), true));

$baseFacture = '/factures/@id:[0-9]+';
$router->get($baseFacture, fn ($id) => $executerFacture(fn (FactureController $c) => $c->detail((int) $id)));
$router->get($baseFacture . '/imprimer', fn ($id) => $executerFacture(fn (FactureController $c) => $c->detail((int) $id, true)));

foreach (array_keys(FactureController::ACTIONS) as $action) {
    $router->get($baseFacture . '/' . $action,
        fn ($id) => $executerFacture(fn (FactureController $c) => $c->formulaire((int) $id, $action), true));
    $router->post($baseFacture . '/' . $action,
        fn ($id) => $executerFacture(fn (FactureController $c) => $c->enregistrer((int) $id, $action), true));
}
