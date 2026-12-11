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

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11-12-26 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11-12-26 |
| 3 | Journal des actions sensibles | En cours | 11-12-26 |
| 4 | Historique des changements de statut des commandes | Terminé | 11-12-26 |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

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

- Durée de validité du jeton et raison de ce choix : …
- Jeton stocké en clair ou haché, avec la raison : …
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : …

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
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| … | … |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Enregistrement automatique à chaque changement de statut | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Affichage chronologique dans le détail d'une commande | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| … | … | … |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | … |
| Jeton de réinitialisation déjà utilisé | Refusé | … |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | … |
| Plusieurs demandes rapprochées | Limite appliquée | … |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
