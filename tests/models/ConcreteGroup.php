<?php

/**
 * @property Doctrine_Collection $User
 */
class ConcreteGroup extends Doctrine_Record
{
    public function setUp()
    {
        $this->actAs('GroupTemplate');
    }
}
