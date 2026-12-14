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
 * Doctrine_Data_ImportTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('data_fixtures')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Data_ImportTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array(
            ...self::USER_TABLES, 'Album', 'I18nTestImport', 'I18nNumberLang',
            'ImportNestedSet', 'ImportNestedSetMultipleTree',
        );
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testInlineMany(): void
    {
        $yml = <<<END
            ---
            User:
              User_1:
                name: jwage
                password: changeme
                Phonenumber:
                  Phonenumber_1:
                    phonenumber: 6155139185
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('User u, u.Phonenumber')
              ->where('u.name = ?', 'jwage');

        $user = $query->execute()->getFirst();
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals('jwage', $user->name);
        $this->assertCount(1, $user->Phonenumber);
        $this->assertSame($user->id, $user->Phonenumber[0]->entity_id);
        $this->assertEquals('6155139185', $user->Phonenumber[0]->phonenumber);
    }

    public function testInlineOne(): void
    {
        $yml = <<<END
            ---
            Album:
              Album_1:
                name: zYne- Winter Album
                User:
                  name: zYne-
                  password: changeme
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('User u, u.Album a, a.User u2')
              ->where('u.name = ?', 'zYne-');

        $user = $query->execute()->getFirst();
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals('zYne-', $user->name);
        $this->assertCount(1, $user->Album);
        $this->assertSame($user, $user->Album[0]->User);
        $this->assertEquals('zYne- Winter Album', $user->Album[0]->name);
    }

    public function testNormalMany(): void
    {
        $yml = <<<END
            ---
            User:
              User_1:
                name: jwage2
                password: changeme
                Phonenumber: [Phonenumber_1, Phonenumber_2]
            Phonenumber:
              Phonenumber_1:
                phonenumber: 6155139185
              Phonenumber_2:
                phonenumber: 6153137679
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = Doctrine_Query::create();
        $query->from('User u, u.Phonenumber')
              ->where('u.name = ?', 'jwage2');

        $user = $query->execute()->getFirst();
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals('jwage2', $user->name);
        $this->assertEqualsCanonicalizing(
            array('6155139185', '6153137679'),
            array_column($user->Phonenumber->toArray(), 'phonenumber')
        );
    }

    public function testI18nImport(): void
    {
        $yml = <<<END
            ---
            I18nTestImport:
              I18nTestImport_1:
                Translation:
                  en:
                    name: english name
                    title: english title
                  fr:
                    name: french name
                    title: french title
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('I18nTestImport i, i.Translation t');

        $i = $query->execute()->getFirst();
        self::assertInstanceOf(I18nTestImport::class, $i);

        $this->assertEquals('english name', $i->Translation['en']->name);
        $this->assertEquals('french name', $i->Translation['fr']->name);
        $this->assertEquals('english title', $i->Translation['en']->title);
        $this->assertEquals('french title', $i->Translation['fr']->title);
    }

    public function testImportNestedSetData(): void
    {
        $yml = <<<END
            ---
            ImportNestedSet:
              ImportNestedSet_1:
                name: Root
                children:
                  ImportNestedSet_2:
                    name: Child 1
                  ImportNestedSet_3:
                    name: Child 2
                    children:
                      ImportNestedSet_4:
                        name: Sub-Child 1
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('ImportNestedSet');

        $i = $query->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals('Root', $i[0]['name']);
        $this->assertEquals(1, $i[0]['lft']);
        $this->assertEquals(8, $i[0]['rgt']);
        $this->assertEquals(0, $i[0]['level']);

        $this->assertEquals('Child 2', $i[1]['name']);
        $this->assertEquals(4, $i[1]['lft']);
        $this->assertEquals(7, $i[1]['rgt']);
        $this->assertEquals(1, $i[1]['level']);

        $this->assertEquals('Sub-Child 1', $i[2]['name']);
        $this->assertEquals(5, $i[2]['lft']);
        $this->assertEquals(6, $i[2]['rgt']);
        $this->assertEquals(2, $i[2]['level']);

        $this->assertEquals('Child 1', $i[3]['name']);
        $this->assertEquals(2, $i[3]['lft']);
        $this->assertEquals(3, $i[3]['rgt']);
        $this->assertEquals(1, $i[3]['level']);
    }

    public function testImportNestedSetMultipleTreeData(): void
    {
        $yml = <<<END
            ---
            ImportNestedSetMultipleTree:
              ImportNestedSetMultipleTree_Item1:
                name: Item 1

                children:
                  ImportNestedSetMultipleTree_Item1_1:
                    name: Item 1.1

                  ImportNestedSetMultipleTree_Item1_2:
                    name: Item 1.2

              ImportNestedSetMultipleTree_Item2:
                name: Item 2

                children:
                  ImportNestedSetMultipleTree_Item2_1:
                    name: Item 2.1

                  ImportNestedSetMultipleTree_Item2_2:
                    name: Item 2.2

                    children:
                      ImportNestedSetMultipleTree_Item2_2_1:
                        name: Item 2.2.1

                      ImportNestedSetMultipleTree_Item2_2_2:
                        name: Item 2.2.2

                      ImportNestedSetMultipleTree_Item2_2_3:
                        name: Item 2.2.3
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = Doctrine_Query::create()
            ->from('ImportNestedSetMultipleTree insmt')
            ->orderBy('insmt.root_id ASC, insmt.lft ASC');

        $i = $query->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals('Item 1', $i[0]['name']);
        $this->assertEquals(1, $i[0]['lft']);
        $this->assertEquals(6, $i[0]['rgt']);
        $this->assertEquals(0, $i[0]['level']);
        $this->assertEquals($i[0]['root_id'], $i[0]['id']);

        $this->assertEquals('Item 1.1', $i[1]['name']);
        $this->assertEquals(2, $i[1]['lft']);
        $this->assertEquals(3, $i[1]['rgt']);
        $this->assertEquals(1, $i[1]['level']);
        $this->assertEquals($i[1]['root_id'], $i[0]['root_id']);

        $this->assertEquals('Item 2', $i[3]['name']);
        $this->assertEquals(1, $i[3]['lft']);
        $this->assertEquals(12, $i[3]['rgt']);
        $this->assertEquals(0, $i[3]['level']);
        $this->assertEquals($i[3]['root_id'], $i[3]['id']);

        $this->assertEquals('Item 2.1', $i[4]['name']);
        $this->assertEquals(2, $i[4]['lft']);
        $this->assertEquals(3, $i[4]['rgt']);
        $this->assertEquals(1, $i[4]['level']);
        $this->assertEquals($i[4]['root_id'], $i[3]['root_id']);

        $this->assertEquals('Item 2.2', $i[5]['name']);
        $this->assertEquals(4, $i[5]['lft']);
        $this->assertEquals(11, $i[5]['rgt']);
        $this->assertEquals(1, $i[5]['level']);
        $this->assertEquals($i[5]['root_id'], $i[3]['root_id']);
    }

    public function testMany2ManyManualDataFixtures(): void
    {
        $yml = <<<END
            ---
            User:
              User_1:
                name: jwage400
                password: changeme

            Groupuser:
              Groupuser_1:
                User: User_1
                Group: Group_1

            Group:
              Group_1:
                name: test
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $testRef = Doctrine_Query::create()->from('Groupuser')->execute()->getFirst();
        self::assertInstanceOf(Groupuser::class, $testRef);

        $this->assertSame('test', $testRef->Group->name);
        $this->assertSame('jwage400', $testRef->User->name);
    }

    public function testInvalidElementThrowsException(): void
    {
        $yml = <<<END
            ---
            User:
              User_1:
                name: jwage400
                pass: changeme

            Groupuser:
              Groupuser_1:
                User: User_1
                Group: Group_1

            Group:
              Group_1:
                name: test
            END;
        try {
            Doctrine_Core::loadData($this->writeYamlFixture($yml), true);
            $this->fail('An unknown user field should fail before any rows are saved.');
        } catch (Doctrine_Record_UnknownPropertyException $e) {
            $this->assertStringContainsString('User::setPass', $e->getMessage());
        }

        $this->assertCount(0, $this->conn->getTable('Entity'));
        $this->assertCount(0, $this->conn->getTable('Groupuser'));
    }

    public function testNormalNonRecursiveFixturesLoading(): void
    {
        $import = $this->twoUserFixtures();
        $this->assertSame(array('User_2'), array_keys($import->doParsing()['User']));
        $import->doImport(true);
        $this->assertSame(array('jwage500'), $this->conn->fetchColumn('SELECT name FROM entity'));
    }

    public function testRecursiveFixturesLoading(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_RECURSIVE_MERGE_FIXTURES, true);
        $import = $this->twoUserFixtures();
        $this->assertSame(array('User_1', 'User_2'), array_keys($import->doParsing()['User']));
        $import->doImport(true);
        $this->assertSame(array('jwage400', 'jwage500'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY name'));
    }

    private function twoUserFixtures(): Doctrine_Data_Import
    {
        $directory = $this->fixtureDirectory();
        file_put_contents($directory . '/test1.yml', "User:\n  User_1:\n    name: jwage400\n");
        file_put_contents($directory . '/test2.yml', "User:\n  User_2:\n    name: jwage500\n");
        $import = new Doctrine_Data_Import($directory);
        $import->setFormat('yml');

        return $import;
    }

    public function testAppendKeepsExistingRows(): void
    {
        $this->objTable->create(array('name' => 'Existing'))->save();
        $file = $this->writeYamlFixture("User:\n  User_1:\n    name: Imported\n");
        Doctrine_Core::loadData($file, true);

        $this->assertSame(array('Existing', 'Imported'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY name'));
    }

    public function testReplaceKeepsOtherModelsInTheSameTable(): void
    {
        $this->objTable->create(array('name' => 'Existing'))->save();
        $this->conn->getTable('Group')->create(array('name' => 'Editors'))->save();
        $file = $this->writeYamlFixture("User:\n  User_1:\n    name: Imported\n");
        Doctrine_Core::loadData($file);
        $this->conn->clear();

        $this->assertSame(array('Imported'), Doctrine_TestDatabase::resultColumn($this->objTable->findAll(Doctrine_Core::HYDRATE_ARRAY), 'name'));
        $this->assertSame(array('Editors'), $this->conn->fetchColumn('SELECT name FROM entity WHERE type = 1'));
    }

    public function testModelFilterImportsOnlySelectedRows(): void
    {
        $file = $this->writeYamlFixture(<<<YAML
            User:
              User_1:
                name: Alice
            Group:
              Group_1:
                name: Editors
            YAML);
        $import = new Doctrine_Data_Import($file);
        $import->setFormat('yml');
        $import->setModels(array('User'));
        $import->doImport(true);

        $this->assertSame(array('Alice'), $this->conn->fetchColumn('SELECT name FROM entity'));
    }

    public function testMissingReferenceRejectsTheFixtureBeforeSavingRows(): void
    {
        $file = $this->writeYamlFixture(<<<YAML
            User:
              User_1:
                name: Alice
            Album:
              Album_1:
                name: Winter
                User: MissingUser
            YAML);
        try {
            Doctrine_Core::loadData($file, true);
            $this->fail('The album references a missing user.');
        } catch (Doctrine_Data_Exception $e) {
            $this->assertStringContainsString('MissingUser', $e->getMessage());
            $this->assertStringContainsString('Album_1', $e->getMessage());
        }

        $this->assertCount(0, $this->objTable);
        $this->assertCount(0, $this->conn->getTable('Album'));
    }

    public function testIncorrectYamlRelationThrowsException(): void
    {
        $yml = <<<END
            ---
            User:
              User_1:
                name: jwage400
                password: changeme

            Groupuser:
              Groupuser_1:
                User: Group_1
                Group: User_1

            Group:
              Group_1:
                name: test
            END;
        try {
            Doctrine_Core::loadData($this->writeYamlFixture($yml), true);
            $this->fail('A Group cannot be used as the User in a membership.');
        } catch (Doctrine_Data_Exception $e) {
            $this->assertSame('Class referred to in "(groupuser) Groupuser_1" is expected to be "User" and "Group" was given', $e->getMessage());
        }

        $this->assertCount(0, $this->conn->getTable('Groupuser'));
        $this->assertCount(0, $this->conn->getTable('Entity'));
    }

    public function testI18nImportWithInteger(): void
    {
        $yml = <<<END
            ---
            I18nNumberLang:
              I18nNumberLang_1:
                name: test
                Translation:
                  0:
                    title: english title
                    body: english body
                  1:
                    title: french title
                    body: french body
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('I18nNumberLang i, i.Translation t');

        $i = $query->execute()->getFirst();
        self::assertInstanceOf(I18nNumberLang::class, $i);

        $this->assertEquals('test', $i->name);
        $this->assertEquals('english title', $i->Translation['0']->title);
        $this->assertEquals('french title', $i->Translation['1']->title);
        $this->assertEquals('english body', $i->Translation['0']->body);
        $this->assertEquals('french body', $i->Translation['1']->body);
    }
}

class ImportNestedSet extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->actAs('NestedSet');
    }
}

class ImportNestedSetMultipleTree extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->actAs(
            'NestedSet',
            array(
                'hasManyRoots'   => true,
                'rootColumnName' => 'root_id',
            )
        );
    }
}

/**
 * @property Doctrine_Collection $Translation
 * @property string|null $name
 */
class I18nNumberLang extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
        $this->hasColumn('title', 'string', 255);
        $this->hasColumn('body', 'clob');
    }

    public function setUp()
    {
        $this->actAs('I18n', array('fields' => array('title', 'body'), 'type' => 'integer', 'length' => 4));
    }
}

/**
 * @property Doctrine_Collection $Translation
 */
class I18nTestImport extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 200);
        $this->hasColumn('title', 'string', 200);
    }

    public function setUp()
    {
        $this->actAs('I18n', array('fields' => array('name', 'title')));
    }
}
