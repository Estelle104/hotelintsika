<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property string|null $libelle */
class TypeMvtArgent extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['libelle'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'type_mvt_argent');
    }
}
