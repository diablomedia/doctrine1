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
 * Doctrine_DataDict_Oracle_TestCase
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
class Doctrine_DataDict_PgsqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Pgsql';
    protected const MODULE      = 'dataDict';

    public function testVariableLengthUsesTypeModifierOnlyForUnspecifiedWidth(): void
    {
        // For variable-width fields, atttypmod includes four bytes of overhead.
        foreach ([
            [-1, 36, 32],
            ['-1', 4, null],
            [-1, 5, 1],
            [16, 36, 16],
            [0, 36, null],
        ] as [$length, $modifier, $expected]) {
            $column = $this->dataDict->getPortableDeclaration([
                'type' => 'VARCHAR', 'length' => $length, 'atttypmod' => $modifier,
            ]);
            self::assertSame($expected, $column['length'], "length $length, modifier $modifier");
        }
    }

    public function testBooleanHintsMustStartTheColumnName(): void
    {
        foreach (['INT2' => 'integer', 'CHARACTER' => 'string'] as $native => $type) {
            $column = $this->dataDict->getPortableDeclaration(['type' => $native, 'name' => 'visibility', 'length' => 1]);
            self::assertSame([$type, 'boolean'], $column['type'], $native);
        }
    }

    public static function nativeTypeAliases(): iterable
    {
        $aliases = [
            'bit'       => ['BIT', 'VARBIT'],
            'string'    => ['_VARCHAR', 'TSVECTOR', 'CHARACTER'],
            'timestamp' => ['TIMESTAMP', 'TIMETZ', 'TIMESTAMPTZ'],
            'float'     => ['FLOAT', 'FLOAT4', 'FLOAT8', 'DOUBLE PRECISION'],
            'decimal'   => ['DECIMAL'],
            'blob'      => [
                'BLOB', 'GEOMETRY', 'GEOMETRYCOLLECTION', 'POINT', 'MULTIPOINT',
                'LINESTRING', 'MULTILINESTRING', 'POLYGON', 'MULTIPOLYGON',
            ],
        ];
        foreach ($aliases as $type => $names) {
            foreach ($names as $name) {
                yield $name => [$name, $type];
            }
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nativeTypeAliases')]
    public function testNativeTypeAliases(string $native, string $expected): void
    {
        $column = $this->dataDict->getPortableDeclaration(['type' => $native]);
        self::assertSame([$expected], $column['type']);
    }

    public function getDeclaration(string $type): array
    {
        return $this->dataDict->getPortableDeclaration(['type' => $type, 'name' => 'colname', 'length' => 2, 'fixed' => true]);
    }

    public function testGetPortableDeclarationSupportsNativeBlobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'blob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'tinyblob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'mediumblob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'longblob']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'bytea']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'oid']);

        $this->assertEquals(['type'           => ['blob', 'clob'],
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

    public function testGetPortableDeclarationSupportsNativeDecimalTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'decimal']);

        $this->assertEquals(['type'           => ['decimal'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'money']);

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

    public function testGetPortableDeclarationSupportsNativeFloatTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'float']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'double']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'real']);

        $this->assertEquals(['type'           => ['float'],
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

    public function testGetPortableDeclarationSupportsNativeDateType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'date']);

        $this->assertEquals(['type'           => ['date'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeTimeType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'time']);

        $this->assertEquals(['type'           => ['time'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeStringTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'text']);

        $this->assertEquals(['type'           => ['string', 'clob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'interval']);

        $this->assertEquals(['type'           => ['string'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => false], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'varchar', 'length' => 1]);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => false], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'unknown', 'length' => 1]);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => true], $type);


        $type = $this->dataDict->getPortableDeclaration(['type' => 'char', 'length' => 1]);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => true], $type);


        $type = $this->dataDict->getPortableDeclaration(['type' => 'bpchar', 'length' => 1]);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => true], $type);
    }

    public function testGetPortableDeclarationSupportsNativeIntegerTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'smallint']);

        $this->assertEquals(['type' => ['integer', 'boolean'], 'length' => 2, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('smallint'));
        $this->assertEquals(['type' => ['integer', 'boolean'], 'length' => 2, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('int2'));

        $this->assertEquals(['type' => ['integer'], 'length' => 4, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('int'));
        $this->assertEquals(['type' => ['integer'], 'length' => 4, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('int4'));
        $this->assertEquals(['type' => ['integer'], 'length' => 4, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('integer'));
        $this->assertEquals(['type' => ['integer'], 'length' => 4, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('serial'));
        $this->assertEquals(['type' => ['integer'], 'length' => 4, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('serial4'));

        $this->assertEquals(['type' => ['integer'], 'length' => 8, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('bigint'));
        $this->assertEquals(['type' => ['integer'], 'length' => 8, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('int8'));
        $this->assertEquals(['type' => ['integer'], 'length' => 8, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('bigserial'));
        $this->assertEquals(['type' => ['integer'], 'length' => 8, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('serial8'));
    }

    public function testGetPortableDeclarationSupportsNativeBooleanTypes(): void
    {
        $this->assertEquals(['type' => ['boolean'], 'length' => 1, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('bool'));
        $this->assertEquals(['type' => ['boolean'], 'length' => 1, 'unsigned' => false, 'fixed' => null], $this->getDeclaration('boolean'));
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

    public function testGetNativeDefinitionSupportsIntegerTypeWithAutoinc(): void
    {
        $a = ['type' => 'integer', 'length' => 20, 'fixed' => false, 'autoincrement' => true];

        $this->assertEquals('BIGSERIAL', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('SERIAL', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('SERIAL', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsFloatType(): void
    {
        $a = ['type' => 'float', 'length' => 20, 'fixed' => false];

        $this->assertEquals('FLOAT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBooleanType(): void
    {
        $a = ['type' => 'boolean', 'fixed' => false];

        $this->assertEquals('BOOLEAN', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsDateType(): void
    {
        $a = ['type' => 'date', 'fixed' => false];

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimestampType(): void
    {
        $a = ['type' => 'timestamp', 'fixed' => false];

        $this->assertEquals('TIMESTAMP', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimeType(): void
    {
        $a = ['type' => 'time', 'fixed' => false];

        $this->assertEquals('TIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsClobType(): void
    {
        $a = ['type' => 'clob'];

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBlobType(): void
    {
        $a = ['type' => 'blob'];

        $this->assertEquals('BYTEA', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsCharType(): void
    {
        $a = ['type' => 'char', 'length' => 10];

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
        self::assertSame('CHAR(10)', $this->dataDict->getNativeDeclaration(['type' => 'string', 'length' => 10, 'fixed' => true]));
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

    public function testFallbackLengthForPortableEnums(): void
    {
        foreach ([0 => 255, 1 => 1, 32 => 32] as $width => $expected) {
            $field = $this->dataDict->getPortableDeclaration(['type' => 'enum_status', 'length' => $width]);
            self::assertSame($expected, $field['length']);
        }
    }
}
