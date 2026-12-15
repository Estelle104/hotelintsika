<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
/**
 * ActiveRecord model for the roles table.
 *
 * @property int $id
 * @property string $libelle
 * @property string|null $permission
 */
class Role extends ActiveRecord
{
    use CrudModelTrait;
    /** @var list<string> */
    protected const COLONNES = ['libelle', 'permission'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'roles');
    }
}
