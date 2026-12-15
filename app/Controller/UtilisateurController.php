<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Journal;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;

/**
 * Gestion des comptes utilisateurs et des rôles (administrateur uniquement,
 * garde dans routes.php). Chaque changement sensible est journalisé.
 */
class UtilisateurController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /** GET /admin/utilisateurs */
    public function index(): void
    {
        $requete = $this->app->request()->query;
        $recherche = is_string($requete->q ?? null) ? trim($requete->q) : '';
        $page = filter_var($requete->page ?? 1, FILTER_VALIDATE_INT);
        $page = is_int($page) && $page > 0 ? $page : 1;
        $parPage = 20;

        $conditions = [];
        $params = [];

        if ($recherche !== '') {
            $conditions[] = '(u.nom LIKE ? OR u.email LIKE ?)';
            $params[] = '%' . $recherche . '%';
            $params[] = '%' . $recherche . '%';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM utilisateur u' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min($page, $pages);

        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.email, u.id_role, u.actif, u.cree_le, r.libelle AS role
             FROM utilisateur u
             INNER JOIN roles r ON r.id = u.id_role'
            . $where .
            ' ORDER BY u.cree_le DESC, u.id DESC LIMIT ? OFFSET ?'
        );
        foreach ($params as $position => $valeur) {
            $stmt->bindValue($position + 1, $valeur);
        }
        $stmt->bindValue(count($params) + 1, $parPage, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();

        $rolesStmt = $this->db->prepare('SELECT id, libelle FROM roles ORDER BY id');
        $rolesStmt->execute();

        $message = $this->session->get('utilisateurs_message');
        $erreur = $this->session->get('utilisateurs_erreur');
        $this->session->set('utilisateurs_message', null);
        $this->session->set('utilisateurs_erreur', null);

        $this->app->render('admin/utilisateurs', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'utilisateurs' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'roles' => $rolesStmt->fetchAll(PDO::FETCH_ASSOC),
            'recherche' => $recherche,
            'page' => $page,
            'pages' => $pages,
            'message' => is_string($message) ? $message : '',
            'erreur' => is_string($erreur) ? $erreur : '',
        ]);
    }

    /** POST /admin/utilisateurs/@id/role */
    public function changerRole(string $id): void
    {
        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $idCible = filter_var($id, FILTER_VALIDATE_INT);

        if ($idCible === false || $idCible <= 0) {
            $this->redirectionErreur('Utilisateur introuvable.');
            return;
        }

        $nouveauRole = filter_var($this->app->request()->data->id_role ?? null, FILTER_VALIDATE_INT);
        $rolesAutorises = [UserRole::VISITEUR, UserRole::CLIENT, UserRole::GESTIONNAIRE, UserRole::ADMINISTRATEUR];

        if ($nouveauRole === false || !in_array($nouveauRole, $rolesAutorises, true)) {
            $this->redirectionErreur('Rôle sélectionné invalide.');
            return;
        }

        if ($idCible === (int) $this->session->get('utilisateur_id')) {
            $this->redirectionErreur('Vous ne pouvez pas modifier votre propre rôle.');
            return;
        }

        $cible = $this->chargerUtilisateur($idCible);

        if ($cible === null) {
            $this->redirectionErreur('Utilisateur introuvable.');
            return;
        }

        if (
            (int) $cible['id_role'] === UserRole::ADMINISTRATEUR
            && $nouveauRole !== UserRole::ADMINISTRATEUR
            && (int) $cible['actif'] === 1
            && $this->nombreAdministrateursActifs() <= 1
        ) {
            $this->redirectionErreur('Impossible de retirer le rôle au dernier administrateur actif.');
            return;
        }

        $stmt = $this->db->prepare('UPDATE utilisateur SET id_role = ? WHERE id = ?');
        $stmt->execute([$nouveauRole, $idCible]);

        (new Journal($this->db))->enregistrer(
            (int) $this->session->get('utilisateur_id'),
            'role_modifie',
            'utilisateur',
            $idCible,
            (string) $cible['role'] . ' → ' . $this->libelleRole($nouveauRole)
        );

        $this->redirectionSucces('Rôle de ' . (string) $cible['nom'] . ' mis à jour.');
    }

    /** POST /admin/utilisateurs/@id/actif — active/désactive le compte. */
    public function basculerActif(string $id): void
    {
        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $idCible = filter_var($id, FILTER_VALIDATE_INT);

        if ($idCible === false || $idCible <= 0) {
            $this->redirectionErreur('Utilisateur introuvable.');
            return;
        }

        if ($idCible === (int) $this->session->get('utilisateur_id')) {
            $this->redirectionErreur('Vous ne pouvez pas désactiver votre propre compte.');
            return;
        }

        $cible = $this->chargerUtilisateur($idCible);

        if ($cible === null) {
            $this->redirectionErreur('Utilisateur introuvable.');
            return;
        }

        $nouvelActif = (int) $cible['actif'] === 1 ? 0 : 1;

        if (
            $nouvelActif === 0
            && (int) $cible['id_role'] === UserRole::ADMINISTRATEUR
            && $this->nombreAdministrateursActifs() <= 1
        ) {
            $this->redirectionErreur('Impossible de désactiver le dernier administrateur actif.');
            return;
        }

        $stmt = $this->db->prepare('UPDATE utilisateur SET actif = ? WHERE id = ?');
        $stmt->execute([$nouvelActif, $idCible]);

        (new Journal($this->db))->enregistrer(
            (int) $this->session->get('utilisateur_id'),
            $nouvelActif === 1 ? 'compte_active' : 'compte_desactive',
            'utilisateur',
            $idCible
        );

        $this->redirectionSucces(
            $nouvelActif === 1
                ? 'Compte de ' . (string) $cible['nom'] . ' réactivé.'
                : 'Compte de ' . (string) $cible['nom'] . ' désactivé.'
        );
    }

    /** @return array<string,mixed>|null */
    private function chargerUtilisateur(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.email, u.id_role, u.actif, r.libelle AS role
             FROM utilisateur u
             INNER JOIN roles r ON r.id = u.id_role
             WHERE u.id = ?'
        );
        $stmt->execute([$id]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($utilisateur) ? $utilisateur : null;
    }

    private function nombreAdministrateursActifs(): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM utilisateur WHERE id_role = ? AND actif = 1'
        );
        $stmt->execute([UserRole::ADMINISTRATEUR]);

        return (int) $stmt->fetchColumn();
    }

    private function libelleRole(int $roleId): string
    {
        $stmt = $this->db->prepare('SELECT libelle FROM roles WHERE id = ?');
        $stmt->execute([$roleId]);
        $libelle = $stmt->fetchColumn();

        return is_string($libelle) ? $libelle : (string) $roleId;
    }

    private function obtenirJetonCsrf(): string
    {
        $token = $this->session->get('catalogue_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('catalogue_csrf_token', $token);
        }

        return $token;
    }

    private function verifierJetonCsrf(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? null;
        $expectedToken = $this->session->get('catalogue_csrf_token');

        if (
            !is_string($submittedToken)
            || !is_string($expectedToken)
            || $expectedToken === ''
            || !hash_equals($expectedToken, $submittedToken)
        ) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return false;
        }

        return true;
    }

    private function redirectionSucces(string $message): void
    {
        $this->session->set('utilisateurs_message', $message);
        $this->app->redirect((string) $this->app->get('flight.base_url') . 'admin/utilisateurs');
    }

    private function redirectionErreur(string $erreur): void
    {
        $this->session->set('utilisateurs_erreur', $erreur);
        $this->app->redirect((string) $this->app->get('flight.base_url') . 'admin/utilisateurs');
    }
}
