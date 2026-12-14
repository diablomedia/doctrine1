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
        foreach (array(
            array(-1, 36, 32),
            array('-1', 4, null),
            array(-1, 5, 1),
            array(16, 36, 16),
            array(0, 36, null),
        ) as [$length, $modifier, $expected]) {
            $column = $this->dataDict->getPortableDeclaration(array(
                'type' => 'VARCHAR', 'length' => $length, 'atttypmod' => $modifier,
            ));
            self::assertSame($expected, $column['length'], "length $length, modifier $modifier");
        }
    }

    public function testBooleanHintsMustStartTheColumnName(): void
    {
        foreach (array('INT2' => 'integer', 'CHARACTER' => 'string') as $native => $type) {
            $column = $this->dataDict->getPortableDeclaration(array('type' => $native, 'name' => 'visibility', 'length' => 1));
            self::assertSame(array($type, 'boolean'), $column['type'], $native);
        }
    }

    public static function nativeTypeAliases(): iterable
    {
        $aliases = array(
            'bit'       => array('BIT', 'VARBIT'),
            'string'    => array('_VARCHAR', 'TSVECTOR', 'CHARACTER'),
            'timestamp' => array('TIMESTAMP', 'TIMETZ', 'TIMESTAMPTZ'),
            'float'     => array('FLOAT', 'FLOAT4', 'FLOAT8', 'DOUBLE PRECISION'),
            'decimal'   => array('DECIMAL'),
            'blob'      => array(
                'BLOB', 'GEOMETRY', 'GEOMETRYCOLLECTION', 'POINT', 'MULTIPOINT',
                'LINESTRING', 'MULTILINESTRING', 'POLYGON', 'MULTIPOLYGON',
            ),
        );
        foreach ($aliases as $type => $names) {
            foreach ($names as $name) {
                yield $name => array($name, $type);
            }
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nativeTypeAliases')]
    public function testNativeTypeAliases(string $native, string $expected): void
    {
        $column = $this->dataDict->getPortableDeclaration(array('type' => $native));
        self::assertSame(array($expected), $column['type']);
    }

    public function getDeclaration(string $type): array
    {
        return $this->dataDict->getPortableDeclaration(array('type' => $type, 'name' => 'colname', 'length' => 2, 'fixed' => true));
    }

    public function testGetPortableDeclarationSupportsNativeBlobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'blob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'tinyblob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'mediumblob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'longblob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'bytea'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'oid'));

        $this->assertEquals(array('type'           => array('blob', 'clob'),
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

    public function testGetPortableDeclarationSupportsNativeDecimalTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'decimal'));

        $this->assertEquals(array('type'           => array('decimal'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'money'));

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

    public function testGetPortableDeclarationSupportsNativeFloatTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'float'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'double'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'real'));

        $this->assertEquals(array('type'           => array('float'),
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

    public function testGetPortableDeclarationSupportsNativeDateType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'date'));

        $this->assertEquals(array('type'           => array('date'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeTimeType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'time'));

        $this->assertEquals(array('type'           => array('time'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeStringTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'text'));

        $this->assertEquals(array('type'           => array('string', 'clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'interval'));

        $this->assertEquals(array('type'           => array('string'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'varchar', 'length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'unknown', 'length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);


        $type = $this->dataDict->getPortableDeclaration(array('type' => 'char', 'length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);


        $type = $this->dataDict->getPortableDeclaration(array('type' => 'bpchar', 'length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);
    }

    public function testGetPortableDeclarationSupportsNativeIntegerTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'smallint'));

        $this->assertEquals(array('type' => array('integer', 'boolean'), 'length' => 2, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('smallint'));
        $this->assertEquals(array('type' => array('integer', 'boolean'), 'length' => 2, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('int2'));

        $this->assertEquals(array('type' => array('integer'), 'length' => 4, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('int'));
        $this->assertEquals(array('type' => array('integer'), 'length' => 4, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('int4'));
        $this->assertEquals(array('type' => array('integer'), 'length' => 4, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('integer'));
        $this->assertEquals(array('type' => array('integer'), 'length' => 4, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('serial'));
        $this->assertEquals(array('type' => array('integer'), 'length' => 4, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('serial4'));

        $this->assertEquals(array('type' => array('integer'), 'length' => 8, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('bigint'));
        $this->assertEquals(array('type' => array('integer'), 'length' => 8, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('int8'));
        $this->assertEquals(array('type' => array('integer'), 'length' => 8, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('bigserial'));
        $this->assertEquals(array('type' => array('integer'), 'length' => 8, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('serial8'));
    }

    public function testGetPortableDeclarationSupportsNativeBooleanTypes(): void
    {
        $this->assertEquals(array('type' => array('boolean'), 'length' => 1, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('bool'));
        $this->assertEquals(array('type' => array('boolean'), 'length' => 1, 'unsigned' => false, 'fixed' => null), $this->getDeclaration('boolean'));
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

    public function testGetNativeDefinitionSupportsIntegerTypeWithAutoinc(): void
    {
        $a = array('type' => 'integer', 'length' => 20, 'fixed' => false, 'autoincrement' => true);

        $this->assertEquals('BIGSERIAL', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('SERIAL', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('SERIAL', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsFloatType(): void
    {
        $a = array('type' => 'float', 'length' => 20, 'fixed' => false);

        $this->assertEquals('FLOAT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBooleanType(): void
    {
        $a = array('type' => 'boolean', 'fixed' => false);

        $this->assertEquals('BOOLEAN', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsDateType(): void
    {
        $a = array('type' => 'date', 'fixed' => false);

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimestampType(): void
    {
        $a = array('type' => 'timestamp', 'fixed' => false);

        $this->assertEquals('TIMESTAMP', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimeType(): void
    {
        $a = array('type' => 'time', 'fixed' => false);

        $this->assertEquals('TIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsClobType(): void
    {
        $a = array('type' => 'clob');

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBlobType(): void
    {
        $a = array('type' => 'blob');

        $this->assertEquals('BYTEA', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsCharType(): void
    {
        $a = array('type' => 'char', 'length' => 10);

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsVarcharType(): void
    {
        $a = array('type' => 'varchar', 'length' => 10);

        $this->assertEquals('VARCHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsArrayType(): void
    {
        $a = array('type' => 'array', 'length' => 40);

        $this->assertEquals('VARCHAR(40)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsStringType(): void
    {
        $a = array('type' => 'string');

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsArrayType2(): void
    {
        $a = array('type' => 'array');

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsObjectType(): void
    {
        $a = array('type' => 'object');

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }
}
