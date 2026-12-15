<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property string $nom @property int $prix @property int $id_categorie @property string|null $descriptions @property string|null $photo_url @property int $disponible @property int|null $stock @property string|null $supprime_le @property string|null $deleted_at */
class Plat extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['nom', 'prix', 'id_categorie', 'descriptions', 'photo_url', 'disponible', 'stock', 'supprime_le'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'plat');
    }
}
