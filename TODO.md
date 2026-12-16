# TODO — Boutique de Campus (version 2)

**Stack** : FlightPHP (PHP) + SQLite (via PDO)
**Équipe** : Princio · Iavo
**Cadre imposé** : la base SQLite fournie (non modifiable) et le cours « Les besoins fondamentaux d'une application » (10 besoins, notés **B1 à B10** dans ce document).

---

## 0. Ce que la base impose

La base contient 11 tables : `utilisateur`, `categorie`, `produit`, `stock`, `client`, `commande`, `ligne_commande`, `facture`, `ligne_facture`, `paiement`, `mouvement_stock`. Le fichier est copié tel quel dans `database/schema.sql` et **personne ne le modifie** (ni table, ni colonne, ni index, ni vue).

Conséquences à connaître avant de coder :

1. **Rien à ajouter dans la base.** Les tentatives de connexion, le journal des actions et les préférences sont stockés hors base (fichier ou cookie).
2. **Toutes les clés étrangères sont en `ON DELETE RESTRICT`** : pas de cascade. Pour supprimer une commande ou une facture en brouillon, on supprime d'abord ses lignes. Sinon on **désactive** (colonne `actif`) ou on **annule** (colonne `statut`).
3. **Aucun total n'est stocké** : total de commande, de facture, montant payé et reste à payer sont calculés.
4. **Les colonnes de date n'ont pas de valeur par défaut** (sauf `mouvement_stock.date_mouvement`) : le code renseigne `date_creation`, `date_maj`, `date_commande`, `date_ligne`, `date_facture`, `date_paiement` au format `AAAA-MM-JJ`.
5. **`PRAGMA foreign_keys = ON`** doit être exécuté à chaque connexion PDO.
6. **`utilisateur` n'a pas d'e-mail** : pas de vérification d'e-mail, pas de « mot de passe oublié » par e-mail. Voir B1.
7. **Un client n'est pas un compte** : une commande est saisie par un utilisateur (`id_utilisateur`) pour un client (`id_client`).
8. **À vérifier dès le premier lancement** : dans `ligne_commande`, la colonne `date_ligne` est déclarée après la contrainte `UNIQUE`. Exécute le script tel quel. S'il est refusé par ta version de SQLite, signale-le à l'enseignant au lieu de modifier le fichier.

---

## 1. Principe de répartition (pour rester indépendants)

- **Le schéma et les règles de gestion de ce document sont le contrat commun.** Chacun code contre les tables, pas contre le code de l'autre.
- **Chacun a ses propres fichiers** (controllers, models, views, routes, menu) → aucun conflit Git.
- **Aucun appel entre les modèles de l'un et de l'autre.** Si Iavo a besoin du libellé d'un produit, il fait un `JOIN` SQL.
- **Chacun a son jeu de test** (`seed_princio.sql` et `seed_iavo.sql`) avec des identifiants fixes (voir plus bas).
- **Branches Git** : `feature/princio-*` et `feature/iavo-*`, merge dans `main` par pull request.

| | Princio | Iavo |
|---|---|---|
| **Domaine** | Socle, comptes, connexion, profil, catalogue, stock, tableau de bord | Clients, commandes, factures, paiements |
| **Besoins du cours** | B1, B2, B3, B8, B9 + base de B10 | Application de B4 à B7 et B10 sur ses écrans |
| **Tables écrites** | `utilisateur`, `categorie`, `produit`, `stock`, `mouvement_stock` | `client`, `commande`, `ligne_commande`, `facture`, `ligne_facture`, `paiement` (+ `stock` et `mouvement_stock` lors des validations et annulations de commande) |
| **Routes** | `/login` `/logout` `/profil` `/utilisateurs` `/categories` `/produits` `/stock` `/tableau-de-bord` | `/clients` `/commandes` `/factures` `/paiements` |
| **Fichier de routes** | `app/routes/princio.php` | `app/routes/iavo.php` |
| **Menu** | `app/views/menu/princio.php` | `app/views/menu/iavo.php` |

### Rôles : qui peut faire quoi

Deux rôles : **UTILISATEUR** (employé qui saisit les commandes) et **GESTIONNAIRE**.

| Module | Visiteur | UTILISATEUR | GESTIONNAIRE |
|---|---|---|---|
| `/login` | ✅ | redirigé | redirigé |
| `/profil` (son propre compte) | ❌ | ✅ | ✅ |
| Comptes (`/utilisateurs`) | ❌ | ❌ | ✅ |
| Catalogue (catégories, produits) | ❌ | lecture | écriture |
| Stock et mouvements | ❌ | lecture | écriture |
| Clients | ❌ | lecture, création, modification | tout, dont désactivation |
| Commandes | ❌ | **les siennes** : créer, modifier le brouillon, valider, annuler | toutes |
| Factures | ❌ | lecture des factures de ses commandes | génération, émission, suppression d'un brouillon, lecture de toutes |
| Paiements | ❌ | ❌ | tout |
| Tableau de bord | ❌ | limité à ses commandes | complet |

### Contrat entre Princio et Iavo

1. **Session** : `$_SESSION['user'] = ['id' => int, 'login' => string, 'role' => 'UTILISATEUR' ou 'GESTIONNAIRE']`.
2. **Helper** `app/config/Auth.php` : `Auth::user()`, `Auth::requireLogin()`, `Auth::requireRole('GESTIONNAIRE')`.
3. **Kit commun** (écrit par Princio en étape 0, utilisé par les deux) : `Db::pdo()`, `View::render()`, `e()` (échappement HTML), `Flash::success()` et `Flash::error()`, `Paginator::paginate($total, $page, $parPage)` avec la vue partielle de pagination, `Csrf::field()` et `Csrf::check()`, `Errors::fromPdo($exception)` (message lisible), `Logger::action($texte)` (écrit dans `logs/actions.log`).
4. **Numéros automatiques** : `Numero::next('commande')`, `'facture'`, `'paiement'`, `'client'`, écrit par Iavo (formats `CMD-AAAA-0001`, `FAC-AAAA-0001`, `PAY-AAAA-0001`, `CLI-0001`). La référence d'un produit est saisie par le gestionnaire.
5. **Stock lors d'une commande** : Iavo écrit directement dans `stock` et `mouvement_stock` (SQL), en suivant les règles RG20 à RG26. Il n'appelle pas le code de Princio.
6. **Formules communes** (écrites dans les deux codes, comparées en étape 9) : total commande = Σ (quantité × prix unitaire) des lignes ; total facture = Σ des lignes de facture ; payé = Σ des paiements `VALIDE` ; reste = total − payé.
7. **Adresses** : `/ressource`, `/ressource/nouveau`, `/ressource/@id`, `/ressource/@id/modifier`. Les filtres, le tri et la page sont dans l'adresse (`?q=&tri=&page=`).
8. **Menus** : le layout inclut les deux fichiers de menu, chacun édite le sien et affiche seulement les liens permis au rôle.
9. En attendant la connexion de Princio, Iavo utilise `dev_login.php` (local, dans `.gitignore`) qui remplit la session.

### Jeu de test : identifiants fixes

Ordre de chargement : `schema.sql`, puis `seed_princio.sql`, puis `seed_iavo.sql`. Mot de passe de tous les comptes de test : `Test1234!` (haché avec `password_hash`).

| Table | Identifiants fixes |
|---|---|
| `utilisateur` | 1 `gestionnaire` (GESTIONNAIRE) · 2 `vendeur1` et 3 `vendeur2` (UTILISATEUR) · 4 `ancien` (UTILISATEUR, inactif) |
| `categorie` | 1 Fournitures · 2 Manuels · 3 Polycopiés · 4 Divers (inactive) |
| `produit` | 1 à 8 ; le 8 est inactif ; chaque produit a une ligne `stock` ; le produit 3 est sous son seuil, le produit 5 est à 0 |

---

## 2. Règles de gestion

> **(schéma)** = déjà imposée par la base.
> **(code)** = à faire respecter par l'application.
> **(à valider)** = proposée à partir du contexte, à confirmer avec l'enseignant.

### Comptes et accès (Princio)

| Code | Règle |
|---|---|
| RG01 | Le `login` est unique. Le mot de passe est stocké **haché** (`password_hash`), jamais en clair. **(schéma + code)** |
| RG02 | Le rôle est `UTILISATEUR` ou `GESTIONNAIRE`. **(schéma)** |
| RG03 | Un compte inactif (`actif = 0`) ne peut pas se connecter. On désactive un compte, on ne le supprime pas. **(schéma + code)** |
| RG04 | `date_creation` est renseignée par l'application à la création du compte. **(code)** |
| RG05 | Le message d'échec de connexion est **le même** que le login existe ou non. **(code)** |
| RG06 | Après 5 échecs de connexion, le login est bloqué 15 minutes. Le compteur est stocké hors base. **(à valider)** |
| RG07 | La session expire après 30 minutes d'inactivité. L'identifiant de session est régénéré à la connexion. **(à valider)** |
| RG08 | Toute page, sauf `/login`, exige d'être connecté. Un rôle insuffisant donne une erreur **403**. **(code)** |
| RG09 | Le rôle n'est jamais lu depuis une donnée envoyée par le navigateur : il vient de la session côté serveur. **(code)** |
| RG10 | Changer son mot de passe exige l'ancien. Le rôle n'est pas modifiable depuis le profil. **(code)** |
| RG11 | Il n'y a pas d'inscription libre : les comptes sont créés par le GESTIONNAIRE, qui peut aussi réinitialiser un mot de passe. **(à valider : la base n'a pas d'e-mail)** |
| RG12 | Un compte ayant des commandes ne peut pas être supprimé. Le dernier GESTIONNAIRE actif ne peut pas être désactivé. **(schéma + code)** |

### Catalogue (Princio)

| Code | Règle |
|---|---|
| RG13 | Le libellé d'une **catégorie** est unique et obligatoire. **(schéma)** |
| RG14 | Une catégorie inactive n'est plus proposée pour un nouveau produit. Une catégorie qui contient des produits ne peut pas être supprimée. **(schéma : `RESTRICT`)** |
| RG15 | Un **produit** a une référence unique et obligatoire, un libellé obligatoire, un prix entier ≥ 0 et une catégorie existante. La description est facultative. **(schéma)** |
| RG16 | Un produit inactif ne peut plus être ajouté à une commande, mais reste visible dans l'historique. **(code)** |
| RG17 | Un produit n'est **jamais supprimé définitivement** (stock, mouvements et lignes le référencent) : on le désactive. **(schéma : `RESTRICT`)** |
| RG18 | Modifier le prix d'un produit ne change pas les lignes de commande et de facture existantes. **(code)** |
| RG19 | **Droits** : lecture pour l'UTILISATEUR et le GESTIONNAIRE, écriture réservée au GESTIONNAIRE. **(code)** |

### Stock et mouvements (Princio)

| Code | Règle |
|---|---|
| RG20 | Chaque produit a **exactement une** ligne de stock (`id_produit` unique). Elle est créée avec le produit, dans la même transaction, avec quantité 0 et seuil 5. **(schéma + code)** |
| RG21 | La quantité et le seuil d'alerte sont des entiers ≥ 0. **(schéma)** |
| RG22 | Toute variation de stock crée un **mouvement** dans la même transaction. Le type est `ENTREE`, `SORTIE` ou `AJUSTEMENT` et le motif est obligatoire. **(schéma + code)** |
| RG23 | La variation est > 0 pour une `ENTREE`, < 0 pour une `SORTIE`, ≠ 0 pour un `AJUSTEMENT`. **(à valider : la base impose seulement `NOT NULL`)** |
| RG24 | Une sortie ou un ajustement ne peut pas rendre la quantité négative : l'opération est refusée avec un message clair. **(schéma + code)** |
| RG25 | La quantité en stock est égale à la somme des variations des mouvements du produit. **(à valider, vérifié par un script)** |
| RG26 | `date_maj` est mise à jour à chaque variation. **(code)** |
| RG27 | Un produit est **en alerte** quand sa quantité est ≤ son seuil d'alerte. **(code)** |
| RG28 | Un mouvement n'est jamais modifié ni supprimé. Une erreur se corrige par un `AJUSTEMENT`. **(à valider)** |
| RG29 | Entrées, ajustements et seuils : GESTIONNAIRE seulement. L'UTILISATEUR consulte. **(code)** |

### Clients (Iavo)

| Code | Règle |
|---|---|
| RG30 | Un **client** a une référence unique et un nom obligatoires. Téléphone, e-mail et adresse sont facultatifs. **(schéma)** |
| RG31 | Si l'e-mail ou le téléphone est renseigné, son format est vérifié. **(code)** |
| RG32 | Un client inactif n'est plus proposé pour une nouvelle commande. Un client qui a des commandes ou des factures ne peut pas être supprimé : on le désactive. **(schéma + code)** |
| RG33 | `date_creation` est renseignée par l'application. **(code)** |
| RG34 | L'UTILISATEUR peut créer et modifier un client. La désactivation et la suppression sont réservées au GESTIONNAIRE. **(à valider)** |

### Commandes (Iavo)

| Code | Règle |
|---|---|
| RG35 | Une **commande** a un numéro unique, un client existant et actif, un utilisateur, une date et un statut `BROUILLON`, `VALIDEE` ou `ANNULEE` (par défaut `BROUILLON`). **(schéma + code)** |
| RG36 | `id_utilisateur` est l'utilisateur connecté (session), jamais une valeur envoyée par un formulaire. **(code)** |
| RG37 | Une **ligne** a une quantité entière > 0, un prix unitaire ≥ 0 et une date. Un produit n'apparaît qu'**une fois** par commande : ajouter le même produit additionne les quantités. **(schéma + code)** |
| RG38 | Le prix unitaire de la ligne est **copié** du produit au moment de l'ajout et reste figé. **(code)** |
| RG39 | Un produit inactif ne peut pas être ajouté. **(code)** |
| RG40 | Les lignes ne sont modifiables que si la commande est `BROUILLON`. Une commande `VALIDEE` ou `ANNULEE` est en lecture seule. **(code)** |
| RG41 | Une commande doit avoir **au moins une ligne** pour être validée. **(code)** |
| RG42 | À la **validation**, chaque ligne exige un stock suffisant, sinon toute la validation est refusée avec un message qui nomme le produit. Si tout est bon, dans **une transaction** : statut `VALIDEE`, stock diminué, mouvement `SORTIE` (motif « Commande », référence = numéro). **(à valider : décrément à la validation et non au brouillon)** |
| RG43 | Transitions autorisées : `BROUILLON → VALIDEE`, `BROUILLON → ANNULEE`, `VALIDEE → ANNULEE`. `ANNULEE` est définitif. **(à valider)** |
| RG44 | Annuler une commande `VALIDEE` remet le stock (mouvement `ENTREE`), une seule fois. L'annulation est refusée si une facture émise ou payée existe ; si la facture est en brouillon, elle doit être supprimée avant. **(à valider)** |
| RG45 | Le **total** d'une commande est calculé : Σ (quantité × prix unitaire). Il n'est pas stocké. **(code)** |
| RG46 | L'UTILISATEUR ne voit et ne modifie que **ses** commandes. Le GESTIONNAIRE voit toutes les commandes. Ouvrir la commande d'un autre par son identifiant donne une erreur 403. **(code)** |
| RG47 | Une commande `BROUILLON` peut être supprimée, avec confirmation : ses lignes d'abord, puis la commande, dans une transaction. Une commande `VALIDEE` ou `ANNULEE` ne se supprime pas. **(schéma + code)** |
| RG48 | Le numéro est généré automatiquement (`CMD-AAAA-0001`) et reste unique. **(à valider pour le format)** |

### Factures (Iavo)

| Code | Règle |
|---|---|
| RG49 | Une commande a **au plus une facture**, et seule une commande `VALIDEE` peut être facturée. **(schéma + code)** |
| RG50 | Une **facture** a un numéro unique, une commande, le client **de cette commande** et un statut `BROUILLON`, `EMISE`, `PARTIELLEMENT_PAYEE` ou `PAYEE` (par défaut `BROUILLON`). **(schéma + code)** |
| RG51 | Les lignes de facture sont **copiées** des lignes de la commande (produit, quantité, prix figés). Un produit n'apparaît qu'une fois par facture. **(schéma + code)** |
| RG52 | Une facture `BROUILLON` permet de modifier l'échéance et l'observation. Ses lignes ne se modifient pas à la main. **(à valider)** |
| RG53 | À l'**émission** (`BROUILLON → EMISE`), `date_facture` est renseignée et `date_echeance` est ≥ `date_facture`. Après l'émission, plus aucune modification des lignes. **(code)** |
| RG54 | Total facture = Σ des lignes. Payé = Σ des paiements `VALIDE`. Reste = total − payé. **(code)** |
| RG55 | Le statut est recalculé à chaque paiement ou annulation de paiement : `EMISE` si payé = 0, `PARTIELLEMENT_PAYEE` si 0 < payé < total, `PAYEE` si payé ≥ total. **(code)** |
| RG56 | Une facture est **échue** si son échéance est passée et son statut n'est pas `PAYEE`. **(code)** |
| RG57 | Seule une facture `BROUILLON` peut être supprimée (lignes d'abord). Une facture émise ne se supprime jamais. **(schéma + code)** |
| RG58 | Génération, émission et suppression d'un brouillon : GESTIONNAIRE. L'UTILISATEUR lit les factures de ses commandes. **(à valider)** |
| RG59 | Le numéro est généré automatiquement (`FAC-AAAA-0001`). **(à valider pour le format)** |

### Paiements (Iavo)

| Code | Règle |
|---|---|
| RG60 | Un **paiement** a une référence unique, une facture existante, un montant entier > 0, un mode (`ESPECES`, `MOBILE_MONEY`, `VIREMENT`, `CHEQUE`), une date et un statut `VALIDE` ou `ANNULE` (par défaut `VALIDE`). **(schéma)** |
| RG61 | On ne paie qu'une facture `EMISE` ou `PARTIELLEMENT_PAYEE`. **(code)** |
| RG62 | Le montant ne peut pas dépasser le reste à payer. **(à valider)** |
| RG63 | La date de paiement ne peut pas être dans le futur. **(à valider)** |
| RG64 | Un paiement n'est jamais modifié ni supprimé : on l'**annule** (`ANNULE`), avec confirmation, et le statut de la facture est recalculé dans la même transaction. **(code)** |
| RG65 | Les paiements sont réservés au GESTIONNAIRE. **(à valider)** |
| RG66 | La référence est générée automatiquement (`PAY-AAAA-0001`). **(à valider pour le format)** |

### Tableau de bord (Princio)

| Code | Règle |
|---|---|
| RG67 | Définitions : **chiffre d'affaires** = Σ totaux des factures non `BROUILLON` de la période ; **encaissé** = Σ paiements `VALIDE` de la période ; **impayés** = Σ des restes des factures non `PAYEE` ; **commandes** = commandes `VALIDEE` de la période ; **alertes** = produits en alerte (RG27) et factures échues (RG56). **(à valider)** |
| RG68 | Chaque chiffre affiche sa **période** et la **date de calcul**. **(code)** |
| RG69 | L'UTILISATEUR ne voit que les chiffres de ses propres commandes. **(à valider)** |

---

## 3. Étape 0 — Socle et jeux de test (en parallèle)

La colonne « Réalisé par » est pré-remplie avec la personne prévue, à corriger si ça change.

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Squelette FlightPHP : `composer require mikecao/flight`, `public/index.php`, `.htaccess`, chargement de `routes/princio.php` et `routes/iavo.php` | [ ] | … | Princio |
| `database/schema.sql` (copie exacte du fichier fourni), `database/init.php` qui crée `data/boutique.db` (schéma puis jeux de test) | [ ] | … | Princio |
| `Db.php` : PDO SQLite, `PRAGMA foreign_keys = ON`, erreurs en exceptions | [ ] | … | Princio |
| Kit commun : `View`, `e()`, `Flash`, `Paginator`, `Csrf`, `Errors::fromPdo`, `Logger` (B3, B4, B6, B10) | [ ] | … | Princio |
| Layout commun, menus par rôle, fil d'Ariane, pages **403** et **404** (B3) | [ ] | … | Princio |
| Configuration hors du code (`config.local.php` dans `.gitignore`) : aucun secret dans le dépôt (B1) | [ ] | … | Princio |
| `seed_princio.sql` : 4 comptes, 4 catégories, 8 produits avec stock et mouvements, selon les identifiants fixes | [ ] | … | Princio |
| `seed_iavo.sql` : clients, commandes de chaque statut avec lignes, factures de chaque statut avec lignes, paiements valides et annulés | [x] | 2026-12-08 | Iavo |
| `Numero::next()` pour les numéros automatiques (RG48, RG59, RG66) | [x] | 2026-12-08 | Iavo |
| `dev_login.php` local, `.gitignore`, `README.md` (installation, lancement, branches, commits) | [x] | 2026-12-08 | Iavo |
| Valider ensemble les règles *(à valider)* et le contrat de la section 1 | [ ] | … | Les deux |

---

## 4. Étape 1 — Authentification, autorisation, comptes et profil (Princio) — B1, B2, B9

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Page `/login` : formulaire, `password_verify`, message d'échec identique, refus des comptes inactifs (RG01, RG03, RG05) | [ ] | … | Princio |
| Limite de tentatives, compteur stocké hors base, blocage temporaire (RG06) | [ ] | … | Princio |
| Session : régénération à la connexion, expiration après inactivité, cookie `HttpOnly` et `SameSite` (RG07) ; `/logout` | [ ] | … | Princio |
| Filtre `Flight::before('start', ...)` : toute route hors `/login` exige une connexion ; `Auth::requireRole` ; rôle relu côté serveur (RG08, RG09) | [ ] | … | Princio |
| Gestion des comptes `/utilisateurs` (GESTIONNAIRE) : liste avec tri, recherche, filtres rôle et actif, pagination | [ ] | … | Princio |
| Création et modification d'un compte : login, rôle, mot de passe haché, `date_creation` (RG01, RG02, RG04) | [ ] | … | Princio |
| Désactivation et réactivation d'un compte avec confirmation ; dernier GESTIONNAIRE protégé (RG03, RG12) | [ ] | … | Princio |
| Réinitialisation d'un mot de passe par le GESTIONNAIRE (RG11) | [ ] | … | Princio |
| `scripts/create_gestionnaire.php` pour créer le premier compte | [ ] | … | Princio |
| Page `/profil` unique : login, rôle (lecture seule), date de création, changement de mot de passe avec l'ancien (RG10) | [ ] | … | Princio |
| Préférences stockées en **cookie** (langue, lignes par page) pour survivre à la déconnexion (B9) | [ ] | … | Princio |

---

## 5. Étape 2 — Produits et catégories (Princio) — B4, B5, B6, B7

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Tables `categorie` et `produit` : tester des insertions invalides (prix négatif, référence en double, catégorie inexistante) (RG13, RG15) | [ ] | … | Princio |
| Liste des produits avec leur catégorie (`/produits`) : tri, recherche (libellé, référence), filtres catégorie, actif, stock bas, pagination, message « liste vide » (B4) | [ ] | … | Princio |
| Détail d'un produit (`/produits/@id`) : infos, catégorie, stock, historique des mouvements, actions selon le rôle, lien de retour ; identifiant inexistant → 404 (B5) | [ ] | … | Princio |
| Création et modification d'un produit (prix, catégorie active, référence, description) : validation serveur, messages par champ, saisie conservée, anti double envoi ; création du `stock` dans la même transaction (RG15, RG20, B6) | [ ] | … | Princio |
| Désactivation et réactivation d'un produit avec confirmation ; filtre « inactifs » servant de corbeille (RG16, RG17, B7) | [ ] | … | Princio |
| CRUD des catégories (`/categories`) : libellé unique, désactivation, suppression définitive seulement si aucun produit (RG13, RG14) | [ ] | … | Princio |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire, routes protégées en plus des boutons masqués (RG19, B2) | [ ] | … | Princio |
| Journal des actions (création, modification, désactivation) avec `Logger::action` (B7) | [ ] | … | Princio |

---

## 6. Étape 3 — Stock et mouvements (Princio) — B4, B5, B6

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Liste du stock (`/stock`) : produit, catégorie, quantité, seuil, date de mise à jour, badge « Stock bas » en texte et icône ; tri, recherche, filtre « sous le seuil », pagination (RG27) | [ ] | … | Princio |
| Détail du stock d'un produit avec l'historique complet des mouvements (paginé, filtre type et dates) | [ ] | … | Princio |
| Entrée de stock : quantité > 0, motif, référence du document ; `UPDATE stock` et `INSERT mouvement_stock` dans une transaction (RG22, RG23, RG26) | [ ] | … | Princio |
| Ajustement : variation signée non nulle, motif obligatoire, refus si la quantité devient négative (RG23, RG24) | [ ] | … | Princio |
| Modification du seuil d'alerte (RG21) | [ ] | … | Princio |
| Aucun écran de modification ou de suppression des mouvements (RG28) | [ ] | … | Princio |
| Compteur d'alertes de stock dans le menu du GESTIONNAIRE (notification, B10) | [ ] | … | Princio |
| `scripts/check_stock.php` : vérifie que la quantité égale la somme des variations (RG25) | [ ] | … | Princio |
| Droits : écriture GESTIONNAIRE, lecture UTILISATEUR (RG29) | [ ] | … | Princio |

---

## 7. Étape 4 — Clients (Iavo) — B4, B5, B6, B7

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Table `client` : tester des insertions invalides (référence en double, nom vide) (RG30) | [x] | 2026-12-08 | Iavo |
| Liste des clients (`/clients`) : tri, recherche (nom, référence, téléphone, e-mail), filtre actif, pagination, message « liste vide » (B4) | [x] | 2026-12-08 | Iavo |
| Détail d'un client : infos, commandes liées, factures liées, total facturé et solde dû, retour vers la liste (B5) | [x] | 2026-12-08 | Iavo |
| Création et modification : référence automatique, nom obligatoire, e-mail et téléphone vérifiés, `date_creation` (RG30, RG31, RG33, B6) | [x] | 2026-12-08 | Iavo |
| Désactivation et réactivation avec confirmation ; suppression définitive seulement sans commande ni facture (RG32, B7) | [x] | 2026-12-08 | Iavo |
| Droits : création et modification pour l'UTILISATEUR, désactivation pour le GESTIONNAIRE (RG34) | [x] | 2026-12-08 | Iavo |

---

## 8. Étape 5 — Commandes et lignes de commande (Iavo) — B4, B5, B6, B7

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Tables `commande` et `ligne_commande` : tester des insertions invalides (quantité 0, produit en double, statut inconnu) (RG35, RG37) | [ ] | … | Iavo |
| Liste des commandes (`/commandes`) : numéro, client, utilisateur, date, statut, total calculé en une requête (`JOIN` et `SUM`, sans N+1) ; tri, recherche, filtres statut, client, date, utilisateur ; pagination ; l'UTILISATEUR ne voit que les siennes (RG46) | [ ] | … | Iavo |
| Création d'un brouillon : client actif, date du jour par défaut, observation, numéro automatique, utilisateur pris dans la session (RG35, RG36, RG48) | [ ] | … | Iavo |
| Détail d'une commande : infos, client, lignes avec sous-totaux, total, facture liée, mouvements de stock générés, actions selon le statut et le rôle ; 404 si inexistante, 403 si elle appartient à un autre (RG46, B5) | [ ] | … | Iavo |
| Lignes en brouillon : ajouter (produit actif, stock affiché), modifier la quantité, retirer ; prix copié, produit en double additionné (RG37 à RG40) | [ ] | … | Iavo |
| Validation : au moins une ligne, stock suffisant, puis transaction (statut, stock diminué, mouvement `SORTIE`) (RG41, RG42) | [ ] | … | Iavo |
| Annulation avec confirmation ; remise en stock une seule fois ; refus si une facture émise existe (RG43, RG44) | [ ] | … | Iavo |
| Suppression d'un brouillon avec confirmation : lignes puis commande dans une transaction (RG47, B7) | [ ] | … | Iavo |
| Test du stock : deux validations sur la dernière unité, la seconde doit être refusée | [ ] | … | Iavo |

---

## 9. Étape 6 — Factures et lignes de facture (Iavo) — B4, B5, B6, B7

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Tables `facture` et `ligne_facture` : tester des insertions invalides (deux factures pour une commande, statut inconnu) (RG49, RG50) | [ ] | … | Iavo |
| Générer une facture depuis une commande `VALIDEE` (GESTIONNAIRE) : facture `BROUILLON` et copie des lignes dans une transaction (RG49 à RG51, RG59) | [ ] | … | Iavo |
| Liste des factures (`/factures`) : numéro, client, commande, date, échéance, statut, total, payé, reste ; filtres statut, client, période, « échues » ; tri ; pagination | [ ] | … | Iavo |
| Détail d'une facture : lignes, totaux, paiements liés, liens vers la commande et le client, actions (émettre, payer), version imprimable (B5) | [ ] | … | Iavo |
| Émission : `date_facture`, `date_echeance` ≥ `date_facture`, lignes verrouillées (RG52, RG53) | [ ] | … | Iavo |
| Indicateur « échue » en texte et icône (RG56) | [ ] | … | Iavo |
| Suppression d'un brouillon avec confirmation : lignes puis facture (RG57, B7) | [ ] | … | Iavo |
| Droits : l'UTILISATEUR lit seulement les factures de ses commandes (RG58) | [ ] | … | Iavo |

---

## 10. Étape 7 — Paiements (Iavo) — B4, B5, B6, B7

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Table `paiement` : tester des insertions invalides (montant 0, mode inconnu, référence en double) (RG60) | [ ] | … | Iavo |
| Enregistrer un paiement (GESTIONNAIRE) : facture `EMISE` ou `PARTIELLEMENT_PAYEE`, montant ≤ reste, mode, date non future, référence automatique ; recalcul du statut de la facture dans la même transaction (RG61 à RG63, RG55, RG66) | [ ] | … | Iavo |
| Liste des paiements (`/paiements`) : filtres mode, statut, période, facture ; tri ; pagination ; total affiché égal à la somme des lignes | [ ] | … | Iavo |
| Détail d'un paiement : facture, client, montant, mode, statut (B5) | [ ] | … | Iavo |
| Annulation d'un paiement avec confirmation et recalcul du statut de la facture (RG64, B7) | [ ] | … | Iavo |
| Test : trois paiements partiels mènent à `PARTIELLEMENT_PAYEE` puis `PAYEE` ; l'annulation du dernier ramène à `PARTIELLEMENT_PAYEE` | [ ] | … | Iavo |
| Droits : tout le module est réservé au GESTIONNAIRE (RG65) | [ ] | … | Iavo |

---

## 11. Étape 8 — Tableau de bord (Princio) — B8

Princio lit les tables de Iavo **en SQL seulement**, avec les formules de la section 1 et les définitions de RG67. Il teste avec `seed_iavo.sql`.

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Indicateurs clés, 6 au maximum : chiffre d'affaires, encaissé, impayés, commandes validées, produits en alerte, factures échues (RG67) | [ ] | … | Princio |
| Sélecteur de période (mois en cours par défaut), conservé dans l'adresse (`?du=&au=`) | [ ] | … | Princio |
| Graphique adapté : histogramme du chiffre d'affaires par mois et top 5 des produits, avec le tableau de chiffres en alternative texte | [ ] | … | Princio |
| Alertes : stock bas et factures échues, avec liens vers les listes déjà filtrées | [ ] | … | Princio |
| Raccourcis selon le rôle : nouvelle commande, enregistrer un paiement, entrée de stock | [ ] | … | Princio |
| Chaque chiffre affiche sa période et la date de calcul (RG68) | [ ] | … | Princio |
| Requêtes agrégées (pas de boucle) et cache de 60 secondes hors base pour éviter les calculs lourds à chaque ouverture | [ ] | … | Princio |
| Vue réduite de l'UTILISATEUR : ses propres commandes seulement (RG69) | [ ] | … | Princio |

---

## 12. Étape 9 — Intégration et qualité (ensemble)

### Vérifications locales d’Iavo — 2026-12-11

Les routes FlightPHP ont été testées avec une base SQLite temporaire, le jeu de données Iavo, des comptes et des produits de test, et la connexion de développement.

- **Commandes**. Création d’un brouillon, ajout d’une ligne, validation, refus de la seconde validation après épuisement de la dernière unité, remise en stock à l’annulation et suppression d’un brouillon. Les deux validations ont été exécutées successivement.
- **Factures**. Génération à partir d’une commande validée, consultation, version imprimable, émission, liste filtrée sur les factures échues et refus d’annuler la commande après émission.
- **Paiements**. Trois versements jusqu’au statut `PAYEE`, puis retour à `PARTIELLEMENT_PAYEE` après annulation du dernier. Refus d’un montant supérieur au solde et d’une seconde annulation. SQLite rejette aussi le montant nul, le mode inconnu et la référence dupliquée.
- **Accès**. Visiteur refusé sur les quatre listes, paiement réservé au gestionnaire sur les routes testées, accès à une commande ou facture d’un autre vendeur refusé et retour 404 pour des identifiants inexistants.

Restent à vérifier la validation simultanée sur deux connexions, les autres cas de la checklist, le scénario avec le vrai `/login` et le tableau de bord. La revue de la pull request fait partie de la définition de « terminé » de la section 14.

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Merger les deux branches dans `main`, résoudre les conflits de menu | [ ] | … | Les deux |
| Retirer `dev_login.php` : tout passe par le vrai `/login` | [ ] | … | Iavo |
| Scénario complet : le GESTIONNAIRE crée catégorie, produit et entrée de stock → l'UTILISATEUR crée un client, une commande, des lignes, la valide → le GESTIONNAIRE facture, émet, enregistre deux paiements → le tableau de bord, le stock et les mouvements sont à jour | [ ] | … | Les deux |
| Test des accès : visiteur, UTILISATEUR sur une route GESTIONNAIRE, UTILISATEUR sur la commande d'un autre par son identifiant ; parcourir **toutes** les routes avec chaque rôle (B2) | [ ] | … | Les deux |
| Cohérence : totaux du tableau de bord égaux à ceux des listes ; `check_stock.php` sans écart | [ ] | … | Les deux |
| Dérouler la checklist de la section 13 (B1 à B10) | [ ] | … | Les deux |
| Tester les règles de gestion une par une (RG01 à RG69) avec des données invalides | [ ] | … | Les deux |
| Relecture, nettoyage, mise à jour du README, préparation de la démonstration | [ ] | … | Les deux |
| *(Bonus)* Export CSV des listes, impression de la facture en PDF | [ ] | … | Au choix |

---

## 13. Checklist des 10 besoins du cours

| Besoin | À réaliser (éléments typiques) | Pièges évités et comment |
|---|---|---|
| **B1 Authentification** | Connexion, déconnexion, session, comptes créés par le gestionnaire (étape 1). Inscription libre, vérification d'e-mail et mot de passe oublié par e-mail ne sont pas possibles : la base n'a pas d'e-mail. Remplacés par la création de compte et la réinitialisation par le gestionnaire. | Mot de passe haché (RG01) ; session qui expire (RG07) ; erreur identique (RG05) ; limite de tentatives (RG06) ; aucun secret dans le code (étape 0). |
| **B2 Autorisation** | Deux rôles, pages protégées, droits par action, propriété des données (tableau des rôles, RG08, RG46). | Contrôle côté serveur sur chaque route ; rôle jamais envoyé par le navigateur (RG09) ; test d'accès par identifiant ; test de toutes les routes avec chaque rôle ; seulement 2 rôles. |
| **B3 Navigation** | Menu principal, une adresse par écran, fil d'Ariane, page d'accueil, page 404 (étape 0). | Menu différent selon le rôle ; lien de retour sur chaque écran ; état dans l'adresse donc conservé au rafraîchissement ; pas de lien mort (vérifié en étape 9) ; trois niveaux au plus. |
| **B4 Liste** | Tableau, tri, recherche, filtres, pagination sur chaque liste. | Pagination en SQL (`LIMIT`, `OFFSET`) ; tri sur toute la liste (`ORDER BY`), pas seulement la page ; recherche lancée à la validation, pas à chaque frappe ; message « liste vide » ; filtres conservés au retour. |
| **B5 Détail** | Infos principales, données liées, historique, actions, retour vers la liste (produit, client, commande, facture, paiement). | Identifiant inexistant → 404 ; `JOIN` et agrégats, pas de N+1 ; jamais d'affichage de `mot_de_passe_hash` ; actions selon le droit ; adresse partageable (`/ressource/@id`). |
| **B6 Formulaire** | Champs typés, validation, messages, valeurs par défaut (date du jour), annuler et enregistrer. | Validation côté serveur (le HTML seul ne suffit pas) ; message précis par champ ; jeton `Csrf`, bouton désactivé après clic et redirection après `POST` contre le double envoi ; saisie conservée après erreur ; formulaires courts (lignes ajoutées une à une). |
| **B7 Suppression** | Confirmation, suppression logique (`actif`), suppression définitive, corbeille, journal. | Page de confirmation ; suppression définitive seulement sans donnée liée (pas d'orphelin, pas de cascade) ; droit contrôlé ; restauration depuis le filtre « inactifs » ; journal dans `logs/actions.log`. |
| **B8 Tableau de bord** | Indicateurs clés, graphiques, période, alertes, raccourcis (étape 8). | 6 indicateurs au maximum ; période et date de calcul affichées (RG68) ; requêtes agrégées et cache ; graphique en barres pour des montants par mois ; totaux égaux aux listes (test en étape 9). |
| **B9 Profil et paramètres** | Informations du compte, changement de mot de passe, préférences, langue, notifications. | Ancien mot de passe exigé ; rôle non modifiable (RG10) ; préférences en cookie ; pas d'e-mail dans la base donc rien à vérifier ; tout sur une seule page `/profil`. |
| **B10 Retour utilisateur** | Message de succès, message d'erreur, indicateur de chargement, état « liste vide », notifications (alertes de stock). | Jamais d'erreur technique affichée (`Errors::fromPdo`, détail dans le journal) ; message qui reste jusqu'à fermeture ; icône et texte, pas la couleur seule ; bouton « Enregistrement… » pendant l'envoi ; un retour après chaque action. |

---

## 14. Définition de « terminé » pour une ligne

1. Le code est sur la branche personnelle, sans erreur PHP.
2. Les règles de gestion concernées sont testées avec une donnée valide **et** une donnée invalide.
3. Les erreurs de la base sont transformées en messages compréhensibles.
4. L'accès est testé avec les deux rôles : autorisé pour le bon rôle, **403** pour l'autre.
5. Les points de la checklist B1 à B10 qui concernent l'écran sont vérifiés.
6. Une pull request est ouverte et relue par l'autre personne.
