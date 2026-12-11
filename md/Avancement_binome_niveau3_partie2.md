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
- [ ] Les tests de sécurité de la partie 1 sont réussis

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | En cours | 11-12-26 |
| 2 | Alertes du tableau de bord | En cours | 11-12-26 |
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
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [ ] | … | … |
| Restauration et suppression définitive écrites dans le journal | [ ] | À compléter | … |
| Règle appliquée aux données liées lors d'une restauration | [ ] | … | … |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

…

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

…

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

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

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
