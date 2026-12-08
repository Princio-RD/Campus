-- Charger après le schéma et seed_princio.sql, dans une base de démonstration neuve.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

INSERT INTO client (id_client, reference, nom, email, actif, date_creation) VALUES
    (1, 'CLI-0001', 'Association du campus', 'association@example.org', 1, CURRENT_DATE),
    (2, 'CLI-0002', 'Bibliothèque du campus', NULL, 1, CURRENT_DATE),
    (3, 'CLI-0003', 'Ancien club étudiant', NULL, 0, CURRENT_DATE);

INSERT INTO commande (id_commande, numero, id_client, id_utilisateur, date_commande, statut) VALUES
    (1, strftime('CMD-%Y-0001', 'now'), 1, 2, CURRENT_DATE, 'BROUILLON'),
    (2, strftime('CMD-%Y-0002', 'now'), 2, 3, CURRENT_DATE, 'ANNULEE'),
    (3, strftime('CMD-%Y-0003', 'now'), 1, 2, CURRENT_DATE, 'VALIDEE'),
    (4, strftime('CMD-%Y-0004', 'now'), 2, 3, date('now', '-30 days'), 'VALIDEE'),
    (5, strftime('CMD-%Y-0005', 'now'), 1, 2, CURRENT_DATE, 'VALIDEE'),
    (6, strftime('CMD-%Y-0006', 'now'), 2, 3, CURRENT_DATE, 'VALIDEE');

-- Les prix ci-dessous représentent les prix historiques figés lors de la saisie.
INSERT INTO ligne_commande (id_ligne, id_commande, id_produit, quantite, prix_unitaire, date_ligne) VALUES
    (1, 1, 2, 1, 1000, CURRENT_DATE),
    (2, 2, 2, 1, 1000, CURRENT_DATE),
    (3, 3, 1, 1, 1000, CURRENT_DATE),
    (4, 4, 1, 1, 1000, date('now', '-30 days')),
    (5, 5, 1, 1, 1000, CURRENT_DATE),
    (6, 6, 1, 1, 1000, CURRENT_DATE);

INSERT INTO mouvement_stock (id_produit, type_mouvement, variation, motif, reference_document)
SELECT l.id_produit, 'SORTIE', -l.quantite, 'Commande', c.numero
FROM ligne_commande AS l
JOIN commande AS c ON c.id_commande = l.id_commande
WHERE c.id_commande BETWEEN 3 AND 6;

UPDATE stock
SET quantite = quantite - (
        SELECT SUM(quantite)
        FROM ligne_commande
        WHERE id_produit = stock.id_produit AND id_commande BETWEEN 3 AND 6
    ),
    date_maj = CURRENT_DATE
WHERE id_produit = 1;

INSERT INTO facture (id_facture, numero, id_commande, id_client, date_facture, statut, date_echeance) VALUES
    (1, strftime('FAC-%Y-0001', 'now'), 3, 1, NULL, 'BROUILLON', NULL),
    (2, strftime('FAC-%Y-0002', 'now'), 4, 2, date('now', '-30 days'), 'EMISE', date('now', '-1 day')),
    (3, strftime('FAC-%Y-0003', 'now'), 5, 1, CURRENT_DATE, 'PARTIELLEMENT_PAYEE', date('now', '+30 days')),
    (4, strftime('FAC-%Y-0004', 'now'), 6, 2, CURRENT_DATE, 'PAYEE', date('now', '+30 days'));

INSERT INTO ligne_facture (id_ligne_facture, id_facture, id_produit, quantite, prix_unitaire)
SELECT f.id_facture, f.id_facture, l.id_produit, l.quantite, l.prix_unitaire
FROM facture AS f
JOIN ligne_commande AS l ON l.id_commande = f.id_commande
WHERE f.id_facture BETWEEN 1 AND 4;

INSERT INTO paiement (id_paiement, reference, id_facture, montant, mode_paiement, date_paiement, statut) VALUES
    (1, strftime('PAY-%Y-0001', 'now'), 3, 400, 'MOBILE_MONEY', CURRENT_DATE, 'VALIDE'),
    (2, strftime('PAY-%Y-0002', 'now'), 4, 1000, 'ESPECES', CURRENT_DATE, 'VALIDE'),
    (3, strftime('PAY-%Y-0003', 'now'), 2, 250, 'VIREMENT', date('now', '-15 days'), 'ANNULE');

COMMIT;
