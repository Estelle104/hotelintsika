<?php 

use App\Model\Commande as CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        Flight::json($liste, 200);
    }

    public static function lire(int $id): void
    {
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            Flight::halt(404, 'Commande non trouvée');
        }
        Flight::json($commande, 200);
    }
}