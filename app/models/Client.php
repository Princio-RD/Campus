<?php

declare(strict_types=1);

final class Client
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function liste(string $recherche, string $actif, string $tri, int $page): array
    {
        $tris = [
            'nom' => 'nom COLLATE NOCASE ASC',
            'nom-desc' => 'nom COLLATE NOCASE DESC',
            'reference' => 'reference ASC',
            'recent' => 'date_creation DESC, id_client DESC',
        ];
        $conditions = [];
        $parametres = [];
        if ($recherche !== '') {
            $motif = '%' . strtr($recherche, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(nom LIKE ? ESCAPE '!' OR reference LIKE ? ESCAPE '!'
                OR telephone LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
            $parametres = array_fill(0, 4, $motif);
        }
        if ($actif !== '') {
            $conditions[] = 'actif = ?';
            $parametres[] = $actif;
        }

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $total = (int) $this->requete('SELECT COUNT(*) FROM client' . $where, $parametres)->fetchColumn();
        $taille = 10;
        $pages = max(1, (int) ceil($total / $taille));
        $page = min($page, $pages);
        $offset = ($page - 1) * $taille;
        $ordre = $tris[$tri] ?? $tris['nom'];
        $clients = $this->requete(
            "SELECT * FROM client $where ORDER BY $ordre, id_client LIMIT $taille OFFSET $offset",
            $parametres
        )->fetchAll(PDO::FETCH_ASSOC);

        return compact('clients', 'total', 'page', 'pages');
    }

    public function trouver(int $id): ?array
    {
        return $this->requete('SELECT * FROM client WHERE id_client = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function dossier(int $id, array $utilisateur): array
    {
        $gestionnaire = $utilisateur['role'] === 'GESTIONNAIRE';
        $restriction = $gestionnaire ? '' : ' AND c.id_utilisateur = ?';
        $parametres = $gestionnaire ? [$id] : [$id, $utilisateur['id']];

        $commandes = $this->requete(
            'SELECT c.id_commande, c.numero, c.date_commande, c.statut,
                COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
             FROM commande c
             LEFT JOIN ligne_commande l ON l.id_commande = c.id_commande
             WHERE c.id_client = ?' . $restriction . '
             GROUP BY c.id_commande
             ORDER BY c.date_commande DESC, c.id_commande DESC',
            $parametres
        )->fetchAll(PDO::FETCH_ASSOC);

        $factures = $this->requete(
            "SELECT f.numero, f.date_facture, f.statut,
                 COALESCE((SELECT SUM(l.quantite * l.prix_unitaire)
                     FROM ligne_facture l WHERE l.id_facture = f.id_facture), 0) AS total,
                 COALESCE((SELECT SUM(p.montant) FROM paiement p
                     WHERE p.id_facture = f.id_facture AND p.statut = 'VALIDE'), 0) AS paye
             FROM facture f
             JOIN commande c ON c.id_commande = f.id_commande
             WHERE f.id_client = ?" . $restriction . '
             ORDER BY f.date_facture DESC, f.id_facture DESC',
            $parametres
        )->fetchAll(PDO::FETCH_ASSOC);

        $facture = 0;
        $solde = 0;
        foreach ($factures as $ligne) {
            if ($ligne['statut'] !== 'BROUILLON') {
                $facture += (int) $ligne['total'];
                $solde += (int) $ligne['total'] - (int) $ligne['paye'];
            }
        }

        return compact('commandes', 'factures', 'facture', 'solde');
    }

    public function enregistrer(array $saisie, ?int $id): int
    {
        $valeurs = [
            $saisie['nom'],
            $saisie['telephone'] === '' ? null : $saisie['telephone'],
            $saisie['email'] === '' ? null : $saisie['email'],
            $saisie['adresse'] === '' ? null : $saisie['adresse'],
        ];
        if ($id !== null) {
            $this->requete('UPDATE client SET nom = ?, telephone = ?, email = ?, adresse = ? WHERE id_client = ?',
                array_merge($valeurs, [$id]));
            return $id;
        }

        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $this->requete('INSERT INTO client (nom, telephone, email, adresse, reference, date_creation)
                VALUES (?, ?, ?, ?, ?, ?)', array_merge($valeurs, [Numero::next('client', $this->pdo), date('Y-m-d')]));
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->exec('COMMIT');
            return $id;
        } catch (Throwable $erreur) {
            $this->pdo->exec('ROLLBACK');
            throw $erreur;
        }
    }

    public function aDesLiens(int $id): bool
    {
        return (bool) $this->requete(
            'SELECT EXISTS (SELECT 1 FROM commande WHERE id_client = ?)
                OR EXISTS (SELECT 1 FROM facture WHERE id_client = ?)',
            [$id, $id]
        )->fetchColumn();
    }

    public function changerEtat(int $id, string $action): bool
    {
        if ($action === 'supprimer') {
            return $this->requete('DELETE FROM client WHERE id_client = ?
                AND NOT EXISTS (SELECT 1 FROM commande WHERE id_client = client.id_client)
                AND NOT EXISTS (SELECT 1 FROM facture WHERE id_client = client.id_client)', [$id])->rowCount() === 1;
        }

        $actif = $action === 'reactiver' ? 1 : 0;
        return $this->requete('UPDATE client SET actif = ? WHERE id_client = ? AND actif <> ?',
            [$actif, $id, $actif])->rowCount() === 1;
    }

    private function requete(string $sql, array $parametres): PDOStatement
    {
        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        return $requete;
    }
}
