<?php

#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_RepositoryTestCase extends Doctrine_UnitTestCase
{
    public function testAdd(): void
    {
        $repository = new Doctrine_Table_Repository($this->objTable);
        $user       = new User();
        $repository->add($user);
        $this->assertTrue($repository->contains($user->getOid()));
        $this->assertSame($user, $repository->get($user->getOid()));
    }
}
