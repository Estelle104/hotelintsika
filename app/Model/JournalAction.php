<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property int|null $id_utilisateur @property string $action @property string|null $cible_type @property int|null $cible_id @property string|null $details @property string $cree_le */
class JournalAction extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['id_utilisateur', 'action', 'cible_type', 'cible_id', 'details', 'cree_le'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'journal_actions');
    }
}
