<?php

declare(strict_types=1);

final class Numero
{
    /**
     * Générer et enregistrer le numéro sur la même connexion dans
     * une transaction SQLite ouverte avec BEGIN IMMEDIATE.
     */
    public static function next(string $type, ?PDO $pdo = null): string
    {
        $formats = [
            'client' => ['reference', 'CLI-'],
            'commande' => ['numero', 'CMD-' . date('Y') . '-'],
            'facture' => ['numero', 'FAC-' . date('Y') . '-'],
            'paiement' => ['reference', 'PAY-' . date('Y') . '-'],
        ];

        if (!isset($formats[$type])) {
            throw new InvalidArgumentException('Type de numéro inconnu : ' . $type);
        }

        [$colonne, $prefixe] = $formats[$type];
        $pdo = $pdo ?? Db::pdo();
        $requete = $pdo->prepare("
            SELECT MAX(CAST(SUBSTR($colonne, :debut) AS INTEGER))
            FROM $type
            WHERE $colonne GLOB :motif
        ");
        $requete->bindValue(':debut', strlen($prefixe) + 1, PDO::PARAM_INT);
        $requete->bindValue(':motif', $prefixe . '[0-9]*');
        $requete->execute();

        return sprintf('%s%04d', $prefixe, (int) $requete->fetchColumn() + 1);
    }
}
