<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property string $libelle @property int $montant @property int|null $id_caisse @property int|null $id_type_mvt_argent @property string $cree_le */
class MvtCaisse extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['libelle', 'montant', 'id_caisse', 'id_type_mvt_argent', 'cree_le'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'mvt_caisse');
    }
}
