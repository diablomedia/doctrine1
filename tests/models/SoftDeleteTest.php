<?php

/**
 * @property string|null $deleted_at
 * @property string|null $name
 * @property string|null $something
 */
class SoftDeleteTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 100, ['primary' => true]);
        $this->hasColumn('something', 'string', '25', ['notnull' => true, 'unique' => true]);
    }

    public function setUp()
    {
        $this->actAs('SoftDelete');
    }
}
