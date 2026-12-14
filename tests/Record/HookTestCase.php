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
 * Doctrine_Record_HookTestCase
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
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Record_HookTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('RecordHookTest', 'SoftDeleteTest');

        parent::prepareTables();
    }

    public function testInsertHooksGetInvoked(): void
    {
        $r = new RecordHookTest();

        $r->name = 'record';
        $r->save();

        $this->assertEquals('postSave', $r->pop());
        $this->assertEquals('postInsert', $r->pop());
        $this->assertEquals('preInsert', $r->pop());
        $this->assertEquals('preSave', $r->pop());
    }

    public function testUpdateHooksGetInvoked(): void
    {
        $record       = new RecordHookTest();
        $record->name = 'record';
        $record->save();
        $this->conn->clear();
        $records = Doctrine_Query::create()->from('RecordHookTest t')->where("t.name = 'record'")->execute();
        $r       = $records[0];

        $r->name = 'record 2';
        $r->save();

        $this->assertEquals('postSave', $r->pop());
        $this->assertEquals('postUpdate', $r->pop());
        $this->assertEquals('preUpdate', $r->pop());
        $this->assertEquals('preSave', $r->pop());
        $this->conn->clear();
        $this->assertFalse($this->conn->getTable('RecordHookTest')->find('record'));
        $this->assertInstanceOf(RecordHookTest::class, $this->conn->getTable('RecordHookTest')->find('record 2'));
    }

    public function testDeleteHooksGetInvoked(): void
    {
        $record       = new RecordHookTest();
        $record->name = 'record 2';
        $record->save();
        $this->conn->clear();
        $records = Doctrine_Query::create()->from('RecordHookTest t')->where("t.name = 'record 2'")->execute();
        $r       = $records[0];

        $r->delete();

        $this->assertEquals('postDelete', $r->pop());
        $this->assertEquals('preDelete', $r->pop());
        $this->conn->clear();
        $this->assertFalse($this->conn->getTable('RecordHookTest')->find('record 2'));
    }

    public function testSoftDelete(): void
    {
        $r            = new SoftDeleteTest();
        $r->name      = 'something';
        $r->something = 'something';
        $r->save();

        $this->assertEquals('something', $r->name);
        $this->assertEquals('something', $r->something);

        $this->assertEquals(null, $r->deleted_at);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $r->state());

        $r->delete();
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $r->state());
        $this->assertTrue(strtotime($r->deleted_at) > 0);
    }
}
