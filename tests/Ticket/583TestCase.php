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
class Doctrine_Ticket_583TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testBug(): void
    {
        $entity       = new Entity();
        $entity->name = 'myname';
        $entity->save();

        // load our user and our collection of pages
        $user = Doctrine_Query::create()->select('id')->from('Entity')->fetchOne();
        self::assertInstanceOf(Entity::class, $user);
        $this->assertEquals('myname', $user->name);

        // load our user and our collection of pages
        $user = Doctrine_Query::create()->select('*')->from('Entity')->fetchOne();
        self::assertInstanceOf(Entity::class, $user);
        $this->assertEquals('myname', $user->name);
    }
}
