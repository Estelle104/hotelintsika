<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property int $id_utilisateur @property string $type @property string $jeton_hash @property string $expire_le @property string|null $utilise_le @property string $cree_le */
class JetonCompte extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['id_utilisateur', 'type', 'jeton_hash', 'expire_le', 'utilise_le', 'cree_le'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'jeton_compte');
    }
}
