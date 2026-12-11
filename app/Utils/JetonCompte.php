<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use PDO;

/**
 * Jetons de compte à usage unique (réinitialisation du mot de passe,
 * vérification de l'adresse e-mail).
 *
 * Le jeton clair n'est jamais stocké : seule son empreinte SHA-256 l'est.
 * Un jeton est valide une seule fois et jusqu'à sa date d'expiration.
 */
final class JetonCompte
{
    public const TYPE_REINITIALISATION = 'reinitialisation_mdp';
    public const TYPE_VERIFICATION_EMAIL = 'verification_email';

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * Génère un jeton, stocke son empreinte et retourne le jeton clair
     * (à transmettre dans le lien envoyé à l'utilisateur).
     */
    public function generer(int $idUtilisateur, string $type, int $dureeHeures = 24): string
    {
        $jetonClair = bin2hex(random_bytes(32));
        $expireLe = gmdate('Y-m-d H:i:s', time() + $dureeHeures * 3600);

        $stmt = $this->db->prepare(
            'INSERT INTO jeton_compte (id_utilisateur, type, jeton_hash, expire_le)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $idUtilisateur,
            $type,
            $this->empreinte($jetonClair),
            $expireLe,
        ]);

        return $jetonClair;
    }

    /**
     * Retrouve un jeton valide (non utilisé, non expiré).
     *
     * @return array{id:int,id_utilisateur:int,expire_le:string}|null
     */
    public function trouverValide(string $jetonClair, string $type): ?array
    {
        if ($jetonClair === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT id, id_utilisateur, expire_le
             FROM jeton_compte
             WHERE jeton_hash = ? AND type = ? AND utilise_le IS NULL
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([$this->empreinte($jetonClair), $type]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($ligne)) {
            return null;
        }

        if ((string) $ligne['expire_le'] < gmdate('Y-m-d H:i:s')) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'id_utilisateur' => (int) $ligne['id_utilisateur'],
            'expire_le' => (string) $ligne['expire_le'],
        ];
    }

    public function marquerUtilise(int $idJeton): void
    {
        $stmt = $this->db->prepare(
            'UPDATE jeton_compte SET utilise_le = CURRENT_TIMESTAMP WHERE id = ? AND utilise_le IS NULL'
        );
        $stmt->execute([$idJeton]);
    }

    /** Invalide les autres jetons encore actifs du même type pour cet utilisateur. */
    public function invaliderAutres(int $idUtilisateur, string $type, int $idJetonConserve): void
    {
        $stmt = $this->db->prepare(
            'UPDATE jeton_compte SET utilise_le = CURRENT_TIMESTAMP
             WHERE id_utilisateur = ? AND type = ? AND id <> ? AND utilise_le IS NULL'
        );
        $stmt->execute([$idUtilisateur, $type, $idJetonConserve]);
    }

    /** Nombre de jetons créés sur la dernière période (limite anti-abus). */
    public function compterRecents(int $idUtilisateur, string $type, int $depuisHeures): int
    {
        $depuis = gmdate('Y-m-d H:i:s', time() - $depuisHeures * 3600);

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM jeton_compte
             WHERE id_utilisateur = ? AND type = ? AND cree_le >= ?'
        );
        $stmt->execute([$idUtilisateur, $type, $depuis]);

        return (int) $stmt->fetchColumn();
    }

    /** Envoi simulé : le lien est écrit dans un fichier de log local (app/log, gitignored). */
    public function envoyerLienSimule(string $destinataire, string $lien): void
    {
        $dossier = dirname(__DIR__) . '/log';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }

        $ligne = gmdate('c') . ' À : ' . $destinataire . ' — Lien : ' . $lien . PHP_EOL;
        file_put_contents($dossier . '/liens-envoyes.log', $ligne, FILE_APPEND | LOCK_EX);
    }

    private function empreinte(string $jetonClair): string
    {
        return hash('sha256', $jetonClair);
    }
}
