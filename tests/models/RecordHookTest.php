<?php
/**
 * @property string|null $name
 */
class RecordHookTest extends Doctrine_Record
{
    /** @var array */
    protected $_messages = array();

    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 100, array('primary' => true));
    }
    public function preSave($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function postSave($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function preInsert($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function postInsert($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function preUpdate($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function postUpdate($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function preDelete($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function postDelete($event)
    {
        $this->_messages[] = __FUNCTION__;
    }
    public function pop(): mixed
    {
        return array_pop($this->_messages);
    }
}
