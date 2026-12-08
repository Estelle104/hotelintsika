CREATE TABLE roles (
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(20) NOT NULL UNIQUE ,
    permission VARCHAR(255)
);


CREATE TABLE utilisateur (
    id                 SERIAL PRIMARY KEY,
    nom                VARCHAR(100) NOT NULL CHECK (btrim(nom) <> ''),
    email              VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe_hash  VARCHAR(255) NOT NULL,   -- jamais le mot de passe en clair
    id_role             INT REFERENCES roles(id) NOT NULL DEFAULT 1, 
    actif              BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le            TIMESTAMP(0) NOT NULL DEFAULT now()
);


-- Customer
CREATE TABLE client (
    id              SERIAL PRIMARY KEY,
    id_utilisateur  INTEGER UNIQUE REFERENCES utilisateur(id),  -- NULL = client sans compte
    nom          VARCHAR(100) NOT NULL CHECK (btrim(nom) <> ''),
    telephone    VARCHAR(30) UNIQUE,
    email        VARCHAR(150),
    adresse      VARCHAR(255),
    cree_le      TIMESTAMP(0) NOT NULL DEFAULT now(),
    supprime_le  TIMESTAMP(0)                   -- NULL = actif, sinon dans la corbeille
);

-- Category
CREATE TABLE categorie (
    id       SERIAL PRIMARY KEY,
    libelle  VARCHAR(50) NOT NULL UNIQUE CHECK (btrim(libelle) <> '')
);

-- Product
CREATE TABLE plat (
    id            SERIAL PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL CHECK (btrim(nom) <> ''),
    prix          INTEGER NOT NULL CHECK (prix > 0),      -- en ariary
    id_categorie  INTEGER NOT NULL REFERENCES categorie(id),
    descriptions   VARCHAR(255),
    photo_url     VARCHAR(255),
    disponible    BOOLEAN NOT NULL DEFAULT TRUE,
    supprime_le   TIMESTAMP(0)
);

CREATE TABLE panier(
    id_client  INTEGER NOT NULL REFERENCES client(id) ON DELETE CASCADE,
    cree_le    TIMESTAMP(0) NOT NULL DEFAULT now(),
    PRIMARY KEY (id_client)
);

-- Panier du client connecté
CREATE TABLE panier_ligne (
    id_panier REFERENCES panier(id) ON DELETE CASCADE,
    id_plat    INTEGER NOT NULL REFERENCES plat(id),
    quantite   INTEGER NOT NULL CHECK (quantite > 0),
    PRIMARY KEY (id_client, id_plat)
);

CREATE TABLE statut(
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(50)
);

CREATE TABLE mode_livraison(
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(50)
);

-- Order : le statut de la commande est distinct de celui du paiement
CREATE TABLE commande (
    id                 SERIAL PRIMARY KEY,
    id_client          INTEGER NOT NULL REFERENCES client(id),
    cree_par           INTEGER REFERENCES utilisateur(id),
    date_commande      TIMESTAMP(0) NOT NULL DEFAULT now(),
    mode_livraison      INT REFERENCES mode_livraison(id),
    adresse_livraison  VARCHAR(255),
    id_statut INT REFERENCES statut(id),
    supprime_le        TIMESTAMP(0),
    montant_total        BIGINT NOT NULL CHECK (montant_total > 0)  -- somme des lignes de commande
);

-- OrderLine
CREATE TABLE commande_ligne (
    id             SERIAL PRIMARY KEY,
    id_commande    INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE,
    id_plat        INTEGER NOT NULL REFERENCES plat(id),
    quantite       INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire  INTEGER NOT NULL CHECK (prix_unitaire > 0), -- verifie a partir de plat 
    UNIQUE (id_commande, id_plat)
);

CREATE TABLE histo_commande(
    id SERIAL PRIMARY KEY,
    id_commande INT REFERENCES commande(id),
    daty TIMESTAMP(0) NOT NULL DEFAULT now(),
    id_statut INT REFERENCES statut(id)
);

-- doit etre au moment de commande
CREATE TABLE paiement (
    id                     SERIAL PRIMARY KEY,
    id_commande            INTEGER NOT NULL REFERENCES commande(id),
    cree_le                TIMESTAMP(0) NOT NULL DEFAULT now(),
    id_statut               INT REFERENCES statut(id),
    montant                BIGINT NOT NULL CHECK (montant > 0),
    paye_par                VARCHAR(255)
);

CREATE TABLE caisse (
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE,
    montant BIGINT NOT NULL CHECK (montant > 0)
);

CREATE TABLE type_mvt_argent(
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(50)
);

CREATE TABLE mvt_caisse(
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    montant BIGINT NOT NULL CHECK (montant > 0),
    id_caisse INT REFERENCES caisse(id),
    id_type_mvt_caisse INT REFERENCES type_mvt_caisse(id)
);