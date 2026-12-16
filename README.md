# Cahier des charges : application de gestion

**ITUniversity · Décembre 2026 · Travail en binôme**

**Équipe** — Princio et Iavo

**Statut** — Version de travail soumise à validation

## 1. Contexte et objectif

Une petite structure souhaite une application web pour gérer ses clients, ses produits ou services et ses commandes. Le cadre est volontairement général : le binôme choisit un contexte concret (gargote, papeterie, clinique vétérinaire, taxi-brousse) et adapte les noms et les libellés.

Ce document fixe l'essentiel. Les détails sont à rechercher, à décider et à justifier par le binôme.

### Contexte retenu

Le binôme a retenu une boutique de campus. L'employé enregistre les clients et saisit leurs commandes. Le gestionnaire supervise le catalogue, le stock, les factures et les encaissements.

## 2. Organisation et consignes

- Le travail se fait en binôme : les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
- Répondre à chaque piste en 3 à 5 lignes, avec au moins une source fiable.
- Justifier chaque choix technique (outil, méthode, bibliothèque).
- Appuyer toute valeur chiffrée (taille, contraste, durée) sur une source citée.
- Signaler clairement les points laissés ouverts ou non résolus.

### Répartition du travail

Princio prend en charge le socle, les comptes, le catalogue, le stock et le tableau de bord. Iavo prend en charge les clients, les commandes, les factures et les paiements.

## 3. Rôles

- Visiteur : personne non connectée.
- Utilisateur : employé qui saisit les commandes.
- Gestionnaire : responsable de l'activité.
- Administrateur : responsable des comptes et des droits.

À définir : les droits précis de chaque rôle, sous forme de tableau.

### Droits par écran — Boutique de Campus

| Écran | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| --- | --- | --- | --- | --- |
| Connexion | Ouvre le formulaire | Accède à l’application | Accède à l’application | Rôle à valider |
| Profil | Accès refusé | Gère son profil | Gère son profil | Rôle à valider |
| Comptes | Accès refusé | Accès refusé | Crée et gère les comptes | Rôle à valider |
| Catalogue et stock | Accès refusé | Consulte | Consulte et modifie | Rôle à valider |
| Clients | Accès refusé | Consulte, crée et modifie | Consulte, crée, modifie, désactive et réactive. Supprime les clients sans commande ni facture. | Rôle à valider |
| Commandes | Accès refusé | Gère ses commandes selon leur statut | Gère toutes les commandes selon leur statut | Rôle à valider |
| Factures | Accès refusé | Consulte les factures de ses commandes | Consulte, génère, émet et supprime les brouillons | Rôle à valider |
| Paiements | Accès refusé | Accès refusé | Enregistre, consulte et annule | Rôle à valider |
| Tableau de bord | Accès refusé | Consulte ses indicateurs | Consulte les indicateurs globaux | Rôle à valider |

Cette répartition reprend le plan de travail du binôme dans `TODO.md`.

- Le PDF prévoit quatre rôles. Le schéma fourni autorise `UTILISATEUR` et `GESTIONNAIRE`, et le plan du binôme confie provisoirement la gestion des comptes au gestionnaire. Les droits du rôle administrateur restent à valider.

## 4. Fonctionnalités attendues

| Besoin | Fonctionnalités attendues | Pistes de recherche |
| --- | --- | --- |
| Authentification | Inscription, connexion, déconnexion, réinitialisation du mot de passe | Comment stocker un mot de passe en sécurité ? Session ou jeton : quelle différence ? |
| Autorisation | Quatre rôles, pages et actions réservées selon le rôle | Authentification et autorisation : quelle différence ? Où vérifier les droits ? |
| Navigation | Menu, une adresse par écran, page introuvable | Que désigne une route ? Comment traiter une adresse inexistante ? |
| Liste | Listes des clients, produits et commandes avec pagination, tri, recherche et filtres | Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? |
| Détail | Fiche détaillée d'un élément avec ses données liées | En quoi consiste le problème N+1 ? Comment réagir à un identifiant inexistant ? |
| Formulaire | Création et modification avec validation | Où valider les données ? Comment éviter le double envoi ? |
| Suppression | Suppression avec confirmation | Suppression logique ou définitive ? Que devient une donnée liée ? |
| Tableau de bord | Quelques indicateurs clés et un graphique | Quels indicateurs pour ce métier ? Quel graphique pour quelle donnée ? |
| Profil et paramètres | Modification du profil et du mot de passe | Quelles modifications demandent une vérification supplémentaire ? |
| Retour utilisateur | Messages de succès et d'erreur, chargement, état vide | Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? |

### Authentification à valider

Le PDF prévoit l’inscription et le mot de passe oublié par e-mail. La table `utilisateur` ne comporte pas d’adresse e-mail. Le plan propose la création des comptes et la réinitialisation du mot de passe par le gestionnaire. L’adaptation du scénario de démonstration reste à valider.

## 5. Données

Entités à prévoir : User, Customer, Category, Product, Order, OrderLine. Une entité AuditLog (journal des actions) est possible en niveau avancé.

Un client passe plusieurs commandes ; une commande contient plusieurs lignes ; chaque ligne concerne un produit.

À produire : les attributs, les types, les clés, les contraintes et un schéma du modèle de données.

### Modèle de données de la Boutique de Campus

Le schéma SQL fourni dans `scripts/init.sql.sql` définit les attributs, les types, les clés et les contraintes. Chaque commande référence un client et un compte utilisateur. Ses lignes référencent les produits et conservent le prix unitaire de la commande. Une commande validée peut donner lieu à une facture qui reprend ses lignes. Une facture peut recevoir plusieurs paiements. Les mouvements retracent les entrées et sorties de stock par produit.

## 6. Design d'interface

| Besoin de design | Pistes de recherche |
| --- | --- |
| Comprendre l'utilisateur | Que désigne un persona ? Que désigne un parcours utilisateur ? |
| Structurer l'information | Comment organiser un menu ? Que montre un tri par cartes ? |
| Identité visuelle | Que contient une charte graphique ? |
| Mise en forme | Grille, échelle d'espacement, hiérarchie typographique : quelles pratiques courantes ? |
| Couleur et accessibilité | Quel contraste minimal recommandé ? Quelle taille pour une zone tactile ? |
| Composants cohérents | Que désigne un design system ? |
| Retour visuel et états | Quels états faut-il dessiner pour un composant ? |
| Prototyper et tester | Quels outils de maquette existent ? Comment mener un test avec peu d'utilisateurs ? |

## 7. Niveaux de réalisation

- Niveau 1, socle : inscription, connexion, rôles, gestion des clients (liste, détail, formulaire, suppression).
- Niveau 2, complet : produits et commandes, tri, recherche, filtres, tableau de bord, profil.
- Niveau 3, avancé : mot de passe oublié par e-mail, historique, corbeille, journal des actions.

### Niveau avancé à confirmer

Le journal des actions est prévu dans un fichier dans le plan de travail. Le niveau avancé visé et les modalités de l’historique et de la corbeille restent à confirmer.

## 8. Livrables

- Dépôt Git avec un README
- Script SQL du schéma et jeu de données de démonstration
- Maquettes de l'interface
- Application fonctionnelle
- Note de recherche : une réponse courte par piste, avec les sources consultées

Démonstration attendue : s'inscrire, créer un client et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation, consulter le tableau de bord.

### Suivi des livrables

- [x] Dépôt Git et README.
- [ ] Script SQL du schéma et jeu de données complet. Le schéma et le jeu Iavo sont présents. Le chargement complet dépend du jeu Princio.
- [ ] Maquettes de l’interface avec les états de chargement, d’erreur et de liste vide.
- [ ] Application fonctionnelle et démonstration en binôme.
- [ ] Note de recherche distincte avec une réponse de 3 à 5 lignes par piste, une source fiable par réponse, les justifications techniques et les sources des valeurs chiffrées.

### Avancement d’Iavo

| Étape | État | Commit |
| --- | --- | --- |
| 0 — Préparation | Terminée · 3 tâches sur 3 | `fa202b2` |
| 4 — Clients | Terminée · 6 tâches sur 6 | `8c7a887` |
| 5 — Commandes | Prochaine étape | |

## Installation et lancement local

Prérequis : PHP avec `pdo_sqlite`, Composer et le client `sqlite3` pour charger les données manuellement.

Depuis la racine du dépôt, sous PowerShell :

```powershell
composer install
Copy-Item app/config/config_sample.php app/config/config.php
composer start
```

Ouvrir `http://localhost:8000`.

### Jeu de données Iavo

Sur une base de démonstration neuve, charger le schéma, puis le jeu de test de Princio, puis celui d'Iavo. Sur cette branche le schéma fourni est dans `scripts/init.sql.sql`. Une fois le socle de Princio intégré, le chargement pourra passer par `php database/init.php`. Pour le chargement manuel, après avoir récupéré `database/seed_princio.sql` :

```powershell
New-Item -ItemType Directory -Force data | Out-Null
sqlite3 -bail data/boutique.db ".read scripts/init.sql.sql" ".read database/seed_princio.sql" ".read database/seed_iavo.sql"
```

Le jeu Iavo utilise les comptes 2 et 3 et les produits 1 et 2 de Princio. Le produit 1 doit avoir au moins quatre unités disponibles pour les commandes validées du jeu de test.

### Connexion locale Iavo

Dans PowerShell, copier le script local et démarrer le serveur sur la boucle locale :

```powershell
Copy-Item scripts/dev_login.example.php public/dev_login.php
$env:CAMPUS_DEV_LOGIN = '1'
php -S 127.0.0.1:8000 -t public
```

Ouvrir `http://127.0.0.1:8000/dev_login.php?compte=vendeur1` pour créer la session locale. Les comptes `vendeur2` et `gestionnaire` sont également disponibles. Utiliser la même adresse `127.0.0.1` pour les pages de l'application afin de partager le cookie de session.

### Branche et commits

Le travail d'Iavo est sur la branche `Iavo`. Faire un commit par étape terminée et vérifiée, par exemple `feat: préparer les données de démonstration Iavo` pour l'étape 0.

## Liste de tâches d’Iavo

Les tâches ci-dessous reprennent les lignes attribuées à Iavo dans `TODO.md`. Les cases suivent l’avancement indiqué dans ce fichier. Chaque étape fait l’objet d’un commit distinct.

### Étape 0 — Préparation

- [x] `seed_iavo.sql` : clients, commandes de chaque statut avec lignes, factures de chaque statut avec lignes, paiements valides et annulés
- [x] `Numero::next()` pour les numéros automatiques (RG48, RG59, RG66)
- [x] `dev_login.php` local, `.gitignore`, `README.md` (installation, lancement, branches, commits)

### Étape 4 — Clients

- [x] Table `client` : tester des insertions invalides (référence en double, nom vide) (RG30)
- [x] Liste des clients (`/clients`) : tri, recherche (nom, référence, téléphone, e-mail), filtre actif, pagination, message « liste vide » (B4)
- [x] Détail d'un client : infos, commandes liées, factures liées, total facturé et solde dû, retour vers la liste (B5)
- [x] Création et modification : référence automatique, nom obligatoire, e-mail et téléphone vérifiés, `date_creation` (RG30, RG31, RG33, B6)
- [x] Désactivation et réactivation avec confirmation ; suppression définitive seulement sans commande ni facture (RG32, B7)
- [x] Droits : création et modification pour l'UTILISATEUR, désactivation pour le GESTIONNAIRE (RG34)

### Étape 5 — Commandes

- [ ] Tables `commande` et `ligne_commande` : tester des insertions invalides (quantité 0, produit en double, statut inconnu) (RG35, RG37)
- [ ] Liste des commandes (`/commandes`) : numéro, client, utilisateur, date, statut, total calculé en une requête (`JOIN` et `SUM`, sans N+1) ; tri, recherche, filtres statut, client, date, utilisateur ; pagination ; l'UTILISATEUR ne voit que les siennes (RG46)
- [ ] Création d'un brouillon : client actif, date du jour par défaut, observation, numéro automatique, utilisateur pris dans la session (RG35, RG36, RG48)
- [ ] Détail d'une commande : infos, client, lignes avec sous-totaux, total, facture liée, mouvements de stock générés, actions selon le statut et le rôle ; 404 si inexistante, 403 si elle appartient à un autre (RG46, B5)
- [ ] Lignes en brouillon : ajouter (produit actif, stock affiché), modifier la quantité, retirer ; prix copié, produit en double additionné (RG37 à RG40)
- [ ] Validation : au moins une ligne, stock suffisant, puis transaction (statut, stock diminué, mouvement `SORTIE`) (RG41, RG42)
- [ ] Annulation avec confirmation ; remise en stock une seule fois ; refus si une facture émise existe (RG43, RG44)
- [ ] Suppression d'un brouillon avec confirmation : lignes puis commande dans une transaction (RG47, B7)
- [ ] Test du stock : deux validations sur la dernière unité, la seconde doit être refusée

### Étape 6 — Factures

- [ ] Tables `facture` et `ligne_facture` : tester des insertions invalides (deux factures pour une commande, statut inconnu) (RG49, RG50)
- [ ] Générer une facture depuis une commande `VALIDEE` (GESTIONNAIRE) : facture `BROUILLON` et copie des lignes dans une transaction (RG49 à RG51, RG59)
- [ ] Liste des factures (`/factures`) : numéro, client, commande, date, échéance, statut, total, payé, reste ; filtres statut, client, période, « échues » ; tri ; pagination
- [ ] Détail d'une facture : lignes, totaux, paiements liés, liens vers la commande et le client, actions (émettre, payer), version imprimable (B5)
- [ ] Émission : `date_facture`, `date_echeance` ≥ `date_facture`, lignes verrouillées (RG52, RG53)
- [ ] Indicateur « échue » en texte et icône (RG56)
- [ ] Suppression d'un brouillon avec confirmation : lignes puis facture (RG57, B7)
- [ ] Droits : l'UTILISATEUR lit seulement les factures de ses commandes (RG58)

### Étape 7 — Paiements

- [ ] Table `paiement` : tester des insertions invalides (montant 0, mode inconnu, référence en double) (RG60)
- [ ] Enregistrer un paiement (GESTIONNAIRE) : facture `EMISE` ou `PARTIELLEMENT_PAYEE`, montant ≤ reste, mode, date non future, référence automatique ; recalcul du statut de la facture dans la même transaction (RG61 à RG63, RG55, RG66)
- [ ] Liste des paiements (`/paiements`) : filtres mode, statut, période, facture ; tri ; pagination ; total affiché égal à la somme des lignes
- [ ] Détail d'un paiement : facture, client, montant, mode, statut (B5)
- [ ] Annulation d'un paiement avec confirmation et recalcul du statut de la facture (RG64, B7)
- [ ] Test : trois paiements partiels mènent à `PARTIELLEMENT_PAYEE` puis `PAYEE` ; l'annulation du dernier ramène à `PARTIELLEMENT_PAYEE`
- [ ] Droits : tout le module est réservé au GESTIONNAIRE (RG65)

### Étape 9 — Intégration

- [ ] Retirer `dev_login.php` : tout passe par le vrai `/login`

La validation du contrat, les tests de bout en bout et la préparation de la démonstration se font en binôme. Voir l’étape d’intégration dans `TODO.md`.
