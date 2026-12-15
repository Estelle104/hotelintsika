<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
/**
 * ActiveRecord model for the paiement table.
 *
 * @property int $id
 * @property int $id_commande
 * @property string $cree_le
 * @property int|null $id_statut
 * @property int $montant
 * @property string|null $paye_par
 */
class Paiement extends ActiveRecord
{
    use CrudModelTrait;
    /** @var list<string> */
    protected const COLONNES = ['id_commande', 'cree_le', 'id_statut', 'montant', 'paye_par'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'paiement');
    }
}
