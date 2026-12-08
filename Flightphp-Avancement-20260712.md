# Suivi d'avancement du binome

> Fichier à remplir au fil du projet et à rendre au format Markdown.
enxba6bba187329> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binome

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Estelle104 |
| ETU 1 (numéro étudiant du membre 1) | ETU004185 |
| Membre 2 (nom, prénom) | AndryKT |
| ETU 2 (numéro étudiant du membre 2) | ETU004219 |
| Contexte choisi (gargote, papeterie, autre) | bibliotheque |
| Nom du projet | Bibliotheque-Flight |
| Adresse du dépot Git | https://github.com/Estelle104/Bibliotheque-Flight |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binome | À faire | … |
| 2 | Environnement installé | À faire | … |
| 3 | Premier « Hello » avec Flight | À faire | … |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08-12-26 |
| 5 | Modèle de données et base SQLite | À faire | … |
| 6 | Première entité de bout en bout (clients) | Terminé | 07-12-26 |
| 7 | Authentification et roles | En cours | … |
| 8 | Maquettes et retours visuels | En cours | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binome

- [x] Contexte et nom du projet choisis
- [x] Dépot Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : …)
- [x] Composer installé (version : …)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le role de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Les requetes vient du cote cllient(navigateur) , qui ensuite , intercepter par le controller. Le controller fait un mapping entre le route obtenue et la fonction qui est assigner a ce route qui appel les models et accede au base de donnees

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Roles et droits de chaque role définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par role :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter la page d’accueil | Oui | Oui | Oui | Oui |
| Se connecter et se déconnecter | Oui | Oui | Oui | Oui |
| Consulter les livres, auteurs, membres et emprunts | Non | Non | Oui | Oui |
| Créer, modifier ou supprimer les livres, auteurs et membres | Non | Non | Oui | Oui |
| Consulter les emprunts en cours, retards et historique | Non | Non | Oui | Oui |
| Créer un emprunt et enregistrer un retour | Non | Non | Oui | Oui |
| Gérer les paramètres de retard | Non | Non | Non | Oui |
| Gérer les comptes responsables | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Organisation FlightPHP | Le projet utilise une route vers un controleur injecté, puis une vue Twig ou une réponse JSON. Les controleurs utilisent `SimplePdo` pour la base et les middlewares vérifient l’authentification, les roles et le jeton CSRF. | README du dépot : structure du projet, injections et routes |
| Modèle de données SQLite | Les données sont organisées en tables pour les roles, utilisateurs, livres, auteurs, types, membres, emprunts, états et pénalités. Les clés étrangères relient les emprunts aux livres, membres et responsables ; des contraintes uniques portent notamment sur les e-mails. | `bibliotheque/migrations/20261206200000_create_library.sql` et `bibliotheque/SCHEMA_BASE_DONNEES.svg` |
| Authentification | La connexion vérifie le mot de passe avec `password_verify` sur un mot de passe haché, puis stocke l’utilisateur et son role en session. La déconnexion vide la session et les routes sensibles exigent les middlewares d’authentification ou de role. | `bibliotheque/app/Controller/AuthController.php` et les middlewares dans `bibliotheque/app/Middleware/` |
| Controle des emprunts | La création vérifie les identifiants, la date de retour, la disponibilité du livre, la pénalisation du membre et l’absence d’emprunt déjà en cours. Le retour met à jour l’état et rend le livre disponible. | `bibliotheque/app/Controller/EmpruntController.php` |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépot)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 06-12-26 | ETU004185 |
| Pagination | [x] | 07-12-26 | ETU004185 |
| Détail | [x] | 07-12-26 | ETU004219 |
| Page 404 pour un identifiant inexistant | [x] | 07-12-26 | ETU004219 |
| Formulaire de création avec validation coté serveur | [x] | 07-12-26 | ETU004185 |
| Modification | [x] | 07-12-26 | ETU004219 |
| Suppression avec confirmation | [x] | 07-12-26 | ETU004185, ETU004219 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Pour l’entité membre, les routes REST sont organisées dans `MembreController.php` : liste paginée et filtrée, détail, création, modification et suppression. Les données sont validées coté serveur pour les champs obligatoires, l’eamil et la date de naissance. Les erreurs métier sont renvoyées en JSON avec les statuts HTTP adaptés (404 pour un identifiant absent, 422 pour une donnée invalide, 409 pour une contrainte métier ou un doublon). L’interface comprend un formulaire, une confirmation JavaScript avant suppression et un état « aucun membre trouvé »

---

## Étape 7 : Authentification et roles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [x] | 07-12-26 | ETU004185 |
| Déconnexion | [x] | 07-12-26 | ETU004185 |
| Protection des pages selon le role | [x] | 07-12-26 | ETU004219 |
| Controle des droits sur chaque route | [x] | 07-12-26 | ETU004219 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

La protection a été vérifiée par la structure des middlewares : une personne non connectée reçoit `401`, tandis qu’un utilisateur ayant le role demandé reçoit `403` dans les cas interdits

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépot
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** La maquette finale est implémentée directement en Twig avec une mise en page claire : fond gris clair, cartes, bleu principal, police système, tableau responsive et formulaires . Les ecrans comprennent des indications de chargement, des messages d’erreur/retour après action et des états "aucun résultat". On a pas pu faire un croquis ou maquette pour le projet

---

## Étape 9 : Jalon de fin de séance

- [x] Dépot Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
-> dans COMMANDES.md

- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| ETU004185 | S'occupe de la plupart des parties backend |
| ETU004219 | s'occupe de la majorité des parties frontend |

---

## Bilan du binome

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
