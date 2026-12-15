-- Données de référence et exemples sans compte ni mot de passe prédéfini.
-- À exécuter après table.sql sur une base SQLite vide.

PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO roles (libelle, permission) VALUES
    ('Visiteur', 'Consulte le menu, les plats, les prix et les disponibilités.'),
    ('Client', 'Passe des commandes, effectue des paiements et consulte son historique.'),
    ('Gestionnaire', 'Gère les plats, les prix, les disponibilités, les commandes, les stocks et les dépenses.'),
    ('Administrateur', 'Gère les comptes, les rôles, les permissions et les paramètres de l''établissement.');

INSERT INTO statut (libelle)
SELECT 'EN_ATTENTE'
WHERE NOT EXISTS (SELECT 1 FROM statut WHERE libelle = 'EN_ATTENTE');

INSERT INTO statut (libelle)
SELECT 'CONFIRMEE'
WHERE NOT EXISTS (SELECT 1 FROM statut WHERE libelle = 'CONFIRMEE');

INSERT INTO statut (libelle)
SELECT 'EN_PREPARATION'
WHERE NOT EXISTS (SELECT 1 FROM statut WHERE libelle = 'EN_PREPARATION');

INSERT INTO statut (libelle)
SELECT 'PRETE'
WHERE NOT EXISTS (SELECT 1 FROM statut WHERE libelle = 'PRETE');

INSERT INTO statut (libelle)
SELECT 'EN_LIVRAISON'
WHERE NOT EXISTS (SELECT 1 FROM statut WHERE libelle = 'EN_LIVRAISON');

INSERT INTO statut (libelle)
SELECT 'LIVREE'
WHERE NOT EXISTS (SELECT 1 FROM statut WHERE libelle = 'LIVREE');

INSERT INTO statut (libelle)
SELECT 'ANNULEE'
WHERE NOT EXISTS (SELECT 1 FROM statut WHERE libelle = 'ANNULEE');

INSERT INTO mode_livraison (libelle)
SELECT 'SUR_PLACE'
WHERE NOT EXISTS (SELECT 1 FROM mode_livraison WHERE libelle = 'SUR_PLACE');

INSERT INTO mode_livraison (libelle)
SELECT 'A_EMPORTER'
WHERE NOT EXISTS (SELECT 1 FROM mode_livraison WHERE libelle = 'A_EMPORTER');

INSERT INTO mode_livraison (libelle)
SELECT 'LIVRAISON'
WHERE NOT EXISTS (SELECT 1 FROM mode_livraison WHERE libelle = 'LIVRAISON');

INSERT INTO type_mvt_argent (libelle)
SELECT 'RECETTE'
WHERE NOT EXISTS (SELECT 1 FROM type_mvt_argent WHERE libelle = 'RECETTE');

INSERT INTO type_mvt_argent (libelle)
SELECT 'DEPENSE'
WHERE NOT EXISTS (SELECT 1 FROM type_mvt_argent WHERE libelle = 'DEPENSE');

INSERT OR IGNORE INTO posts (id, title, content, created_at, updated_at) VALUES
    (1, 'Hello Flight', 'Your first post from the skeleton migration.', datetime('now'), datetime('now')),
    (2, 'Build something great', 'Inject SimplePdo, use ActiveRecord, render with Twig.', datetime('now'), datetime('now'));

INSERT OR IGNORE INTO categorie (id, libelle)
VALUES (1, 'Plats malgaches'), (2, 'Boissons'), (3, 'Desserts');

INSERT OR IGNORE INTO plat
    (id, nom, prix, id_categorie, descriptions, disponible, stock)
VALUES
    (1, 'Romazava', 12000, 1, 'Plat traditionnel malgache à base de viande et de brèdes.', 1, 20),
    (2, 'Ravitoto sy Henakisoa', 14000, 1, 'Ravitoto accompagné de viande de porc.', 1, 15),
    (3, 'Jus de fruit frais', 5000, 2, 'Jus frais de saison.', 1, 30),
    (4, 'Mofo gasy', 3000, 3, 'Petits gâteaux traditionnels malgaches.', 1, 25);

INSERT OR IGNORE INTO client (id, nom, email, adresse)
VALUES (1, 'Client de démonstration', 'client.demo@hotelintsika.local', 'Antananarivo');

INSERT OR IGNORE INTO panier (id_client) VALUES (1);

INSERT OR IGNORE INTO panier_ligne (id_client, id_plat, quantite)
VALUES (1, 1, 1), (1, 3, 2);

INSERT OR IGNORE INTO caisse (id, libelle, montant)
VALUES (1, 'Caisse principale', 50000);

INSERT OR IGNORE INTO commande
    (id, id_client, mode_livraison, adresse_livraison, id_statut, montant_total)
VALUES (1, 1, 3, 'Antananarivo', 2, 22000);

INSERT OR IGNORE INTO commande_ligne
    (id_commande, id_plat, quantite, prix_unitaire)
VALUES (1, 1, 1, 12000), (1, 3, 2, 5000);

INSERT OR IGNORE INTO histo_commande
    (id, id_commande, id_statut, ancien_statut_id)
VALUES (1, 1, 1, NULL), (2, 1, 2, 1);

INSERT OR IGNORE INTO paiement (id, id_commande, id_statut, montant, paye_par)
VALUES (1, 1, 2, 22000, 'Client de démonstration');

INSERT OR IGNORE INTO mvt_caisse
    (id, libelle, montant, id_caisse, id_type_mvt_argent)
VALUES (1, 'Paiement commande de démonstration', 22000, 1, 1);
