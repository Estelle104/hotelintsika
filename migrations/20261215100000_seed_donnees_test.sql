-- Données de démonstration pour le développement local et les tests manuels.
-- Ces comptes utilisent tous le mot de passe : password

INSERT OR IGNORE INTO utilisateur
    (id, nom, email, mot_de_passe_hash, id_role, actif)
VALUES
    (1, 'Administrateur Test', 'admin.test@hotelintsika.local',
     '$2y$12$gdYb0seklhU.UtMnVKlzpekoyVNyO5oCucehTxwGW9pI5yGCyV.2W', 4, 1),
    (2, 'Gestionnaire Test', 'gestionnaire.test@hotelintsika.local',
     '$2y$12$gdYb0seklhU.UtMnVKlzpekoyVNyO5oCucehTxwGW9pI5yGCyV.2W', 3, 1),
    (3, 'Client Test', 'client.test@hotelintsika.local',
     '$2y$12$gdYb0seklhU.UtMnVKlzpekoyVNyO5oCucehTxwGW9pI5yGCyV.2W', 2, 1);

INSERT OR IGNORE INTO client (id, id_utilisateur, nom, telephone, email, adresse)
VALUES (1, 3, 'Client Test', '+261340000001', 'client.test@hotelintsika.local',
        'Lot IVT 12, Antananarivo');

INSERT OR IGNORE INTO categorie (id, libelle)
VALUES (1, 'Plats malgaches'), (2, 'Boissons'), (3, 'Desserts');

INSERT OR IGNORE INTO plat
    (id, nom, prix, id_categorie, descriptions, disponible, stock)
VALUES
    (1, 'Romazava', 12000, 1, 'Plat traditionnel malgache à base de viande et de brèdes.', 1, 20),
    (2, 'Ravitoto sy Henakisoa', 14000, 1, 'Ravitoto accompagné de viande de porc.', 1, 15),
    (3, 'Jus de fruit frais', 5000, 2, 'Jus frais de saison.', 1, 30),
    (4, 'Mofo gasy', 3000, 3, 'Petits gâteaux traditionnels malgaches.', 1, 25);

INSERT OR IGNORE INTO panier (id_client) VALUES (1);
INSERT OR IGNORE INTO panier_ligne (id_client, id_plat, quantite)
VALUES (1, 1, 1), (1, 3, 2);

INSERT OR IGNORE INTO caisse (id, libelle, montant)
VALUES (1, 'Caisse principale', 50000);

INSERT OR IGNORE INTO type_mvt_argent (id, libelle)
VALUES (1, 'RECETTE'), (2, 'DEPENSE');

INSERT OR IGNORE INTO commande
    (id, id_client, cree_par, mode_livraison, adresse_livraison, id_statut, montant_total)
VALUES (1, 1, 3, 3, 'Lot IVT 12, Antananarivo', 2, 22000);

INSERT OR IGNORE INTO commande_ligne
    (id_commande, id_plat, quantite, prix_unitaire)
VALUES (1, 1, 1, 12000), (1, 3, 2, 5000);

INSERT OR IGNORE INTO histo_commande (id_commande, id_statut, id_utilisateur)
VALUES (1, 1, 3), (1, 2, 2);

INSERT OR IGNORE INTO paiement (id_commande, id_statut, montant, paye_par)
VALUES (1, 6, 22000, 'Client Test');

INSERT OR IGNORE INTO mvt_caisse
    (id, libelle, montant, id_caisse, id_type_mvt_argent)
VALUES (1, 'Paiement commande #1', 22000, 1, 1);
