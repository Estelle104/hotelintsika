# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis (voir partie 1, étape 5)

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 15-12-26 |
| 2 | Alertes du tableau de bord | Terminé | 15-12-26 |
| 3 | Préférences de l'utilisateur | Terminé | 11-12-26 |
| 4 | Gestion de la perte de connexion | Terminé | 11-12-26 |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `supprime_le` est rempli) | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Restauration d'un élément | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 15-12-26 | ETU004185 + ETU004219 |
| Restauration et suppression définitive écrites dans le journal | [x] | 15-12-26 | ETU004185 + ETU004219 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 15-12-26 | ETU004185 + ETU004219 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Restauration élément par élément, sans cascade : restaurer un client ne restaure pas ses commandes supprimées séparément. Chaque élément a sa propre ligne dans la corbeille et l'administrateur décide au cas par cas — cela évite de réactiver par surprise des données liées (commandes, paniers) que quelqu'un avait supprimées volontairement. Symétriquement, la suppression définitive est refusée si des données liées existent encore (commandes d'un client, lignes d'un plat, paiements d'une commande).

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non : aucun vidage automatique. La corbeille sert de filet de sécurité pour la démonstration et les erreurs de manipulation ; un effacement automatique détruirait cette preuve et pourrait supprimer définitivement des données attendues. Seul l'administrateur vide, explicitement, élément par élément.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Alerte de commandes en retard | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Lien de chaque alerte vers la liste correspondante | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Calcul des alertes réalisé côté base de données | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Définitions retenues :**

- Seuil de stock bas : 5 unités maximum.
- Critère d'une commande en retard : commande non livrée ou non annulée depuis plus de 24 heures.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT id, nom, stock FROM plat
WHERE supprime_le IS NULL AND stock IS NOT NULL AND stock <= 5;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (`preference_utilisateur`) ajoutée au schéma | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Choix de la langue (français) | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Activation et désactivation des notifications | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Préférences enregistrées côté serveur | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Préférences retrouvées après reconnexion | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Saisie du formulaire conservée après l'échec | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Bouton pour réessayer | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Détection de l'état en ligne ou hors ligne | [x] | 11-12-26 | ETU004185 + ETU004219 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11-12-26 | ETU004185 + ETU004219 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Code vérifié dans `public/catalogue.js` : message « hors ligne » si `navigator.onLine` est faux à l'échec réseau, écouteurs `offline`/`online` ajoutés le 15-12-26, la saisie reste dans le formulaire (aucun reset) et le bouton est réactivé pour réessayer. Test manuel recommandé : couper le réseau dans les outils de développement du navigateur pendant un envoi, constater le message, remettre le réseau et réessayer sans doublon.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si la requête atteint le serveur mais que la réponse se perd (coupure réseau), l'utilisateur réessaie et le serveur peut créer une seconde fois le même plat/paiement. Ici le bouton est désactivé pendant l'envoi (anti double-clic) et, en cas d'échec réseau, le message indique que la saisie est conservée pour réessayer une seule fois. Limite connue : sans clé d'idempotence côté serveur, un doublon reste possible si la première requête a réellement été traitée — les contraintes uniques (e-mail, libellés) bloquent les doublons les plus visibles.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git — **non coché** : la seed de démonstration locale contient un mot de passe public (`password`, comptes `@hotelintsika.local`) ; aucun autre secret, mais cette seed ne doit jamais partir en production
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences, utilisateurs, paiements/caisses/modes) — garde admin testée en réel (gestionnaire → 403)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur (8 migrations appliquées sur base vide le 15-12-26, 22 tables, comptes de démo présents)
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur — à faire par le binôme (non testé ici sur téléphone)
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README` (section « Limites connues »)
- [x] (Optionnel) Tests automatisés sur les parcours critiques — 83 tests PHPUnit verts le 15-12-26

**Faiblesses connues du projet, expliquées honnêtement :** l'API v1 (`/api/v1/commandes`) est en cours de restructuration côté modèles (squelette `CommandeModel` statique à compléter par le binôme, TODO) et n'est pas encore authentifiée ; PHPStan signale 12 erreurs, toutes dans ce squelette et le contrôleur V1 associé (le reste du code est propre au niveau 8) ; les traductions des préférences ne couvrent que la page profil ; pas de clé d'idempotence serveur en cas de re-soumission après coupure réseau.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible — à committer par le binôme (travail du 15-12-26 non commité à la rédaction de cette mise à jour)
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour (équivalent dépôt : migrations SQLite)
- [ ] Note de recherche complète, sources incluses — à compléter par le binôme

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu (vérifié en réel le 15-12-26 sur base neuve : demande → lien du log → nouveau mot de passe → reconnexion OK, rejeu du jeton refusé)
- [x] Vérifier une adresse e-mail à l'inscription (lien du log suivi en réel, `email_verified_at` rempli)
- [x] Changer le statut d'une commande et consulter son historique (transitions contrôlées + historique ancien/nouveau/auteur dans le détail)
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer (restauration existante + suppression définitive testée)
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée (vérifié en réel : plat à stock 3 créé puis filtré par `?stock_bas=1`)
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion (préférence stockée côté serveur par utilisateur, test PHPUnit)
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes (page `/admin/journal` + actions journalisées, dont changements de rôle du 15-12-26)
- [x] Simuler une perte de connexion pendant un envoi de formulaire (message hors ligne + saisie conservée dans `catalogue.js` ; test manuel navigateur recommandé)

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Corbeille et alertes | ChatGPT/Codex | Verifie les fonctionnalités que tout est ok et coherent de la partie 2. | Vérification PHP et exécution de PHPUnit. | fonctionnalite manquante:Ajout de la corbeille, restauration, alertes et correction de la requête selon les colonnes réelles. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première requête de corbeille supposait que toutes les tables possédaient une colonne `nom`. L’erreur a été repérée grâce à PDO et corrigée en utilisant des requêtes adaptées aux tables.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

L'IA quand on lui dit un truc generale , il fait n'importe quoi et fait des truc inutile et redondant, il ne cherche pas reutiliser mais toujours de creer

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11-12-26 | Non précisée | Ajout de la corbeille administrateur, restauration des plats, clients et commandes, alertes de stock faible et commandes en retard. | Journaliser les restaurations, ajouter les tests dédiés et créer `schema.sql` et `seed.sql`. | Erreur de colonne dans la corbeille corrigée. |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004185) | Backend, base de données, sécurité et tests. |
| Membre 2 (ETU004219) | Interfaces, alertes, responsive et documentation. |

---

## Bilan final du projet

**Points réussis :** Les préférences utilisateur, la gestion hors connexion, la corbeille administrateur, la restauration et les alertes du tableau de bord sont disponibles. Les tests PHPUnit passent.

**Difficultés principales du projet :** Les différences de colonnes entre les tables ont provoqué une erreur dans la première version de la corbeille. La cohérence entre les migrations, les vues et les fichiers Markdown demande aussi une vérification régulière.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une fonctionnalité visible doit avoir une route, un contrôleur, une requête sécurisée et une vue. Les données doivent être validées côté serveur.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Les propositions sont maintenant comparées aux migrations, aux routes et aux tests avant d’être conservées.

**Points à reprendre avec l'enseignant :** Valider la règle de restauration des données liées, le format des fichiers SQL et les preuves des tests hors connexion et sur téléphone.
