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
 * @property int|string|null $id
 * @property string|null $data
 */
class DC521TestModel extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('dc521_test_model');
        $this->hasColumn('id', 'integer', null, [
            'type'          => 'integer',
            'primary'       => true,
            'autoincrement' => true,
        ]);
        $this->hasColumn('data', 'string', null, [
            'type' => 'string',
        ]);
    }

    public function setUp()
    {
        parent::setUp();
    }
}

/**
 * @property int|string|null $id
 */
class DC521IdOnlyTestModel extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('dc521_idonly_test_model');
        $this->hasColumn('id', 'integer', null, [
            'type'          => 'integer',
            'primary'       => true,
            'autoincrement' => true,
        ]);
    }

    public function setUp()
    {
        parent::setUp();
    }
}

/**
 * Doctrine_Ticket_DC521TestCase
 *
 * @package     Doctrine
 * @author      Gergely Kis <gergely.kis@mattakis.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.2
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
class Doctrine_Ticket_DC521TestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void {}

    protected function setUp(): void
    {
        parent::setUp();
        $adapter = new class ('pgsql') extends Doctrine_Adapter_Mock {
            public function query($queryString)
            {
                if (!str_starts_with($queryString, 'SELECT CURRVAL(')) {
                    return parent::query($queryString);
                }

                $this->addQuery($queryString);
                return new class ($this) extends Doctrine_Adapter_Statement_Mock {
                    public function fetchColumn($columnIndex = 0)
                    {
                        return 1;
                    }
                };
            }
        };
        $this->conn    = $this->manager->openConnection($adapter, 'Pgsql');
        $this->adapter = $adapter;
    }

    public function testEmptyPgsqlAutoIncrementField(): void
    {
        $m = new DC521TestModel();
        $m->save();
        $this->assertEquals(1, $m->id);
        $this->assertStringContainsString('SELECT CURRVAL(', implode(' ', $this->adapter->getAll()));
    }

    public function testIdOnlyPgsqlAutoIncrementField(): void
    {
        $m = new DC521IdOnlyTestModel();
        $m->save();
        $this->assertEquals(1, $m->id);
        $sql = implode(' ', $this->adapter->getAll());
        self::assertMatchesRegularExpression('/INSERT INTO dc521_idonly_test_model\s+VALUES \(DEFAULT\)/', $sql);
        self::assertStringContainsString("SELECT CURRVAL('dc521_idonly_test_model_id_seq')", $sql);
    }

    public function testIdOnlyPgsqlAutoIncrementFieldWithDefinedValue(): void
    {
        $m     = new DC521IdOnlyTestModel();
        $m->id = 9999;
        $m->save();
        $this->assertEquals(9999, $m->id);
    }

    public function testPgsqlAutoIncrementFieldWithDefinedValue(): void
    {
        $m     = new DC521TestModel();
        $m->id = 9999;
        $m->save();
        $this->assertEquals(9999, $m->id);
    }

    public function testPgsqlAutoIncrementFieldWithDefinedValueAndData(): void
    {
        $m = new DC521TestModel();
        $this->assertEquals(null, $m->id);
        $m->id   = 111111;
        $m->data = 'testdata';
        $m->save();
        $this->assertEquals(111111, $m->id);
    }

}
