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
        $type = $this->dataDict->getPortableDeclaration(['type' => 'bit']);

        $this->assertEquals(['type'           => ['boolean'],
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

        $type = $this->dataDict->getPortableDeclaration(['type' => 'char', 'length' => 1]);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => true], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'varchar', 'length' => 1]);

        $this->assertEquals(['type'           => ['string', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => false], $type);
    }

    public function testGetPortableDeclarationSupportsNativeBlobTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'image']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'varbinary']);

        $this->assertEquals(['type'           => ['blob'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeIntegerTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'int']);

        $this->assertEquals(['type'           => ['integer'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'int', 'length' => 1]);

        $this->assertEquals(['type'           => ['integer', 'boolean'],
            'length'   => 1,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetPortableDeclarationSupportsNativeTimestampType(): void
    {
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
    }

    public function testGetPortableDeclarationSupportsNativeFloatTypes(): void
    {
        $type = $this->dataDict->getPortableDeclaration(['type' => 'float']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'real']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);

        $type = $this->dataDict->getPortableDeclaration(['type' => 'numeric']);

        $this->assertEquals(['type'           => ['float'],
            'length'   => null,
            'unsigned' => null,
            'fixed'    => null], $type);
    }

    public function testGetNativeDefinitionSupportsIntegerType(): void
    {
        $a = ['type' => 'integer', 'length' => 20, 'fixed' => false];

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('INT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsFloatType(): void
    {
        $a = ['type' => 'float', 'length' => 20, 'fixed' => false];

        $this->assertEquals('FLOAT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBooleanType(): void
    {
        $a = ['type' => 'boolean', 'fixed' => false];

        $this->assertEquals('BIT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsDateType(): void
    {
        $a = ['type' => 'date', 'fixed' => false];

        $this->assertEquals('CHAR(10)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimestampType(): void
    {
        $a = ['type' => 'timestamp', 'fixed' => false];

        $this->assertEquals('CHAR(19)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimeType(): void
    {
        $a = ['type' => 'time', 'fixed' => false];

        $this->assertEquals('CHAR(8)', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsClobType(): void
    {
        $a = ['type' => 'clob'];

        $this->assertEquals('TEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBlobType(): void
    {
        $a = ['type' => 'blob'];

        $this->assertEquals('IMAGE', $this->dataDict->getNativeDeclaration($a));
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
}
