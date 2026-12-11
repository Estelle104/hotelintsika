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
| … | … | … |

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
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1: Estelle104 | Backend, base de données et sécurité |
| Membre 2: AndryKT | Interfaces, intégration frontend et ergonomie |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
