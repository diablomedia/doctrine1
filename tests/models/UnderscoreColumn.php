<?php

/**
 * @property int|string|null $id
 * @property string|null $_underscore_
 */
class UnderscoreColumn extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('_test_');
        $this->hasColumn('_underscore_', 'string', 255);
    }
}
