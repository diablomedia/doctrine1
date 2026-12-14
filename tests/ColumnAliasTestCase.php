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
 * Doctrine_ColumnAliasTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('unsorted')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ColumnAliasTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $book1       = new Book();
        $book1->name = 'Das Boot';
        $book1->save();

        $record1               = new ColumnAliasTest();
        $record1->alias1       = 'first';
        $record1->alias2       = 123;
        $record1->anotherField = 'camelCase';
        $record1->bookId       = $book1->id;
        $record1->save();

        $record2               = new ColumnAliasTest();
        $record2->alias1       = 'one';
        $record2->alias2       = 456;
        $record2->anotherField = 'KoQ';
        $record2->save();

        $record2->anotherField = 'foo';
    }

    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Book', 'ColumnAliasTest');

        parent::prepareTables();
    }

    public function testAliasesAreSupportedForJoins(): void
    {
        $q = new Doctrine_Query();
        $q->select('c.*, b.name')->from('ColumnAliasTest c')
                ->innerJoin('c.book b')
                ->where('c.anotherField = ?', 'camelCase');
        $result = $q->execute();
        $this->assertTrue(isset($result[0]->book));
        $this->assertEquals('Das Boot', $result[0]->book->name);
    }

    public function testAliasesAreSupportedForArrayFetching(): void
    {
        $q = new Doctrine_Query();
        $q->select('c.*, b.name')->from('ColumnAliasTest c')
                ->innerJoin('c.book b')
                ->where('c.anotherField = ?', 'camelCase')
                ->setHydrationMode(Doctrine_Core::HYDRATE_ARRAY);
        $result = $q->execute();
        $this->assertEquals('first', $result[0]['alias1']);
        $this->assertEquals(123, $result[0]['alias2']);
        $this->assertEquals('camelCase', $result[0]['anotherField']);
        $this->assertTrue(isset($result[0]['book']));
        $this->assertEquals('Das Boot', $result[0]['book']['name']);
    }

    public function testAliasesAreSupportedForRecordPropertyAccessors(): void
    {
        $record         = new ColumnAliasTest;
        $record->alias1 = 'someone';
        $record->alias2 = 187;

        $this->assertEquals('someone', $record->alias1);
        $this->assertEquals(187, $record->alias2);
    }

    public function testAliasesAreSupportedForDqlSelectPart(): void
    {
        $q = new Doctrine_Query();
        $q->select('c.alias1, c.alias2, c.anotherField')->from('ColumnAliasTest c')->orderBy('c.id');
        $coll = $q->execute();

        $this->assertEquals('first', $coll[0]->alias1);
        $this->assertEquals(123, $coll[0]->alias2);
        $this->assertEquals('camelCase', $coll[0]->anotherField);
    }

    public function testAliasesAreSupportedForDqlWherePart(): void
    {
        $q = new Doctrine_Query();

        $q->select('c.alias1, c.alias2, c.anotherField')
          ->from('ColumnAliasTest c')
          ->where('c.anotherField = ?');

        $coll = $q->execute(array('KoQ'));

        $this->assertEquals('one', $coll[0]->alias1);
        $this->assertEquals(456, $coll[0]->alias2);
        $this->assertEquals('KoQ', $coll[0]->anotherField);
    }

    public function testAliasesAreSupportedForDqlAggregateFunctions(): void
    {
        $q = new Doctrine_Query();

        $q->select('MAX(c.alias2)')->from('ColumnAliasTest c');

        $coll = $q->execute();

        $this->assertEquals(456, $coll[0]->MAX);
    }

    public function testAliasesAreSupportedForDqlHavingPart(): void
    {
        $q = new Doctrine_Query();

        $q->select('c.alias2')
          ->from('ColumnAliasTest c')
          ->groupby('c.id')
          ->having('c.alias2 > 123');

        $coll = $q->execute();

        $this->assertEquals(456, $coll[0]->alias2);
    }
}
