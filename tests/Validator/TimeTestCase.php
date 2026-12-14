<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('validators')]
final class Doctrine_Validator_TimeTestCase extends TestCase
{
    public function testAcceptsOptionalSecondsFractionsAndOffsetsAtTheirLimits(): void
    {
        $validator = new Doctrine_Validator_Time();
        self::assertTrue($validator->validate(null));

        foreach (array('00:00', '23:59:59', ' 12:34:56.1 ', '00:00:00.000001-13:00', '23:59:59.999999+14:00', '12:34+5:59') as $time) {
            self::assertTrue($validator->validate($time), $time);
        }
    }

    public function testRejectsOutOfRangeComponentsAndPartialMatches(): void
    {
        $validator = new Doctrine_Validator_Time();
        foreach (array(
            '24:00', '00:60', '00:00:60', '12:34:56.1234567',
            '12:34-14:00', '12:34+15', '12:34+15:00', '12:34+05:60',
            'x12:34', '12:34x', '1:02', '12:3', '12:34:5',
        ) as $time) {
            self::assertFalse($validator->validate($time), $time);
        }
    }
}
