<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id_utilisateur @property string $langue @property int $notifications @property string $maj_le */
class PreferenceUtilisateur extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['langue', 'notifications', 'maj_le'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'preference_utilisateur');
    }
}
