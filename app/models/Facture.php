<?php

declare(strict_types=1);

final class Facture
{
    public const STATUTS = [
        'BROUILLON' => 'Brouillon',
        'EMISE' => 'Émise',
        'PARTIELLEMENT_PAYEE' => 'Partiellement payée',
        'PAYEE' => 'Payée',
    ];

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
        foreach (['statut' => 'f.statut = ?', 'client' => 'f.id_client = ?', 'du' => 'f.date_facture >= ?', 'au' => 'f.date_facture <= ?'] as $cle => $condition) {
            if ($filtres[$cle] !== '') {
                $conditions[] = $condition;
                $parametres[] = $filtres[$cle];
            }
        }
        if ($filtres['echues'] === '1') {
            $conditions[] = "f.date_echeance < ? AND f.statut <> 'PAYEE'";
            $parametres[] = date('Y-m-d');
        }
        if ($filtres['q'] !== '') {
            $motif = '%' . strtr($filtres['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(f.numero LIKE ? ESCAPE '!' OR cl.nom LIKE ? ESCAPE '!' OR c.numero LIKE ? ESCAPE '!')";
            array_push($parametres, $motif, $motif, $motif);
        }

        $from = 'FROM facture f JOIN client cl ON cl.id_client = f.id_client
            JOIN commande c ON c.id_commande = f.id_commande';
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $total = (int) $this->requete("SELECT COUNT(*) $from $where", $parametres)->fetchColumn();
        $pages = max(1, (int) ceil($total / 10));
        $page = min($filtres['page'], $pages);
        $offset = ($page - 1) * 10;
        $tris = ['date' => 'date_facture DESC', 'echeance' => 'date_echeance IS NULL, date_echeance ASC',
            'numero' => 'numero ASC', 'reste' => 'reste DESC'];
        $ordre = $tris[$filtres['tri']];

        $factures = $this->requete("SELECT vues.*, total - paye AS reste FROM (
                SELECT f.*, cl.nom AS client, c.numero AS commande,
                    COALESCE((SELECT SUM(l.quantite * l.prix_unitaire) FROM ligne_facture l WHERE l.id_facture = f.id_facture), 0) AS total,
                    COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.id_facture = f.id_facture AND p.statut = 'VALIDE'), 0) AS paye
                $from $where
            ) vues ORDER BY $ordre, id_facture DESC LIMIT 10 OFFSET $offset", $parametres)->fetchAll(PDO::FETCH_ASSOC);
        return compact('factures', 'total', 'pages', 'page');
    }

    public function clients(): array
    {
        $employe = $this->utilisateur['role'] !== 'GESTIONNAIRE';
        $condition = $employe ? ' WHERE c.id_utilisateur = ?' : '';
        $parametres = $employe ? [$this->utilisateur['id']] : [];
        return $this->requete("SELECT DISTINCT cl.id_client, cl.nom FROM facture f
            JOIN client cl ON cl.id_client = f.id_client JOIN commande c ON c.id_commande = f.id_commande
            $condition ORDER BY cl.nom COLLATE NOCASE", $parametres)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function trouver(int $id): array
    {
        $facture = $this->requete('SELECT f.*, c.numero AS commande, c.id_utilisateur, cl.nom AS client,
                cl.reference AS reference_client, cl.adresse, cl.email, cl.telephone
            FROM facture f JOIN commande c ON c.id_commande = f.id_commande JOIN client cl ON cl.id_client = f.id_client
            WHERE f.id_facture = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$facture) {
            throw new DomainException('Facture introuvable.', 404);
        }
        if ($this->utilisateur['role'] !== 'GESTIONNAIRE' && (int) $facture['id_utilisateur'] !== $this->utilisateur['id']) {
            throw new DomainException('Cette facture correspond à la commande d’un autre utilisateur.', 403);
        }
        return $facture;
    }

    public function detail(int $id): array
    {
        $facture = $this->trouver($id);
        $lignes = $this->requete('SELECT l.*, p.libelle, p.reference, l.quantite * l.prix_unitaire AS sous_total
            FROM ligne_facture l JOIN produit p ON p.id_produit = l.id_produit
            WHERE l.id_facture = ? ORDER BY l.id_ligne_facture', [$id])->fetchAll(PDO::FETCH_ASSOC);
        $paiements = $this->requete('SELECT id_paiement, reference, date_paiement, montant, mode_paiement, statut
            FROM paiement WHERE id_facture = ? ORDER BY date_paiement DESC, id_paiement DESC', [$id])->fetchAll(PDO::FETCH_ASSOC);
        $total = array_sum(array_column($lignes, 'sous_total'));
        $paye = 0;
        foreach ($paiements as $paiement) {
            if ($paiement['statut'] === 'VALIDE') {
                $paye += $paiement['montant'];
            }
        }
        $reste = $total - $paye;
        return compact('facture', 'lignes', 'paiements', 'total', 'paye', 'reste');
    }

    public static function estEchue(array $facture): bool
    {
        return $facture['date_echeance'] !== null && $facture['date_echeance'] < date('Y-m-d')
            && $facture['statut'] !== 'PAYEE';
    }

    public function commandeFacturable(int $id): array
    {
        $commande = $this->requete('SELECT c.*, cl.nom AS client, f.id_facture
            FROM commande c JOIN client cl ON cl.id_client = c.id_client
            LEFT JOIN facture f ON f.id_commande = c.id_commande WHERE c.id_commande = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$commande) {
            throw new DomainException('Commande introuvable.', 404);
        }
        if ($commande['statut'] !== 'VALIDEE') {
            throw new DomainException('Seule une commande validée peut être facturée.', 409);
        }
        if ($commande['id_facture'] !== null) {
            throw new DomainException('Cette commande possède déjà une facture.', 409);
        }
        return $commande;
    }

    public function generer(int $idCommande): int
    {
        return $this->transaction(function () use ($idCommande): int {
            $commande = $this->commandeFacturable($idCommande);
            $this->requete('INSERT INTO facture (numero, id_commande, id_client) VALUES (?, ?, ?)',
                [Numero::next('facture', $this->pdo), $idCommande, (int) $commande['id_client']]);
            $id = (int) $this->pdo->lastInsertId();
            $copie = $this->requete('INSERT INTO ligne_facture (id_facture, id_produit, quantite, prix_unitaire)
                SELECT ?, id_produit, quantite, prix_unitaire FROM ligne_commande
                WHERE id_commande = ? ORDER BY id_ligne', [$id, $idCommande]);
            if ($copie->rowCount() === 0) {
                throw new DomainException('La commande validée ne contient aucune ligne à facturer.', 409);
            }
            return $id;
        });
    }

    public function brouillon(int $id): array
    {
        $facture = $this->trouver($id);
        if ($facture['statut'] !== 'BROUILLON') {
            throw new DomainException('Cette action est réservée aux factures en brouillon.', 409);
        }
        return $facture;
    }

    public function modifier(int $id, ?string $echeance, ?string $observation): void
    {
        $this->transaction(function () use ($id, $echeance, $observation): void {
            $this->brouillon($id);
            $this->requete('UPDATE facture SET date_echeance = ?, observation = ? WHERE id_facture = ?',
                [$echeance, $observation, $id]);
        });
    }

    public function emettre(int $id, string $echeance): void
    {
        $this->transaction(function () use ($id, $echeance): void {
            $this->brouillon($id);
            $date = date('Y-m-d');
            if ($echeance < $date) {
                throw new DomainException('L’échéance doit être égale ou postérieure à la date d’émission.', 422);
            }
            $this->requete("UPDATE facture SET statut = 'EMISE', date_facture = ?, date_echeance = ?
                WHERE id_facture = ?", [$date, $echeance, $id]);
        });
    }

    public function supprimer(int $id): void
    {
        $this->transaction(function () use ($id): void {
            $this->brouillon($id);
            if ($this->requete('SELECT 1 FROM paiement WHERE id_facture = ? LIMIT 1', [$id])->fetchColumn()) {
                throw new DomainException('Cette facture est liée à un paiement et ne peut pas être supprimée.', 409);
            }
            $this->requete('DELETE FROM ligne_facture WHERE id_facture = ?', [$id]);
            $this->requete('DELETE FROM facture WHERE id_facture = ?', [$id]);
        });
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
