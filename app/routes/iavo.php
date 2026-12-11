<?php

require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../controllers/ClientController.php';
require_once __DIR__ . '/../config/Numero.php';

$executerIavo = static function (callable $action, bool $gestionnaire = false, string $module = 'commandes') use ($app, $config): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $utilisateur = $_SESSION['user'] ?? null;
    $role = $utilisateur['role'] ?? null;
    if (!in_array($role, ['UTILISATEUR', 'GESTIONNAIRE'], true) || !is_int($utilisateur['id'] ?? null)) {
        $app->halt(403, 'Connectez-vous pour accéder aux ' . $module . '.');
    }
    if ($gestionnaire && $role !== 'GESTIONNAIRE') {
        $app->halt(403, 'Cette action est réservée au gestionnaire.');
    }

    try {
        $dbCommun = __DIR__ . '/../config/Db.php';
        if (is_file($dbCommun)) {
            require_once $dbCommun;
            $pdo = Db::pdo();
        } else {
            $fichier = $config['database']['file_path'] ?? dirname(__DIR__, 2) . '/data/boutique.db';
            if (!is_file($fichier)) {
                $app->halt(503, 'Initialisez la base SQLite avant d’accéder aux ' . $module . '.');
            }
            $pdo = new PDO('sqlite:' . $fichier, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        }

        $action($pdo, $utilisateur);
    } catch (PDOException $erreur) {
        error_log($erreur->getMessage());
        $app->halt(503, 'La demande n’a pas pu être traitée. Réessayez dans un instant.');
    } catch (DomainException $erreur) {
        $message = htmlspecialchars($erreur->getMessage(), ENT_QUOTES, 'UTF-8');
        $app->halt($erreur->getCode(), $message);
    }
};

$executerClient = static function (callable $action, bool $gestionnaire = false) use ($executerIavo, $app): void {
    $executerIavo(static function (PDO $pdo, array $utilisateur) use ($action, $app): void {
        $action(new ClientController($app, new Client($pdo), $utilisateur));
    }, $gestionnaire, 'clients');
};

$router->get('/clients', fn () => $executerClient(fn (ClientController $c) => $c->liste()));
$router->get('/clients/nouveau', fn () => $executerClient(fn (ClientController $c) => $c->formulaire()));
$router->post('/clients/nouveau', fn () => $executerClient(fn (ClientController $c) => $c->enregistrer()));

$router->get('/clients/@id:[0-9]+', fn ($id) => $executerClient(fn (ClientController $c) => $c->detail((int) $id)));
$router->get('/clients/@id:[0-9]+/modifier', fn ($id) => $executerClient(fn (ClientController $c) => $c->formulaire((int) $id)));
$router->post('/clients/@id:[0-9]+/modifier', fn ($id) => $executerClient(fn (ClientController $c) => $c->enregistrer((int) $id)));

foreach (array_keys(ClientController::ACTIONS) as $action) {
    $route = "/clients/@id:[0-9]+/$action";
    $router->get($route, fn ($id) => $executerClient(fn (ClientController $c) => $c->confirmer((int) $id, $action), true));
    $router->post($route, fn ($id) => $executerClient(fn (ClientController $c) => $c->changerEtat((int) $id, $action), true));
}

require __DIR__ . '/commandes.php';
require __DIR__ . '/factures.php';
require __DIR__ . '/paiements.php';
