<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('validators')]
final class Doctrine_Validator_RangeTestCase extends TestCase
{
    public function testRangeIncludesBothEndpoints(): void
    {
        $range = new Doctrine_Validator_Range();
        $range->setArg(0, 4)->setArg(1, 10);

        self::assertFalse($range->validate(3));
        self::assertTrue($range->validate(4));
        self::assertTrue($range->validate(10));
        self::assertFalse($range->validate(11));
        self::assertTrue($range->validate(null));
    }

    public function testEitherBoundCanBeOmitted(): void
    {
        $minimum = new Doctrine_Validator_Range();
        $minimum->setArg(0, 4);
        self::assertFalse($minimum->validate(3));
        self::assertTrue($minimum->validate(100));

        $maximum = new Doctrine_Validator_Range();
        $maximum->setArg(1, 10);
        self::assertTrue($maximum->validate(-100));
        self::assertFalse($maximum->validate(11));
    }
}
