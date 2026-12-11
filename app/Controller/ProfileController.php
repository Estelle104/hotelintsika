<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOException;

class ProfileController
{
    private Engine $app;
    private Config $config;
    private SimplePdo $db;
    private Session $session;

    public function __construct(
        Engine $app,
        Config $config,
        SimplePdo $db,
        Session $session
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
    }

    public function show(): void
    {
        $utilisateurId = (int) $this->session->get('utilisateur_id');
        if ($utilisateurId <= 0) {
            $this->app->redirect('/login');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.email, u.id_role, r.libelle AS role
             FROM utilisateur u
             INNER JOIN roles r ON r.id = u.id_role
             WHERE u.id = ? AND u.actif = 1'
        );
        $stmt->execute([$utilisateurId]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($utilisateur)) {
            $this->session->clear();
            $this->app->redirect('/login');
            return;
        }

        $succes = $this->session->get('profil_succes');
        $erreur = $this->session->get('profil_erreur');
        $erreursBrutes = $this->session->get('profil_erreurs');
        $ancienBrut = $this->session->get('profil_ancien');
        $this->session->set('profil_succes', null);
        $this->session->set('profil_erreur', null);
        $this->session->set('profil_erreurs', null);
        $this->session->set('profil_ancien', null);

        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if (is_array($erreursBrutes)) {
            foreach ($erreursBrutes as $champ => $message) {
                if (is_string($champ) && is_string($message)) {
                    $erreurs[$champ] = $message;
                }
            }
        }

        /** @var array<string,string> $ancien */
        $ancien = [];

        if (is_array($ancienBrut)) {
            foreach ($ancienBrut as $champ => $valeur) {
                if (is_string($champ) && is_string($valeur)) {
                    $ancien[$champ] = $valeur;
                }
            }
        }

        $this->app->render('profil', [
            'baseUrl' => $this->config->baseUrl(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->jetonCsrf(),
            'utilisateur' => $utilisateur,
            'succes' => is_string($succes) ? $succes : '',
            'erreur' => is_string($erreur) ? $erreur : '',
            'erreurs' => $erreurs,
            'ancien' => $ancien,
        ]);
    }

    public function update(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Action refusée : jeton de sécurité invalide.');
            return;
        }

        $utilisateurId = (int) $this->session->get('utilisateur_id');
        $data = $this->app->request()->data->getData();
        $nom = trim((string) ($data['nom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if ($nom === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom doit contenir au plus 100 caractères.';
        }

        if ($email === '') {
            $erreurs['email'] = 'L’adresse e-mail est obligatoire.';
        } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Veuillez saisir une adresse e-mail valide.';
        }

        if ($erreurs !== []) {
            $this->session->set('profil_erreurs', $erreurs);
            $this->session->set('profil_ancien', ['nom' => $nom, 'email' => $email]);
            $this->app->redirect('/profil');
            return;
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET nom = ?, email = ? WHERE id = ?'
            );
            $stmt->execute([$nom, $email, $utilisateurId]);

            $stmt = $this->db->prepare(
                'UPDATE client SET nom = ?, email = ? WHERE id_utilisateur = ?'
            );
            $stmt->execute([$nom, $email, $utilisateurId]);
            $this->db->commit();

            $this->session->set('utilisateur_nom', $nom);
            $this->session->set('profil_succes', 'Votre nom et votre e-mail ont été enregistrés.');
            $this->app->redirect('/profil');
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->session->set('profil_erreurs', [
                'email' => 'Cet e-mail est déjà utilisé ou les modifications ont échoué.',
            ]);
            $this->session->set('profil_ancien', ['nom' => $nom, 'email' => $email]);
            $this->app->redirect('/profil');
        }
    }

    public function updatePassword(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Action refusée : jeton de sécurité invalide.');
            return;
        }

        $utilisateurId = (int) $this->session->get('utilisateur_id');
        $data = $this->app->request()->data->getData();
        $ancien = (string) ($data['ancien_mot_de_passe'] ?? '');
        $nouveau = (string) ($data['nouveau_mot_de_passe'] ?? '');
        $confirmation = (string) ($data['confirmation_mot_de_passe'] ?? '');

        $stmt = $this->db->prepare(
            'SELECT mot_de_passe_hash FROM utilisateur WHERE id = ?'
        );
        $stmt->execute([$utilisateurId]);
        $hash = $stmt->fetchColumn();

        /** @var array<string,string> $erreursMotDePasse */
        $erreursMotDePasse = [];

        if (
            !is_string($hash)
            || !password_verify($ancien, $hash)
        ) {
            $erreursMotDePasse['ancien_mot_de_passe'] = 'Votre ancien mot de passe est incorrect.';
        } else {
            if (strlen($nouveau) < 8) {
                $erreursMotDePasse['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            }

            if ($nouveau !== $confirmation) {
                $erreursMotDePasse['confirmation_mot_de_passe'] = 'La confirmation du nouveau mot de passe ne correspond pas.';
            }
        }

        if ($erreursMotDePasse !== []) {
            $this->session->set('profil_erreurs', $erreursMotDePasse);
        } else {
            $nouveauHash = password_hash($nouveau, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?'
            );
            $stmt->execute([$nouveauHash, $utilisateurId]);
            $this->session->set('profil_succes', 'Votre mot de passe a été changé.');
        }

        $this->app->redirect('/profil');
    }

    private function jetonCsrf(): string
    {
        $token = $this->session->get('profil_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('profil_csrf_token', $token);
        }
        return $token;
    }

    private function csrfValide(): bool
    {
        $data = $this->app->request()->data->getData();
        $submitted = (string) ($data['csrf_token'] ?? '');
        $expected = $this->session->get('profil_csrf_token');
        return is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $submitted);
    }
}
