<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
/** @property int $id @property int|null $id_utilisateur @property string $nom @property string|null $telephone @property string|null $email @property string|null $adresse @property string $cree_le @property string|null $supprime_le @property string|null $deleted_at */
class Client extends ActiveRecord
{
    protected const COLONNES = ['id_utilisateur', 'nom', 'telephone', 'email', 'adresse', 'cree_le', 'supprime_le'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'client');
    }
}
