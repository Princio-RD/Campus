-- ============================================================
--  BOUTIQUE DE CAMPUS : schéma SQLite (version corrigée)
--  Sans trigger ni procédure.
--  À charger avec : sqlite3 data/boutique.db < database/schema.sql
--  Rappel : PRAGMA foreign_keys = ON doit aussi être exécuté
--  à chaque connexion PDO (il n'est pas conservé dans le fichier).
-- ============================================================

PRAGMA foreign_keys = ON;

-- ============================================================
-- 1. UTILISATEURS
-- ============================================================

CREATE TABLE IF NOT EXISTS utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    login TEXT NOT NULL UNIQUE
        CHECK (length(trim(login)) > 0),
    mot_de_passe_hash TEXT NOT NULL
        CHECK (length(mot_de_passe_hash) > 0),
    role TEXT NOT NULL
        CHECK (role IN ('UTILISATEUR', 'GESTIONNAIRE')),
    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),
    date_creation DATE NOT NULL DEFAULT CURRENT_DATE
);

-- ============================================================
-- 2. CATALOGUE
-- ============================================================

CREATE TABLE IF NOT EXISTS categorie (
    id_categorie INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
        CHECK (length(trim(libelle)) > 0),
    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS produit (
    id_produit INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE
        CHECK (length(trim(reference)) > 0),
    libelle TEXT NOT NULL
        CHECK (length(trim(libelle)) > 0),
    description TEXT,
    prix INTEGER NOT NULL
        CHECK (prix >= 0),
    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),
    id_categorie INTEGER NOT NULL,

    FOREIGN KEY (id_categorie)
        REFERENCES categorie(id_categorie)
        ON DELETE RESTRICT
);

-- ============================================================
-- 3. STOCK (une seule ligne par produit)
-- ============================================================

CREATE TABLE IF NOT EXISTS stock (
    id_stock INTEGER PRIMARY KEY AUTOINCREMENT,
    id_produit INTEGER NOT NULL UNIQUE,
    quantite INTEGER NOT NULL DEFAULT 0
        CHECK (quantite >= 0),
    seuil_alerte INTEGER NOT NULL DEFAULT 5
        CHECK (seuil_alerte >= 0),
    date_maj DATE NOT NULL DEFAULT CURRENT_DATE,

    FOREIGN KEY (id_produit)
        REFERENCES produit(id_produit)
        ON DELETE RESTRICT
);

-- ============================================================
-- 4. CLIENTS
-- ============================================================

CREATE TABLE IF NOT EXISTS client (
    id_client INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE
        CHECK (length(trim(reference)) > 0),
    nom TEXT NOT NULL
        CHECK (length(trim(nom)) > 0),
    telephone TEXT,
    email TEXT
        CHECK (email IS NULL OR email LIKE '%_@_%._%'),
    adresse TEXT,
    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),
    date_creation DATE NOT NULL DEFAULT CURRENT_DATE
);

-- ============================================================
-- 5. COMMANDES
-- ============================================================

CREATE TABLE IF NOT EXISTS commande (
    id_commande INTEGER PRIMARY KEY AUTOINCREMENT,
    numero TEXT NOT NULL UNIQUE
        CHECK (length(trim(numero)) > 0),
    id_client INTEGER NOT NULL,
    id_utilisateur INTEGER NOT NULL,
    date_commande DATE NOT NULL DEFAULT CURRENT_DATE,
    statut TEXT NOT NULL DEFAULT 'BROUILLON'
        CHECK (statut IN ('BROUILLON', 'VALIDEE', 'ANNULEE')),
    observation TEXT,

    FOREIGN KEY (id_client)
        REFERENCES client(id_client)
        ON DELETE RESTRICT,

    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur)
        ON DELETE RESTRICT,

    -- Sert de clé cible à la clé étrangère composite de la facture :
    -- une facture doit avoir le même client que sa commande.
    UNIQUE (id_commande, id_client)
);

-- ============================================================
-- 6. LIGNES DE COMMANDE
-- ============================================================

CREATE TABLE IF NOT EXISTS ligne_commande (
    id_ligne INTEGER PRIMARY KEY AUTOINCREMENT,
    id_commande INTEGER NOT NULL,
    id_produit INTEGER NOT NULL,
    quantite INTEGER NOT NULL
        CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL
        CHECK (prix_unitaire >= 0),
    date_ligne DATE NOT NULL DEFAULT CURRENT_DATE,

    FOREIGN KEY (id_commande)
        REFERENCES commande(id_commande)
        ON DELETE RESTRICT,

    FOREIGN KEY (id_produit)
        REFERENCES produit(id_produit)
        ON DELETE RESTRICT,

    UNIQUE (id_commande, id_produit)
);

-- ============================================================
-- 7. FACTURES
-- ============================================================

CREATE TABLE IF NOT EXISTS facture (
    id_facture INTEGER PRIMARY KEY AUTOINCREMENT,
    numero TEXT NOT NULL UNIQUE
        CHECK (length(trim(numero)) > 0),
    id_commande INTEGER NOT NULL UNIQUE,
    id_client INTEGER NOT NULL,
    date_facture DATE,
    statut TEXT NOT NULL DEFAULT 'BROUILLON'
        CHECK (statut IN (
            'BROUILLON',
            'EMISE',
            'PARTIELLEMENT_PAYEE',
            'PAYEE'
        )),
    date_echeance DATE,
    observation TEXT,

    -- Une facture émise a une date de facture et une échéance.
    CONSTRAINT ck_facture_emise CHECK (
        statut = 'BROUILLON'
        OR (date_facture IS NOT NULL AND date_echeance IS NOT NULL)
    ),

    -- L'échéance ne peut pas précéder la date de facture.
    CONSTRAINT ck_facture_echeance CHECK (
        date_echeance IS NULL
        OR date_facture IS NULL
        OR date_echeance >= date_facture
    ),

    FOREIGN KEY (id_commande)
        REFERENCES commande(id_commande)
        ON DELETE RESTRICT,

    FOREIGN KEY (id_client)
        REFERENCES client(id_client)
        ON DELETE RESTRICT,

    -- Le client de la facture est obligatoirement celui de la commande.
    FOREIGN KEY (id_commande, id_client)
        REFERENCES commande(id_commande, id_client)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS ligne_facture (
    id_ligne_facture INTEGER PRIMARY KEY AUTOINCREMENT,
    id_facture INTEGER NOT NULL,
    id_produit INTEGER NOT NULL,
    quantite INTEGER NOT NULL
        CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL
        CHECK (prix_unitaire >= 0),

    FOREIGN KEY (id_facture)
        REFERENCES facture(id_facture)
        ON DELETE RESTRICT,

    FOREIGN KEY (id_produit)
        REFERENCES produit(id_produit)
        ON DELETE RESTRICT,

    UNIQUE (id_facture, id_produit)
);

-- ============================================================
-- 8. PAIEMENTS
-- ============================================================

CREATE TABLE IF NOT EXISTS paiement (
    id_paiement INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE
        CHECK (length(trim(reference)) > 0),
    id_facture INTEGER NOT NULL,
    montant INTEGER NOT NULL
        CHECK (montant > 0),
    mode_paiement TEXT NOT NULL
        CHECK (mode_paiement IN (
            'ESPECES',
            'MOBILE_MONEY',
            'VIREMENT',
            'CHEQUE'
        )),
    date_paiement DATE NOT NULL DEFAULT CURRENT_DATE,
    statut TEXT NOT NULL DEFAULT 'VALIDE'
        CHECK (statut IN ('VALIDE', 'ANNULE')),

    FOREIGN KEY (id_facture)
        REFERENCES facture(id_facture)
        ON DELETE RESTRICT
);

-- ============================================================
-- 9. MOUVEMENTS DE STOCK (journal)
-- ============================================================

CREATE TABLE IF NOT EXISTS mouvement_stock (
    id_mouvement INTEGER PRIMARY KEY AUTOINCREMENT,
    id_produit INTEGER NOT NULL,
    type_mouvement TEXT NOT NULL
        CHECK (type_mouvement IN ('ENTREE', 'SORTIE', 'AJUSTEMENT')),
    variation INTEGER NOT NULL,
    motif TEXT NOT NULL
        CHECK (length(trim(motif)) > 0),
    reference_document TEXT,
    date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- ENTREE : variation positive, SORTIE : négative, AJUSTEMENT : non nulle.
    CONSTRAINT ck_mouvement_signe CHECK (
        (type_mouvement = 'ENTREE' AND variation > 0)
        OR (type_mouvement = 'SORTIE' AND variation < 0)
        OR (type_mouvement = 'AJUSTEMENT' AND variation <> 0)
    ),

    FOREIGN KEY (id_produit)
        REFERENCES produit(id_produit)
        ON DELETE RESTRICT
);

-- ============================================================
-- 10. INDEX (SQLite n'indexe pas les clés étrangères tout seul)
-- ============================================================

CREATE INDEX IF NOT EXISTS idx_produit_categorie
    ON produit(id_categorie);

CREATE INDEX IF NOT EXISTS idx_commande_client
    ON commande(id_client);
CREATE INDEX IF NOT EXISTS idx_commande_utilisateur
    ON commande(id_utilisateur);
CREATE INDEX IF NOT EXISTS idx_commande_statut_date
    ON commande(statut, date_commande);

CREATE INDEX IF NOT EXISTS idx_ligne_commande_produit
    ON ligne_commande(id_produit);

CREATE INDEX IF NOT EXISTS idx_facture_client
    ON facture(id_client);
CREATE INDEX IF NOT EXISTS idx_facture_statut_echeance
    ON facture(statut, date_echeance);

CREATE INDEX IF NOT EXISTS idx_ligne_facture_produit
    ON ligne_facture(id_produit);

CREATE INDEX IF NOT EXISTS idx_paiement_facture_statut
    ON paiement(id_facture, statut);

CREATE INDEX IF NOT EXISTS idx_mouvement_produit_date
    ON mouvement_stock(id_produit, date_mouvement);
