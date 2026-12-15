<?php

/**
 * @property int|string|null $id
 * @property string|null $name
 * @property string|null $password
 */
class RecordFilterTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 200);
        $this->hasColumn('password', 'string', 32);
    }

    public function setPassword(string $value, bool $load, string $fieldName): void
    {
        $this->_set($fieldName, md5($value), $load);
    }

    public function getName(bool $load, string $fieldName): string
    {
        return strtoupper($this->_get($fieldName, $load) ?? '');
    }
}
