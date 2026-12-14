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
 * Doctrine_Ticket_1449TestCase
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
class Doctrine_Ticket_1449TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_1449_Document';
        $this->tables[] = 'Ticket_1449_Attachment';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $document                                     = new Ticket_1449_Document();
        $document->name                               = 'test';
        $document->Attachments->offsetGet(null)->name = 'test 1';
        $document->Attachments->offsetGet(null)->name = 'test 2';
        $document->Attachments->offsetGet(null)->name = 'test 3';
        $document->save();
    }

    public function testTest(): void
    {
        $document = Doctrine_Query::create()
            ->select('d.id, d.name, a.id, a.document_id')
            ->from('Ticket_1449_Document d')
            ->leftJoin('d.Attachments a')
            ->limit(1)
            ->fetchOne();
        self::assertInstanceOf(Ticket_1449_Document::class, $document);
        $this->assertEquals(4, $document->state());
        foreach ($document->Attachments as $attachment) {
            $this->assertEquals(4, $attachment->state());
        }
    }
}

/**
 * @property Doctrine_Collection $Attachments
 * @property string|null $name
 */
class Ticket_1449_Document extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
        $this->hasColumn('test', 'string', 255);
    }

    public function setUp()
    {
        $this->hasMany('Ticket_1449_Attachment as Attachments', array('local'   => 'id',
                                                                      'foreign' => 'document_id'));
    }
}

class Ticket_1449_Attachment extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('document_id', 'integer');
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasOne('Ticket_1449_Document as Document', array('local'   => 'document_id',
                                                                'foreign' => 'id'));
    }
}
