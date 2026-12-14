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
 * Doctrine_DataDict_MysqlTestCase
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
class Doctrine_DataDict_MysqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mysql';
    protected const MODULE      = 'dataDict';

    public function testUnsignedModifiersAreCaseInsensitive(): void
    {
        foreach (array('TINYINT' => 1, 'SMALLINT' => 2, 'MEDIUMINT' => 3, 'INTEGER' => 4, 'BIGINT' => 8) as $native => $bytes) {
            $column = $this->dataDict->getPortableDeclaration(array('type' => "$native UNSIGNED"));
            self::assertSame($bytes, $column['length'], $native);
            self::assertSame(1, $column['unsigned'], $native);
        }

        foreach (array('FLOAT(8,2)' => 'float', 'DECIMAL(8,2)' => 'decimal') as $native => $type) {
            $column = $this->dataDict->getPortableDeclaration(array('type' => "$native UNSIGNED"));
            self::assertSame(array($type), $column['type']);
            self::assertSame(8, $column['length']);
            self::assertSame(1, $column['unsigned']);
        }
    }

    public function testBinaryAndSpatialTypesDiscardDisplayLength(): void
    {
        foreach (array(
            'BLOB', 'BINARY(16)', 'VARBINARY(32)', 'GEOMETRY', 'GEOMETRYCOLLECTION',
            'POINT', 'MULTIPOINT', 'LINESTRING', 'MULTILINESTRING', 'POLYGON', 'MULTIPOLYGON',
        ) as $native) {
            $column = $this->dataDict->getPortableDeclaration(array('type' => $native));
            self::assertSame(array('blob'), $column['type'], $native);
            self::assertNull($column['length'], $native);
        }
    }

    public function testBooleanHintsOnlyApplyAtTheStartOfFieldNames(): void
    {
        foreach (array(
            'TINYINT'       => array('integer', 'boolean'),
            'STRING(1)'     => array('string', 'boolean'),
            "ENUM('N','Y')" => array('enum', 'boolean', 'integer'),
        ) as $native => $types) {
            $column = $this->dataDict->getPortableDeclaration(array('type' => $native, 'field' => 'status_history'));
            self::assertSame($types, $column['type'], $native);
        }
    }

    public function testEnumAndSetLengthsUseUnescapedValues(): void
    {
        $enum = $this->dataDict->getPortableDeclaration(array('type' => "ENUM('can''t','can')"));
        self::assertSame(array('enum', 'integer'), $enum['type']);
        self::assertSame(array("can't", 'can'), $enum['values']);
        self::assertSame(5, $enum['length']);

        $set = $this->dataDict->getPortableDeclaration(array('type' => "SET('a','b')"));
        self::assertSame(array('set', 'integer'), $set['type']);
        self::assertSame(3, $set['length']);
    }

    public function testTextAndTimestampDeclarationsWithoutNumericLengths(): void
    {
        $text = $this->dataDict->getPortableDeclaration(array('type' => 'TEXT BINARY'));
        self::assertSame(array('string', 'clob'), $text['type']);
        self::assertNull($text['length']);

        $timestamp = $this->dataDict->getPortableDeclaration(array('type' => 'TIMESTAMP(6)'));
        self::assertSame(array('timestamp'), $timestamp['type']);
        self::assertNull($timestamp['length']);
    }

    public function testGetCharsetFieldDeclarationReturnsValidSql(): void
    {
        $this->assertEquals('CHARACTER SET UTF-8', $this->dataDict->getCharsetFieldDeclaration('UTF-8'));
    }

    public function testGetCollationFieldDeclarationReturnsValidSql(): void
    {
        $this->assertEquals('COLLATE xx', $this->dataDict->getCollationFieldDeclaration('xx'));
    }

    public function testGetPortableDeclarationSupportsNativeIntegerTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'tinyint'));

        $this->assertEquals(array('type'           => array('integer', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        // If column name starts with "is" or "has" treat as a boolean
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'tinyint', 'field' => 'isenabled'));

        $this->assertEquals(array('type'           => array('boolean', 'integer'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'smallint unsigned'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => 2,
                                        'unsigned' => true,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'mediumint unsigned'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => 3,
                                        'unsigned' => true,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'int unsigned'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => 4,
                                        'unsigned' => true,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'integer unsigned'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => 4,
                                        'unsigned' => true,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'bigint unsigned'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => 8,
                                        'unsigned' => true,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeStringTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'text'));

        $this->assertEquals(array('type'           => array('string', 'clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'longtext'));

        $this->assertEquals(array('type'           => array('string', 'clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'mediumtext'));

        $this->assertEquals(array('type'           => array('string', 'clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'tinytext'));

        $this->assertEquals(array('type'           => array('string', 'clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'char(1)'));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'char(1)', 'field' => 'hascontent'));

        $this->assertEquals(array('type'           => array('boolean', 'string'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'varchar(1)'));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);
    }

    public function testGetPortableDeclarationSupportsNativeFloatTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'float'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'real unsigned'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => true,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'double'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeDateType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'date'));

        $this->assertEquals(array('type'           => array('date'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeDecimalTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'decimal'));

        $this->assertEquals(array('type'           => array('decimal'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'unknown'));

        $this->assertEquals(array('type'           => array('decimal'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'numeric'));

        $this->assertEquals(array('type'           => array('decimal'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeTimestampTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'timestamp'));

        $this->assertEquals(array('type'           => array('timestamp'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'datetime'));

        $this->assertEquals(array('type'           => array('timestamp'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeYearType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'year'));


        $this->assertEquals(array('type'           => array('integer', 'date'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeBlobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'blob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'mediumblob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'tinyblob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'longblob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeEnumTypes(): void
    {
        $field = array(
            'field'   => 'letter',
            'type'    => "enum('a','b','c')",
            'null'    => 'NO',
            'key'     => '',
            'default' => 'a',
            'extra'   => '',
        );

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(array('type'           => array('enum', 'integer'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false,
                                        'values'   => array('a', 'b', 'c')), $type);

        $field['type'] = "set('a','b','c')";

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(array('type'           => array('set', 'integer'),
                                        'length'   => 5,
                                        'unsigned' => null,
                                        'fixed'    => false,
                                        'values'   => array('a', 'b', 'c')), $type);

        // Custom "boolean" type when ENUM only has two values
        $field['type'] = "enum('y','n')";

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(array('type'           => array('enum', 'boolean', 'integer'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false,
                                        'values'   => array('y', 'n')), $type);

        // Another special case where types are flipped when field name is "is" or "has"
        $field['field'] = 'isenabled';

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(array('type'           => array('boolean', 'enum', 'integer'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false,
                                        'values'   => array('y', 'n')), $type);
    }

    public function testGetNativeDefinitionSupportsEnumTypes(): void
    {
        $a = array('type' => 'enum', 'fixed' => false, 'values' => array('a', 'b', 'c'));

        // Native ENUM type disabled, should be VARCHAR
        $this->assertEquals('VARCHAR(1)', $this->dataDict->getNativeDeclaration($a));

        // Native ENUM type still disabled, should still be VARCHAR
        // this test is here because there was an issue where SET type was used if the ATTR_USE_NATIVE_SET setting
        // was enabled but the ENUM one was not (due to an intentional case fall-through)
        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_SET, true);
        $this->assertEquals('VARCHAR(1)', $this->dataDict->getNativeDeclaration($a));

        // Native type enabled
        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_ENUM, true);
        $this->assertEquals("ENUM('a', 'b', 'c')", $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsSetTypes(): void
    {
        $a = array('type' => 'set', 'fixed' => false, 'values' => array('a', 'b', 'c'));

        // Native SET type disabled, should be VARCHAR
        $this->assertEquals('VARCHAR(5)', $this->dataDict->getNativeDeclaration($a));

        // Enabling ENUM native type should have no effect on SET
        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_ENUM, true);
        $this->assertEquals('VARCHAR(5)', $this->dataDict->getNativeDeclaration($a));

        // Native type enabled
        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_SET, true);
        $this->assertEquals("SET('a', 'b', 'c')", $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsIntegerType(): void
    {
        $a = array('type' => 'integer', 'length' => 20, 'fixed' => false);

        $this->assertEquals('BIGINT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('SMALLINT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsFloatType(): void
    {
        $a = array('type' => 'float', 'length' => 20, 'fixed' => false);

        $this->assertEquals('FLOAT(20, 2)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsBooleanType(): void
    {
        $a = array('type' => 'boolean', 'fixed' => false);

        $this->assertEquals('TINYINT(1)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsDateType(): void
    {
        $a = array('type' => 'date', 'fixed' => false);

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsTimestampType(): void
    {
        $a = array('type' => 'timestamp', 'fixed' => false);

        $this->assertEquals('DATETIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsTimeType(): void
    {
        $a = array('type' => 'time', 'fixed' => false);

        $this->assertEquals('TIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsClobType(): void
    {
        $a = array('type' => 'clob');

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsBlobType(): void
    {
        $a = array('type' => 'blob');

        $this->assertEquals('LONGBLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsCharType(): void
    {
        $a = array('type' => 'char', 'length' => 10);

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsVarcharType(): void
    {
        $a = array('type' => 'varchar', 'length' => 10);

        $this->assertEquals('VARCHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsArrayType(): void
    {
        $a = array('type' => 'array', 'length' => 40);

        $this->assertEquals('TINYTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsStringType(): void
    {
        $a = array('type' => 'string');

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsStringTypeWithLongLength(): void
    {
        $a = array('type' => 'string', 'length' => 2000);

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsArrayType2(): void
    {
        $a = array('type' => 'array');

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsObjectType(): void
    {
        $a = array('type' => 'object');

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }
}
