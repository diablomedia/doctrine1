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
 * Doctrine_DataDict_Mysql_TestCase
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
class Doctrine_DataDict_MssqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mssql';
    protected const MODULE      = 'dataDict';

    public function testGetPortableDeclarationSupportsNativeBitType(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'bit'));

        $this->assertEquals(array('type'           => array('boolean'),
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

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'char', 'length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => true), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'varchar', 'length' => 1));

        $this->assertEquals(array('type'           => array('string', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => false), $type);
    }

    public function testGetPortableDeclarationSupportsNativeBlobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'image'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'varbinary'));

        $this->assertEquals(array('type'           => array('blob'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeIntegerTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'int'));

        $this->assertEquals(array('type'           => array('integer'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'int', 'length' => 1));

        $this->assertEquals(array('type'           => array('integer', 'boolean'),
                                        'length'   => 1,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetPortableDeclarationSupportsNativeTimestampType(): void
    {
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
    }

    public function testGetPortableDeclarationSupportsNativeFloatTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(array('type' => 'float'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'real'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);

        $type = $this->dataDict->getPortableDeclaration(array('type' => 'numeric'));

        $this->assertEquals(array('type'           => array('float'),
                                        'length'   => null,
                                        'unsigned' => null,
                                        'fixed'    => null), $type);
    }

    public function testGetNativeDefinitionSupportsIntegerType(): void
    {
        $a = array('type' => 'integer', 'length' => 20, 'fixed' => false);

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsFloatType(): void
    {
        $a = array('type' => 'float', 'length' => 20, 'fixed' => false);

        $this->assertEquals('FLOAT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBooleanType(): void
    {
        $a = array('type' => 'boolean', 'fixed' => false);

        $this->assertEquals('BIT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsDateType(): void
    {
        $a = array('type' => 'date', 'fixed' => false);

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimestampType(): void
    {
        $a = array('type' => 'timestamp', 'fixed' => false);

        $this->assertEquals('CHAR(19)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimeType(): void
    {
        $a = array('type' => 'time', 'fixed' => false);

        $this->assertEquals('CHAR(8)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsClobType(): void
    {
        $a = array('type' => 'clob');

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBlobType(): void
    {
        $a = array('type' => 'blob');

        $this->assertEquals('IMAGE', $this->dataDict->getNativeDeclaration($a));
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
