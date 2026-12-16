<?php

#[\PHPUnit\Framework\Attributes\Group('core')]
final class Doctrine_LibTestCase extends PHPUnit\Framework\TestCase
{
    public function testClassNamesRequireCapitalizedSegmentsAndSingleUnderscores(): void
    {
        self::assertTrue(Doctrine_Lib::isValidClassName('Model_User2'));
        foreach (['model_User', 'Model_user', 'Model__User', 'Model-User'] as $name) {
            self::assertFalse(Doctrine_Lib::isValidClassName($name), $name);
        }
    }
}
