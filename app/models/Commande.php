<?php

declare(strict_types=1);

final class Commande
{
    public const STATUTS = ['BROUILLON', 'VALIDEE', 'ANNULEE'];

    private PDO $pdo;
    private array $utilisateur;

    public function __construct(PDO $pdo, array $utilisateur)
    {
        $this->pdo = $pdo;
        $this->utilisateur = $utilisateur;
    }

    public function liste(array $filtres): array
    {
        $conditions = [];
        $parametres = [];
        if ($this->utilisateur['role'] !== 'GESTIONNAIRE') {
            $conditions[] = 'c.id_utilisateur = ?';
            $parametres[] = $this->utilisateur['id'];
        }
        foreach (['statut' => 'statut', 'client' => 'id_client', 'date' => 'date_commande', 'utilisateur' => 'id_utilisateur'] as $cle => $colonne) {
            if ($filtres[$cle] !== '') {
                $conditions[] = "c.$colonne = ?";
                $parametres[] = $filtres[$cle];
            }
        }
        if ($filtres['q'] !== '') {
            $motif = '%' . strtr($filtres['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(c.numero LIKE ? ESCAPE '!' OR cl.nom LIKE ? ESCAPE '!' OR u.login LIKE ? ESCAPE '!')";
            array_push($parametres, $motif, $motif, $motif);
        }

        $from = 'FROM commande c JOIN client cl ON cl.id_client = c.id_client
            JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur';
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $total = (int) $this->requete("SELECT COUNT(*) $from $where", $parametres)->fetchColumn();
        $pages = max(1, (int) ceil($total / 10));
        $page = min($filtres['page'], $pages);
        $offset = ($page - 1) * 10;
        $tris = [
            'date' => 'c.date_commande DESC',
            'date-asc' => 'c.date_commande ASC',
            'numero' => 'c.numero ASC',
            'client' => 'cl.nom COLLATE NOCASE ASC',
            'total' => 'total DESC',
        ];
        $ordre = $tris[$filtres['tri']] ?? $tris['date'];
        $commandes = $this->requete("SELECT c.*, cl.nom AS client, u.login,
                COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
            $from LEFT JOIN ligne_commande l ON l.id_commande = c.id_commande $where
            GROUP BY c.id_commande ORDER BY $ordre, c.id_commande DESC LIMIT 10 OFFSET $offset",
            $parametres)->fetchAll(PDO::FETCH_ASSOC);

        return compact('commandes', 'total', 'page', 'pages');
    }

    public function trouver(int $id): array
    {
        $commande = $this->requete('SELECT c.*, cl.nom AS client, u.login
            FROM commande c JOIN client cl ON cl.id_client = c.id_client
            JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
            WHERE c.id_commande = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$commande) {
            throw new DomainException('Commande introuvable.', 404);
        }
        if ($this->utilisateur['role'] !== 'GESTIONNAIRE' && (int) $commande['id_utilisateur'] !== $this->utilisateur['id']) {
            throw new DomainException('Cette commande appartient à un autre utilisateur.', 403);
        }

        return $commande;
    }

    public function clients(bool $actifs = false): array
    {
        $filtre = $actifs ? ' WHERE actif = 1' : '';
        return $this->requete("SELECT id_client, nom, reference FROM client $filtre ORDER BY nom COLLATE NOCASE")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function utilisateurs(): array
    {
        return $this->requete('SELECT id_utilisateur, login FROM utilisateur ORDER BY login')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function produits(): array
    {
        return $this->requete('SELECT p.id_produit, p.reference, p.libelle, p.prix, COALESCE(s.quantite, 0) AS stock
            FROM produit p LEFT JOIN stock s ON s.id_produit = p.id_produit
            WHERE p.actif = 1 ORDER BY p.libelle COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lignes(int $id): array
    {
        return $this->requete('SELECT l.*, p.libelle, l.quantite * l.prix_unitaire AS sous_total
            FROM ligne_commande l JOIN produit p ON p.id_produit = l.id_produit
            WHERE l.id_commande = ? ORDER BY l.id_ligne', [$id])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function facture(int $id): ?array
    {
        return $this->requete('SELECT id_facture, numero, statut FROM facture WHERE id_commande = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function mouvements(string $numero): array
    {
        return $this->requete("SELECT m.*, p.libelle FROM mouvement_stock m
            JOIN produit p ON p.id_produit = m.id_produit
            WHERE m.reference_document = ? AND m.motif IN ('Commande', 'Annulation de commande')
            ORDER BY m.id_mouvement", [$numero])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function enregistrer(array $saisie, ?int $id): int
    {
        return $this->transaction(function () use ($saisie, $id): int {
            $ancienne = $id === null ? null : $this->brouillon($id);
            if ($ancienne === null || $saisie['client'] !== (int) $ancienne['id_client']) {
                if (!$this->requete('SELECT 1 FROM client WHERE id_client = ? AND actif = 1', [$saisie['client']])->fetchColumn()) {
                    throw new DomainException('Sélectionnez un client actif.', 422);
                }
            }
            $valeurs = [$saisie['client'], $saisie['date'], $saisie['observation']];
            if ($id !== null) {
                $this->requete('UPDATE commande SET id_client = ?, date_commande = ?, observation = ? WHERE id_commande = ?',
                    array_merge($valeurs, [$id]));
                return $id;
            }

            $this->requete('INSERT INTO commande (id_client, date_commande, observation, numero, id_utilisateur)
                VALUES (?, ?, ?, ?, ?)', array_merge($valeurs, [Numero::next('commande', $this->pdo), $this->utilisateur['id']]));
            return (int) $this->pdo->lastInsertId();
        });
    }

    public function ajouter(int $id, int $produit, int $quantite): void
    {
        $this->transaction(function () use ($id, $produit, $quantite): void {
            $this->brouillon($id);
            $article = $this->requete('SELECT prix FROM produit WHERE id_produit = ? AND actif = 1', [$produit])->fetch(PDO::FETCH_ASSOC);
            if (!$article) {
                throw new DomainException('Sélectionnez un produit actif.', 422);
            }
            $existante = $this->requete('SELECT quantite FROM ligne_commande WHERE id_commande = ? AND id_produit = ?',
                [$id, $produit])->fetchColumn();
            if ($existante !== false && $quantite > PHP_INT_MAX - (int) $existante) {
                throw new DomainException('La quantité totale est trop grande.', 422);
            }

            $this->requete('INSERT INTO ligne_commande (id_commande, id_produit, quantite, prix_unitaire, date_ligne)
                VALUES (?, ?, ?, ?, ?)
                ON CONFLICT (id_commande, id_produit) DO UPDATE SET quantite = ligne_commande.quantite + excluded.quantite',
                [$id, $produit, $quantite, $article['prix'], date('Y-m-d')]);
        });
    }

    public function modifierLigne(int $id, int $ligne, ?int $quantite): void
    {
        $this->transaction(function () use ($id, $ligne, $quantite): void {
            $this->brouillon($id);
            if (!$this->requete('SELECT 1 FROM ligne_commande WHERE id_ligne = ? AND id_commande = ?', [$ligne, $id])->fetchColumn()) {
                throw new DomainException('Ligne de commande introuvable.', 404);
            }
            if ($quantite === null) {
                $this->requete('DELETE FROM ligne_commande WHERE id_ligne = ?', [$ligne]);
            } else {
                $this->requete('UPDATE ligne_commande SET quantite = ? WHERE id_ligne = ?', [$quantite, $ligne]);
            }
        });
    }

    public function changerEtat(int $id, string $action): void
    {
        $this->transaction(function () use ($id, $action): void {
            $commande = $this->trouver($id);
            $statut = $commande['statut'];
            if ($action === 'valider' && $statut === 'BROUILLON') {
                $lignes = $this->lignes($id);
                if (!$lignes) {
                    throw new DomainException('Ajoutez au moins une ligne avant de valider.', 422);
                }
                foreach ($lignes as $ligne) {
                    $this->mouvement($commande['numero'], $ligne, -(int) $ligne['quantite']);
                }
                $this->requete("UPDATE commande SET statut = 'VALIDEE' WHERE id_commande = ?", [$id]);
                return;
            }

            if ($action === 'annuler' && in_array($statut, ['BROUILLON', 'VALIDEE'], true)) {
                $facture = $this->facture($id);
                if ($facture !== null) {
                    $message = $facture['statut'] === 'BROUILLON'
                        ? 'Supprimez la facture en brouillon avant d’annuler cette commande.'
                        : 'Une facture a été émise pour cette commande. L’annulation est impossible.';
                    throw new DomainException($message, 409);
                }
                if ($statut === 'VALIDEE') {
                    foreach ($this->lignes($id) as $ligne) {
                        $this->mouvement($commande['numero'], $ligne, (int) $ligne['quantite']);
                    }
                }
                $this->requete("UPDATE commande SET statut = 'ANNULEE' WHERE id_commande = ?", [$id]);
                return;
            }

            if ($action === 'supprimer' && $statut === 'BROUILLON') {
                if ($this->facture($id) !== null) {
                    throw new DomainException('Supprimez la facture liée avant de supprimer la commande.', 409);
                }
                $this->requete('DELETE FROM ligne_commande WHERE id_commande = ?', [$id]);
                $this->requete('DELETE FROM commande WHERE id_commande = ?', [$id]);
                return;
            }

            throw new DomainException('Cette action est indisponible dans l’état actuel de la commande.', 409);
        });
    }

    private function brouillon(int $id): array
    {
        $commande = $this->trouver($id);
        if ($commande['statut'] !== 'BROUILLON') {
            throw new DomainException('Seules les commandes en brouillon sont modifiables.', 409);
        }
        return $commande;
    }

    private function mouvement(string $numero, array $ligne, int $variation): void
    {
        $sortie = $variation < 0;
        $produit = $ligne['id_produit'];
        $date = date('Y-m-d');
        $stock = $this->requete('UPDATE stock SET quantite = quantite + ?, date_maj = ?
            WHERE id_produit = ? AND quantite >= ? AND quantite <= ?',
            [$variation, $date, $produit, $sortie ? -$variation : 0, $sortie ? PHP_INT_MAX : PHP_INT_MAX - $variation]);
        if ($stock->rowCount() !== 1) {
            $message = $sortie ? 'Stock insuffisant pour « ' : 'Remise en stock impossible pour « ';
            throw new DomainException($message . $ligne['libelle'] . ' ». Vérifiez le stock de ce produit.', 409);
        }
        $this->requete('INSERT INTO mouvement_stock (id_produit, type_mouvement, variation, motif, reference_document)
            VALUES (?, ?, ?, ?, ?)', [$produit, $sortie ? 'SORTIE' : 'ENTREE', $variation,
            $sortie ? 'Commande' : 'Annulation de commande', $numero]);
    }

    private function transaction(callable $operation)
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $resultat = $operation();
            $this->pdo->exec('COMMIT');
            return $resultat;
        } catch (Throwable $erreur) {
            $this->pdo->exec('ROLLBACK');
            throw $erreur;
        }
    }

    private function requete(string $sql, array $parametres = []): PDOStatement
    {
        $requete = $this->pdo->prepare($sql);
        foreach ($parametres as $i => $valeur) {
            $type = is_int($valeur) ? PDO::PARAM_INT : ($valeur === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $requete->bindValue($i + 1, $valeur, $type);
        }
        $requete->execute();
        return $requete;
    }
}
