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
 * Doctrine_DataDict_OracleTestCase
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
class Doctrine_DataDict_OracleTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Oracle';
    protected const MODULE      = 'dataDict';

    public static function numberLengths(): iterable
    {
        yield 'unspecified' => array(null, null);
        $widths = array(
            2  => 1, 3 => 1,
            4  => 2, 5 => 2,
            6  => 3, 8 => 3,
            9  => 4, 10 => 4,
            11 => 8, 20 => 8,
            21 => 21,
        );
        foreach ($widths as $length => $expected) {
            yield "length $length" => array((string) $length, $expected);
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('numberLengths')]
    public function testNumberWidthBoundaries(?string $length, ?int $expected): void
    {
        $field  = array('data_type' => 'NUMBER', 'data_length' => $length, 'data_scale' => '0');
        $column = $this->dataDict->getPortableDeclaration($field);
        self::assertSame(array('integer'), $column['type']);
        self::assertSame($expected, $column['length']);
    }

    public function testOneByteBooleanHintsAreCaseInsensitivePrefixes(): void
    {
        foreach (array('INTEGER' => 'integer', 'NUMBER' => 'integer', 'NCHAR' => 'string') as $native => $type) {
            $field = array('data_type' => $native, 'data_length' => '1');
            $flag  = $this->dataDict->getPortableDeclaration($field + array('column_name' => 'HAS_ACCESS'));
            $code  = $this->dataDict->getPortableDeclaration($field + array('column_name' => 'VISIBILITY'));
            self::assertSame(array('boolean', $type), $flag['type'], $native);
            self::assertSame(array($type, 'boolean'), $code['type'], $native);
            self::assertSame(1, $flag['length']);
        }
    }

    public function testExternalBinaryFilesHaveNoInlineLength(): void
    {
        $column = $this->dataDict->getPortableDeclaration(array('data_type' => 'BFILE', 'data_length' => 530));
        self::assertSame(array('blob'), $column['type']);
        self::assertNull($column['length']);
    }

    public function testUnrecognizedNativeTypePreservesTheSuppliedPortableType(): void
    {
        $column = $this->dataDict->getPortableDeclaration(array(
            'data_type' => 'CUSTOM_ID', 'type' => 'string', 'length' => 32,
        ));
        self::assertSame(array('string'), $column['type']);
        self::assertSame(32, $column['length']);
    }

    public function testGetPortableDeclarationSupportsNativeFloatType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'float'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeIntegerTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'integer'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'pls_integer', 'data_length' => 1));

        $this->assertEquals(array('type'           => array('integer', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'binary_integer', 'data_length' => 1));

        $this->assertEquals(array('type'           => array('integer', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeStringTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'varchar'));

        $this->assertEquals(array('type'           => array('string'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'varchar2', 'data_length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'nvarchar2', 'data_length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'char', 'data_length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'nchar', 'data_length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);
    }

    public function testGetPortableDeclarationSupportsNativeNumberType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'number'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);


        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'number', 'data_length' => 1));

        $this->assertEquals(array('type'           => array('integer', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeTimestampType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'date'));

        $this->assertEquals(array('type'           => array('timestamp'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'timestamp'));

        $this->assertEquals(array('type'           => array('timestamp'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeClobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'clob'));

        $this->assertEquals(array('type'           => array('clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'long'));

        $this->assertEquals(array('type'           => array('string', 'clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'nclob'));

        $this->assertEquals(array('type'           => array('clob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeBlobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'blob'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'long raw'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'long raw'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('data_type' => 'raw'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetNativeDefinitionSupportsIntegerType(): void
    {
        $a = array('type' => 'integer', 'length' => 20, 'fixed' => false);

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 8;

        $this->assertEquals('NUMBER(20)', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('NUMBER(10)', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 3;

        $this->assertEquals('NUMBER(8)', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('NUMBER(5)', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 1;

        $this->assertEquals('NUMBER(3)', $this->dataDict->getNativeDeclaration($a));

        unset($a['length']);

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsFloatType(): void
    {
        $a = array('type' => 'float', 'length' => 20, 'fixed' => false);

        $this->assertEquals('NUMBER', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBooleanType(): void
    {
        $a = array('type' => 'boolean', 'fixed' => false);

        $this->assertEquals('NUMBER(1)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsDateType(): void
    {
        $a = array('type' => 'date', 'fixed' => false);

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimestampType(): void
    {
        $a = array('type' => 'timestamp', 'fixed' => false);

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimeType(): void
    {
        $a = array('type' => 'time', 'fixed' => false);

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsClobType(): void
    {
        $a = array('type' => 'clob');

        $this->assertEquals('CLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBlobType(): void
    {
        $a = array('type' => 'blob');

        $this->assertEquals('BLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsCharType(): void
    {
        $a = array('type' => 'char', 'length' => 10);

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsVarcharType(): void
    {
        $a = array('type' => 'varchar', 'length' => 10);

        $this->assertEquals('VARCHAR2(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsVarcharOwnParams(): void
    {
        $a = array('type' => 'varchar', 'length' => 10);

        $this->conn->setParam('char_unit', 'CHAR');
        $this->conn->setParam('varchar2_max_length', 1000);

        $this->assertEquals('VARCHAR2(10 CHAR)', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 1001;
        $this->assertEquals('CLOB', $this->dataDict->getNativeDeclaration($a));

        $this->conn->setParam('char_unit', 'BYTE');
        $this->conn->setParam('varchar2_max_length', 4000);

        $this->assertEquals('VARCHAR2(1001 BYTE)', $this->dataDict->getNativeDeclaration($a));

        $this->conn->setParam('char_unit', null);
    }

    public function testGetNativeDefinitionSupportsArrayType(): void
    {
        $a = array('type' => 'array', 'length' => 40);

        $this->assertEquals('VARCHAR2(40)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsStringType(): void
    {
        $a = array('type' => 'string');

        $this->assertEquals('CLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsArrayType2(): void
    {
        $a = array('type' => 'array');

        $this->assertEquals('CLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsObjectType(): void
    {
        $a = array('type' => 'object');

        $this->assertEquals('CLOB', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsLargerStrings(): void
    {
        $a = array('type' => 'string', 'length' => 4001);

        $this->assertEquals('CLOB', $this->dataDict->getNativeDeclaration($a));
    }
}
