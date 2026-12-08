# Utiliser la base SQLite

Depuis la racine du projet, créez la configuration locale si elle n'existe pas, puis appliquez les migrations SQLite :

```bash
cp app/config/config_sample.php app/config/config.php
php runway migrate
```

Le fichier modèle configure déjà SQLite et utilise `database.sqlite` à la racine du projet. Si vous voulez définir ces valeurs explicitement, faites-le après avoir copié le fichier :

```bash
php runway config:set database.driver sqlite
php runway config:set database.file_path database.sqlite
php runway migrate
```

Les valeurs initiales des statuts de commande et des modes de livraison sont ajoutées par une migration versionnée. Pour appliquer toutes les migrations en attente, y compris ces données :

```bash
php runway migrate
```

Ouvrez ensuite la base dans le terminal :

```bash
sqlite3 database.sqlite
```

Dans l'invite `sqlite>`, listez les tables et consultez leur structure :

```sql
.tables
.schema utilisateur
.headers on
.mode column
```

## Insérer des données

Créer les rôles utilisés par l'application (les identifiants `1` et `2` correspondent respectivement à admin et responsable) :

```sql
INSERT OR IGNORE INTO roles (id, libelle) VALUES
    (1, 'admin'),
    (2, 'responsable');
```

Ajouter une catégorie et un plat :

```sql
INSERT INTO categorie (libelle) VALUES ('Boissons');
INSERT INTO plat (nom, prix, id_categorie) VALUES ('Jus', 5000, last_insert_rowid());
```

Ajouter un utilisateur : `mot_de_passe_hash` doit contenir un hash créé avec PHP, jamais le mot de passe en clair.

```bash
php -r 'echo password_hash("REMPLACER_PAR_UN_MOT_DE_PASSE", PASSWORD_DEFAULT), PHP_EOL;'
```

Copiez le hash affiché dans cette commande SQL, en remplaçant `COLLER_LE_HASH_ICI` :

```sql
INSERT INTO utilisateur (nom, email, mot_de_passe_hash, id_role)
VALUES ('Nom Prénom', 'utilisateur@example.com', 'COLLER_LE_HASH_ICI', 2);
```

## Consulter des données

À exécuter dans l'invite `sqlite>` :

```sql
SELECT id, nom, email, id_role, actif FROM utilisateur;
SELECT id, libelle FROM roles;
SELECT id, libelle FROM statut;
SELECT id, libelle FROM mode_livraison;
SELECT id, libelle FROM categorie;
SELECT id, nom, prix, id_categorie, disponible FROM plat;
```

Quitter SQLite :

```sql
.quit
```

Le chemin `database.sqlite` doit correspondre à `DB_SQLITE_PATH` utilisé par l'application. Si la base est ailleurs, passez son chemin à `sqlite3` et à `DB_SQLITE_PATH`.
