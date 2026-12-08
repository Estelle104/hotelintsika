INSERT OR IGNORE INTO roles (libelle, permission) VALUES
    ('Visiteur', 'Consulte le menu, les plats, les prix et les disponibilités.'),
    ('Client', 'Passe des commandes, effectue des paiements et consulte son historique.'),
    ('Gestionnaire', 'Gère les plats, les prix, les disponibilités, les commandes, les stocks et les dépenses.'),
    ('Administrateur', 'Gère les comptes, les rôles, les permissions et les paramètres de l''établissement.');
