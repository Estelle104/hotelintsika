<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property string $libelle @property int $montant */
class Caisse extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['libelle', 'montant'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'caisse');
    }
}
