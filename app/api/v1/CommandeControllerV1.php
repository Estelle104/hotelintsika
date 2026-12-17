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

     public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $id = CommandeModel::creer($data);

        Flight::response()->header('Location',"/api/v1/commandes/$id");

        Reponse::ok(['id' => $id], 201);
    }

    public static function modifier(string $id): void {
        $id = (int) $id;
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }
        
        $data = json_decode(Flight::request()->getBody(), true);
        if(!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        CommandeModel::modifier($id, $data);
        Reponse::ok(['message' => 'Commande modifiée avec succès'], 200);
    }

    public static function supprimer(string $id): void {
        $id = (int) $id;
        
        if($commande = CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }
        CommandeModel::supprimer($id);
        Reponse::ok(['message' => 'Commande supprimée avec succès'], 200);
    }
}