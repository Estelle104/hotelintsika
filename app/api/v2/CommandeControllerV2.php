<?php

use App\Model\CommandeModel as CommandeModel;
use App\api\v2\CommandePresenterV2 as CommandePresenterV2;

class CommandeControllerV2{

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
        $limite = Flight::request()->query['limite'] ?? null;
        $decalage = Flight::request()->query['decalage'] ?? 0;
        $commande = CommandeModel::lister($statut, $limite, $decalage);
        $listePresentee = array_map([CommandePresenterV2::class, 'presenter'], $commande);
        Reponse::ok($listePresentee, 200);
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
        $donnees = Flight::request()->data->getData();
        $commandeModel = new CommandeModel(\Flight::db());
        $id_commande = $commandeModel->creer($donnees);
        $commande = CommandeModel::trouver($id_commande);
        $commandePresentee = CommandePresenterV2::presenter($commande);
        Reponse::ok($commandePresentee, 201);
    }

    public static function modifier(string $id): void
    {
        $id = (int) $id;
        $donnees = Flight::request()->data->getData();
        $commandeModel = new CommandeModel(\Flight::db());
        $commandeExistante = CommandeModel::trouver($id);
        if ($commandeExistante === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }

        $commandeModifier = $commandeModel->modifier($id, $donnees);
        if ($commandeModifier === null) {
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
        $commande = $commandeModel->supprimer($id);
        if ($commande === null) {
            Reponse::erreur('Commande non trouvée', 404);
        }
        Reponse::ok(['message' => 'Commande supprimée avec succès'], 200);
    }
}