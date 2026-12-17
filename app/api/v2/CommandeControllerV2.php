<?php

use App\Model\CommandeModel as CommandeModel;
use App\api\v2\CommandePresenterV2 as CommandePresenterV2;

class CommandeControllerV2{

    private static function donneesJson(): ?array
    {
        $donnees = json_decode(Flight::request()->getBody(), true);
        return is_array($donnees) ? $donnees : null;
    }

    /** @return array<string, string> */
    private static function valider(array $donnees, bool $creation = false): array
    {
        $erreurs = [];
        if ($donnees === []) {
            return ['corps' => 'Le corps JSON ne peut pas être vide.'];
        }

        if ($creation && !isset($donnees['id_client'])) {
            $erreurs['id_client'] = 'Le client est obligatoire.';
        }
        if (isset($donnees['id_client']) && (!is_numeric($donnees['id_client']) || (int) $donnees['id_client'] < 1)) {
            $erreurs['id_client'] = 'Le client doit être un identifiant positif.';
        }
        if ($creation && !isset($donnees['montant_total'])) {
            $erreurs['montant_total'] = 'Le montant est obligatoire.';
        }
        if (isset($donnees['montant_total']) && (!is_numeric($donnees['montant_total']) || (int) $donnees['montant_total'] <= 0)) {
            $erreurs['montant_total'] = 'Le montant doit être positif.';
        }
        if (isset($donnees['date_commande']) && !is_string($donnees['date_commande'])) {
            $erreurs['date_commande'] = 'La date est invalide.';
        }

        return $erreurs;
    }

    private static function erreurValidation(array $erreurs): void
    {
        Flight::json([
            'erreur' => [
                'code' => 'VALIDATION',
                'message' => 'Les données envoyées sont invalides',
                'champs' => $erreurs
            ]
        ], 400);
    }
    
    public static function lister(): void
    {
        $statut = Flight::request()->query['statut'] ?? null;
        $page = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $limite = min(100, max(1, (int) (Flight::request()->query['limite'] ?? 10)));
        $decalage = ($page - 1) * $limite;
        $commande = CommandeModel::lister($statut, $limite, $decalage);
        $listePresentee = array_map([CommandePresenterV2::class, 'presenter'], $commande);
        Reponse::ok([
            'data' => $listePresentee,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => CommandeModel::compter($statut),
            ],
        ], 200);
    }

    public static function lire(string $id): void
    {
        $id = (int) $id; 
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            Reponse::erreur('Commande non trouvee', 404);
            return;
        }
        $commandePresentee = CommandePresenterV2::presenter($commande);
        Reponse::ok($commandePresentee, 200);
    }

    public static function creer(): void
    {
        $donnees = self::donneesJson();
        if ($donnees === null) {
            self::erreurValidation(['corps' => 'Le corps JSON est invalide.']);
            return;
        }
        $erreurs = self::valider($donnees, true);
        if ($erreurs !== []) {
            self::erreurValidation($erreurs);
            return;
        }
        $commandeModel = new CommandeModel(\Flight::db());
        $id_commande = $commandeModel->creer($donnees);
        $commande = CommandeModel::trouver($id_commande);
        $commandePresentee = CommandePresenterV2::presenter($commande);
        Reponse::ok($commandePresentee, 201);
    }

    public static function modifier(string $id): void
    {
        $id = (int) $id;
        $donnees = self::donneesJson();
        if ($donnees === null) {
            self::erreurValidation(['corps' => 'Le corps JSON est invalide.']);
            return;
        }
        $erreurs = self::valider($donnees);
        if ($erreurs !== []) {
            self::erreurValidation($erreurs);
            return;
        }
        $commandeModel = new CommandeModel(\Flight::db());
        $commandeExistante = CommandeModel::trouver($id);
        if ($commandeExistante === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }

        $commandeModifier = $commandeModel->modifier($id, $donnees);
        if (!$commandeModifier) {
            $erreurs = ['id' => 'Commande non trouvée'];
            self::erreurValidation($erreurs);
            return;
        }
        $commande = CommandeModel::trouver($id);
        $commandePresentee = CommandePresenterV2::presenter($commande);
        Reponse::ok($commandePresentee, 200);
    }

    public static function supprimer(string $id): void
    {
        $id = (int) $id;
        $commandeModel = new CommandeModel(\Flight::db());
        $supprimee = $commandeModel->supprimer($id);
        if (!$supprimee) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }
        Reponse::ok(['message' => 'Commande supprimée avec succès'], 200);
    }
}
