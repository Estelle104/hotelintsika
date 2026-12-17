<?php
namespace App\api\v2;

class CommandePresenterV2
{
    public static function presenter(array $c): array
    {
        return [
            'id' => (int) $c['id'],
            'client' => $c['client'],
            'montant' => [
                'valeur' => (int) $c['montant'],
                'devise' => 'MGA'
            ],
            'statut' => $c['statut'],
            'date_commande' => substr($c['date_commande'], 0, 10)
        ];
    }
}
