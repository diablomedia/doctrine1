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
 * Doctrine_Ticket_867TestCase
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
class Doctrine_Ticket_867TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'T867_Section';
        parent::prepareTables();
    }

    public function testTicket(): void
    {
        $s                             = new T867_Section();
        $s->name                       = 'Test name';
        $s->Translation['en']->title   = 'Test title';
        $s->Translation['en']->summary = 'Test summary';
        $s->save();

        $this->assertTrue($s->id > 0);
        $this->assertEquals('Test name', $s->name);
        $this->assertEquals('Test title', $s->Translation['en']->title);
        $this->assertEquals('Test summary', $s->Translation['en']->summary);
        $this->assertEquals($s->Translation->getTable()->getOption('type'), $s->getTable()->getOption('type'));
        $this->assertEquals($s->Translation->getTable()->getOption('collate'), $s->getTable()->getOption('collate'));
        $this->assertEquals($s->Translation->getTable()->getOption('charset'), $s->getTable()->getOption('charset'));
    }
}


/**
 * @property int|string|null $id
 * @property Doctrine_Collection $Translation
 * @property string|null $name
 */
class T867_Section extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('section');
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('name', 'string', 60, array('notnull' => true));
        $this->hasColumn('title', 'string', 60, array('notnull' => true));
        $this->hasColumn('summary', 'string', 255);

        $this->option('type', 'INNODB');
        $this->option('collate', 'utf8_unicode_ci');
        $this->option('charset', 'utf8');
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('I18n', array('fields' => array(  0 => 'title',   1 => 'summary', ), 'className' => '%CLASS%_i18n'));
    }
}
