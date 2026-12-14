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
 * Doctrine_Record_SerializeUnserializeTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('record')]
class Doctrine_Record_SerializeUnserializeTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables()
    {
        $this->tables = ['SerializeTest', 'TestRecord'];

        parent::prepareTables();
    }

    public function prepareData()
    {
    }

    // MySQL currently exports gzip columns as text, which rejects compressed bytes under utf8mb4.
    public function testSerializeUnserialize(): void
    {
        $object                = new SerializeTest();
        $object->booltest      = true;
        $object->integertest   = 13;
        $object->floattest     = 0.13;
        $object->stringtest    = 'string';
        $object->arraytest     = array(1, 2, 3);
        $object->objecttest    = new TestObject(13);
        $object->enumtest      = 'java';
        $object->blobtest      = 'blobtest';
        $object->clobtest      = 'clobtest';
        $object->gziptest      = 'gziptest';
        $object->timestamptest = '2007-08-07 11:55:00';
        $object->timetest      = '11:55:00';
        $object->datetest      = '2007-08-07';

        $object->save();

        $object_before = clone($object);
        $serialized    = serialize($object);
        $object_after  = unserialize($serialized);

        $this->assertSame($object_before->booltest, $object_after->booltest);
        $this->assertSame($object_before->integertest, $object_after->integertest);
        $this->assertSame($object_before->floattest, $object_after->floattest);
        $this->assertSame($object_before->stringtest, $object_after->stringtest);
        $this->assertSame($object_before->arraytest, $object_after->arraytest);
        $this->assertSame($object_before->enumtest, $object_after->enumtest);
        $this->assertEquals($object_before->objecttest, $object_after->objecttest);
        $this->assertSame($object_before->blobtest, $object_after->blobtest);
        $this->assertSame($object_before->clobtest, $object_after->clobtest);
        $this->assertSame($object_before->gziptest, $object_after->gziptest);
        $this->assertSame($object_before->timestamptest, $object_after->timestamptest);
        $this->assertSame($object_before->timetest, $object_after->timetest);
        $this->assertSame($object_before->datetest, $object_after->datetest);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testReloadPreservesBinaryDataAndSerializedValues(): void
    {
        $record = new SerializeTest();
        $record->blobtest = "\x00\xff\x80abc\x00";
        $record->arraytest = ['codes' => ['007', 7], 'enabled' => false, 'missing' => null];
        $record->objecttest = new TestObject(13);
        $record->enumtest = 'java';
        $record->save();
        $this->conn->clear();

        $loaded = $record->getTable()->find($record->id);
        $this->assertSame($record->blobtest, $loaded->blobtest);
        $this->assertSame($record->arraytest, $loaded->arraytest);
        $this->assertEquals($record->objecttest, $loaded->objecttest);
        $this->assertSame('java', $loaded->enumtest);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNullGzipFieldSurvivesRecordSerialization(): void
    {
        $record             = new SerializeTest();
        $record->stringtest = 'example';
        $record->gziptest   = null;
        $record->save();

        $table = $record->getTable();
        $table->clear();
        $loaded = $table->find($record->id);
        $this->assertInstanceOf(SerializeTest::class, $loaded);
        $this->assertSame(null, $loaded->gziptest);

        $restored = unserialize(serialize($loaded));
        $this->assertSame(null, $restored->gziptest);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSerializeUnserializeRecord(): void
    {
        $test = new TestRecord();
        $test->save();

        $object             = new SerializeTest();
        $object->objecttest = $test;

        $object->save();

        $object_before = clone($object);

        $serialized   = serialize($object);
        $object_after = unserialize($serialized);

        $this->assertSame('TestRecord', get_class($object_after->objecttest));
    }
}

class TestObject
{
    private $test_field;

    public function __construct($value)
    {
        $this->test_field = $value;
    }
}
