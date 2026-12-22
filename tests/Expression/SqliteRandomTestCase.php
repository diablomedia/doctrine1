<?php

#[\PHPUnit\Framework\Attributes\Group('expression')]
class Doctrine_Expression_SqliteRandomTestCase extends Doctrine_UnitTestCase
{
    public function testRandomReturnsFractionBetweenZeroAndOne(): void
    {
        $sql = 'SELECT ' . $this->conn->expression->random();

        for ($i = 0; $i < 1000; ++$i) {
            $value = (float) $this->conn->fetchOne($sql);

            $this->assertGreaterThanOrEqual(0.0, $value);
            $this->assertLessThan(1.0, $value);
        }
    }
}
