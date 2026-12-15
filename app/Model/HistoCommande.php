<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use CrudModelTrait;
/** @property int $id @property int|null $id_commande @property string $daty @property int|null $id_statut @property int|null $ancien_statut_id @property int|null $id_utilisateur */
class HistoCommande extends ActiveRecord
{
    use CrudModelTrait;
    protected const COLONNES = ['id_commande', 'daty', 'id_statut', 'ancien_statut_id', 'id_utilisateur'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'histo_commande');
    }
}
