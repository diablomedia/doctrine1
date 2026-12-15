<?php

/**
 * @property Email $Email
 * @property Doctrine_Collection $Group
 */
class ConcreteUser extends Doctrine_Record
{
    public function setUp()
    {
        $this->actAs('UserTemplate');
    }
}
