<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property string $libelle @property string|null $supprime_le @property string|null $deleted_at */
class Categorie extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['libelle', 'supprime_le'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'categorie');
    }
}
