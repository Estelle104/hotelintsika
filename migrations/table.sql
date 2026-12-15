-- Schema SQLite complet de Hotelintsika.
-- Script de bootstrap manuel pour une nouvelle base vide.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    content TEXT,
    created_at TEXT,
    updated_at TEXT
);

CREATE TABLE IF NOT EXISTS roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(20) NOT NULL UNIQUE,
    permission VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL CHECK (trim(nom) <> ''),
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    id_role INTEGER NOT NULL REFERENCES roles(id),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    email_verified_at TEXT,
    email_en_attente TEXT
);

CREATE TABLE IF NOT EXISTS client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER UNIQUE REFERENCES utilisateur(id),
    nom VARCHAR(100) NOT NULL CHECK (trim(nom) <> ''),
    telephone VARCHAR(30) UNIQUE,
    email VARCHAR(150),
    adresse VARCHAR(255),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    supprime_le TEXT,
    deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL
);

CREATE TABLE IF NOT EXISTS categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50) NOT NULL UNIQUE CHECK (trim(libelle) <> ''),
    supprime_le TEXT,
    deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL
);

CREATE TABLE IF NOT EXISTS plat (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL CHECK (trim(nom) <> ''),
    prix INTEGER NOT NULL CHECK (prix > 0),
    id_categorie INTEGER NOT NULL REFERENCES categorie(id),
    descriptions VARCHAR(255),
    photo_url VARCHAR(255),
    disponible INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0, 1)),
    supprime_le TEXT,
    stock INTEGER,
    deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL
);

CREATE TABLE IF NOT EXISTS panier (
    id_client INTEGER PRIMARY KEY REFERENCES client(id) ON DELETE CASCADE,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS panier_ligne (
    id_client INTEGER NOT NULL,
    id_plat INTEGER NOT NULL REFERENCES plat(id),
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    PRIMARY KEY (id_client, id_plat),
    FOREIGN KEY (id_client) REFERENCES panier(id_client) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS statut (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS mode_livraison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_client INTEGER NOT NULL REFERENCES client(id),
    cree_par INTEGER REFERENCES utilisateur(id),
    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    mode_livraison INTEGER REFERENCES mode_livraison(id),
    adresse_livraison VARCHAR(255),
    id_statut INTEGER REFERENCES statut(id),
    supprime_le TEXT,
    montant_total BIGINT NOT NULL CHECK (montant_total > 0),
    deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL
);

CREATE TABLE IF NOT EXISTS commande_ligne (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_commande INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE,
    id_plat INTEGER NOT NULL REFERENCES plat(id),
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire > 0),
    UNIQUE (id_commande, id_plat)
);

CREATE TABLE IF NOT EXISTS histo_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_commande INTEGER REFERENCES commande(id),
    daty TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_statut INTEGER REFERENCES statut(id),
    ancien_statut_id INTEGER REFERENCES statut(id),
    id_utilisateur INTEGER REFERENCES utilisateur(id)
);

CREATE TABLE IF NOT EXISTS paiement (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_commande INTEGER NOT NULL REFERENCES commande(id),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_statut INTEGER REFERENCES statut(id),
    montant BIGINT NOT NULL CHECK (montant > 0),
    paye_par VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS caisse (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50) NOT NULL UNIQUE,
    montant BIGINT NOT NULL CHECK (montant > 0)
);

CREATE TABLE IF NOT EXISTS type_mvt_argent (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS mvt_caisse (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50) NOT NULL,
    montant BIGINT NOT NULL CHECK (montant > 0),
    id_caisse INTEGER REFERENCES caisse(id),
    id_type_mvt_argent INTEGER REFERENCES type_mvt_argent(id),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS jeton_compte (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL,
    jeton_hash VARCHAR(255) NOT NULL,
    expire_le TEXT NOT NULL,
    utilise_le TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_jeton_compte_hash_type
    ON jeton_compte (jeton_hash, type);

CREATE TABLE IF NOT EXISTS journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER REFERENCES utilisateur(id),
    action VARCHAR(80) NOT NULL,
    cible_type VARCHAR(50),
    cible_id INTEGER,
    details VARCHAR(255),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS preference_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateur(id) ON DELETE CASCADE,
    langue VARCHAR(5) NOT NULL DEFAULT 'fr',
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    maj_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
