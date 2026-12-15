<?php

/**
 * @property int|string|null $id
 * @property string|null $address
 */
class gnatEmail extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('address', 'string', 150);
    }
}
