<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property string $nom @property string $email @property string $mot_de_passe_hash @property int $id_role @property int $actif @property string $cree_le @property string|null $email_verified_at @property string|null $email_en_attente */
class Utilisateur extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['nom', 'email', 'mot_de_passe_hash', 'id_role', 'actif', 'cree_le', 'email_verified_at', 'email_en_attente'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'utilisateur');
    }
}
