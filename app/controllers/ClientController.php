<?php

declare(strict_types=1);

use flight\Engine;

final class ClientController
{
    private Engine $app;
    private Client $clients;
    private array $utilisateur;

    public const ACTIONS = [
        'desactiver' => 'Désactiver',
        'reactiver' => 'Réactiver',
        'supprimer' => 'Supprimer définitivement',
    ];

    public function __construct(Engine $app, Client $clients, array $utilisateur)
    {
        $this->app = $app;
        $this->clients = $clients;
        $this->utilisateur = $utilisateur;
    }

    public function liste(): void
    {
        $filtres = $this->filtres();
        $resultat = $this->clients->liste($filtres['q'], $filtres['actif'], $filtres['tri'], $filtres['page']);
        $filtres['page'] = $resultat['page'];
        $this->afficher('liste', 'Clients', $resultat + compact('filtres'));
    }

    public function detail(int $id): void
    {
        $client = $this->client($id);
        $dossier = $this->clients->dossier($id, $this->utilisateur);
        $this->afficher('detail', $client['nom'], $dossier + [
            'client' => $client,
            'liens' => $this->clients->aDesLiens($id),
        ]);
    }

    public function formulaire(?int $id = null): void
    {
        $client = $id === null ? [] : $this->client($id);
        $this->afficherFormulaire($id, $client);
    }

    public function enregistrer(?int $id = null): void
    {
        $client = $id === null ? [] : $this->client($id);
        $cle = 'enregistrer:' . ($id ?? 'nouveau');
        $this->verifierJeton($cle);

        $saisie = [];
        $erreurs = [];
        foreach (['nom', 'telephone', 'email', 'adresse'] as $champ) {
            $valeur = $_POST[$champ] ?? '';
            $saisie[$champ] = is_string($valeur) ? trim($valeur) : '';
            if (!is_string($valeur)) {
                $erreurs[$champ] = 'La valeur saisie est invalide.';
            }
        }

        if ($saisie['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }
        if ($saisie['telephone'] !== '') {
            $numero = preg_replace('/[ ().-]+/', '', $saisie['telephone']);
            if (!preg_match('/^\+?[0-9]{7,15}$/D', $numero)) {
                $erreurs['telephone'] = 'Saisissez un numéro de téléphone valide.';
            }
        }
        if ($saisie['email'] !== '' && !filter_var($saisie['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if ($erreurs) {
            $this->app->response()->status(422);
            $this->afficherFormulaire($id, $saisie + $client, $erreurs);
            return;
        }

        $enregistre = $this->clients->enregistrer($saisie, $id);
        unset($_SESSION['clients_jetons'][$cle]);
        $this->rediriger($this->url('/' . $enregistre), $id === null ? 'Client créé.' : 'Client modifié.');
    }

    public function confirmer(int $id, string $action): void
    {
        $client = $this->client($id);
        $this->afficher('confirmation', self::ACTIONS[$action], [
            'client' => $client,
            'action' => $action,
            'jeton' => $this->jeton("$action:$id"),
            'bloque' => $action === 'supprimer' && $this->clients->aDesLiens($id),
        ]);
    }

    public function changerEtat(int $id, string $action): void
    {
        $client = $this->client($id);
        $cle = "$action:$id";
        $this->verifierJeton($cle);

        if (!$this->clients->changerEtat($id, $action)) {
            $message = $action === 'supprimer'
                ? 'Suppression impossible : le client est lié à une commande ou une facture.'
                : 'Le client est déjà dans cet état.';
            $this->rediriger($this->url('/' . $id), $message, true);
            return;
        }

        unset($_SESSION['clients_jetons'][$cle]);
        $ligne = sprintf("[%s] Compte %d : %s le client %d (%s)\n",
            date(DATE_ATOM), $this->utilisateur['id'], $action, $id, $client['reference']);
        $dossier = dirname(__DIR__, 2) . '/logs';
        if (is_dir($dossier) || @mkdir($dossier, 0775, true) || is_dir($dossier)) {
            if (@file_put_contents($dossier . '/actions.log', $ligne, FILE_APPEND | LOCK_EX) === false) {
                error_log($ligne);
            }
        } else {
            error_log($ligne);
        }

        $messages = [
            'desactiver' => 'Client désactivé.',
            'reactiver' => 'Client réactivé.',
            'supprimer' => 'Client supprimé.',
        ];
        $destination = $action === 'supprimer' ? '' : '/' . $id;
        $this->rediriger($this->url($destination), $messages[$action]);
    }

    private function client(int $id): array
    {
        $client = $this->clients->trouver($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
        }
        return $client;
    }

    private function afficherFormulaire(?int $id, array $client, array $erreurs = []): void
    {
        $titre = $id === null ? 'Nouveau client' : 'Modifier le client';
        $jeton = $this->jeton('enregistrer:' . ($id ?? 'nouveau'));
        $this->afficher('formulaire', $titre, compact('id', 'client', 'erreurs', 'jeton'));
    }

    private function afficher(string $ecran, string $titre, array $variables): void
    {
        $flash = $_SESSION['clients_flash'] ?? null;
        unset($_SESSION['clients_flash']);
        $filtres = $variables['filtres'] ?? $this->filtres();
        $gestionnaire = $this->utilisateur['role'] === 'GESTIONNAIRE';
        $url = fn (string $chemin = '', array $options = []): string => $this->url($chemin, $options);
        $this->app->render('clients/page', $variables + compact('ecran', 'titre', 'flash', 'filtres', 'gestionnaire', 'url'));
    }

    private function filtres(): array
    {
        $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $actif = in_array($_GET['actif'] ?? '', ['0', '1'], true) ? $_GET['actif'] : '';
        $tri = in_array($_GET['tri'] ?? '', ['nom-desc', 'reference', 'recent'], true) ? $_GET['tri'] : 'nom';
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        return compact('q', 'actif', 'tri', 'page');
    }

    private function url(string $chemin = '', array $options = []): string
    {
        $filtres = array_replace($this->filtres(), $options);
        $filtres = array_diff_assoc($filtres, ['q' => '', 'actif' => '', 'tri' => 'nom', 'page' => 1]);
        return '/clients' . $chemin . ($filtres ? '?' . http_build_query($filtres) : '');
    }

    private function jeton(string $cle): string
    {
        if (!isset($_SESSION['clients_jetons'][$cle])) {
            // Un jeton par écran, avec une borne pour les sessions de consultation longues.
            if (count($_SESSION['clients_jetons'] ?? []) >= 30) {
                array_shift($_SESSION['clients_jetons']);
            }
            $_SESSION['clients_jetons'][$cle] = bin2hex(random_bytes(32));
        }
        return $_SESSION['clients_jetons'][$cle];
    }

    private function verifierJeton(string $cle): void
    {
        $attendu = $_SESSION['clients_jetons'][$cle] ?? null;
        $recu = $_POST['csrf'] ?? null;
        if (!is_string($attendu) || !is_string($recu) || !hash_equals($attendu, $recu)) {
            $this->app->halt(403, 'Formulaire expiré. Revenez à la page précédente et rechargez-la.');
        }
    }

    private function rediriger(string $destination, string $message, bool $erreur = false): void
    {
        $_SESSION['clients_flash'] = compact('message', 'erreur');
        $this->app->redirect($destination, 303);
    }
}
