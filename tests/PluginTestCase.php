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
 * Doctrine_PluginTestCase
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
#[\PHPUnit\Framework\Attributes\Group('database')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class Doctrine_PluginTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('Wiki');
        // #469: nested I18n plugins export incomplete foreign keys on MySQL.
        if ($this->conn instanceof Doctrine_Connection_Mysql) {
            $this->conn->setAttribute(Doctrine_Core::ATTR_EXPORT, Doctrine_Core::EXPORT_ALL & ~Doctrine_Core::EXPORT_CONSTRAINTS);
        }
        parent::prepareTables();
    }

    public function testNestedPluginsGetExportedRecursively(): void
    {
        $sql = $this->conn->export->exportSortedClassesSql(array('Wiki'));
        $sql = current($sql);

        if ($this->conn instanceof Doctrine_Connection_Mysql) {
            $tables = array('wiki_translation_version', 'wiki_translation_index', 'wiki_translation', 'wiki');
            $this->assertCount(count($tables), $sql);
            foreach ($tables as $index => $table) {
                $this->assertStringStartsWith("CREATE TABLE $table (", $sql[$index]);
                $this->assertTrue($this->conn->import->tableExists($table));
            }
            return;
        }

        $this->assertEquals('CREATE TABLE wiki_translation_version (id INTEGER, lang CHAR(2), title VARCHAR(255), content TEXT, version INTEGER, PRIMARY KEY(id, lang, version))', $sql[0]);
        $this->assertEquals('CREATE TABLE wiki_translation_index (keyword VARCHAR(200), field VARCHAR(50), position INTEGER, id INTEGER, lang CHAR(2), PRIMARY KEY(keyword, field, position, id, lang))', $sql[1]);
        $this->assertEquals('CREATE TABLE wiki_translation (id INTEGER, title VARCHAR(255), content TEXT, lang CHAR(2), version INTEGER, slug VARCHAR(255), PRIMARY KEY(id, lang))', $sql[2]);
        $this->assertEquals('CREATE TABLE wiki (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)', $sql[3]);

    }

    private function insertWiki(): void
    {
        $wiki = new Wiki();
        $wiki->state(Doctrine_Record::STATE_TDIRTY);
        $wiki->save();

        $fi          = $wiki->Translation['FI'];
        $fi->title   = 'Michael Jeffrey Jordan';
        $fi->content = 'Michael Jeffrey Jordan (s. 17. helmikuuta 1963, Brooklyn, New York) on yhdysvaltalainen entinen NBA-koripalloilija, jota pidet��n yleisesti kaikkien aikojen parhaana pelaajana.';

        $fi->save();
        $fi->title = 'Micheal Jordan';
        $fi->save();
    }

    public function testCreatingNewRecordsInvokesAllPlugins(): void
    {
        $wiki = new Wiki();
        $wiki->state(Doctrine_Record::STATE_TDIRTY);
        $wiki->save();

        $fi          = $wiki->Translation['FI'];
        $fi->title   = 'Michael Jeffrey Jordan';
        $fi->content = 'Michael Jeffrey Jordan (s. 17. helmikuuta 1963, Brooklyn, New York) on yhdysvaltalainen entinen NBA-koripalloilija, jota pidet��n yleisesti kaikkien aikojen parhaana pelaajana.';

        $fi->save();
        $this->assertEquals(1, $fi->version);

        $fi->title = 'Micheal Jordan';
        $fi->save();

        $this->assertEquals(2, $fi->version);
    }

    public function testSavingUnmodifiedRecordsDoesNotInvokeTimestampableListener(): void
    {
        $this->insertWiki();
        $this->conn->clear();

        $wiki = Doctrine_Query::create()->from('Wiki w')->where('w.id = 1')->fetchOne();
        self::assertInstanceOf(Wiki::class, $wiki);

        $wiki->save();

        $this->assertEquals(2, $wiki->Translation['FI']->version);
    }

    public function testSearchableChildTemplate(): void
    {
        $this->insertWiki();
        $this->conn->clear();

        $wiki = new Wiki();
        $wiki->state(Doctrine_Record::STATE_TDIRTY);
        $wiki->save();
        $fi          = $wiki->Translation['FI'];
        $fi->title   = 'New Title';
        $fi->content = "Sorry, I'm not able to write a Finish sentence about Michael Jordan...";

        $fi->save();

        $t      = Doctrine_Core::getTable('WikiTranslationIndex');
        $oQuery = new Doctrine_Search_Query($t);
        $oQuery->query('jordan');
        $out = $this->conn->fetchAll($oQuery->getSqlQuery(), $oQuery->getParams());

        $this->assertEquals(2, $out[0]['relevance']);
        $this->assertEquals(1, $out[1]['relevance']);
        $this->assertEquals(1, $out[0]['id']);
        $this->assertEquals(2, $out[1]['id']);
    }

    public function testSluggableChildTemplate(): void
    {
        $this->conn->clear();

        $wiki = new Wiki();
        $wiki->state(Doctrine_Record::STATE_TDIRTY);
        $wiki->save();
        $fi          = $wiki->Translation['FI'];
        $fi->title   = 'This is the title';
        $fi->content = 'Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Nulla sed.';

        $fi->save();
        $this->assertEquals('this-is-the-title', $fi->slug);
    }
}

/**
 * @property Doctrine_Collection $Translation
 */
class Wiki extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('title', 'string', 255);
        $this->hasColumn('content', 'string');
    }

    public function setUp()
    {
        $options  = array('fields' => array('title', 'content'));
        $auditLog = new Doctrine_Template_Versionable($options);
        $search   = new Doctrine_Template_Searchable($options);
        $slug     = new Doctrine_Template_Sluggable(array('fields' => array('title'), 'indexName' => 'plugin_test_case_sluggable'));
        $i18n     = new Doctrine_Template_I18n($options);

        $i18n->addChild($auditLog)
             ->addChild($search)
             ->addChild($slug);

        $this->actAs($i18n);

        $this->actAs('Timestampable');
    }
}
