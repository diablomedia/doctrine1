<?php

class NestReference extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('parent_id', 'integer', null, 'primary');
        $this->hasColumn('child_id', 'integer', null, 'primary');
    }
}
