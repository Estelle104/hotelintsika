<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property int $id_commande @property int $id_plat @property int $quantite @property int $prix_unitaire */
class CommandeLigne extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['id_commande', 'id_plat', 'quantite', 'prix_unitaire'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'commande_ligne');
    }
}
