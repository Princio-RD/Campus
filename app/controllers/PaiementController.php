<?php

declare(strict_types=1);

use flight\Engine;

final class PaiementController
{
    private Engine $app;
    private Paiement $paiements;

    public function __construct(Engine $app, Paiement $paiements)
    {
        $this->app = $app;
        $this->paiements = $paiements;
    }

    public function liste(): void
    {
        $filtres = $this->filtres();
        $factures = $this->paiements->factures();
        $this->afficher('liste', 'Paiements', $this->paiements->liste($filtres) + compact('filtres', 'factures'));
    }

    public function detail(int $id, bool $confirmation = false): void
    {
        $paiement = $this->paiements->trouver($id);
        if ($confirmation && $paiement['statut'] !== 'VALIDE') {
            throw new DomainException('Ce paiement est déjà annulé.', 409);
        }
        $this->afficher($confirmation ? 'confirmation' : 'detail',
            $confirmation ? 'Annuler le paiement' : $paiement['reference'], compact('paiement'));
    }

    public function formulaire(): void
    {
        $saisie = ['facture' => $this->filtres()['facture'], 'montant' => '', 'mode' => '', 'date' => date('Y-m-d')];
        $this->afficherFormulaire($saisie);
    }

    public function enregistrer(): void
    {
        $this->verifierJeton();
        $saisie = [];
        foreach (['facture', 'montant', 'mode', 'date'] as $champ) {
            $saisie[$champ] = $this->texte($_POST, $champ);
        }
        $facture = $this->entier($saisie['facture']);
        $montant = $this->entier($saisie['montant']);
        $erreurs = [];
        if ($facture === null) {
            $erreurs['facture'] = 'Sélectionnez une facture.';
        }
        if ($montant === null) {
            $erreurs['montant'] = 'Saisissez un montant entier supérieur à zéro.';
        }
        if (!isset(Paiement::MODES[$saisie['mode']])) {
            $erreurs['mode'] = 'Sélectionnez un mode de paiement valide.';
        }
        if (!$this->dateValide($saisie['date']) || $saisie['date'] > date('Y-m-d')) {
            $erreurs['date'] = 'Saisissez une date valide qui ne soit pas dans le futur.';
        }
        if (!$erreurs) {
            try {
                $id = $this->paiements->enregistrer($facture, $montant, $saisie['mode'], $saisie['date']);
                $this->fin($id, 'Paiement enregistré.');
                return;
            } catch (DomainException $erreur) {
                if ($erreur->getCode() !== 422) {
                    throw $erreur;
                }
                $erreurs['general'] = $erreur->getMessage();
            }
        }

        $this->app->response()->status(422);
        $this->afficherFormulaire($saisie, $erreurs);
    }

    public function annuler(int $id): void
    {
        $this->verifierJeton();
        $this->paiements->annuler($id);
        $this->fin($id, 'Paiement annulé. Le statut de la facture a été actualisé.');
    }

    private function afficherFormulaire(array $saisie, array $erreurs = []): void
    {
        $factures = $this->paiements->facturesPayables();
        $this->afficher('formulaire', 'Enregistrer un paiement', compact('factures', 'saisie', 'erreurs'));
    }

    private function afficher(string $ecran, string $titre, array $variables): void
    {
        $flash = $_SESSION['paiements_flash'] ?? null;
        unset($_SESSION['paiements_flash']);
        $jeton = $_SESSION['paiements_jeton'] ??= bin2hex(random_bytes(32));
        $url = fn (string $chemin = '', array $options = []): string => $this->url($chemin, $options);
        $this->app->render('paiements/page', $variables + compact('ecran', 'titre', 'flash', 'jeton', 'url'));
    }

    private function fin(int $id, string $message): void
    {
        unset($_SESSION['paiements_jeton']);
        $_SESSION['paiements_flash'] = $message;
        $this->app->redirect($this->url('/' . $id), 303);
    }

    private function verifierJeton(): void
    {
        $attendu = $_SESSION['paiements_jeton'] ?? null;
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

    private function entier($valeur): ?int
    {
        return filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    private function texte(array $source, string $champ): string
    {
        return is_string($source[$champ] ?? null) ? trim($source[$champ]) : '';
    }

    private function filtres(): array
    {
        $mode = $this->texte($_GET, 'mode');
        $statut = $this->texte($_GET, 'statut');
        $du = $this->texte($_GET, 'du');
        $au = $this->texte($_GET, 'au');
        $tri = $this->texte($_GET, 'tri');
        return [
            'q' => $this->texte($_GET, 'q'),
            'mode' => isset(Paiement::MODES[$mode]) ? $mode : '',
            'statut' => isset(Paiement::STATUTS[$statut]) ? $statut : '',
            'du' => $this->dateValide($du) ? $du : '',
            'au' => $this->dateValide($au) ? $au : '',
            'facture' => $this->entier($_GET['facture'] ?? null) ?? '',
            'tri' => in_array($tri, ['date-asc', 'reference', 'montant'], true) ? $tri : 'date',
            'page' => $this->entier($_GET['page'] ?? null) ?? 1,
        ];
    }

    private function url(string $chemin, array $options = []): string
    {
        $filtres = array_replace($this->filtres(), $options);
        $query = array_filter($filtres, static fn ($valeur, $cle) => $valeur !== ''
            && !($cle === 'tri' && $valeur === 'date') && !($cle === 'page' && $valeur === 1), ARRAY_FILTER_USE_BOTH);
        return '/paiements' . $chemin . ($query ? '?' . http_build_query($query) : '');
    }
}
