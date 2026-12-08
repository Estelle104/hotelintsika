# HOTELINTSIKA
## Cahier des charges : application de gestion de restaurant

**Travail en binôme**

---

## 1. Contexte et objectif

Un restaurant souhaite disposer d'une application web permettant de gérer ses activités quotidiennes, notamment les clients, les plats proposés, les commandes, les paiements et les opérations financières.

L'application Hotelintsika a pour objectif de faciliter la gestion du restaurant, de centraliser les informations et d'assurber le suivi des commandes et des transactions financières.

Elle permettra également de contrôler les accès selon les rôles des utilisateurs et de consulter des statistiques sur l'activité du restaurant.

## 2. Organisation et consignes

Le projet sera réalisé en binôme.

Les deux membres participeront aux différentes étapes :
- Recherche et analyse des besoins.
- Conception de la base de données.
- Conception des interfaces.
- Développement des fonctionnalités.
- Tests et corrections.
- Préparation de la démonstration.

Les choix techniques et fonctionnels devront être justifiés. Les points non résolus seront clairement signalés.

## 3. Rôles

L'application comportera quatre rôles :

- **Visiteur :** personne non connectée qui peut consulter les informations publiques du restaurant.
- **Utilisateur :** employé qui saisit et traite les commandes.
- **Gestionnaire :** responsable de l'activité du restaurant, qui supervise les commandes, les plats et les opérations financières.
- **Administrateur :** responsable de la gestion des comptes utilisateurs et des droits d'accès.

### Répartition des permissions

| Fonctionnalités | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter les plats | Oui | Oui | Oui | Oui |
| Consulter les catégories | Oui | Oui | Oui | Oui |
| Gérer les clients | Non | Oui | Oui | Oui |
| Gérer les paniers | Non | Oui | Oui | Oui |
| Gérer les commandes | Non | Oui | Oui | Oui |
| Consulter l'historique des commandes | Non | Oui | Oui | Oui |
| Gérer les catégories et les plats | Non | Non | Oui | Oui |
| Gérer les paiements | Non | Oui | Oui | Oui |
| Gérer les caisses | Non | Non | Oui | Oui |
| Gérer les mouvements de caisse | Non | Non | Oui | Oui |
| Consulter le tableau de bord | Non | Non | Oui | Oui |
| Gérer les utilisateurs et les rôles | Non | Non | Non | Oui |

## 4. Fonctionnalités attendues

### 4.1. Authentification
- Inscription des utilisateurs.
- Connexion et déconnexion.
- Réinitialisation du mot de passe.
- Gestion des sessions.
- Protection des pages selon le rôle.

### 4.2. Autorisation
- Gestion des quatre rôles.
- Attribution des rôles aux utilisateurs.
- Restriction des pages et des actions selon les permissions.
- Vérification des autorisations avant chaque opération protégée.

### 4.3. Navigation
- Menu de navigation adapté au rôle.
- Une adresse (URL) pour chaque écran.
- Navigation entre les différentes fonctionnalités.
- Gestion des pages inexistantes.

### 4.4. Gestion des clients
- Ajouter un client.
- Modifier les informations d'un client.
- Consulter la liste des clients.
- Consulter les détails d'un client.
- Rechercher un client par nom ou téléphone.
- Supprimer un client avec confirmation.
- Consulter l'historique des commandes d'un client.

### 4.5. Gestion des catégories
- Ajouter une catégorie.
- Modifier une catégorie.
- Consulter la liste des catégories.
- Supprimer une catégorie avec confirmation.
- Consulter les plats associés à une catégorie.

### 4.6. Gestion des plats
- Ajouter un plat.
- Modifier les informations d'un plat.
- Consulter la liste des plats.
- Consulter les détails d'un plat.
- Associer un plat à une catégorie.
- Ajouter une photo à un plat.
- Modifier la disponibilité d'un plat.
- Rechercher un plat par nom ou catégorie.
- Supprimer un plat avec confirmation.

### 4.7. Gestion du panier
- Créer un panier pour un client.
- Ajouter un plat au panier.
- Modifier la quantité d'un plat.
- Retirer un plat du panier.
- Consulter le contenu du panier.
- Calculer automatiquement le montant total.
- Vider le panier.

### 4.8. Gestion des commandes
- Créer une commande à partir d'un panier.
- Consulter la liste des commandes.
- Consulter les détails d'une commande.
- Modifier une commande selon son état.
- Annuler une commande.
- Associer une commande à un client.
- Choisir un mode de livraison.
- Enregistrer une adresse de livraison.
- Calculer automatiquement le montant total.
- Filtrer les commandes par statut et par date.

### 4.9. Gestion de l'historique des commandes
- Enregistrer les changements de statut d'une commande.
- Consulter l'historique d'une commande.
- Afficher la date de chaque changement.
- Consulter les anciens statuts.
- Rechercher l'historique par commande.

### 4.10. Gestion des modes de livraison
- Ajouter un mode de livraison.
- Modifier un mode de livraison.
- Consulter les modes de livraison.
- Supprimer un mode de livraison lorsqu'il n'est plus utilisé.

Exemples : sur place, à emporter et livraison à domicile.

### 4.11. Gestion des paiements
- Enregistrer un paiement.
- Consulter la liste des paiements.
- Consulter les détails d'un paiement.
- Associer un paiement à une commande.
- Consulter les paiements par commande.
- Consulter les paiements par date.
- Suivre le statut des paiements.
- Identifier la personne ayant effectué le paiement.

### 4.12. Gestion des caisses
- Ajouter une caisse.
- Modifier les informations d'une caisse.
- Consulter la liste des caisses.
- Consulter le solde d'une caisse.
- Consulter les mouvements associés à une caisse.

### 4.13. Gestion des mouvements de caisse
- Enregistrer une entrée d'argent.
- Enregistrer une sortie d'argent.
- Associer un mouvement à une caisse.
- Définir le type de mouvement.
- Consulter la liste des mouvements.
- Filtrer les mouvements par caisse, type et date.
- Consulter le solde actualisé de la caisse.

### 4.14. Tableau de bord
Afficher quelques indicateurs permettant de suivre l'activité du restaurant :

- Nombre total de clients.
- Nombre total de plats disponibles.
- Nombre de commandes du jour.
- Nombre de commandes en attente.
- Nombre de commandes terminées.
- Montant total des paiements reçus.
- Chiffre d'affaires par période.
- Solde des caisses.

Un graphique pourra présenter l'évolution des commandes ou des recettes sur une période donnée.

### 4.15. Listes et recherche
Les différentes listes devront proposer :
- Pagination.
- Tri des résultats.
- Recherche par mot-clé.
- Filtrage selon certains critères.

Ces fonctionnalités concerneront principalement les clients, les plats, les commandes, les paiements et les mouvements de caisse.

### 4.16. Formulaires
- Validation des champs obligatoires.
- Vérification des formats des données.
- Vérification des quantités et des montants.
- Affichage des erreurs de validation.
- Prévention des doubles soumissions.

### 4.17. Suppression
- Demander une confirmation avant toute suppression.
- Privilégier la suppression logique pour les clients, les plats et les commandes.
- Empêcher les suppressions qui compromettraient l'intégrité des données liées.

### 4.18. Profil et paramètres
- Consulter les informations de son profil.
- Modifier son nom et son adresse e-mail.
- Modifier son mot de passe.
- Vérifier l'ancien mot de passe avant sa modification.

### 4.19. Retour utilisateur
- Afficher un message après une opération réussie.
- Afficher un message en cas d'erreur.
- Afficher un indicateur de chargement.
- Prévoir un affichage lorsque les listes sont vides.
- Afficher des messages compréhensibles sans exposer les détails techniques.

## 5. Données

L'application utilisera une base de données relationnelle PostgreSQL.

### Entités principales

- **User :** représente les utilisateurs de l'application.
- **Role :** représente les rôles et les permissions.
- **Customer :** représente les clients du restaurant.
- **Category :** représente les catégories de plats.
- **Product :** représente les plats proposés.
- **Cart :** représente le panier d'un client.
- **CartLine :** représente les plats et leurs quantités dans un panier.
- **Order :** représente une commande.
- **OrderLine :** représente les plats commandés et leurs quantités.
- **Status :** représente les statuts des commandes et des paiements.
- **OrderHistory :** conserve les changements de statut des commandes.
- **DeliveryMode :** représente les modes de livraison.
- **Payment :** représente les paiements effectués.
- **CashRegister :** représente les caisses du restaurant.
- **MoneyMovementType :** représente les types de mouvements financiers.
- **CashMovement :** représente les entrées et sorties d'argent.

### Relations principales

- Un utilisateur possède un rôle.
- Un client peut être associé à un compte utilisateur.
- Un client peut passer plusieurs commandes.
- Un client possède un panier.
- Un panier contient plusieurs lignes.
- Chaque ligne de panier concerne un plat.
- Une catégorie peut contenir plusieurs plats.
- Une commande contient plusieurs lignes de commande.
- Chaque ligne de commande concerne un plat.
- Une commande possède un statut.
- Une commande possède un historique de changements de statut.
- Une commande peut être associée à un ou plusieurs paiements.
- Une caisse possède plusieurs mouvements financiers.
- Chaque mouvement appartient à un type de mouvement.

Les attributs, types, clés primaires, clés étrangères et contraintes seront définis dans le script SQL du projet.

## 6. Design de l'interface

L'interface devra être simple, claire et facile à utiliser.

### 6.1. Comprendre l'utilisateur
Identifier les utilisateurs principaux de l'application : employés, gestionnaires et administrateurs.

Définir leurs besoins et leurs parcours dans l'application.

### 6.2. Structurer l'information
Organiser les fonctionnalités dans un menu de navigation :

- Tableau de bord.
- Clients.
- Catégories.
- Plats.
- Paniers.
- Commandes.
- Paiements.
- Caisses.
- Mouvements de caisse.
- Utilisateurs et rôles.

### 6.3. Identité visuelle
Créer une identité visuelle adaptée à un restaurant.

Choisir :
- Un logo.
- Une palette de couleurs.
- Une typographie.
- Des icônes cohérentes.

### 6.4. Mise en forme
- Utiliser une organisation cohérente des pages.
- Respecter une hiérarchie visuelle.
- Organiser les formulaires et les tableaux.
- Uniformiser les boutons et les composants.

### 6.5. Couleur et accessibilité
- Utiliser des couleurs suffisamment contrastées.
- Rendre les textes lisibles.
- Faciliter l'utilisation des boutons et des formulaires.
- Prévoir une interface adaptée aux différentes tailles d'écran.

### 6.6. Composants cohérents
Utiliser des composants réutilisables pour les formulaires, les tableaux, les boutons, les fenêtres de confirmation et les messages.

### 6.7. Retour visuel et états
Prévoir les états suivants :
- Chargement.
- Succès.
- Erreur.
- Liste vide.
- Confirmation.
- Désactivation.

### 6.8. Prototyper et tester
Réaliser des maquettes avant le développement des interfaces et effectuer des tests pour vérifier leur facilité d'utilisation.

## 7. Niveaux de réalisation

Le projet sera réalisé progressivement selon trois niveaux.

### Niveau 1 : Socle
- Inscription et connexion.
- Déconnexion.
- Gestion des quatre rôles.
- Gestion des clients (liste, détail, formulaire et suppression).
- Gestion du profil.
- Navigation et protection des pages.

### Niveau 2 : Complet
- Gestion des catégories.
- Gestion des plats.
- Gestion du panier et de ses lignes.
- Gestion des commandes et de leurs lignes.
- Gestion des statuts et des modes de livraison.
- Gestion des paiements.
- Recherche, tri et filtres.
- Pagination.
- Tableau de bord.

### Niveau 3 : Avancé
- Réinitialisation du mot de passe par e-mail.
- Historique des commandes.
- Gestion des caisses.
- Gestion des mouvements de caisse.
- Corbeille pour les données supprimées.
- Journal des actions des utilisateurs.
- Statistiques avancées.

## 8. Livrables

Les livrables attendus sont :

- Dépôt Git contenant le code source et un fichier README.
- Script SQL de création de la base de données.
- Jeu de données de démonstration.
- Maquettes des interfaces.
- Application web fonctionnelle.
- Note de recherche présentant les réponses aux pistes de recherche avec les sources consultées.
- Documentation permettant de comprendre et d'utiliser l'application.

### Démonstration attendue

La démonstration devra présenter les opérations suivantes :

1. Inscription et connexion à l'application.
2. Création d'un client.
3. Création d'une catégorie.
4. Ajout d'un plat.
5. Ajout d'un plat dans un panier.
6. Création d'une commande.
7. Modification du statut de la commande.
8. Enregistrement d'un paiement.
9. Filtrage d'une liste de commandes.
10. Tentative d'accès à une fonctionnalité non autorisée.
11. Suppression d'un élément avec confirmation.
12. Consultation du tableau de bord.

---
**Fin du cahier des charges — Hotelintsika**