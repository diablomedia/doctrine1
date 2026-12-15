<?php

/**
 * @property int|string|null $id
 * @property string|null $name
 */
class ConcreteInheritanceTestParent extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
    }
}

/**
 * @property int|string|null $age
 */
class ConcreteInheritanceTestChild extends ConcreteInheritanceTestParent
{
    public function setTableDefinition()
    {
        $this->hasColumn('age', 'integer');

        parent::setTableDefinition();
    }
}
