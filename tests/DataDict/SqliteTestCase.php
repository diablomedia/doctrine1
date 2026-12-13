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
    protected const MODULE = 'dataDict';

    public function testBooleanMapsToBooleanType(): void
    {
        $this->assertDeclarationType('boolean', 'boolean');
    }

    public function testIntegersMapToIntegerType(): void
    {
        $this->assertDeclarationType('tinyint', array('integer', 'boolean'));
        $this->assertDeclarationType('smallint', 'integer');
        $this->assertDeclarationType('mediumint', 'integer');
        $this->assertDeclarationType('int', 'integer');
        $this->assertDeclarationType('integer', 'integer');
        $this->assertDeclarationType('serial', 'integer');
        $this->assertDeclarationType('bigint', 'integer');
        $this->assertDeclarationType('bigserial', 'integer');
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
        $this->assertDeclarationType('year', array('integer','date'));
    }

    public function testGetNativeDefinitionSupportsIntegerType(): void
    {
        $a = array('type' => 'integer', 'length' => 20, 'fixed' => false);

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 4;

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));

        $a['length'] = 2;

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsFloatType(): void
    {
        $a = array('type' => 'float', 'length' => 20, 'fixed' => false);

        $this->assertEquals('DOUBLE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBooleanType(): void
    {
        $a = array('type' => 'boolean', 'fixed' => false);

        $this->assertEquals('INTEGER', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsDateType(): void
    {
        $a = array('type' => 'date', 'fixed' => false);

        $this->assertEquals('DATE', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimestampType(): void
    {
        $a = array('type' => 'timestamp', 'fixed' => false);

        $this->assertEquals('DATETIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsTimeType(): void
    {
        $a = array('type' => 'time', 'fixed' => false);

        $this->assertEquals('TIME', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsClobType(): void
    {
        $a = array('type' => 'clob');

        $this->assertEquals('LONGTEXT', $this->dataDict->getNativeDeclaration($a));
    }

    public function testGetNativeDefinitionSupportsBlobType(): void
    {
        $a = array('type' => 'blob');

        $this->assertEquals('LONGBLOB', $this->dataDict->getNativeDeclaration($a));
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
