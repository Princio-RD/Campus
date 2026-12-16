<?php

declare(strict_types=1);

use flight\Engine;

final class CommandeController
{
    public const ACTIONS = [
        'valider' => 'Valider',
        'annuler' => 'Annuler la commande',
        'supprimer' => 'Supprimer le brouillon',
    ];

    private Engine $app;
    private Commande $commandes;
    private bool $gestionnaire;

    public function __construct(Engine $app, Commande $commandes, array $utilisateur)
    {
        $this->app = $app;
        $this->commandes = $commandes;
        $this->gestionnaire = $utilisateur['role'] === 'GESTIONNAIRE';
    }

    public function liste(): void
    {
        $filtres = $this->filtres();
        $liste = $this->commandes->liste($filtres);
        $clients = $this->commandes->clients();
        $utilisateurs = $this->gestionnaire ? $this->commandes->utilisateurs() : [];

        $this->afficher('liste', 'Commandes', $liste + compact('filtres', 'clients', 'utilisateurs'));
    }

    public function detail(int $id): void
    {
        $commande = $this->commandes->trouver($id);
        $lignes = $this->commandes->lignes($id);
        $total = array_sum(array_column($lignes, 'sous_total'));
        $produits = $commande['statut'] === 'BROUILLON' ? $this->commandes->produits() : [];
        $facture = $this->commandes->facture($id);
        $mouvements = $this->commandes->mouvements($commande['numero']);

        $this->afficher('detail', $commande['numero'], compact('commande', 'lignes', 'total', 'produits', 'facture', 'mouvements'));
    }

    public function formulaire(?int $id = null): void
    {
        $commande = $id === null ? null : $this->commandes->trouver($id);
        if ($commande && $commande['statut'] !== 'BROUILLON') {
            throw new DomainException('Seules les commandes en brouillon sont modifiables.', 409);
        }

        $valeurs = [
            'client' => $commande['id_client'] ?? '',
            'date' => $commande['date_commande'] ?? date('Y-m-d'),
            'observation' => $commande['observation'] ?? '',
        ];
        $this->afficherFormulaire($id, $valeurs, $commande);
    }

    public function enregistrer(?int $id = null): void
    {
        $this->verifierJeton();
        $commande = $id === null ? null : $this->commandes->trouver($id);
        $valeurs = [];
        foreach (['client', 'date', 'observation'] as $champ) {
            $valeurs[$champ] = $this->texte($_POST, $champ);
        }
        $client = $this->entier($valeurs['client']);
        $erreurs = [];
        if ($client === null) {
            $erreurs['client'] = 'Sélectionnez un client actif.';
        }
        if (!$this->dateValide($valeurs['date'])) {
            $erreurs['date'] = 'Saisissez une date valide.';
        }
        if (isset($_POST['observation']) && !is_string($_POST['observation'])) {
            $erreurs['observation'] = 'Saisissez une observation au format texte.';
        }

        if (!$erreurs) {
            try {
                $idEnregistre = $this->commandes->enregistrer([
                    'client' => $client,
                    'date' => $valeurs['date'],
                    'observation' => $valeurs['observation'] === '' ? null : $valeurs['observation'],
                ], $id);
                $this->fin('/' . $idEnregistre, $id === null ? 'Brouillon créé.' : 'Brouillon modifié.');
                return;
            } catch (DomainException $erreur) {
                if ($erreur->getCode() !== 422) {
                    throw $erreur;
                }
                $erreurs['client'] = $erreur->getMessage();
            }
        }

        $this->app->response()->status(422);
        $this->afficherFormulaire($id, $valeurs, $commande, $erreurs);
    }

    public function ajouter(int $id): void
    {
        $this->verifierJeton();
        $this->commandes->trouver($id);
        $produit = $this->entier($_POST['produit'] ?? null);
        if ($produit === null) {
            throw new DomainException('Sélectionnez un produit actif.', 422);
        }
        $this->commandes->ajouter($id, $produit, $this->quantite());
        $this->fin('/' . $id, 'Produit ajouté.');
    }

    public function modifierLigne(int $id, int $ligne, bool $retirer = false): void
    {
        $this->verifierJeton();
        $this->commandes->trouver($id);
        $this->commandes->modifierLigne($id, $ligne, $retirer ? null : $this->quantite());
        $this->fin('/' . $id, $retirer ? 'Ligne retirée.' : 'Quantité mise à jour.');
    }

    public function confirmer(int $id, string $action): void
    {
        $commande = $this->commandes->trouver($id);
        $this->afficher('confirmation', self::ACTIONS[$action], compact('commande', 'action'));
    }

    public function changerEtat(int $id, string $action): void
    {
        $this->verifierJeton();
        $this->commandes->changerEtat($id, $action);
        $messages = [
            'valider' => 'Commande validée.',
            'annuler' => 'Commande annulée.',
            'supprimer' => 'Brouillon supprimé.',
        ];
        $this->fin($action === 'supprimer' ? '' : '/' . $id, $messages[$action]);
    }

    private function afficherFormulaire(?int $id, array $valeurs, ?array $commande, array $erreurs = []): void
    {
        $clients = $this->commandes->clients(true);
        $titre = $id === null ? 'Nouvelle commande' : 'Modifier le brouillon';
        $this->afficher('formulaire', $titre, compact('id', 'valeurs', 'commande', 'clients', 'erreurs'));
    }

    private function afficher(string $ecran, string $titre, array $variables): void
    {
        $flash = $_SESSION['commandes_flash'] ?? null;
        unset($_SESSION['commandes_flash']);
        $jeton = $_SESSION['commandes_jeton'] ??= bin2hex(random_bytes(32));
        $url = fn (string $chemin = '', array $options = []): string => $this->url($chemin, $options);
        $gestionnaire = $this->gestionnaire;
        $this->app->render('commandes/page', $variables + compact('ecran', 'titre', 'flash', 'jeton', 'url', 'gestionnaire'));
    }

    private function fin(string $chemin, string $message): void
    {
        unset($_SESSION['commandes_jeton']);
        $_SESSION['commandes_flash'] = $message;
        $this->app->redirect($this->url($chemin), 303);
    }

    private function verifierJeton(): void
    {
        $attendu = $_SESSION['commandes_jeton'] ?? null;
        $recu = $_POST['csrf'] ?? null;
        if (!is_string($attendu) || !is_string($recu) || !hash_equals($attendu, $recu)) {
            throw new DomainException('Formulaire expiré. Revenez sur la commande et rechargez la page.', 403);
        }
    }

    private function quantite(): int
    {
        $valeur = $this->entier($_POST['quantite'] ?? null);
        if ($valeur === null) {
            throw new DomainException('Saisissez une quantité entière supérieure à zéro.', 422);
        }
        return $valeur;
    }

    private function entier($valeur): ?int
    {
        if (!is_int($valeur) && !is_string($valeur)) {
            return null;
        }
        return filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    private function dateValide(string $valeur): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valeur)) {
            return false;
        }
        [$annee, $mois, $jour] = array_map('intval', explode('-', $valeur));
        return checkdate($mois, $jour, $annee);
    }

    private function texte(array $source, string $champ): string
    {
        return is_string($source[$champ] ?? null) ? trim($source[$champ]) : '';
    }

    private function filtres(): array
    {
        $statut = $this->texte($_GET, 'statut');
        $date = $this->texte($_GET, 'date');
        $tri = $this->texte($_GET, 'tri');
        return [
            'q' => $this->texte($_GET, 'q'),
            'statut' => in_array($statut, Commande::STATUTS, true) ? $statut : '',
            'client' => $this->entier($_GET['client'] ?? null) ?? '',
            'date' => $this->dateValide($date) ? $date : '',
            'utilisateur' => $this->gestionnaire ? ($this->entier($_GET['utilisateur'] ?? null) ?? '') : '',
            'tri' => in_array($tri, ['date-asc', 'numero', 'client', 'total'], true) ? $tri : 'date',
            'page' => $this->entier($_GET['page'] ?? null) ?? 1,
        ];
    }

    private function url(string $chemin, array $options = []): string
    {
        $filtres = array_replace($this->filtres(), $options);
        $query = array_filter($filtres, static fn ($valeur, $cle) => $valeur !== ''
            && !($cle === 'tri' && $valeur === 'date') && !($cle === 'page' && $valeur === 1), ARRAY_FILTER_USE_BOTH);
        return '/commandes' . $chemin . ($query ? '?' . http_build_query($query) : '');
    }
}
