# Cahier des charges : application de gestion

**Travail en binôme**
**ITUniversity · Décembre 2026 · Travail en binôme**  
**Équipe** — Princio et Iavo  
**Statut** — Version de travail soumise à validation
Décembre 2026 · ITUniversity

## 1. Contexte et objectif

Une petite structure souhaite une application web pour gérer ses clients, ses produits ou services et ses commandes. Le cadre est volontairement général : le binôme choisit un contexte concret (gargote, papeterie, clinique vétérinaire, taxi-brousse) et adapte les noms et les libellés.

Ce document fixe l'essentiel. Les détails sont à rechercher, à décider et à justifier par le binôme.

## 2. Organisation et consignes

- Le travail se fait en binôme : les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
- Répondre à chaque piste en 3 à 5 lignes, avec au moins une source fiable.
- Justifier chaque choix technique (outil, méthode, bibliothèque).
- Appuyer toute valeur chiffrée (taille, contraste, durée) sur une source citée.
- Signaler clairement les points laissés ouverts ou non résolus.

## 3. Rôles

- Visiteur : personne non connectée.
- Utilisateur : employé qui saisit les commandes.
- Gestionnaire : responsable de l'activité.
- Administrateur : responsable des comptes et des droits.

À définir : les droits précis de chaque rôle, sous forme de tableau.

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

## 5. Données

Entités à prévoir : User, Customer, Category, Product, Order, OrderLine. Une entité AuditLog (journal des actions) est possible en niveau avancé.

Un client passe plusieurs commandes ; une commande contient plusieurs lignes ; chaque ligne concerne un produit.

À produire : les attributs, les types, les clés, les contraintes et un schéma du modèle de données.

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

## 8. Livrables

- Dépôt Git avec un README
- Script SQL du schéma et jeu de données de démonstration
- Maquettes de l'interface
- Application fonctionnelle
- Note de recherche : une réponse courte par piste, avec les sources consultées

Démonstration attendue : s'inscrire, créer un client et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation, consulter le tableau de bord.

## Installation et lancement local

Prérequis : PHP avec `pdo_sqlite`, Composer et le client `sqlite3` pour charger les données manuellement.

Depuis la racine du dépôt, sous PowerShell :

```powershell
composer install
Copy-Item app/config/config_sample.php app/config/config.php
composer start
```

Ouvrir http://localhost:8000.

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

Ouvrir http://127.0.0.1:8000/dev_login.php?compte=vendeur1 pour créer la session locale. Les comptes `vendeur2` et `gestionnaire` sont également disponibles. Utiliser la même adresse `127.0.0.1` pour les pages de l'application afin de partager le cookie de session.

### Branche et commits

Le travail d'Iavo est sur la branche `Iavo`. Faire un commit par étape terminée et vérifiée, par exemple `feat: préparer les données de démonstration Iavo` pour l'étape 0.

## Liste de tâches (TODO)

### Cadrage, recherche et conception

- [ ] Choisir le contexte métier et adapter les noms et les libellés.
- [ ] Définir les droits des quatre rôles dans un tableau.
- [ ] Définir les entités, attributs, types, clés et contraintes, puis produire le schéma du modèle de données.
- [ ] Répondre à chaque piste de recherche en 3 à 5 lignes avec au moins une source fiable.
- [ ] Justifier les choix techniques, sourcer les valeurs chiffrées et signaler les points ouverts ou non résolus.
- [ ] Préparer les maquettes, y compris les états de l'interface, puis les prototyper et les tester.

### Niveau 1 — Socle

- [ ] Mettre en place l'inscription, la connexion et la déconnexion.
- [ ] Appliquer les droits des quatre rôles aux pages et aux actions.
- [ ] Créer le menu, les routes par écran et la page introuvable.
- [ ] Réaliser la liste paginée des clients et leurs fiches détaillées.
- [ ] Ajouter les formulaires de création et de modification des clients avec validation.
- [ ] Ajouter la suppression des clients avec confirmation.
- [ ] Prévoir les messages de succès et d'erreur, le chargement et les états vides.

### Niveau 2 — Complet

- [ ] Gérer les produits et les commandes, avec leurs listes paginées, fiches détaillées, formulaires validés et suppressions avec confirmation.
- [ ] Ajouter le tri, la recherche et les filtres aux listes.
- [ ] Créer le tableau de bord avec des indicateurs clés et un graphique.
- [ ] Permettre la modification du profil et du mot de passe.

### Niveau 3 — Avancé

- [ ] Permettre la réinitialisation du mot de passe oublié par e-mail.
- [ ] Ajouter l'historique et la corbeille.
- [ ] Ajouter le journal des actions (AuditLog).

### Livrables et démonstration

- [ ] Préparer le dépôt Git et son README.
- [ ] Fournir le script SQL du schéma et le jeu de données de démonstration.
- [ ] Fournir les maquettes de l'interface.
- [ ] Livrer l'application fonctionnelle.
- [ ] Fournir la note de recherche avec les sources consultées.
- [ ] Préparer la démonstration en binôme pour que chacun puisse présenter l'ensemble.
- [ ] Vérifier le parcours de démonstration : s'inscrire, créer un client et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation et consulter le tableau de bord.
