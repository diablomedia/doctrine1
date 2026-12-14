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
        foreach (['TINYINT' => 1, 'SMALLINT' => 2, 'MEDIUMINT' => 3, 'INTEGER' => 4, 'BIGINT' => 8] as $native => $bytes) {
            $column = $this->dataDict->getPortableDeclaration(['type' => "$native UNSIGNED"]);
            self::assertSame($bytes, $column['length'], $native);
            self::assertSame(1, $column['unsigned'], $native);
        }

        foreach (['FLOAT(8,2)' => 'float', 'DECIMAL(8,2)' => 'decimal'] as $native => $type) {
            $column = $this->dataDict->getPortableDeclaration(['type' => "$native UNSIGNED"]);
            self::assertSame([$type], $column['type']);
            self::assertSame(8, $column['length']);
            self::assertSame(1, $column['unsigned']);
        }
    }

    public function testBinaryAndSpatialTypesDiscardDisplayLength(): void
    {
        foreach ([
            'BLOB', 'BINARY(16)', 'VARBINARY(32)', 'GEOMETRY', 'GEOMETRYCOLLECTION',
            'POINT', 'MULTIPOINT', 'LINESTRING', 'MULTILINESTRING', 'POLYGON', 'MULTIPOLYGON',
        ] as $native) {
            $column = $this->dataDict->getPortableDeclaration(['type' => $native]);
            self::assertSame(['blob'], $column['type'], $native);
            self::assertNull($column['length'], $native);
        }
    }

    public function testBooleanHintsOnlyApplyAtTheStartOfFieldNames(): void
    {
        foreach ([
            'TINYINT'       => ['integer', 'boolean'],
            'STRING(1)'     => ['string', 'boolean'],
            "ENUM('N','Y')" => ['enum', 'boolean', 'integer'],
        ] as $native => $types) {
            $column = $this->dataDict->getPortableDeclaration(['type' => $native, 'field' => 'status_history']);
            self::assertSame($types, $column['type'], $native);
        }
    }

    public function testEnumAndSetLengthsUseUnescapedValues(): void
    {
        $enum = $this->dataDict->getPortableDeclaration(['type' => "ENUM('can''t','can')"]);
        self::assertSame(['enum', 'integer'], $enum['type']);
        self::assertSame(["can't", 'can'], $enum['values']);
        self::assertSame(5, $enum['length']);

        $set = $this->dataDict->getPortableDeclaration(['type' => "SET('a','b')"]);
        self::assertSame(['set', 'integer'], $set['type']);
        self::assertSame(3, $set['length']);
    }

    public function testTextAndTimestampDeclarationsWithoutNumericLengths(): void
    {
        $text = $this->dataDict->getPortableDeclaration(['type' => 'TEXT BINARY']);
        self::assertSame(['string', 'clob'], $text['type']);
        self::assertNull($text['length']);

        $timestamp = $this->dataDict->getPortableDeclaration(['type' => 'TIMESTAMP(6)']);
        self::assertSame(['timestamp'], $timestamp['type']);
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
        $type = $this->dataDict->getPortableDeclaration(['type' => 'tinyint']);

        $this->assertEquals(['type'           => ['integer', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => null], $type);

        // If column name starts with "is" or "has" treat as a boolean
        $type = $this->dataDict->getPortableDeclaration(['type' => 'tinyint', 'field' => 'isenabled']);

        $this->assertEquals(['type'           => ['boolean', 'integer'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'smallint unsigned']);

        $this->assertEquals(['type'           => ['integer'],
            'length'   => 2,
            'unsigned' => true,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'mediumint unsigned']);

        $this->assertEquals(['type'           => ['integer'],
            'length'   => 3,
            'unsigned' => true,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'int unsigned']);

        $this->assertEquals(['type'           => ['integer'],
            'length'   => 4,
            'unsigned' => true,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'integer unsigned']);

        $this->assertEquals(['type'           => ['integer'],
            'length'   => 4,
            'unsigned' => true,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'bigint unsigned']);

        $this->assertEquals(['type'           => ['integer'],
            'length'   => 8,
            'unsigned' => true,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeStringTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'text']);

        $this->assertEquals(['type'           => ['string', 'clob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => false], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'longtext']);

        $this->assertEquals(['type'           => ['string', 'clob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => false], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'mediumtext']);

        $this->assertEquals(['type'           => ['string', 'clob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => false], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'tinytext']);

        $this->assertEquals(['type'           => ['string', 'clob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => false], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'char(1)']);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => true], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'char(1)', 'field' => 'hascontent']);

        $this->assertEquals(['type'           => ['boolean', 'string'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => true], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'varchar(1)']);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => false], $type);
    }

    public function testGetPortableDeclarationSupportsNativeFloatTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'float']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'real unsigned']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => true,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'double']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeDateType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'date']);

        $this->assertEquals(['type'           => ['date'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeDecimalTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'decimal']);

        $this->assertEquals(['type'           => ['decimal'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'unknown']);

        $this->assertEquals(['type'           => ['decimal'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'numeric']);

        $this->assertEquals(['type'           => ['decimal'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeTimestampTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'timestamp']);

        $this->assertEquals(['type'           => ['timestamp'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'datetime']);

        $this->assertEquals(['type'           => ['timestamp'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeYearType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'year']);


        $this->assertEquals(['type'           => ['integer', 'date'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeBlobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'blob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'mediumblob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'tinyblob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'longblob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeEnumTypes(): void
    {
        $field = [
            'field'   => 'letter',
            'type'    => "enum('a','b','c')",
            'null'    => 'NO',
            'key'     => '',
            'default' => 'a',
            'extra'   => '',
        ];

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(['type'           => ['enum', 'integer'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => false,
            'values'   => ['a', 'b', 'c']], $type);

        $field['type'] = "set('a','b','c')";

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(['type'           => ['set', 'integer'],
            'length'   => 5,
            'unsigned' => null,
            'fixed'    => false,
            'values'   => ['a', 'b', 'c']], $type);

        // Custom "boolean" type when ENUM only has two values
        $field['type'] = "enum('y','n')";

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(['type'           => ['enum', 'boolean', 'integer'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => false,
            'values'   => ['y', 'n']], $type);

        // Another special case where types are flipped when field name is "is" or "has"
        $field['field'] = 'isenabled';

        $type = $this->dataDict->getPortableDeclaration($field);

        $this->assertEquals(['type'           => ['boolean', 'enum', 'integer'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => false,
            'values'   => ['y', 'n']], $type);
    }

    public function testGetNativeDefinitionSupportsEnumTypes(): void
    {
        $a = ['type' => 'enum', 'fixed' => false, 'values' => ['a', 'b', 'c']];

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
        $a = ['type' => 'set', 'fixed' => false, 'values' => ['a', 'b', 'c']];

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
        $a = ['type' => 'integer', 'length' => 20, 'fixed' => false];

        $this->assertEquals('BIGINT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('SMALLINT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsFloatType(): void
    {
        $a = ['type' => 'float', 'length' => 20, 'fixed' => false];

        $this->assertEquals('FLOAT(20, 2)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsBooleanType(): void
    {
        $a = ['type' => 'boolean', 'fixed' => false];

        $this->assertEquals('TINYINT(1)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsDateType(): void
    {
        $a = ['type' => 'date', 'fixed' => false];

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsTimestampType(): void
    {
        $a = ['type' => 'timestamp', 'fixed' => false];

        $this->assertEquals('DATETIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsTimeType(): void
    {
        $a = ['type' => 'time', 'fixed' => false];

        $this->assertEquals('TIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsClobType(): void
    {
        $a = ['type' => 'clob'];

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsBlobType(): void
    {
        $a = ['type' => 'blob'];

        $this->assertEquals('LONGBLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsCharType(): void
    {
        $a = ['type' => 'char', 'length' => 10];

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsVarcharType(): void
    {
        $a = ['type' => 'varchar', 'length' => 10];

        $this->assertEquals('VARCHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsArrayType(): void
    {
        $a = ['type' => 'array', 'length' => 40];

        $this->assertEquals('TINYTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testNativeDeclarationUsesCharOnlyForFixedStrings(): void
    {
        $field = ['type' => 'string', 'length' => 12];
        self::assertSame('VARCHAR(12)', $this->dataDict->getNativeDeclaration($field));
        self::assertSame('VARCHAR(12)', $this->dataDict->getNativeDeclaration($field + ['fixed' => false]));
        self::assertSame('CHAR(12)', $this->dataDict->getNativeDeclaration($field + ['fixed' => true]));
    }

    public function testGetNativeDeclarationSupportsStringType(): void
    {
        $a = ['type' => 'string'];

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsStringTypeWithLongLength(): void
    {
        $a = ['type' => 'string', 'length' => 2000];

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsArrayType2(): void
    {
        $a = ['type' => 'array'];

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDeclarationSupportsObjectType(): void
    {
        $a = ['type' => 'object'];

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }
}
