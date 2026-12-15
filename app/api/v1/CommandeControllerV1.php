<?php

use App\Model\Commande as CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $modele = new CommandeModel(Flight::db());
        $liste = $modele->lister();
        Reponse::ok($liste, 200);
    }

    public static function lire(string $id): void
    {
        $modele = new CommandeModel(Flight::db());
        $commande = $modele->trouver((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }
        Reponse::ok($commande, 200);
    }
}
