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
 * Doctrine_Ticket_1395TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1395TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('T1395_MyModel');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $myModel             = new T1395_MyModel();
        $myModel->dt_created = '2005-10-01';
        $myModel->id         = 0;
        $myModel->save();
    }

    public function testHydrationListenerAddsFieldsToRecordWithZeroId(): void
    {
        $myModel = $this->conn->getTable('T1395_MyModel')->find(0);
        self::assertInstanceOf(T1395_MyModel::class, $myModel);
        $this->assertSame('2005-10-01', $myModel->dt_created);
        $this->assertSame('Oct 01, 2005', $myModel->dt_created_tx);
        $this->assertTrue(isset($myModel->days_old)); // This is a calculated field from within the T1395_Listener::preHydrate
    }
}

/**
 * @property int|string|null $id
 * @property string|null $dt_created
 * @property string|null $dt_created_tx
 */
class T1395_MyModel extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'notnull' => true));
        $this->hasColumn('dt_created', 'date');
    }

    public function setUp()
    {
        $this->addListener(new T1395_Listener());
    }
}

class T1395_Listener extends Doctrine_Record_Listener
{
    public function preHydrate(Doctrine_Event $event)
    {
        $data = $event->data;

        // Calculate days since creation
        $days             = (strtotime('now') - strtotime($data['dt_created'])) / (24 * 60 * 60);
        $data['days_old'] = number_format($days, 2);

        self::addSomeData($data);

        $event->data = $data;
    }

    public static function addSomeData(array &$data): void
    {
        $data['dt_created_tx'] = date('M d, Y', strtotime($data['dt_created']));
    }
}
