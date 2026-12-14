<?php

/**
 * Doctrine_Ticket_587_TestCase
 *
 * @package     Doctrine
 * @author      Joaquin Bravo <jackbravo@gmail.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_576TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    protected function setUp(): void
    {
        parent::setUp();
        $entity            = new Entity();
        $entity->name      = 'myname';
        $entity->loginname = 'test';
        $entity->save();
    }

    public function testInit(): void
    {
        $this->assertCount(1, $this->conn->query('FROM Entity'));
    }

    public function testBug(): void
    {
        // load our user and our collection of pages
        $user = Doctrine_Query::create()->from('Entity')->fetchOne();
        self::assertInstanceOf(Entity::class, $user);
        $this->assertEquals('myname', $user->name);
        $this->assertEquals('test', $user->loginname);

        $user->name = null;
        $this->assertEquals(null, $user->name);

        $data = Doctrine_Query::create()
            ->select('name')
            ->from('Entity')
            ->fetchOne(array(), Doctrine_Core::HYDRATE_ARRAY);

        $user->hydrate($data);
        $this->assertEquals('myname', $user->name);
        $this->assertEquals('test', $user->loginname); // <<----- this is what the bug is about
    }
}
