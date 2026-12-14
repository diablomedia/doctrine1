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
 * Doctrine_Relation_ParserTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('relation')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Relation_ParserTestCase extends Doctrine_UnitTestCase
{
    public function testPendingRelations(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $p = array('type'  => Doctrine_Relation::ONE,
                   'local' => 'email_id');

        $r->bind('Email', $p);

        $this->assertEquals(array('type'                                  => Doctrine_Relation::ONE,
                                                                  'local' => 'email_id',
                                                                  'class' => 'Email',
                                                                  'alias' => 'Email',
                                                                  ), $r->getPendingRelation('Email'));
    }
    public function testBindThrowsExceptionIfTypeNotSet(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $p = array('local' => 'email_id');
        $this->expectException(Doctrine_Relation_Exception::class);
        $r->bind('Email', $p);
    }
    public function testRelationParserSupportsLocalColumnGuessing(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeDefinition(array('class'   => 'Phonenumber',
                                          'type'    => Doctrine_Relation::MANY,
                                          'foreign' => 'entity_id'));

        $this->assertEquals('id', $d['local']);
    }
    public function testRelationParserSupportsLocalColumnGuessing2(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeDefinition(array('class'   => 'Email',
                                          'type'    => Doctrine_Relation::ONE,
                                          'foreign' => 'id'));

        $this->assertEquals('email_id', $d['local']);
    }
    public function testRelationParserSupportsForeignColumnGuessing(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeDefinition(array('class' => 'Phonenumber',
                                          'type'  => Doctrine_Relation::MANY,
                                          'local' => 'id'));

        $this->assertEquals('entity_id', $d['foreign']);
    }
    public function testRelationParserSupportsForeignColumnGuessing2(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeDefinition(array('class' => 'Email',
                                          'type'  => Doctrine_Relation::ONE,
                                          'local' => 'email_id'));

        $this->assertEquals('id', $d['foreign']);
    }
    public function testRelationParserSupportsGuessingOfBothColumns(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeDefinition(array('class' => 'Email',
                                          'type'  => Doctrine_Relation::ONE));

        $this->assertEquals('id', $d['foreign']);
        $this->assertEquals('email_id', $d['local']);
    }

    public function testRelationParserSupportsGuessingOfBothColumns2(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeDefinition(array('class' => 'Phonenumber',
                                          'type'  => Doctrine_Relation::MANY));

        $this->assertEquals('entity_id', $d['foreign']);
        $this->assertEquals('id', $d['local']);
    }
    public function testRelationParserSupportsForeignColumnGuessingForAssociations(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeAssocDefinition(array('class'    => 'Group',
                                               'type'     => Doctrine_Relation::MANY,
                                               'local'    => 'user_id',
                                               'refClass' => 'GroupUser'));

        $this->assertEquals('group_id', $d['foreign']);
    }
    public function testRelationParserSupportsLocalColumnGuessingForAssociations(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));

        $d = $r->completeAssocDefinition(array('class'    => 'Group',
                                               'type'     => Doctrine_Relation::MANY,
                                               'foreign'  => 'group_id',
                                               'refClass' => 'GroupUser'));

        $this->assertEquals('user_id', $d['local']);
    }
    public function testGetRelationReturnsForeignKeyObjectForOneToOneRelation(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));
        $p = array('type'  => Doctrine_Relation::ONE,
                   'local' => 'email_id');

        $r->bind('Email', $p);

        $rel = $r->getRelation('Email');

        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $rel);
    }
    public function testGetRelationReturnsForeignKeyObjectForOneToManyRelation(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));
        $p = array('type' => Doctrine_Relation::MANY);

        $r->bind('Phonenumber', $p);

        $rel = $r->getRelation('Phonenumber');

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);
    }
    public function testGetRelationReturnsForeignKeyObjectForManytToManyRelation(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('User'));
        $p = array('type'     => Doctrine_Relation::MANY,
                   'refClass' => 'GroupUser');

        $r->bind('Group', $p);

        $rel = $r->getRelation('Group');

        $this->assertInstanceOf(Doctrine_Relation_Association::class, $rel);
        $rel = $r->getRelation('GroupUser');
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);
    }
    public function testGetRelationReturnsForeignKeyObjectForNestRelation(): void
    {
        $r = new Doctrine_Relation_Parser($this->conn->getTable('Entity'));
        $p = array('type'     => Doctrine_Relation::MANY,
                   'refClass' => 'EntityReference',
                   'local'    => 'entity1',
                   'foreign'  => 'entity2');

        $r->bind('Entity', $p);

        $rel = $r->getRelation('Entity');
        $this->assertInstanceOf(Doctrine_Relation_Nest::class, $rel);

        $rel = $r->getRelation('EntityReference');
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);
    }

    // TODO: BETTER ASSOCIATION TABLE GUESSING
}
