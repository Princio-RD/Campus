<?php

require_once __DIR__ . '/../models/Commande.php';
require_once __DIR__ . '/../controllers/CommandeController.php';

$executerCommande = static function (callable $action) use ($executerIavo, $app): void {
    $executerIavo(static function (PDO $pdo, array $utilisateur) use ($action, $app): void {
        $action(new CommandeController($app, new Commande($pdo, $utilisateur), $utilisateur));
    });
};

$router->get('/commandes', fn () => $executerCommande(fn (CommandeController $c) => $c->liste()));
$router->get('/commandes/nouveau', fn () => $executerCommande(fn (CommandeController $c) => $c->formulaire()));
$router->post('/commandes/nouveau', fn () => $executerCommande(fn (CommandeController $c) => $c->enregistrer()));

$base = '/commandes/@id:[0-9]+';
$router->get($base, fn ($id) => $executerCommande(fn (CommandeController $c) => $c->detail((int) $id)));
$router->get($base . '/modifier', fn ($id) => $executerCommande(fn (CommandeController $c) => $c->formulaire((int) $id)));
$router->post($base . '/modifier', fn ($id) => $executerCommande(fn (CommandeController $c) => $c->enregistrer((int) $id)));
$router->post($base . '/lignes', fn ($id) => $executerCommande(fn (CommandeController $c) => $c->ajouter((int) $id)));
$router->post($base . '/lignes/@ligne:[0-9]+/modifier',
    fn ($id, $ligne) => $executerCommande(fn (CommandeController $c) => $c->modifierLigne((int) $id, (int) $ligne)));
$router->post($base . '/lignes/@ligne:[0-9]+/retirer',
    fn ($id, $ligne) => $executerCommande(fn (CommandeController $c) => $c->modifierLigne((int) $id, (int) $ligne, true)));

foreach (array_keys(CommandeController::ACTIONS) as $action) {
    $router->get($base . '/' . $action,
        fn ($id) => $executerCommande(fn (CommandeController $c) => $c->confirmer((int) $id, $action)));
    $router->post($base . '/' . $action,
        fn ($id) => $executerCommande(fn (CommandeController $c) => $c->changerEtat((int) $id, $action)));
}
