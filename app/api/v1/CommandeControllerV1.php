<?php

use App\Model\CommandeModel;

class CommandeControllerV1
{
    private static function modele(): CommandeModel
    {
        // Flight::db() est mappée dans app/config/services.php ($app->map('db')),
        // méthode dynamique inconnue de l'analyse statique.
        // @phpstan-ignore-next-line
        return new CommandeModel(Flight::db());
    }

    public static function lister(): void
    {
        $modele = self::modele();
        $liste = $modele->lister();
        Reponse::ok($liste, 200);
    }

    public static function lire(string $id): void
    {
        $modele = self::modele();
        $commande = $modele->trouver((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }
        Reponse::ok($commande, 200);
    }
}
