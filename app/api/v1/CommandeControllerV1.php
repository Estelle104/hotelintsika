<?php 

use App\Model\CommandeModel as CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        // Flight::json($liste, 200);
        Reponse::ok($liste, 200);
    }

    public static function lire(string $id): void
    {
        $id = (int) $id; 
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            // Flight::halt(404, 'Commande non trouvée');
            // Flight::json([
            //     'status' => 404,
            //     'message' => 'Commande non trouvée'
            // ]);
            Reponse::erreur('Commande non trouvée', 404);
        }
        Flight::json($commande, 200);
    }
}