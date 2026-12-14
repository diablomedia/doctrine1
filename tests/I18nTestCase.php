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
 * Doctrine_I18nTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('behaviors')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_I18nTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('I18nTest');
        parent::prepareTables();
    }

    private function updateTranslation(): void
    {
        $i = Doctrine_Query::create()->query('FROM I18nTest')->getFirst();

        $i->Translation['EN']->name  = 'updated name';
        $i->Translation['EN']->title = 'updated title';

        $i->Translation->save();

        $this->conn->clear();
    }

    public function testTranslationTableGetsExported(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_EXPORT, Doctrine_Core::EXPORT_ALL);

        $this->assertNotSame(0, Doctrine_Core::EXPORT_ALL & Doctrine_Core::EXPORT_TABLES);
        $this->assertNotSame(0, Doctrine_Core::EXPORT_ALL & Doctrine_Core::EXPORT_CONSTRAINTS);
        $this->assertNotSame(0, Doctrine_Core::EXPORT_ALL & Doctrine_Core::EXPORT_PLUGINS);

        $this->assertContains('i18n_test_translation', $this->conn->import->listTables());
    }

    private function insertTranslations(): void
    {
        $i                           = new I18nTest();
        $i->id                       = 1;
        $i->Translation['EN']->name  = 'some name';
        $i->Translation['EN']->title = 'some title';

        $i->Translation['FI']->name  = 'joku nimi';
        $i->Translation['FI']->title = 'joku otsikko';
        $i->Translation['FI']->lang  = 'FI';

        $i->save();

        $this->conn->clear();
    }

    public function testTranslatedColumnsAreRemovedFromMainComponent(): void
    {
        $columns = (new I18nTest())->getTable()->getColumns();
        $this->assertArrayNotHasKey('title', $columns);
        $this->assertArrayNotHasKey('name', $columns);
    }

    public function testTranslationTableIsInitializedProperly(): void
    {
        $this->insertTranslations();
        $this->assertSame('I18nTestTranslation', $this->conn->getTable('I18nTest')->getRelation('Translation')->getTable()->getComponentName());

        $t = Doctrine_Query::create()->from('I18nTestTranslation t')->where('t.lang = ?', 'EN')->fetchOne();
        self::assertInstanceOf(Doctrine_Record::class, $t);

        $this->assertEquals('some name', $t->name);
        $this->assertEquals('some title', $t->title);
        $this->assertEquals('EN', $t->lang);
    }


    public function testUpdatingI18nItems(): void
    {
        $this->insertTranslations();
        $this->updateTranslation();

        $t = Doctrine_Query::create()->from('I18nTestTranslation t')->where('t.lang = ?', 'EN')->fetchOne();
        self::assertInstanceOf(Doctrine_Record::class, $t);

        $this->assertEquals('updated name', $t->name);
        $this->assertEquals('updated title', $t->title);
    }

    public function testUpdatingTranslationMatchesBothRecordAndLanguage(): void
    {
        $this->insertTranslations();
        $second                           = new I18nTest();
        $second->id                       = 2;
        $second->Translation['EN']->name  = 'second name';
        $second->Translation['EN']->title = 'second title';
        $second->save();
        $this->conn->clear();

        $first = $this->conn->getTable('I18nTest')->find(1);
        self::assertInstanceOf(I18nTest::class, $first);
        $first->Translation['EN']->title = 'revised title';
        $first->save();
        $this->conn->clear();

        $this->assertSame(
            array('revised title', 'joku otsikko', 'second title'),
            $this->conn->fetchColumn('SELECT title FROM i18n_test_translation ORDER BY id, lang')
        );
    }

    public function testDataFetching(): void
    {
        $this->insertTranslations();
        $this->updateTranslation();
        $i = Doctrine_Query::create()->from('I18nTest i')->innerJoin('i.Translation t INDEXBY t.lang')->orderby('t.lang')->fetchOne(array(), Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($i);

        $this->assertEquals('updated name', $i['Translation']['EN']['name']);
        $this->assertEquals('updated title', $i['Translation']['EN']['title']);
        $this->assertEquals('EN', $i['Translation']['EN']['lang']);

        $this->assertEquals('joku nimi', $i['Translation']['FI']['name']);
        $this->assertEquals('joku otsikko', $i['Translation']['FI']['title']);
        $this->assertEquals('FI', $i['Translation']['FI']['lang']);
    }

    public function testIndexByLangIsAttachedToNewlyCreatedCollections(): void
    {
        $coll = new Doctrine_Collection('I18nTestTranslation');

        $coll['EN']['name'] = 'some name';

        $this->assertEquals('EN', $coll['EN']->lang);
    }

    public function testIndexByLangIsAttachedToFetchedCollections(): void
    {
        $this->insertTranslations();
        $coll = Doctrine_Query::create()->from('I18nTestTranslation')->execute();

        $this->assertTrue($coll['FI']->exists());
    }
}
