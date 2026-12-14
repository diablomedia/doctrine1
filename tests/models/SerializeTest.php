<?php
/**
 * @property int|string|null $id
 * @property array|null $arraytest
 * @property string|null $blobtest
 * @property int|bool|null $booltest
 * @property string|null $clobtest
 * @property string|null $datetest
 * @property string|null $enumtest
 * @property float|null $floattest
 * @property string|null $gziptest
 * @property int|string|null $integertest
 * @property object|null $objecttest
 * @property string|null $stringtest
 * @property string|null $timestamptest
 * @property string|null $timetest
 * @property array|null $payload
 */
class SerializeTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('serialize_test');

        $this->hasColumn('booltest', 'boolean');
        $this->hasColumn('integertest', 'integer', 4, array('unsigned' => true));
        $this->hasColumn('floattest', 'float');
        $this->hasColumn('stringtest', 'string', 200, array('fixed' => true));
        $this->hasColumn('arraytest', 'array', 10000);
        $this->hasColumn('objecttest', 'object');
        $this->hasColumn('blobtest', 'blob');
        $this->hasColumn('clobtest', 'clob');
        $this->hasColumn('timestamptest', 'timestamp');
        $this->hasColumn('timetest', 'time');
        $this->hasColumn('datetest', 'date');
        $this->hasColumn(
            'enumtest',
            'enum',
            4,
            array(
                            'values' => array(
                                        'php',
                                        'java',
                                        'python',
                                        ),
                               )
        );
        $this->hasColumn('gziptest', 'gzip');
    }
}
