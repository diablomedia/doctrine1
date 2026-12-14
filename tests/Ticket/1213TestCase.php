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
 * Doctrine_Ticket_1213TestCase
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
class Doctrine_Ticket_1213TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Doctrine_Ticket_1213_Person', 'Doctrine_Ticket_1213_Birthday');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testRelatedRecordUsesIndexedStringPrimaryKey(): void
    {
        $guid                          = '0123456789abcdef0123456789abcdef';
        $person                        = new Doctrine_Ticket_1213_Person();
        $person->Name                  = 'Frank Zappa';
        $person->guid                  = $guid;
        $person->Birthday->Bday        = '1940-12-21';
        $person->Birthday->person_guid = $guid;
        $person->save();
        $this->assertSame($guid, $person->guid);
        $this->assertSame($guid, $person->Birthday->person_guid);
        $this->conn->clear();
        $loaded = $person->getTable()->find($guid);
        self::assertInstanceOf(Doctrine_Ticket_1213_Person::class, $loaded);
        $this->assertSame('Frank Zappa', $loaded->Name);
        $this->assertSame($guid, $loaded->Birthday->person_guid);
        $this->assertSame('1940-12-21', substr($loaded->Birthday->Bday, 0, 10));
    }
}

/**
 * @property string|null $Bday
 * @property string|null $person_guid
 */
class Doctrine_Ticket_1213_Birthday extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('person_guid', 'string', 32, array('primary' => true));
        $this->hasColumn('Bday', 'timestamp');

        $this->index('person_guid', array('fields' => array('person_guid')));
    }
}

/**
 * @property Doctrine_Ticket_1213_Birthday $Birthday
 * @property string|null $Name
 * @property string|null $guid
 */
class Doctrine_Ticket_1213_Person extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('guid', 'string', 32, array('primary' => true));
        $this->hasColumn('Name', 'string', 100);

        $this->index('guid', array('fields' => array('guid')));
    }

    public function setUp()
    {
        $this->hasOne('Doctrine_Ticket_1213_Birthday as Birthday', array('local'      => 'guid',
                                                                         'foreign'    => 'person_guid',
                                                                         'owningSide' => true));
    }
}
