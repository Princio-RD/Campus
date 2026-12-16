<?php

declare(strict_types=1);

final class Paiement
{
    public const MODES = [
        'ESPECES' => 'Espèces',
        'MOBILE_MONEY' => 'Mobile money',
        'VIREMENT' => 'Virement',
        'CHEQUE' => 'Chèque',
    ];
    public const STATUTS = ['VALIDE' => 'Validé', 'ANNULE' => 'Annulé'];

    private const FACTURES = "SELECT f.*, c.nom AS client,
        COALESCE((SELECT SUM(l.quantite * l.prix_unitaire) FROM ligne_facture l WHERE l.id_facture = f.id_facture), 0) AS total,
        COALESCE((SELECT SUM(p.montant) FROM paiement p WHERE p.id_facture = f.id_facture AND p.statut = 'VALIDE'), 0) AS paye
        FROM facture f JOIN client c ON c.id_client = f.id_client";

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function liste(array $filtres): array
    {
        $conditions = [];
        $parametres = [];
        foreach (['mode' => 'p.mode_paiement = ?', 'statut' => 'p.statut = ?', 'du' => 'p.date_paiement >= ?',
            'au' => 'p.date_paiement <= ?', 'facture' => 'p.id_facture = ?'] as $cle => $condition) {
            if ($filtres[$cle] !== '') {
                $conditions[] = $condition;
                $parametres[] = $filtres[$cle];
            }
        }
        if ($filtres['q'] !== '') {
            $motif = '%' . strtr($filtres['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(p.reference LIKE ? ESCAPE '!' OR f.numero LIKE ? ESCAPE '!' OR c.nom LIKE ? ESCAPE '!')";
            array_push($parametres, $motif, $motif, $motif);
        }

        $from = 'FROM paiement p JOIN facture f ON f.id_facture = p.id_facture JOIN client c ON c.id_client = f.id_client';
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $total = (int) $this->requete("SELECT COUNT(*) $from $where", $parametres)->fetchColumn();
        $pages = max(1, (int) ceil($total / 10));
        $page = min($filtres['page'], $pages);
        $offset = ($page - 1) * 10;
        $tris = ['date' => 'p.date_paiement DESC', 'date-asc' => 'p.date_paiement ASC',
            'reference' => 'p.reference ASC', 'montant' => 'p.montant DESC'];
        $ordre = $tris[$filtres['tri']];
        $paiements = $this->requete("SELECT p.*, f.numero AS facture, c.nom AS client
            $from $where ORDER BY $ordre, p.id_paiement DESC LIMIT 10 OFFSET $offset", $parametres)->fetchAll(PDO::FETCH_ASSOC);
        $totalPage = array_sum(array_column($paiements, 'montant'));
        return compact('paiements', 'total', 'totalPage', 'page', 'pages');
    }

    public function trouver(int $id): array
    {
        $paiement = $this->requete('SELECT p.*, f.numero AS facture, c.id_client, c.nom AS client
            FROM paiement p JOIN facture f ON f.id_facture = p.id_facture JOIN client c ON c.id_client = f.id_client
            WHERE p.id_paiement = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$paiement) {
            throw new DomainException('Paiement introuvable.', 404);
        }
        return $paiement;
    }

    public function factures(): array
    {
        return $this->requete('SELECT id_facture, numero FROM facture ORDER BY numero DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function facturesPayables(): array
    {
        return $this->requete("SELECT *, total - paye AS reste FROM (" . self::FACTURES . "
            WHERE f.statut IN ('EMISE', 'PARTIELLEMENT_PAYEE')) WHERE total > paye ORDER BY numero DESC")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function enregistrer(int $idFacture, int $montant, string $mode, string $date): int
    {
        return $this->transaction(function () use ($idFacture, $montant, $mode, $date): int {
            $facture = $this->requete(self::FACTURES . ' WHERE f.id_facture = ?', [$idFacture])->fetch(PDO::FETCH_ASSOC);
            if (!$facture || !in_array($facture['statut'], ['EMISE', 'PARTIELLEMENT_PAYEE'], true)) {
                throw new DomainException('Choisissez une facture émise ou partiellement payée.', 422);
            }
            if ($montant > $facture['total'] - $facture['paye']) {
                throw new DomainException('Le montant dépasse le reste à payer.', 422);
            }

            $this->requete('INSERT INTO paiement (reference, id_facture, montant, mode_paiement, date_paiement)
                VALUES (?, ?, ?, ?, ?)', [Numero::next('paiement', $this->pdo), $idFacture, $montant, $mode, $date]);
            $id = (int) $this->pdo->lastInsertId();
            $this->actualiserFacture($idFacture, $facture['total'], $facture['paye'] + $montant);
            return $id;
        });
    }

    public function annuler(int $id): void
    {
        $this->transaction(function () use ($id): void {
            $paiement = $this->trouver($id);
            if ($paiement['statut'] !== 'VALIDE') {
                throw new DomainException('Ce paiement est déjà annulé.', 409);
            }
            $idFacture = (int) $paiement['id_facture'];
            $this->requete("UPDATE paiement SET statut = 'ANNULE' WHERE id_paiement = ?", [$id]);
            $facture = $this->requete(self::FACTURES . ' WHERE f.id_facture = ?', [$idFacture])->fetch(PDO::FETCH_ASSOC);
            $this->actualiserFacture($idFacture, $facture['total'], $facture['paye']);
        });
    }

    private function actualiserFacture(int $idFacture, int $total, int $paye): void
    {
        $statut = $paye === 0 ? 'EMISE' : ($paye < $total ? 'PARTIELLEMENT_PAYEE' : 'PAYEE');
        $this->requete('UPDATE facture SET statut = ? WHERE id_facture = ?', [$statut, $idFacture]);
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
            $requete->bindValue($i + 1, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $requete->execute();
        return $requete;
    }
}
