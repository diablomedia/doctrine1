<?php

/*
 *  $Id$
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 *
 * This software consists of voluntary contributions made by many individuals
 * and is licensed under the LGPL. For more information, see
 * <http://www.doctrine-project.org>.
 */

/**
 * Doctrine_DataDict_SqliteTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('data_dict')]
class Doctrine_DataDict_SqliteTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';
    protected const MODULE      = 'dataDict';

    public function testBooleanMapsToBooleanType(): void
    {
        $this->assertDeclarationType('boolean', 'boolean');
    }

    public function testIntegerWidthsAndBooleanNameHints(): void
    {
        foreach ([
            'TINYINT' => 1, 'SMALLINT' => 2, 'MEDIUMINT' => 3, 'INT' => 4,
            'INTEGER' => 4, 'SERIAL' => 4, 'BIGINT' => 8, 'BIGSERIAL' => 8,
        ] as $native => $bytes) {
            $column = $this->dataDict->getPortableDeclaration(['type' => $native, 'name' => 'visibility']);
            self::assertSame($native === 'TINYINT' ? ['integer', 'boolean'] : ['integer'], $column['type'], $native);
            self::assertSame($bytes, $column['length'], $native);
        }

        $flag = $this->dataDict->getPortableDeclaration(['type' => 'TINYINT', 'name' => 'is_active']);
        self::assertSame(['boolean', 'integer'], $flag['type']);
    }

    public function testUnsignedMetadataDistinguishesAnOmittedFlagFromFalse(): void
    {
        $field = ['type' => 'DECIMAL'];
        self::assertNull($this->dataDict->getPortableDeclaration($field)['unsigned']);
        foreach ([true, false] as $unsigned) {
            $column = $this->dataDict->getPortableDeclaration($field + ['unsigned' => $unsigned]);
            self::assertSame($unsigned, $column['unsigned']);
        }
    }

    public function testTextAffinitiesPreserveLengthAndDistinguishFixedColumns(): void
    {
        foreach (['CLOB', 'VARCHAR', 'VARCHAR2', 'NVARCHAR', 'NCHAR', 'IMAGE'] as $native) {
            $column = $this->dataDict->getPortableDeclaration(['type' => "$native(32)"]);
            self::assertSame(['text'], $column['type'], $native);
            self::assertSame('32', $column['length'], $native);
            self::assertFalse($column['fixed'], $native);
        }
        foreach (['TINYTEXT', 'MEDIUMTEXT', 'LONGTEXT', 'TEXT', 'NTEXT'] as $native) {
            $column = $this->dataDict->getPortableDeclaration(['type' => $native]);
            self::assertSame(['text', 'clob'], $column['type'], $native);
            self::assertFalse($column['fixed'], $native);
        }

        $flag = $this->dataDict->getPortableDeclaration(['type' => 'CHAR(1)', 'name' => 'has_access']);
        self::assertSame(['boolean', 'text'], $flag['type']);
        self::assertTrue($flag['fixed']);

        $code = $this->dataDict->getPortableDeclaration(['type' => 'CHAR(1)', 'name' => 'visibility']);
        self::assertSame(['text', 'boolean'], $code['type']);
    }

    public function testTypesWithoutPortableLengthsDiscardNativeSizes(): void
    {
        foreach ([
            'DATETIME' => 'timestamp', 'TIMESTAMP' => 'timestamp',
            'FLOAT'    => 'float', 'DECIMAL' => 'decimal', 'BLOB' => 'blob',
        ] as $native => $type) {
            $column = $this->dataDict->getPortableDeclaration(['type' => $native, 'length' => 8]);
            self::assertSame([$type], $column['type'], $native);
            self::assertNull($column['length'], $native);
        }
    }

    public function testBlobsMapToBlobType(): void
    {
        $this->assertDeclarationType('tinyblob', 'blob');
        $this->assertDeclarationType('mediumblob', 'blob');
        $this->assertDeclarationType('longblob', 'blob');
        $this->assertDeclarationType('blob', 'blob');
    }

    public function testDecimalMapsToDecimal(): void
    {
        $this->assertDeclarationType('decimal', 'decimal');
        $this->assertDeclarationType('numeric', 'decimal');
    }

    public function testFloatRealAndDoubleMapToFloat(): void
    {
        $this->assertDeclarationType('float', 'float');
        $this->assertDeclarationType('double', 'float');
        $this->assertDeclarationType('real', 'float');
    }

    public function testYearMapsToIntegerAndDate(): void
    {
        $this->assertDeclarationType('year', ['integer','date']);
    }

    public function testGetNativeDefinitionSupportsIntegerType(): void
    {
        $a = ['type' => 'integer', 'length' => 20, 'fixed' => false];

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsFloatType(): void
    {
        $a = ['type' => 'float', 'length' => 20, 'fixed' => false];

        $this->assertEquals('DOUBLE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBooleanType(): void
    {
        $a = ['type' => 'boolean', 'fixed' => false];

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsDateType(): void
    {
        $a = ['type' => 'date', 'fixed' => false];

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimestampType(): void
    {
        $a = ['type' => 'timestamp', 'fixed' => false];

        $this->assertEquals('DATETIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimeType(): void
    {
        $a = ['type' => 'time', 'fixed' => false];

        $this->assertEquals('TIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsClobType(): void
    {
        $a = ['type' => 'clob'];

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBlobType(): void
    {
        $a = ['type' => 'blob'];

        $this->assertEquals('LONGBLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsCharType(): void
    {
        $a = ['type' => 'char', 'length' => 10];

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsVarcharType(): void
    {
        $a = ['type' => 'varchar', 'length' => 10];

        $this->assertEquals('VARCHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsArrayType(): void
    {
        $a = ['type' => 'array', 'length' => 40];

        $this->assertEquals('VARCHAR(40)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsStringType(): void
    {
        $a = ['type' => 'string'];

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsArrayType2(): void
    {
        $a = ['type' => 'array'];

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsObjectType(): void
    {
        $a = ['type' => 'object'];

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }
}
