<?php

declare(strict_types=1);

use flight\Engine;

final class FactureController
{
    public const ACTIONS = ['modifier' => 'Modifier le brouillon', 'emettre' => 'Émettre la facture',
        'supprimer' => 'Supprimer le brouillon'];

    private Engine $app;
    private Facture $factures;
    private bool $gestionnaire;

    public function __construct(Engine $app, Facture $factures, array $utilisateur)
    {
        $this->app = $app;
        $this->factures = $factures;
        $this->gestionnaire = $utilisateur['role'] === 'GESTIONNAIRE';
    }

    public function liste(): void
    {
        $filtres = $this->filtres();
        $clients = $this->factures->clients();
        $this->afficher('liste', 'Factures', $this->factures->liste($filtres) + compact('filtres', 'clients'));
    }

    public function detail(int $id, bool $imprimer = false): void
    {
        $detail = $this->factures->detail($id);
        $this->afficher('detail', $detail['facture']['numero'], $detail + compact('imprimer'));
    }

    public function generation(int $idCommande): void
    {
        $commande = $this->factures->commandeFacturable($idCommande);
        $this->afficher('generation', 'Générer une facture', compact('commande'));
    }

    public function generer(int $idCommande): void
    {
        $this->verifierJeton();
        $id = $this->factures->generer($idCommande);
        $this->fin('/' . $id, 'Facture générée en brouillon.');
    }

    public function formulaire(int $id, string $action): void
    {
        $facture = $this->factures->brouillon($id);
        $valeurs = [
            'echeance' => $facture['date_echeance'] ?? ($action === 'emettre' ? date('Y-m-d') : ''),
            'observation' => $facture['observation'] ?? '',
        ];
        $this->afficherAction($action, $facture, $valeurs);
    }

    public function enregistrer(int $id, string $action): void
    {
        $this->verifierJeton();
        if ($action === 'supprimer') {
            $this->factures->supprimer($id);
            $this->fin('', 'Facture en brouillon supprimée.');
            return;
        }

        $facture = $this->factures->brouillon($id);
        $echeance = $_POST['echeance'] ?? '';
        $observation = $_POST['observation'] ?? '';
        $valeurs = [
            'echeance' => is_string($echeance) ? trim($echeance) : '',
            'observation' => is_string($observation) ? trim($observation) : '',
        ];
        $erreurs = [];
        if (!is_string($echeance) || (($action === 'emettre' || $valeurs['echeance'] !== '') && !$this->dateValide($valeurs['echeance']))) {
            $erreurs['echeance'] = 'Saisissez une date d’échéance valide.';
        }
        if ($action === 'modifier' && !is_string($observation)) {
            $erreurs['observation'] = 'Saisissez une observation au format texte.';
        }

        if (!$erreurs) {
            try {
                if ($action === 'emettre') {
                    $this->factures->emettre($id, $valeurs['echeance']);
                } else {
                    $this->factures->modifier($id, $valeurs['echeance'] ?: null,
                        $valeurs['observation'] === '' ? null : $valeurs['observation']);
                }
                $this->fin('/' . $id, $action === 'emettre' ? 'Facture émise.' : 'Brouillon modifié.');
                return;
            } catch (DomainException $erreur) {
                if ($erreur->getCode() !== 422) {
                    throw $erreur;
                }
                $erreurs['echeance'] = $erreur->getMessage();
            }
        }

        $this->app->response()->status(422);
        $this->afficherAction($action, $facture, $valeurs, $erreurs);
    }

    private function afficherAction(string $action, array $facture, array $valeurs, array $erreurs = []): void
    {
        $this->afficher('action', self::ACTIONS[$action], compact('action', 'facture', 'valeurs', 'erreurs'));
    }

    private function afficher(string $ecran, string $titre, array $variables): void
    {
        $flash = $_SESSION['factures_flash'] ?? null;
        unset($_SESSION['factures_flash']);
        $jeton = $_SESSION['factures_jeton'] ??= bin2hex(random_bytes(32));
        $url = fn (string $chemin = '', array $options = []): string => $this->url($chemin, $options);
        $gestionnaire = $this->gestionnaire;
        $this->app->render('factures/page', $variables + compact('ecran', 'titre', 'flash', 'jeton', 'url', 'gestionnaire'));
    }

    private function fin(string $chemin, string $message): void
    {
        unset($_SESSION['factures_jeton']);
        $_SESSION['factures_flash'] = $message;
        $this->app->redirect($this->url($chemin), 303);
    }

    private function verifierJeton(): void
    {
        $attendu = $_SESSION['factures_jeton'] ?? null;
        $recu = $_POST['csrf'] ?? null;
        if (!is_string($attendu) || !is_string($recu) || !hash_equals($attendu, $recu)) {
            throw new DomainException('Formulaire expiré. Rechargez la page avant de réessayer.', 403);
        }
    }

    private function dateValide(string $valeur): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valeur)) {
            return false;
        }
        [$annee, $mois, $jour] = array_map('intval', explode('-', $valeur));
        return checkdate($mois, $jour, $annee);
    }

    private function filtres(): array
    {
        $texte = static fn (string $nom): string => is_string($_GET[$nom] ?? null) ? trim($_GET[$nom]) : '';
        $entier = static fn (string $nom): ?int => filter_var($_GET[$nom] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]) ?: null;
        $statut = $texte('statut');
        $du = $texte('du');
        $au = $texte('au');
        $tri = $texte('tri');
        return [
            'q' => $texte('q'),
            'statut' => isset(Facture::STATUTS[$statut]) ? $statut : '',
            'client' => $entier('client') ?? '',
            'du' => $this->dateValide($du) ? $du : '',
            'au' => $this->dateValide($au) ? $au : '',
            'echues' => $texte('echues') === '1' ? '1' : '',
            'tri' => in_array($tri, ['echeance', 'numero', 'reste'], true) ? $tri : 'date',
            'page' => $entier('page') ?? 1,
        ];
    }

    private function url(string $chemin, array $options = []): string
    {
        $filtres = array_replace($this->filtres(), $options);
        $filtres = array_diff_assoc($filtres, ['q' => '', 'statut' => '', 'client' => '', 'du' => '', 'au' => '',
            'echues' => '', 'tri' => 'date', 'page' => 1]);
        return '/factures' . $chemin . ($filtres ? '?' . http_build_query($filtres) : '');
    }
}
