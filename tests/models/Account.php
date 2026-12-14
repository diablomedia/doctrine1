<?php

/**
 * @property int|string|null $amount
 * @property int|string|null $entity_id
 * @property int|string|null $id
 */
class Account extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('entity_id', 'integer');
        $this->hasColumn('amount', 'integer');
    }
}
