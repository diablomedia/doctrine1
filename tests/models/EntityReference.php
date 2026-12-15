<?php

/**
 * @property int|string|null $entity1
 * @property int|string|null $entity2
 */
class EntityReference extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('entity1', 'integer', null, 'primary');
        $this->hasColumn('entity2', 'integer', null, 'primary');
        //$this->setPrimaryKey(array('entity1', 'entity2'));
    }
}
