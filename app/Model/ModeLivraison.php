<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
/** @property int $id @property string|null $libelle */
class ModeLivraison extends ActiveRecord
{
    use CrudModelTrait;
    /** @var list<string> */
    protected const COLONNES = ['libelle'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'mode_livraison');
    }
}
