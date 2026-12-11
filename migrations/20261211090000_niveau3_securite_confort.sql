-- Niveau 3 : sécurité du compte et confort (SQLite).
-- Jetons à usage unique (réinitialisation / vérification e-mail), journal des
-- actions sensibles, préférences utilisateur, historique de commande enrichi.

ALTER TABLE utilisateur ADD COLUMN email_verified_at TEXT;
ALTER TABLE utilisateur ADD COLUMN email_en_attente TEXT;

CREATE TABLE IF NOT EXISTS jeton_compte (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL,
    jeton_hash VARCHAR(255) NOT NULL,
    expire_le TEXT NOT NULL,
    utilise_le TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_jeton_compte_hash_type ON jeton_compte (jeton_hash, type);

CREATE TABLE IF NOT EXISTS journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER REFERENCES utilisateur(id),
    action VARCHAR(80) NOT NULL,
    cible_type VARCHAR(50),
    cible_id INTEGER,
    details VARCHAR(255),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE histo_commande ADD COLUMN ancien_statut_id INTEGER REFERENCES statut(id);
ALTER TABLE histo_commande ADD COLUMN id_utilisateur INTEGER REFERENCES utilisateur(id);

CREATE TABLE IF NOT EXISTS preference_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateur(id) ON DELETE CASCADE,
    langue VARCHAR(5) NOT NULL DEFAULT 'fr',
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    maj_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Stock null = non suivi pour ce plat ; alerte quand stock <= 5.
ALTER TABLE plat ADD COLUMN stock INTEGER;

-- Date des mouvements de caisse (filtrage par date).
ALTER TABLE mvt_caisse ADD COLUMN cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP;
