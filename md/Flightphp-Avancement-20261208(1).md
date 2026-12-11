# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Estelle104 |
| ETU 1 (numéro étudiant du membre 1) | ETU004185 |
| Membre 2 (user git) | AndryKT |
| ETU 2 (numéro étudiant du membre 2) | ETU004219 |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | hotelintsika |
| Adresse du dépôt Git |  http://github.com/Estelle104/hotelintsika |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | À faire | 08-12-26 |
| 2 | Commandes et lignes de commande | À faire | 08-12-26 |
| 3 | Tri, recherche et filtres | À faire | 08-12-26 |
| 4 | Formulaires complets | À faire |  08-12-26 |
| 5 | Suppression logique et suppression définitive | À faire |  11-12-26 |
| 6 | Tableau de bord | À faire |  08-12-26 |
| 7 | Profil et paramètres | À faire | … |
| 8 | Navigation et retours à l'utilisateur | À faire | … |
| 9 | Design finalisé | À faire |  09-12-26 |
| 10 | Jalon final et démonstration | À faire |  10-12-26 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 08-12-26 | ETU004185, ETU004219 |
| Liste des produits avec leur catégorie | [x] |  08-12-26 | ETU004185, ETU004219 |
| Détail d'un produit | [x] | 08-12-26 | ETU004185, ETU004219 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 08-12-26 | ETU004185, ETU004219 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 08-12-26 | ETU004185, ETU004219 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

…

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 08-12-26 | ETU004185, ETU004219 |
| Création d'une commande avec plusieurs lignes | [x] | 08-12-26 | ETU004185, ETU004219 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08-12-26 | ETU004185 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 08-12-26 | ETU004219 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 08-12-26 | ETU004185, ETU004219 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08-12-26 | ETU004185, ETU004219 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 08-12-26 | ETU004185, ETU004219 |
| Annulation d'une commande par le gestionnaire | [ ] | … | … |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

- L’interface affiche le prix et le sous-total du panier.L’interface affiche le prix et le sous-total du panier. Le backend récupère les lignes du panier depuis la base de données.Pour chaque plat, il calcule : $prix * $quantite, Il additionne tous les sous-totaux,  le résultat est enregistré dans la colonne commande.montant_total
- le prix est copié pour s'assurer que ca correspond bien a celui dans le produit et pour eviter que qlq un saisie manuellement et entre des prix bizarre

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**


…

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] |11-12-26 | ETU004219 |
| Recherche textuelle avec délai de déclenchement | [x] | 08-12-26 | ETU004185, ETU004219 |
| Filtres (statut, date, catégorie) | [x] | 08-12-26 | ETU004185, ETU004219 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [ ] | … | … |
| Message clair quand aucun résultat ne correspond | [x] | 08-12-26 | ETU004185, ETU004219 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

…

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription (`POST /inscription`) | `nom` obligatoire ; `prenom` obligatoire ; nom+prénom  `email` obligatoire | Sous chaque champ : « Le nom est obligatoire », « Le prénom est obligatoire », « Nom et prénom réunis : 100 caractères maximum. », « Adresse email invalide », « Cette adresse email est déjà utilisée », « Le mot de passe doit contenir au moins 8 caractères » |
| Connexion (`POST /login`) | `email` oblgatoire format valide ; `mdp` obligatoire. Identifiants inconnus/erreur de mot de passe non distingués. |  « Adresse email obligatoire. » / « Le mot de passe est obligatoire » / « Adresse email ou mot de passe incorrect » ;|
| Plat, création et modification (page gestionnaire) | `nom` obligatoire ; `prix` entier > 0 ; `id_categorie` obligatoire et catégorie existante non supprimée ; `descriptions` ; `disponible` ∈ {0, 1} ;  (contrôlée par MIME réel) | Sous chaque champ, ex. « Le prix doit être un nombre entier supérieur à 0. », « La catégorie sélectionnée est introuvable. », « La photo ne doit pas dépasser 5 Mo. », « Format accepté : JPG, PNG ou WEBP. » |
| Catégorie, création et modification (page gestionnaire) | `libelle` obligatoire, 1 à 50 caractères, unique | Sous `libelle` : « Le nom de la catégorie doit contenir de 1 à 50 caractères. » ou « Ce nom de catégorie est déjà utilisé. » |
| Profil, informations (`POST /profil`) | `nom` obligatoire ; `email` obligatoire format valide et libre | Sous le champ (flash de session après redirection) : « Le nom est obligatoire. », « Veuillez saisir une adresse e-mail valide. », « Cet e-mail est déjà utilisé… » ; nom/e-mail saisis conservés |
| Profil, mot de passe (`POST /profil/mot-de-passe`) | `ancien_mot_de_passe` vérifié contre le hash actuel ; `nouveau_mot_de_passe` ≥ 8 car. ; `confirmation_mot_de_passe` identique au nouveau | Sous le champ : « Votre ancien mot de passe est incorrect. », « Le nouveau mot de passe doit contenir au moins 8 caractères. », « La confirmation du nouveau mot de passe ne correspond pas. » (mots de passe jamais conservés) |
| Quantité au panier (`POST /panier/lignes/@idPlat`, AJAX) | `quantite` entier entre 1 et 1000 ; plat existant, disponible et non supprimé | Sous la quantité : « La quantité doit être comprise entre 1 et 1000. » ; plat indisponible : message global « Plat introuvable ou indisponible. » |
| Création de commande depuis le panier (`POST /commandes`, AJAX) | `mode_livraison` ∈ {SUR_PLACE, A_EMPORTER, LIVRAISON} ; si LIVRAISON, `adresse_livraison` obligatoire ; panier non vide, plats disponibles | Sous les champs : « Choisissez un mode de réception valide. », « L’adresse de livraison est obligatoire pour une livraison. » ; panier vide : message global « Votre panier est vide. » |
| Changement de statut (`PUT /commandes/@id/statut`, AJAX) | `libelle` dans la liste des statuts et transition autorisée depuis le statut courant | Sous le statut : « Le statut sélectionné est invalide. » ; transition refusée : message global « Transition interdite : … » |
| Disponibilité d’un plat (`PUT /plats/@id/disponibilite`, AJAX) | `disponible` ∈ {0, 1} | Sous le champ : « La disponibilité doit être 0 ou 1. » |
| Suppression d’une commande par le client (page commande, AJAX `DELETE`) | Aucun champ : propriétaire uniquement, aucun paiement enregistré | Message global JSON (« Impossible de supprimer cette commande : un paiement est enregistré. ») |
| Recherches et filtres (`GET` : plats `q`/`id_categorie`, commandes `statut`/`du`/`au`/`q`) | Recherche libre tronquée aux espaces ; statut du filtre validé par liste blanche, dates au format `AAAA-MM-JJ` ; valeur invalide ignorée (pas d’erreur affichée) | Aucun message : la valeur saisie reste dans le champ, la liste filtrée s’affiche |


---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Choix d'implémentation :** la base utilisait déjà la colonne francophone `supprime_le` sur `client`, `plat`, `commande` ; la migration `migrations/20261211120000_add_deleted_at_soft_delete.sql` ajoute `supprime_le` à `categorie` (absente) et une colonne `deleted_at` générée (`GENERATED ALWAYS AS (supprime_le) VIRTUAL`) sur les quatre entités concernées, qui la reflète automatiquement. Les requêtes filtrent `supprime_le IS NULL` (= `deleted_at IS NULL`). Application : `php runway migrate`.

| Entité | Suppression normale (logique) | Suppression définitive (administrateur uniquement) |
|---|---|---|
| `client` | `DELETE /clients/@id` (gestionnaire/admin) : remplit `supprime_le`, retire les lignes de panier | `DELETE /clients/@id/definitif` (admin + jeton CSRF) |
| `plat` | Page gestionnaire et `DELETE /plats/@id` : remplit `supprime_le`, retire le plat des paniers | Page (`…/supprimer-definitivement/@id`, garde administrateur) et `DELETE /plats/@id/definitif` (admin + CSRF) |
| `categorie` | Page gestionnaire et `DELETE /categories/@id` : remplit `supprime_le` | Page (`…/supprimer-definitivement/@id`, garde administrateur) et `DELETE /categories/@id/definitif` (admin + CSRF) |
| `commande` | Page gestionnaire, page/commande client (AJAX) et `DELETE /commandes/@id` (propriétaire, gestionnaire ou admin) | Page (`…/supprimer-definitivement/@id`, garde administrateur) et `DELETE /commandes/@id/definitif` (admin + CSRF) |

Non concernées, par décision documentée ci-dessous : `utilisateur` (désactivation par `actif = 0`, jamais supprimé), `paiement`, `mvt_caisse`, `histo_commande` (traçabilité financière et historique, aucune suppression), `caisse`, `statut`, `mode_livraison`, `roles`, `type_mvt_argent` (référentiels sans endpoint de suppression), `panier_ligne`/`commande_ligne` (lignes de composition : retrait physique normal pour le panier).

**Règle choisie pour les données liées et justification :**

- **Client** : suppression (logique et définitive) bloquée s'il existe une commande — active pour la logique, même supprimée logiquement pour la définitive — car la commande est son historique d'achat . Sans commande, suppression logique + lignes de panier supprimées définitivement ; définitive = panier puis client supprimés en transaction. 
- **Plat** : suppression logique toujours possible ; elle retire le plat des paniers mais conserve les lignes de commandes : l'historique garde le nom du plat et le `prix_unitaire` figé au moment de la commande. Suppression définitive bloquée si une ligne de commande référence le plat (409), sinon panier purgé puis plat supprimé en transaction.
- **Catégorie** : suppression logique bloquée tant qu'un plat actif l'utilise (les plats supprimés logiquement ne bloquent pas : la catégorie redevient masquable). Définitive bloquée tant qu'un plat, même supprimé logiquement, la référence encore (clé étrangère) : il faut d'abord supprimer définitivement ses plats ou les déplacer.
- **Commande** : suppression logique possible par le propriétaire ou un gestionnaire/admin, **bloquée si un paiement est enregistré** (pièce comptable rattachée à la caisse) ; les lignes et l'historique de statuts restent en base pendant la suppression logique. Définitive (admin) : même blocage paiement, puis suppression en cascade **manuelle et transactionnelle** des lignes de commande et de l'historique, puis de la commande.
- **Listes et recherches** : toutes les listes, détails, menus, recherches et options de sélection filtrent `supprime_le IS NULL` (clients, plats, catégories y compris les options du formulaire plat, commandes, statistiques du tableau de bord) ; les commandes passées restent lisibles avec le nom d'un plat supprimé logiquement.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | … | … |
| Chiffre d'affaires | [ ] | … | … |
| Commandes en attente | [ ] | … | … |
| Choix de la période | [ ] | … | … |
| Graphique d'évolution adapté à la donnée | [ ] | … | … |
| Totaux identiques à ceux des listes | [ ] | … | … |

**Type de graphique choisi et justification :** …

**Requête SQL principale du tableau de bord (à coller) :**

```sql
…
```

---

## Étape 7 : Profil et paramètres

- [ ] Modification du nom et de l'e-mail
- [ ] Changement de mot de passe avec saisie de l'ancien
- [ ] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** …

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [x] Affichage correct sur téléphone
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

C'est plus ou moins facile a utiliser sauf que lorsd de l'ajoout du panier , les valeurs ne sont pas mis a jour mais reste 0 
---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Analyse du projet | ChatGPT/Codex | Examiner la structure du projet, les routes, les contrôleurs, les vues et l’état d’avancement. | Comparaison avec les fichiers du dépôt et les tests existants. | Identification des fonctionnalités terminées, partielles et restantes. |
| Étape 8 — retours utilisateur | ChatGPT/Codex | Vérifier la présence des messages de succès, des erreurs, des listes vides et des retours après action. | Recherche dans les vues, contrôleurs et `public/catalogue.js`. | État d’avancement corrigé et éléments manquants identifiés. |
| Gestionnaire — suppression des plats | ChatGPT/Codex | Ajouter une confirmation avant la suppression d’un plat. | Tests PHPUnit exécutés : 49 tests réussis. Vérification du formulaire et de la politique CSP. | Ajout de la confirmation dans la vue et du traitement JavaScript associé. |
| Gestionnaire — liste des clients | ChatGPT/Codex | Afficher les clients enregistrés depuis la base SQLite. | Vérification de la requête SQL, de la route et des tests PHPUnit. | Ajout de la page `/gestionnaire/clients`, de la vue et du lien de navigation. |
| Documentation finale | ChatGPT/Codex | Verifier le README et le bilan des binomes. | Relecture des fichiers et comparaison avec les fonctionnalités du dépôt. | Mise à jour de `README.md` et des fichiers Markdown d’avancement. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une proposition initiale indiquait que certains éléments étaient entièrement terminés alors que le code montrait seulement une implémentation partielle, notamment le contrôle des droits sur toutes les routes et la vérification du contraste. Cela a été repéré en recherchant les routes, les middlewares, les vues et les fichiers de migration au lieu de se baser uniquement sur les cases cochées.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Nous avons compris qu’une interface peut afficher un total ou un message, mais que la valeur importante doit être recalculée et contrôlée côté serveur. De la même manière, une route protégée par la connexion n’est pas forcément réservée au bon rôle : il faut vérifier le middleware appliqué à chaque route.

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
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
