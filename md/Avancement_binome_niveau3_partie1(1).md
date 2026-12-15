# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur pour toutes les listes (clients : recherche + tri + pagination ; commandes : statut/date/client ; plats : recherche/catégorie/disponibilité/stock bas ; paiements et mouvements : type/date ; utilisateurs : recherche + pagination)
- [x] La suppression logique (`supprime_le`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour (dans ce dépôt : `migrations/` fait office de schema + seed, rejoués par `php runway migrate`)

**Points du niveau 2 encore fragiles à corriger avant de continuer :** l'API v1 publique (`/api/v1/commandes`) n'est pas encore protégée par un jeton ; les modèles ActiveRecord générés hors `Commande` sont peu utilisés par le web (les contrôleurs passent par `SimplePdo`), et PHPStan signale encore une dette sur ces modèles.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11-12-26 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11-12-26 |
| 3 | Journal des actions sensibles | Terminé | 15-12-26 |
| 4 | Historique des changements de statut des commandes | Terminé | 11-12-26 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 15-12-26 |
| 6 | Jalon de la partie 1 | En cours | 11-12-26 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Lien de réinitialisation envoyé (envoi simulé) | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Page de saisie du nouveau mot de passe | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Jeton à usage unique, invalidé après emploi | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Message identique que le compte existe ou non | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure pour la réinitialisation du mot de passe (usage immédiat et sensible), 48 heures pour la vérification d'adresse e-mail (l'utilisateur peut mettre plus de temps à consulter sa boîte).
- Jeton stocké en clair ou haché, avec la raison : haché (SHA-256) dans `jeton_compte` — si la base fuit, le lien reste inutilisable ; le jeton clair (32 octets aléatoires) n'existe que dans le lien envoyé.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé, le lien est écrit dans `app/log/liens-envoyes.log` (gitignored), limite de 3 demandes/heure/compte.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton est valable une heure, est stocké sous forme hachée et est envoyé dans un fichier de log simulant l’e-mail. Il expire pour limiter les risques liés à un lien volé et ne peut être utilisé qu’une seule fois.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (`email_verified_at`) | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Lien de vérification envoyé à l'inscription | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Renvoi possible du lien | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | Non retenu | — |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

L’accès reste possible avant vérification afin de ne pas bloquer la commande. Un message invite l’utilisateur à vérifier son adresse et une nouvelle adresse doit être confirmée avant de remplacer l’ancienne.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `journal_actions` ajoutée au schéma | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Connexions échouées enregistrées | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Changements de rôle enregistrés | [x] | 15-12-26 | ETU004185 + ETU004219 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée | Détecter les tentatives d'accès incorrectes. |
| Mot de passe réinitialisé | Garder une trace d'une modification sensible. |
| Adresse e-mail vérifiée | Confirmer la validation de l'adresse. |
| Suppression d'une donnée | Identifier l'auteur d'une suppression. |
| Rôle modifié (`role_modifie`, avec ancien → nouveau rôle) | Garder la trace des attributions de droits sensibles. |
| Compte activé/désactivé | Savoir qui a coupé ou rouvert l'accès d'un compte. |
| Mot de passe modifié depuis le profil | Tracer un changement de secret hors réinitialisation. |
| Élément restauré / supprimé définitivement (corbeille) | Prouver les opérations irréversibles faites depuis la corbeille. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Enregistrement automatique à chaque changement de statut | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Affichage chronologique dans le détail d'une commande | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Transitions autorisées :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| EN_ATTENTE | CONFIRMEE, ANNULEE | Gestionnaire, administrateur |
| CONFIRMEE | EN_PREPARATION, ANNULEE | Gestionnaire, administrateur |
| EN_PREPARATION | PRETE, ANNULEE | Gestionnaire, administrateur |
| PRETE | EN_LIVRAISON, LIVREE, ANNULEE | Gestionnaire, administrateur |
| EN_LIVRAISON | LIVREE | Gestionnaire, administrateur |
| LIVREE / ANNULEE | (aucune : états terminaux) | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé, test `testReinitialiserRefuseUnJetonExpire` |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé au 2ᵉ emploi, test `testReinitialiserAccepteUnJetonValideUneSeuleFois` |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Messages identiques comparés dans `testDemandeReinitialisationMemeMessagePourAdresseInconnue` (aucun jeton créé pour l'adresse inconnue) |
| Plusieurs demandes rapprochées | Limite appliquée | 3 jetons maximum par heure vérifiés dans `testDemandeReinitialisationLimiteeATroisParHeure` |
| Accès au journal avec un compte non administrateur | Refus (403) | Refus vérifié en réel (compte gestionnaire → 403 sur les routes admin), 15-12-26 |
| Changement de statut non autorisé par un utilisateur | Refus | Refusé côté serveur : transitions contrôlées dans `changerStatut` (400 si transition interdite, 403 si rôle client) |

**Autres tests réalisés :** PHPUnit : 85 tests réussis (suite complète, 15-12-26), dont les tests de réinitialisation ci-dessus, `UtilisateurControllerTest` (rôle, dernier administrateur, journal), `CorbeilleControllerTest` (suppression définitive refusée si données liées, CSRF), `ModeLivraisonControllerTest`, `CompteControllerTest` (préférences, ancien mot de passe). Parcours réels vérifiés au navigateur via curl : connexion des 3 rôles, pages paiements/caisses/modes de livraison, paiement client de bout en bout (201), API v1 (200/404).

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails simulés)
- [x] `schema.sql` et `seed.sql` à jour (équivalent dépôt : migrations SQLite rejouées par `php runway migrate`, dont `20261215100000_seed_donnees_test.sql`)
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Sécurité du compte | ChatGPT/Codex | Analyser les fonctionnalités manquantes du niveau 3. | Comparaison avec les routes, contrôleurs, migrations et tests du dépôt. | Liste des fonctionnalités absentes et partielles établie. |
| Réinitialisation et vérification e-mail | ChatGPT/Codex | Relier les méthodes déjà présentes aux routes et à l'interface. | Vérification des contrôleurs, des vues et exécution de PHPUnit. | Routes ajoutées et lien « Mot de passe oublié ? » ajouté à la connexion. |
| Journal des actions | ChatGPT/Codex | Ajouter un écran administrateur avec filtres et pagination. | Vérification de la restriction de rôle et de la syntaxe PHP. | Contrôleur, vue et route `/admin/journal` ajoutés. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première vérification avait conclu que la vérification e-mail était absente. La recherche dans les migrations, `CompteController` et `JetonCompte` a montré qu'elle était déjà codée mais que sa route manquait. La route a donc été ajoutée au lieu de réécrire la fonctionnalité.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11-12-26 | Non précisée | Ajout des routes de réinitialisation et de vérification e-mail, page administrateur du journal avec pagination et filtres, liens visibles dans l'interface et correction de deux erreurs de syntaxe. | Ajouter les tests de sécurité dédiés, journaliser les changements de rôle et créer `schema.sql` et `seed.sql`. | Aucun blocage majeur. |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004185) | Backend, sécurité, base de données et tests. |
| Membre 2 (ETU004219) | Interfaces, intégration frontend, ergonomie et documentation. |

---

## Bilan de la partie 1

**Points réussis :** Les routes de réinitialisation du mot de passe et de vérification e-mail sont accessibles. Le journal des actions dans: administrateur avec pagination et filtres. L'historique des statuts conserve l'ancien statut et l'utilisateur responsable.

**Difficultés principales :** La synchronisation entre les migrations et les documents demandés, la vérification des droits sur les routes et la mise en place d'un journal sans enregistrer de données sensibles.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un jeton doit être imprévisible, expirer et être utilisable une seule fois. Le serveur doit contrôler les rôles et enregistrer les actions sensibles sans stocker les mots de passe ni les jetons.

**Points à reprendre avec l'enseignant :** Valider l'accès avant vérification e-mail, le format attendu de `schema.sql` et `seed.sql`, et la nécessité de fournir des captures des tests manuels.
