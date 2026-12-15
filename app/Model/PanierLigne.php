<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
/** @property int $id_client @property int $id_plat @property int $quantite */
class PanierLigne extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'panier_ligne');
    }
}
