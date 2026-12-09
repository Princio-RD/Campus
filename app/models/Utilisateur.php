<?php
declare(strict_types=1);

namespace app\models;

/**
 * Modèle de la table `utilisateur`.
 *
 * Ce fichier ne contient que les actions SQL : aucune règle de gestion,
 * aucun message, aucune session.
 */
final class Utilisateur
{
    /** @var \PDO */
    private $pdo;

    /**
     * @param \PDO $pdo connexion fournie par Flight::db()
     */
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Cherche un compte par son identifiant de connexion (RG01 : login unique).
     *
     * @return array<string,mixed>|null la ligne utilisateur, ou null si absente
     */
    public function parLogin(string $login): ?array
    {
        $sql = 'SELECT id_utilisateur, login, mot_de_passe_hash, role, actif, date_creation
                FROM utilisateur
                WHERE login = :login';

        $requete = $this->pdo->prepare($sql);
        $requete->execute([':login' => $login]);

        $ligne = $requete->fetch(\PDO::FETCH_ASSOC);

        return $ligne === false ? null : $ligne;
    }
}
