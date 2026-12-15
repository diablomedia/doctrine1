<?php

/**
 * @property string|null $name
 */
class EventListenerTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 100);
        $this->hasColumn('password', 'string', 8);
    }
    public function setUp()
    {
        //$this->attribute(Doctrine_Core::ATTR_LISTENER, new Doctrine_EventListener_AccessorInvoker());
    }
    public function getName(string $name): string
    {
        return strtoupper($name);
    }
    public function setPassword(string $password): string
    {
        return md5($password);
    }
}
