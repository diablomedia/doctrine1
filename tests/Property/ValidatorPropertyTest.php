<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class ValidatorPropertyTest extends TestCase
{
    use TestTrait;

    public function testStringLimitsCountCharactersAndBlobLimitsCountBytes(): void
    {
        $this->forAll(Generators::seq(Generators::elements('a', '0', 'é', '東', '🎵', "\0")))
            ->then(static function (array $characters): void {
                $text           = 'é' . implode('', $characters);
                $characterCount = 1 + count($characters);
                $byteCount      = strlen($text);

                self::assertTrue(Doctrine_Validator::validateLength($text, 'string', $characterCount));
                self::assertFalse(Doctrine_Validator::validateLength($text, 'string', $characterCount - 1));
                self::assertTrue(Doctrine_Validator::validateLength($text, 'blob', $byteCount));
                self::assertFalse(Doctrine_Validator::validateLength($text, 'blob', $byteCount - 1));
            });
    }

    public function testArrayAndJsonLimitsApplyToTheEncodedValue(): void
    {
        $this->forAll(Generators::string(), Generators::seq(Generators::int()))
            ->then(static function (string $label, array $numbers): void {
                $value     = array('label' => $label, 'numbers' => $numbers);
                $encodings = array('array' => serialize($value), 'json' => json_encode($value, JSON_THROW_ON_ERROR));

                foreach ($encodings as $type => $encoded) {
                    $bytes = strlen($encoded);
                    self::assertTrue(Doctrine_Validator::validateLength($value, $type, $bytes), $type);
                    self::assertFalse(Doctrine_Validator::validateLength($value, $type, $bytes - 1), $type);
                }
            });
    }
}
