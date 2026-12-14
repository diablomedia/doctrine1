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
 * Doctrine_AccessTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_AccessTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void {}

    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity'];
        parent::prepareTables();
    }

    public function testUnset(): void
    {
        $collection    = new Doctrine_Collection('User');
        $collection[0] = new User();
        unset($collection[0]);
        $this->assertArrayNotHasKey(0, $collection);
    }

    public function testContainsTracksLoadedAndClearedRelations(): void
    {
        $user = new User();
        self::assertFalse($user->contains('Email'));
        $user->setRelated('Email', new Email());
        self::assertTrue($user->contains('Email'));
        $user->clearRelated('Email');
        self::assertFalse($user->contains('Email'));
    }

    public function testIsset(): void
    {
        $user = new User();

        $this->assertTrue(isset($user->name));
        $this->assertFalse(isset($user->unknown));

        $this->assertTrue(isset($user['name']));
        $this->assertFalse(isset($user['unknown']));

        $coll = new Doctrine_Collection('User');

        $this->assertFalse(isset($coll[0]));
        // test repeated call
        $this->assertFalse(isset($coll[0]));
        $coll[0];

        $this->assertTrue(isset($coll[0]));
        // test repeated call
        $this->assertTrue(isset($coll[0]));
    }

    public function testOffsetMethods(): void
    {
        $user = new User();
        $this->assertEquals(null, $user['name']);

        $user['name'] = 'Jack';
        $this->assertEquals('Jack', $user['name']);

        $user->save();

        $user = $this->connection->getTable('User')->find($user->identifier());
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('Jack', $user->name);

        $user['name'] = 'Jack';
        $this->assertEquals('Jack', $user['name']);
        $user['name'] = 'zYne';
        $this->assertEquals('zYne', $user['name']);
    }

    public function testOverload(): void
    {
        $user = new User();
        $this->assertEquals(null, $user->name);

        $user->name = 'Jack';

        $this->assertEquals('Jack', $user->name);

        $user->save();

        $user = $this->connection->getTable('User')->find($user->identifier());
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('Jack', $user->name);

        $user->name = 'Jack';
        $this->assertEquals('Jack', $user->name);
        $user->name = 'zYne';
        $this->assertEquals('zYne', $user->name);
    }

    public function testSet(): void
    {
        $user = new User();
        $this->assertEquals(null, $user->get('name'));

        $user->set('name', 'Jack');
        $this->assertEquals('Jack', $user->get('name'));

        $user->save();

        $user = $this->connection->getTable('User')->find($user->identifier());
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals('Jack', $user->get('name'));

        $user->set('name', 'Jack');
        $this->assertEquals('Jack', $user->get('name'));
    }
}
