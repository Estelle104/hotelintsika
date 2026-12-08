# HOTELINTSIKA

## Répartition des tâches du binôme

**Projet :** Application web de gestion de restaurant\
**Technologies principales :** PHP, FlightPHP et PostgreSQL\
**Organisation :** Travail en binôme

> Cette répartition est une proposition de départ. Les deux membres
> doivent comprendre l'ensemble du projet, participer aux décisions et
> être capables de présenter toutes les fonctionnalités pendant la
> démonstration.

------------------------------------------------------------------------

## 1. Membres du binôme

  Membre                  Responsabilité principale
  ----------------------- -----------------------------------------------
  Membre 1 : Estelle104   Backend, base de données et sécurité
  Membre 2 : AndryKT      Interfaces, intégration frontend et ergonomie

Les responsabilités principales permettent de répartir le travail, mais
ne signifient pas qu'un membre travaille exclusivement sur une seule
partie.

------------------------------------------------------------------------

## 2. Répartition détaillée

### Membre 1 --- Backend, base de données et sécurité

  -----------------------------------------------------------------------
  Domaine                             Tâches
  ----------------------------------- -----------------------------------
  Mise en place du projet             Participer à l'installation de PHP,
                                      Composer et FlightPHP ; préparer la
                                      configuration backend.

  Base de données                     Concevoir le modèle relationnel
                                      PostgreSQL ; créer les migrations
                                      ou scripts SQL ; préparer les
                                      données de démonstration ;
                                      configurer PDO.

  Architecture backend                Organiser les routes, contrôleurs,
                                      modèles et services ; définir les
                                      conventions de réponses et de
                                      gestion des erreurs.

  Authentification                    Développer l'inscription si elle
                                      est retenue, la connexion, la
                                      déconnexion, le hachage des mots de
                                      passe et la gestion des sessions.

  Autorisation                        Mettre en place les contrôles
                                      d'accès selon les rôles : visiteur,
                                      utilisateur, gestionnaire et
                                      administrateur.

  Clients                             Développer les opérations de
                                      création, consultation,
                                      modification, recherche, pagination
                                      et suppression logique des clients.

  Catégories et plats                 Développer les opérations de
                                      gestion des catégories et des
                                      plats, y compris la disponibilité
                                      et le traitement des photos.

  Panier et commandes                 Développer les règles métier du
                                      panier, la création des commandes,
                                      les lignes de commande et les
                                      changements de statut.

  Paiements et caisse                 Développer l'enregistrement des
                                      paiements, les mouvements de caisse
                                      et le calcul des soldes.

  Qualité backend                     Valider les données côté serveur,
                                      protéger les routes, gérer les
                                      erreurs et tester les règles
                                      métier.
  -----------------------------------------------------------------------

**Livrables principaux :** - Scripts SQL et données de démonstration. -
Connexion PostgreSQL fonctionnelle. - Routes et traitements backend. -
Authentification et autorisations. - Règles métier et validations côté
serveur.

### Membre 2 --- Interfaces, intégration frontend et ergonomie

  -----------------------------------------------------------------------
  Domaine                             Tâches
  ----------------------------------- -----------------------------------
  Mise en place du projet             Participer à l'installation de
                                      l'environnement ; comprendre la
                                      structure FlightPHP et le
                                      fonctionnement des vues.

  Maquettes                           Préparer les croquis ou maquettes
                                      des écrans principaux et proposer
                                      une identité visuelle cohérente.

  Architecture des vues               Organiser les vues, les éléments
                                      communs, le menu, les formulaires
                                      et les tableaux.

  Authentification                    Réaliser les écrans d'inscription,
                                      de connexion et de déconnexion,
                                      puis les intégrer au backend.

  Clients                             Réaliser les écrans de liste,
                                      détail, création, modification et
                                      suppression avec confirmation.

  Catégories et plats                 Réaliser les interfaces de gestion
                                      des catégories et des plats, y
                                      compris l'affichage des photos et
                                      de la disponibilité.

  Panier et commandes                 Réaliser les écrans du panier, de
                                      validation de commande, de
                                      consultation et de suivi des
                                      commandes.

  Paiements et caisse                 Réaliser les interfaces de
                                      consultation et de saisie des
                                      paiements et mouvements de caisse.

  Tableau de bord                     Réaliser les cartes d'indicateurs
                                      et les graphiques prévus dans le
                                      cahier des charges.

  Ergonomie                           Ajouter les messages de succès et
                                      d'erreur, les états de chargement,
                                      les listes vides et les
                                      confirmations.

  Qualité frontend                    Vérifier l'affichage, la
                                      navigation, les formulaires et
                                      l'adaptation aux différentes
                                      tailles d'écran.
  -----------------------------------------------------------------------

**Livrables principaux :** - Maquettes ou croquis des écrans. - Vues et
composants réutilisables. - Formulaires et tableaux. - Interfaces
intégrées aux routes backend. - Tableau de bord et retours visuels.

------------------------------------------------------------------------

## 3. Travail réalisé en commun

Les tâches suivantes doivent être réalisées et validées par les deux
membres :

  -----------------------------------------------------------------------
  Étape                               Travail commun
  ----------------------------------- -----------------------------------
  Analyse                             Lire le cahier des charges,
                                      préciser les besoins et signaler
                                      les points encore à décider.

  Conception                          Valider les rôles, les permissions,
                                      les règles métier et le modèle de
                                      données.

  Organisation Git                    Définir les branches, les messages
                                      de commit et les règles de fusion.

  Recherche                           Répondre aux pistes de recherche
                                      avec des sources fiables et
                                      conserver les références
                                      consultées.

  Développement                       Faire des revues de code et
                                      s'entraider en cas de blocage.

  Tests                               Tester les scénarios normaux, les
                                      erreurs, les accès interdits et les
                                      données invalides.

  Documentation                       Mettre à jour le README, les
                                      commandes d'installation et le
                                      suivi d'avancement.

  Démonstration                       Préparer et répéter la
                                      démonstration ; chaque membre doit
                                      pouvoir expliquer toutes les
                                      parties du projet.
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## 4. Répartition par niveau de réalisation

### Niveau 1 --- Socle

  -----------------------------------------------------------------------
  Fonctionnalité          Responsable principal   Participation
  ----------------------- ----------------------- -----------------------
  Environnement PHP et    Les deux                Installation et
  FlightPHP                                       vérification

  Base PostgreSQL         Membre 1                Membre 2 valide le
                                                  modèle

  Authentification et     Membre 1                Membre 2 réalise les
  rôles                                           écrans

  Gestion des clients     Membre 1                Membre 2 réalise les
                                                  vues

  Navigation et profil    Membre 2                Membre 1 protège les
                                                  routes
  -----------------------------------------------------------------------

### Niveau 2 --- Complet

  -----------------------------------------------------------------------
  Fonctionnalité          Responsable principal   Participation
  ----------------------- ----------------------- -----------------------
  Catégories et plats     Membre 1                Membre 2 réalise les
                                                  interfaces

  Panier                  Membre 1                Membre 2 réalise les
                                                  écrans

  Commandes et lignes     Membre 1                Membre 2 réalise les
                                                  écrans

  Statuts et modes de     Membre 1                Membre 2 réalise les
  livraison                                       formulaires

  Paiements               Membre 1                Membre 2 réalise les
                                                  interfaces

  Recherche, tri et       Les deux                Backend et affichage
  pagination                                      

  Tableau de bord         Membre 1 fournit les    Membre 2 réalise les
                          données                 graphiques
  -----------------------------------------------------------------------

### Niveau 3 --- Avancé

  -----------------------------------------------------------------------
  Fonctionnalité          Responsable principal   Participation
  ----------------------- ----------------------- -----------------------
  Réinitialisation du mot Membre 1                Membre 2 réalise
  de passe par e-mail                             l'écran

  Historique des          Membre 1                Membre 2 réalise la
  commandes                                       consultation

  Caisses et mouvements   Membre 1                Membre 2 réalise les
                                                  interfaces

  Corbeille               Membre 1                Membre 2 réalise les
                                                  écrans

  Journal des actions     Les deux                Enregistrement et
                                                  consultation

  Statistiques avancées   Membre 1 fournit les    Membre 2 réalise les
                          données                 graphiques
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## 5. Méthode de travail

1.  Créer une branche Git par fonctionnalité ou tâche importante.
2.  Éviter de modifier simultanément le même fichier sans coordination.
3.  Faire des commits réguliers avec des messages explicites.
4.  Tester chaque fonctionnalité avant de la fusionner dans la branche
    principale.
5.  Mettre à jour le fichier de suivi d'avancement après chaque séance.
6.  Signaler les difficultés et les décisions qui restent à prendre.
7.  Faire régulièrement une courte revue du travail de l'autre membre.

**Exemples de branches :** - `feature/authentification` -
`feature/clients` - `feature/categories-plats` -
`feature/panier-commandes` - `feature/paiements-caisse` -
`feature/dashboard`

**Exemples de messages de commit :** -
`feat: ajouter la gestion des clients` -
`fix: corriger la validation du formulaire` -
`docs: documenter l'installation du projet` -
`test: ajouter les tests des commandes`

------------------------------------------------------------------------

## 6. Points à décider ensemble

Les éléments suivants doivent être confirmés avant ou pendant leur
développement :

-   Le visiteur peut-il uniquement consulter les plats ou peut-il aussi
    créer un compte ?
-   L'inscription est-elle publique ou réservée à l'administrateur ?
-   Le panier est-il réservé aux clients ayant un compte ou peut-il être
    géré par un employé pour un client sans compte ?
-   Quels statuts exacts seront utilisés pour les commandes et les
    paiements ?
-   Les paiements partiels sont-ils nécessaires ?
-   Comment les paiements confirmés seront-ils associés aux mouvements
    de caisse ?
-   Quelles opérations pourront être annulées et par quels rôles ?

------------------------------------------------------------------------

## 7. Règle de validation

Une tâche est considérée comme terminée lorsque :

-   Le traitement ou l'écran fonctionne.
-   Les données sont correctement enregistrées ou récupérées.
-   Les validations et les droits d'accès sont vérifiés.
-   Les erreurs principales sont traitées.
-   Le code a été relu et intégré dans le dépôt Git.
-   Le suivi d'avancement est mis à jour.

**Important :** cette répartition indique les responsabilités
principales, pas une séparation stricte des connaissances. À la fin du
projet, les deux membres doivent être capables d'expliquer le
fonctionnement du backend, des interfaces, de la base de données et des
règles métier.
