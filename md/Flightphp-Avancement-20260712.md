# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Estelle104 |
| ETU 1 (numéro étudiant du membre 1) | ETU004185 |
| Membre 2 (nom, prénom) | AndryKT |
| ETU 2 (numéro étudiant du membre 2) | ETU004219 |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | hotelintsika |
| Adresse du dépôt Git | http://github.com/Estelle104/hotelintsika |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | À faire | … |
| 2 | Environnement installé | Terminé | 08-11-26 |
| 3 | Premier « Hello » avec Flight | Terminé | 08-11-26 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08-11-26 |
| 5 | Modèle de données et base SQLite | Terminé | 08-11-26 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08-11-26 |
| 7 | Authentification et rôles | Terminé | 08-11-26 |
| 8 | Maquettes et retours visuels | Terminé | 08-11-26 |
| 9 | Jalon de fin de séance | Terminé | 08-11-26 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …
```
Estelle104 : Creation du depot Git , partage 
AndryKT: gitignore , initialisation de flight
Conception + visuel ensemble  
```
**Difficultés rencontrées :** …
```
Lenteur de connexion
```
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
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Les requetes sont envoyer depuis le navigateur , une requete est associer a une route , et une route est associer a un controller. Donc depuis le navigateur , les requetes sont intercepter par le controller correspondant puis applique les regles metier associer(acces base , calcul,...) , puis renvoie les reponses vers le navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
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

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Où valider les données ? Comment éviter le double envoi ? | Il faut vailder les données dans les controllers. On évite le double envoi grace à CSRF. Avec  le CSRF, on evite le double envoi parce que lorsque on envoie un formulaire, il y a un message caché envoyépar le CSRF, et ce message est unique par envoie de formulaire, donc si on clique 2 fois le boutton "envoyer", cela ne marchera pas parce qe le CSRF est le meme du precedent | Connaissance d'ici à l ecole + validation IA |
|Suppression logique ou définitive ? Que devient une donnée liée ? | ON a utilisé une suppresion logique. Donc, on a juste changé l etat du donnée au lieu de faire vraiment "delete". Une donnée lié reste dans la base de donnée mais ne doit plus etre traité avec d autres traitement, comme par exemple acheter un produit supprimé logiquement| Connaissance d'ici à l ecole et ce qu on a fait dans le projet|
|Quels indicateurs pour ce métier ? Quel graphique pour quelle donnée ?| Indicateurs: commandes, CA, panier moyen, articles vendus. On a 3 graphiques: nombre de tous les commandes pour Lundi à Dimanche (pour savoir quels jours de la semaine on vent le plus), chiffre d affaire pour ces 5 derniers mois, quantite vendue pour les 5 produits les plus vendues. Tous ces statistiques sont en diagramme en bâton | Connaissance d'ici à l ecole et ce qu on a fait dans le projet |
|Quelles modifications demandent une vérification supplémentaire ? | Le changement de mot de passe. Parce que sinon, tout le monde peux modifier le mot de passe d'un utilisateur meme si ce n est pas son compte. Le moyen sûr est donc de confirmer en demandant l'ancien mot d epasse de l'utilsateur| Connaissance generale et d ici à l ecole |
| Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? | 
Rédiger


---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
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
| Liste | [x] | 08-11-26 | ETU004185 , ETU004219 |
| Pagination | [x] | 11-11-26 | ETU004219 |
| Détail | [x] | 11-11-26 | ETU004185 , ETU004219 |
| Page 404 pour un identifiant inexistant | [x] | 11-11-26 | ETU004185 , ETU004219 |
| Formulaire de création avec validation côté serveur | [x] | 08-11-26 | ETU004185 , ETU004219 |
| Modification | [x] | 08-11-26 | ETU004185 , ETU004219 |
| Suppression avec confirmation | [x] | 11-11-26 | ETU004185 , ETU004219 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | 08-12-2026 | ETU004219 + ETU004185 |
| Connexion avec mot de passe haché | [ ] | 08-12-2026 | ETU004219 + ETU004185 |
| Déconnexion | [x] | 08-12-2026 | ETU004185 + ETU004219 |
| Protection des pages selon le rôle | [x] | 08-12-2026 |  ETU004185 + ETU004219  |
| Contrôle des droits sur chaque route | [x] | 08-11-26 | ETU004185 + ETU004219 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Utilisateur non connecté redirigé vers `/login`.

Utilisateur avec rôle insuffisant => Accès interdit : vous n’avez pas les permissions nécessaires.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08-12-2026 | 1j | Mise en place de FlightPHP, conception du cahier des charges et de la base SQLite, ajout de l’authentification, des rôles, des contrôleurs clients, plats et catégories. | Finaliser les interfaces gestionnaire, ajouter les paginations, compléter les tests et le tableau de bord. | Aucun blocage majeur ; lenteur de connexion. |
| 11-12-2026 | 30mn | Ajout de la confirmation de suppression des plats et affichage de la liste des clients depuis la base dans l’espace gestionnaire. Vérification avec les tests PHPUnit. | Ajouter la pagination sur les listes restantes et compléter les fonctionnalités prévues dans le cahier des charges. | Aucun blocage majeur |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1: Estelle104 | Backend, base de données et sécurité |
| Membre 2: AndryKT | Interfaces, intégration frontend et ergonomie |

---

## Bilan du binôme

**Points réussis :** Mise en place de FlightPHP, base SQLite, authentification, les rôles et la protection des routes.  Fonctionnalite : gestion des plats, catégories, clients, panier, commandes, paiements et caisses.

**Difficultés principales du projet :** Recommencer le projet de zero car au deut on a choisit un projet qui ne correspondait pas du tout a l'attente dans la partie 2 du .md alors on a du recommence d'ou notre retard ; l'intergration du front avec le back a ete plus difficile a mettre en place.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Nous avons appris qu’une requête du navigateur est associée à une route, puis à un contrôleur. Les données peuvent être envoyées avec des formulaires GET, POST, PUT ou DELETE. Controller : appel les model ou service necessaire,et les models verifie la validation des donnees puis appel la base de donnees 
Dans notre projet actuel , nous avons commis l'erreur de ne pas suivre cela ,donc dans controller actuellement c'est le bazzar.

**Points à reprendre avec l’enseignant :** 