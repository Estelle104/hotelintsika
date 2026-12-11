-- Etapes 4-5 : suppression logique (deleted_at) sur les entites concernees.
-- SQLite uniquement (cahier des charges : sqlite comme bd).
--
-- Choix : le code existant utilise deja la colonne francophone `supprime_le`
-- (client, plat, commande). Pour ne pas casser les requetes existantes, on
-- conserve `supprime_le` comme colonne source et on expose `deleted_at`
-- comme colonne generee qui la reflete automatiquement :
--   deleted_at IS NULL  <=> ligne active (affiche dans les listes)
--   deleted_at NOT NULL <=> ligne supprimee logiquement (masquee)
-- `categorie` ne possedait pas encore de colonne de suppression logique :
-- elle est ajoutee ici (supprime_le + son miroir deleted_at).
ALTER TABLE categorie ADD COLUMN supprime_le TEXT;
ALTER TABLE categorie ADD COLUMN deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL;
ALTER TABLE client ADD COLUMN deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL;
ALTER TABLE plat ADD COLUMN deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL;
ALTER TABLE commande ADD COLUMN deleted_at TEXT GENERATED ALWAYS AS (supprime_le) VIRTUAL;
